<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\Plan;
use App\Models\Server;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Attention;
use App\Support\Disk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** The disk space of the plans: measured, shown and warned about, never invented. */
class DiskTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $admin;

    private Server $server;

    private Plan $plan;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/cs-safety-'.getmypid();
        @mkdir($this->dir);
        file_put_contents($this->dir.'/sudo', "#!/bin/sh\nshift\n[ \"\$1\" != discover-tech ] || { cat {$this->dir}/tech; exit 0; }\n[ \"\$1\" = disk-usage ] || exit 0\n[ ! -f {$this->dir}/broken ] || { echo 'helper failed'; exit 1; }\ncat {$this->dir}/usage\n");
        chmod($this->dir.'/sudo', 0755);
        @unlink($this->dir.'/broken');
        putenv("PATH={$this->dir}:/usr/bin:/bin");
        config(['mail.default' => 'test']);
        Queue::fake();

        $this->admin = tap(User::factory()->create(['email' => 'admin@example.com']))->forceFill(['is_admin' => true]);
        $this->admin->save();
        $this->client = User::factory()->create(['email' => 'client@example.com', 'phone' => '1', 'address' => 'x']);
        $this->server = Server::create(['name' => 'Main', 'hostname_or_ip' => '127.0.0.1', 'is_default' => true, 'is_active' => true, 'install_status' => 'completed']);
        $this->plan = Plan::create(['name' => 'Basic', 'price_monthly' => 10, 'price_yearly' => 100, 'is_free' => false, 'is_active' => true, 'disk_gb' => 10,
            'allowed_site_types' => ['php'], 'allowed_php_versions' => ['8.4']]);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function site(string $name, array $extra = []): Subscription
    {
        return Subscription::create($extra + ['user_id' => $this->client->id, 'plan_id' => $this->plan->id, 'server_id' => $this->server->id, 'domain' => "{$name}.example.com",
            'cp_user' => $name, 'site_type' => 'php', 'php_version' => '8.4', 'vhost_template' => 'Generic', 'status' => 'Active', 'next_due_date' => '2027-01-01']);
    }

    private function measure(array $lines, int $exit = 0): void
    {
        file_put_contents($this->dir.'/usage', implode("\n", $lines)."\n");
        $this->artisan('clientspace:disk')->assertExitCode($exit);
    }

    /** One site that takes this many GB. */
    private function uses(float $gb, int $disk = 50): void
    {
        $this->measure(["disk|100|{$disk}", 'files|shop|'.(int) ($gb * Disk::GB), 'databases|ok', 'end|']);
    }

    private function sent(string $type): int
    {
        return Notice::where('type', $type)->count();
    }

    public function test_files_and_databases_of_every_site_are_measured(): void
    {
        [$shop, $blog, $second, $ghost] = [$this->site('shop'), $this->site('blog'), $this->site('second', ['cp_user' => 'shop']), $this->site('ghost', ['on_server' => false])];
        $this->measure(['disk|1000|620', 'files|shop|3000', 'files|blog|500', 'files|ghost|999', 'db|Shop.example.com|200', 'databases|ok', 'end|']);

        $this->assertSame([3000, 200, 3200], [$shop->refresh()->disk_files, $shop->disk_db, $shop->disk()]);
        $this->assertSame(500, $blog->refresh()->disk());
        $this->assertSame(0, $second->refresh()->disk(), 'the same folder counts once');
        $this->assertNull($ghost->refresh()->disk(), 'a site that is not ours is not measured');
        $this->assertSame(3700, Disk::used($this->client->id, $this->plan->id));
        $this->assertSame(62, $this->server->refresh()->diskPercent());
    }

    public function test_what_each_site_runs_comes_from_cloudpanel(): void
    {
        $imported = fn (string $name, array $extra = []) => $this->site($name, $extra + ['php_version' => null, 'vhost_template' => 'Generic']);
        $sites = [$imported('plain'), $imported('app'), $imported('blog'), $imported('node'), $imported('flat'),
            $this->site('go', ['site_type' => 'redirect', 'vhost_template' => 'Redirect']), $this->site('mine', ['site_type' => 'wordpress', 'vhost_template' => 'WordPress', 'php_version' => '8.1']), $imported('unread')];
        $this->assertSame('PHP', $sites[0]->platform());
        $this->measure(['disk|1000|1', 'kind|plain.example.com|php|Generic|8.3|0', 'kind|app.example.com|php|Laravel 12|8.4|0', 'kind|Blog.example.com|php|Generic|8.2|1', 'kind|node.example.com|nodejs|Nodejs|22|0',
            'kind|flat.example.com|static|Static||0', 'kind|go.example.com|php|Generic|8.5|0', 'kind|mine.example.com|php|Generic|8.4|0', 'databases|ok', 'end|']);

        $this->assertSame(['PHP 8.3', 'Laravel 12 · PHP 8.4', 'WordPress · PHP 8.2', 'Node.js 22', 'Static HTML', 'Redirect', 'WordPress · PHP 8.4', 'PHP'],
            array_map(fn ($s) => $s->refresh()->platform(), $sites));
        $this->assertSame(['wordpress', 'redirect'], [$sites[2]->site_type, $sites[5]->site_type]);
        $this->assertNull($sites[0]->disk(), 'the disk of these was not in the answer');
    }

    public function test_folder_login_and_database_come_from_cloudpanel(): void
    {
        [$shop, $blog, $mine] = [$this->site('shop'), $this->site('blog'), $this->site('mine', ['db_name' => 'kept', 'db_password' => 'kept'])];
        file_put_contents($this->dir.'/tech', "TYPE:GENERIC\nDB_DATABASE=shop-db\nDB_USERNAME=shop-user\nDB_PASSWORD=a=b#1\n");
        $lines = ['disk|1000|1', 'kind|shop.example.com|php|Laravel 12|8.5|0|shop.example.com/public', 'kind|blog.example.com|php|Generic|8.4|0|', 'dbname|shop.example.com|other-db|other', 'dbname|shop.example.com|shop-db|shop-user',
            'dbname|blog.example.com|blog-db|blog-user', 'dbname|mine.example.com|mine-db|mine', 'login|shop.example.com|client1', 'login|shop.example.com|client2', 'databases|ok', 'end|'];
        $this->measure($lines);

        $this->assertSame(['shop.example.com/public', 'client1', 'shop-db', 'shop-user', 'a=b#1'], array_values($shop->refresh()->only(['root_directory', 'panel_user', 'db_name', 'db_user', 'db_password'])));
        // the files name a database of somebody else: its password is not taken
        $this->assertSame(['blog.example.com', null, 'blog-db', 'blog-user', null], [$blog->refresh()->root(), $blog->panel_user, $blog->db_name, $blog->db_user, $blog->db_password]);
        $this->assertSame(['kept', 'kept'], [$mine->refresh()->db_name, $mine->db_password]);

        $shop->update(['panel_password' => 'x']);
        $this->measure($lines);
        $this->assertSame('x', $shop->refresh()->panel_password);
        $this->measure(array_diff($lines, ['login|shop.example.com|client1']));
        $this->assertSame(['client2', null], [$shop->refresh()->panel_user, $shop->panel_password]);
    }

    public function test_what_could_not_be_read_keeps_its_last_number(): void
    {
        $shop = $this->site('shop');
        $this->measure(['disk|1000|100', 'files|shop|3000', 'db|shop.example.com|200', 'databases|ok', 'end|']);
        $this->measure(['disk|1000|100', 'files|shop|4000', 'databases|unread', 'end|']);
        $this->assertSame([4000, 200], [$shop->refresh()->disk_files, $shop->disk_db]);
        $this->measure(['disk|1000|100', 'files|shop|1'], 1); // cut in the middle
        $this->assertSame(4000, $shop->refresh()->disk_files);
        file_put_contents($this->dir.'/broken', '');
        $this->measure([], 1);
        $this->assertSame(4200, $shop->refresh()->disk());
    }

    public function test_the_owner_is_warned_before_the_server_is_full(): void
    {
        $this->uses(0, 79);
        $this->assertSame(0, $this->sent('admin_disk'));
        $this->uses(0, 81);
        $this->uses(0, 85);
        $this->assertSame(1, $this->sent('admin_disk'));
        $this->uses(0, 96);
        $this->uses(0, 97);
        $this->assertSame(2, $this->sent('admin_disk'));
        $this->assertStringContainsString('97%', json_encode(Attention::items()));
        $this->uses(0, 40);
        $this->uses(0, 82);
        $this->assertSame(3, $this->sent('admin_disk'));
    }

    public function test_without_pro_every_plan_is_unlimited(): void
    {
        Disk::$plans = null;
        $shop = $this->site('shop');
        $this->uses(20);
        $this->assertSame(0, Notice::where('key', 'like', 'disk:%')->count());
        $this->assertNull($this->plan->limitMessage($this->client->id, 'php'));
        $this->assertStringNotContainsString('Clients over', json_encode(Attention::items()));
        // the size of each site is still measured and shown
        $this->actingAs($this->admin)->get(route('admin.subscriptions.index'))->assertOk()->assertSee('20 GB')->assertDontSee('200%');
        $this->get(route('admin.subscriptions.show', $shop))->assertOk()->assertSee('20 GB')->assertDontSee('10 GB');
        $this->get(route('admin.plans.index'))->assertOk()->assertDontSee('10 GB');
        $this->get(route('admin.plans.edit', $this->plan))->assertOk()->assertDontSee('name="disk_gb"', false)->assertSee('needs Pro');
        // it cannot be set by hand, and the limit saved before waits for Pro
        $this->put(route('admin.plans.update', $this->plan), ['name' => 'Basic', 'price_monthly' => 5, 'disk_gb' => 1])->assertSessionHasNoErrors();
        $this->assertSame(10, $this->plan->refresh()->disk_gb);
        $this->post(route('admin.plans.store'), ['name' => 'New', 'price_monthly' => 5, 'disk_gb' => 25])->assertSessionHasNoErrors();
        $this->assertNull(Plan::where('name', 'New')->value('disk_gb'));
        $this->actingAs($this->client)->get(route('client.subscription.show', $shop))->assertOk()->assertSee('20 GB')->assertDontSee('/ 10 GB');
    }
}
