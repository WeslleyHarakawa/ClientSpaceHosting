<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Cloudflare;
use App\Support\Host;
use App\Support\Letter;
use App\Support\PayPal;
use App\Support\Updates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** What one client, or a request made by hand, must never be able to do. */
class SafetyTest extends TestCase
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
        // a helper that writes down what it was asked and answers with the sites of the file "sites"
        $this->dir = sys_get_temp_dir().'/cs-safety-'.getmypid();
        @mkdir($this->dir);
        file_put_contents($this->dir.'/sudo', "#!/bin/sh\nshift\necho \"\$@\" >> {$this->dir}/log\n[ \"\$1\" != cp-sql ] || { [ ! -f {$this->dir}/broken ] || exit 1; cat {$this->dir}/sites; }\n");
        chmod($this->dir.'/sudo', 0755);
        file_put_contents($this->dir.'/log', '');
        file_put_contents($this->dir.'/sites', "real.example.com|realuser\n");
        @unlink($this->dir.'/broken');
        putenv("PATH={$this->dir}:/usr/bin:/bin");

        $this->admin = tap(User::factory()->create(['email' => 'admin@example.com']))->forceFill(['is_admin' => true]);
        $this->admin->save();
        $this->client = User::factory()->create(['email' => 'client@example.com', 'phone' => '1', 'address' => 'x']);
        $this->server = Server::create(['name' => 'S', 'hostname_or_ip' => '127.0.0.1', 'is_default' => true, 'is_active' => true, 'install_status' => 'completed']);
        $this->plan = Plan::create(['name' => 'Basic', 'price_monthly' => 10, 'price_yearly' => 100, 'is_free' => false, 'is_active' => true,
            'allowed_site_types' => ['php', 'static'], 'allowed_php_versions' => ['8.4']]);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function site(array $extra = []): Subscription
    {
        return Subscription::create($extra + ['user_id' => $this->client->id, 'plan_id' => $this->plan->id, 'server_id' => $this->server->id, 'domain' => 'shop.example.com',
            'cp_user' => 'shop', 'site_type' => 'php', 'php_version' => '8.4', 'vhost_template' => 'Generic', 'status' => 'Active', 'next_due_date' => '2027-01-01']);
    }

    private function order(array $extra = [])
    {
        return $this->actingAs($this->client)->from('/dashboard')->post(route('client.checkout.process'), $extra + ['plan_id' => $this->plan->id, 'site_type' => 'php',
            'site_user' => 'newone', 'site_password' => 'Secret-123', 'domain_type' => 'own', 'domain' => 'new.example.com', 'vhost_template' => 'Generic', 'php_version' => '8.4']);
    }

    private function log(): string
    {
        return (string) file_get_contents($this->dir.'/log');
    }

    public function test_a_site_that_is_only_in_cloudpanel_cannot_be_ordered(): void
    {
        $this->order(['domain' => 'real.example.com'])->assertSessionHasErrors('domain');
        $this->order(['site_user' => 'realuser'])->assertSessionHasErrors('site_user');
        $form = ['domain' => 'Real.example.com', 'site_user' => 'fresh', 'site_user_password' => 'Secret-123', 'site_type' => 'php', 'vhost_template' => 'Generic', 'php_version' => '8.4',
            'user_id' => $this->client->id, 'plan_id' => $this->plan->id, 'server_id' => $this->server->id];
        $this->actingAs($this->admin)->post(route('admin.subscriptions.store'), $form)->assertSessionHasErrors('domain');
        $this->post(route('admin.subscriptions.store'), ['domain' => 'x.example.com', 'site_user' => 'realuser'] + $form)->assertSessionHasErrors('site_user');
        $this->post(route('admin.subscriptions.store'), ['domain' => 'x.example.com', 'site_user' => 'a;b'] + $form)->assertSessionHasErrors('site_user');
        $this->assertSame(0, Subscription::count());
    }

    public function test_a_failed_order_never_touches_the_site_of_somebody_else(): void
    {
        foreach ([['domain' => 'real.example.com', 'cp_user' => 'mine'], ['domain' => 'mine.example.com', 'cp_user' => 'realuser']] as $names) {
            $sub = $this->site($names + ['cp_password' => 'Secret-123', 'status' => 'Provisioning', 'on_server' => false]);
            $this->artisan('subscription:provision', ['id' => $sub->id])->assertExitCode(1);
            $this->assertSame(['Failed', false], [$sub->refresh()->status, $sub->on_server]);

            $this->actingAs($this->client)->post(route('client.subscription.changePassword', $sub), ['new_password' => 'Taken-over-1'])->assertSessionHas('error');
            $this->actingAs($this->admin)->post(route('admin.subscriptions.suspend', $sub))->assertSessionHas('error');
            $this->post(route('admin.subscriptions.unsuspend', $sub))->assertSessionHas('error');
            $this->put(route('admin.subscriptions.update', $sub), ['domain' => $sub->domain, 'user_id' => $this->client->id, 'plan_id' => $this->plan->id, 'status' => 'Active',
                'next_due_date' => '2027-01-01'])->assertSessionHas('error');
            $this->delete(route('admin.subscriptions.destroy', $sub))->assertSessionHas('success');
        }
        $this->assertSame(0, Subscription::count());
        foreach (['create-', 'change-password', 'suspend', 'delete'] as $action) {
            $this->assertStringNotContainsString($action, $this->log());
        }
    }

    public function test_a_new_site_is_created_and_then_belongs_to_the_order(): void
    {
        $sub = $this->site(['cp_password' => 'Secret-123', 'status' => 'Provisioning', 'on_server' => false]);
        $this->artisan('subscription:provision', ['id' => $sub->id])->assertExitCode(0);
        $this->assertSame(['Active', true], [$sub->refresh()->status, $sub->on_server]);
        $this->actingAs($this->client)->post(route('client.subscription.changePassword', $sub), ['new_password' => 'Changed-123'])->assertSessionHas('success');
        $this->actingAs($this->admin)->delete(route('admin.subscriptions.destroy', $sub))->assertSessionHas('success');
        $this->assertStringContainsString('change-password shop Changed-123 shop.example.com', $this->log());
        $this->assertStringContainsString('delete shop.example.com shop', $this->log());
    }

    public function test_not_knowing_is_not_the_same_as_free(): void
    {
        touch($this->dir.'/broken');
        $sub = $this->site(['cp_password' => 'Secret-123', 'status' => 'Provisioning', 'on_server' => false]);
        $this->artisan('subscription:provision', ['id' => $sub->id])->assertExitCode(1);
        $this->assertFalse($sub->refresh()->on_server);
        $this->assertStringNotContainsString('create-', $this->log());
        $this->expectException(\RuntimeException::class);
        Host::taken($this->server, 'a.example.com', 'a');
    }

    public function test_a_failed_order_put_right_by_hand_counts_again(): void
    {
        $sub = $this->site(['domain' => 'real.example.com', 'cp_user' => 'realuser', 'status' => 'Failed', 'on_server' => false]);
        $this->actingAs($this->admin)->put(route('admin.subscriptions.update', $sub), ['domain' => $sub->domain, 'user_id' => $this->client->id, 'plan_id' => $this->plan->id,
            'status' => 'Active', 'next_due_date' => '2027-01-01'])->assertSessionHas('success');
        $this->assertSame(['Active', true], [$sub->refresh()->status, $sub->on_server]);
    }

    public function test_the_same_order_twice_is_one_order(): void
    {
        $this->order()->assertRedirect(route('client.subscription.show', Subscription::first()));
        $this->order()->assertRedirect(route('client.subscription.show', Subscription::first()));
        $this->assertSame(1, Subscription::count());
    }

    public function test_long_or_wrong_details_get_an_answer_and_not_an_error_page(): void
    {
        $long = str_repeat('x', 300);
        $this->order(['phone' => ['a'], 'address' => $long, 'company' => $long])->assertSessionHasErrors(['phone', 'address', 'company']);
        auth()->logout();
        $this->post('/register', ['first_name' => 'A', 'last_name' => 'B', 'company' => $long, 'email' => 'n@example.com', 'password' => 'Secret-12345', 'password_confirmation' => 'Secret-12345'])
            ->assertSessionHasErrors('company');
        $this->actingAs($this->admin)->put(route('admin.clients.update', $this->client), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'client@example.com', 'phone' => $long])
            ->assertSessionHasErrors('phone');
    }

    public function test_messages_and_passwords_are_text_and_never_code(): void
    {
        $this->assertSame('a &lt;img src=x&gt; <strong style="text-transform:none">b</strong>', Letter::flash('a <img src=x> <strong>b</strong>'));
        $this->assertSame('a &lt;b&gt;', Letter::flash(e('a <b>')));
        $this->actingAs($this->admin)->withSession(['success' => '<script>alert(1)</script>'])->get(route('admin.plans.index'))->assertDontSee('<script>alert(1)</script>', false);

        $sub = $this->site(['cp_password' => "a'+alert(1)+'b", 'db_name' => 'd', 'db_user' => 'd', 'db_password' => "c'+alert(2)+'d"]);
        foreach ([[$this->admin, route('admin.subscriptions.show', $sub)], [$this->client, route('client.subscription.show', $sub)]] as [$who, $url]) {
            $html = $this->actingAs($who)->get($url)->assertOk()->getContent();
            preg_match_all('/(?:onclick|x-text|@click)="([^"]*)"/', $html, $m);
            $this->assertNotEmpty($m[1]);
            foreach ($m[1] as $code) {
                // the browser turns entities back into characters before it runs the code
                $this->assertStringNotContainsString("'+alert(", html_entity_decode($code, ENT_QUOTES));
            }
        }
    }

    public function test_links_in_letters_always_lead_to_the_panel(): void
    {
        config(['app.url' => 'https://panel.example.com']);
        $this->assertSame('https://panel.example.com/reset?x=1', Letter::link('http://evil.example.net/reset?x=1'));
        config(['mail.default' => 'test', 'mail.mailers.test' => ['transport' => 'array']]);
        $this->post('http://evil.example.net/forgot-password', ['email' => 'client@example.com']);
        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $body = $sent[0]->getOriginalMessage()->getHtmlBody();
        $this->assertStringContainsString('https://panel.example.com/reset-password/', $body);
        $this->assertStringNotContainsString('evil.example.net', $body);
    }

    public function test_a_new_password_ends_the_other_sessions(): void
    {
        $this->post('/login', ['email' => 'client@example.com', 'password' => 'password']);
        $this->get('/dashboard')->assertOk();
        // somebody changes it on another device
        User::whereKey($this->client->id)->update(['password' => bcrypt('Another-123')]);
        auth()->forgetGuards();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_the_session_that_changes_the_password_stays(): void
    {
        $this->post('/login', ['email' => 'client@example.com', 'password' => 'password']);
        $this->get('/dashboard')->assertOk();
        $this->put('/password', ['current_password' => 'password', 'password' => 'Another-123', 'password_confirmation' => 'Another-123'])->assertSessionHasNoErrors();
        auth()->forgetGuards();
        $this->get('/dashboard')->assertOk();
    }

    public function test_paypal_gets_whole_amounts_where_it_must(): void
    {
        $amount = fn ($currency, $total) => PayPal::amount(new Invoice(['currency' => $currency, 'total' => $total]));
        $this->assertSame(['10.50', '1001', '1000', '12'], [$amount('EUR', 10.5), $amount('JPY', 1000.2), $amount('HUF', 1000), $amount('TWD', 11.01)]);
    }

    public function test_income_counts_only_who_is_charged(): void
    {
        $this->site();
        $this->site(['domain' => 'own.example.com', 'cp_user' => 'own', 'user_id' => $this->admin->id]);
        $this->actingAs($this->admin)->get(route('admin.mrr'))->assertOk()->assertViewHas('mrr', 10.0);
    }

    public function test_general_settings_do_not_touch_paypal_and_smtp_can_be_emptied(): void
    {
        Http::fake();
        foreach (['paypal_client_id' => 'a', 'paypal_secret' => 'b', 'smtp_host' => 'mail.example.com', 'smtp_user' => 'u', 'smtp_pass' => 'p'] as $k => $v) {
            Setting::set($k, $v);
        }
        $this->actingAs($this->admin)->post(route('admin.settings.update'), ['currency' => 'EUR'])->assertSessionHas('success');
        Http::assertNothingSent();
        $this->post(route('admin.settings.update'), ['_tab' => 'smtp', 'smtp_host' => '', 'smtp_user' => '', 'smtp_pass' => ''])->assertSessionHas('success');
        $this->assertSame(['', '', 'p'], [(string) Setting::get('smtp_host'), (string) Setting::get('smtp_user'), Setting::get('smtp_pass')]);
    }

    public function test_an_unticked_box_of_a_plan_is_saved(): void
    {
        $this->actingAs($this->admin)->put(route('admin.plans.update', $this->plan), ['name' => 'Basic', 'price_monthly' => 10, 'price_yearly' => 100, 'allowed_site_types' => ['static']])
            ->assertSessionHas('success');
        $this->assertSame([false, ['static'], []], [$this->plan->refresh()->is_active, $this->plan->allowed_site_types, $this->plan->allowed_php_versions]);
        $this->put(route('admin.plans.update', $this->plan), ['name' => '', 'price_monthly' => 'abc'])->assertSessionHasErrors(['name', 'price_monthly']);
        // a site on a plan that is no longer sold keeps it when it is edited
        $sub = $this->site(['status' => 'Failed']);
        $html = $this->get(route('admin.subscriptions.edit', $sub))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="'.$this->plan->id.'" selected>Basic/', $html);
        $this->assertMatchesRegularExpression('/<option value="Failed" selected>/', $html);
    }

    public function test_a_server_with_sites_is_not_deleted(): void
    {
        $sub = $this->site();
        $this->actingAs($this->admin)->delete(route('admin.servers.destroy', $this->server))->assertSessionHas('error');
        $this->assertSame(1, Server::count());
        $sub->delete();
        $this->delete(route('admin.servers.destroy', $this->server))->assertSessionHas('success');
        $this->assertSame(0, Server::count());
    }

    public function test_cloudflare_reads_every_page_and_picks_the_closest_zone(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'dns_records')) {
                return Http::response(['result' => [['content' => str_contains($request->url(), '/zones/two/') ? '1.1.1.1' : '9.9.9.9']]]);
            }

            return str_contains($request->url(), 'page=2')
                ? Http::response(['result' => [['id' => 'two', 'name' => 'eu.example.com']], 'result_info' => ['total_pages' => 2]])
                : Http::response(['result' => [['id' => 'one', 'name' => 'example.com']], 'result_info' => ['total_pages' => 2]]);
        });
        $this->assertSame('1.1.1.1', Cloudflare::wildcard('t', 'eu.example.com'));
        $this->assertSame('9.9.9.9', Cloudflare::wildcard('t', 'us.example.com'));
    }

    public function test_cloudflare_tokens_are_encrypted_in_the_database(): void
    {
        $token = 'cf_Token-1234567890';
        $raw = fn () => [DB::table('settings')->where('key', 'cloudflare_token')->value('value'), DB::table('servers')->where('id', $this->server->id)->value('cloudflare_token')];

        // saved by an earlier version, as plain text: still read, and encrypted by the update
        DB::table('settings')->updateOrInsert(['key' => 'cloudflare_token'], ['value' => $token]);
        DB::table('servers')->where('id', $this->server->id)->update(['cloudflare_token' => $token]);
        $this->assertSame([$token, $token], [Setting::get('cloudflare_token'), $this->server->fresh()->dnsToken()]);
        $migration = require database_path('migrations/2026_12_28_150000_encrypt_passwords.php');
        $migration->up();
        $migration->up();
        foreach ($raw() as $value) {
            $this->assertStringStartsWith('enc:', $value);
            $this->assertStringNotContainsString($token, $value);
        }
        $this->assertSame([$token, $token], [Setting::get('cloudflare_token'), $this->server->fresh()->dnsToken()]);

        // the settings page never shows it, and an empty field keeps it
        $this->actingAs($this->admin)->get(route('admin.settings.cloudflare'))->assertOk()->assertDontSee($token);
        $this->post(route('admin.settings.update'), ['cloudflare_token' => ''])->assertSessionHasNoErrors();
        $this->assertSame($token, Setting::get('cloudflare_token'));
        $this->post(route('admin.settings.update'), ['cloudflare_token' => 'another_One'])->assertSessionHasNoErrors();
        $this->assertSame('another_One', Setting::get('cloudflare_token'));
        $this->assertStringStartsWith('enc:', $raw()[0]);

        // 200 characters, the longest the form takes, and an emptied field
        $this->server->update(['cloudflare_token' => str_repeat('a', 200)]);
        $this->assertSame(str_repeat('a', 200), $this->server->fresh()->dnsToken());
        $this->server->update(['cloudflare_token' => null]);
        $this->assertSame('another_One', $this->server->fresh()->dnsToken());

        // the other passwords: of the site, its database, the client's CloudPanel, the mail server and the payment gateways
        $sub = $this->site();
        $sub->update(['cp_password' => 'site-pw', 'db_password' => 'db-pw', 'panel_password' => 'panel-pw']);
        $this->client->update(['cp_password' => 'client-pw']);
        $row = (array) DB::table('subscriptions')->find($sub->id);
        foreach ([$row['cp_password'], $row['db_password'], $row['panel_password'], DB::table('users')->where('id', $this->client->id)->value('cp_password')] as $value) {
            $this->assertStringStartsWith('enc:', $value);
        }
        $sub->refresh();
        $this->assertSame(['site-pw', 'db-pw', 'panel-pw', 'client-pw'], [$sub->cp_password, $sub->db_password, $sub->panel_password, $this->client->fresh()->cp_password]);
        foreach (['smtp_pass', 'paypal_secret', 'stripe_secret', 'stripe_webhook_secret'] as $key) {
            Setting::set($key, "value-of-{$key}");
            $this->assertStringStartsWith('enc:', DB::table('settings')->where('key', $key)->value('value'));
            $this->assertSame("value-of-{$key}", Setting::get($key));
        }
        foreach (['admin.settings.smtp', 'admin.settings.payments'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee('value-of-');
        }

        $count = fn () => array_map(fn ($t) => DB::table($t)->count(), ['users', 'servers', 'plans', 'subscriptions', 'settings']);
        $before = $count();
        $migration->up();
        $this->assertSame($before, $count());
        $migration->down();
        $this->assertSame($before, $count());
        $this->assertSame('site-pw', DB::table('subscriptions')->where('id', $sub->id)->value('cp_password'));
        $this->assertSame('another_One', $raw()[0]);
    }

    public function test_updates_only_go_forward(): void
    {
        $this->assertFalse(Updates::newer(null));
        $this->assertFalse(Updates::newer('0.0.1'));
        $this->assertFalse(Updates::newer(Updates::current()));
        $this->assertTrue(Updates::newer('999.0.0'));
    }

    public function test_a_client_without_a_cloudpanel_password_is_left_alone(): void
    {
        $this->client->forceFill(['cp_username' => 'someone', 'cp_password' => null, 'server_id' => $this->server->id])->save();
        (new \App\Http\Controllers\Admin\ClientController)->syncAll();
        $this->assertSame('', $this->log());
    }

    public function test_deleting_many_says_which_ones_stayed(): void
    {
        $good = $this->site();
        $bad = $this->site(['domain' => 'stays.example.com', 'cp_user' => 'stays']);
        file_put_contents($this->dir.'/sudo', "#!/bin/sh\n[ \"\$3\" != stays.example.com ] || { echo no; exit 1; }\n");
        $this->actingAs($this->admin)->post(route('admin.subscriptions.bulkDestroy'), ['ids' => [$good->id, $bad->id]])
            ->assertSessionHas('success')->assertSessionHas('error', fn ($m) => str_contains($m, 'stays.example.com: no'));
        $this->assertSame([$bad->id], Subscription::pluck('id')->all());
        $this->post(route('admin.subscriptions.bulkDestroy'), ['ids' => [$bad->id]])->assertSessionMissing('success');
        $this->post(route('admin.subscriptions.bulkDestroy'), ['ids' => 'x'])->assertSessionHasErrors('ids');
    }

    public function test_the_same_domain_on_two_servers_is_imported_once(): void
    {
        Server::create(['name' => 'Old', 'hostname_or_ip' => 'localhost', 'is_active' => true, 'install_status' => 'completed']);
        $this->actingAs($this->admin)->post(route('admin.subscriptions.sync.all'))->assertSessionHas('success');
        $this->assertSame(['real.example.com'], Subscription::pluck('domain')->all());
    }

    public function test_a_last_notice_sent_again_gives_its_days_again(): void
    {
        config(['mail.default' => 'test', 'mail.mailers.test' => ['transport' => 'array']]);
        foreach (['suspend_auto' => '1', 'suspend_days' => '14', 'notices_since' => '0'] as $key => $value) {
            \App\Models\Setting::set($key, $value);
        }
        $this->travelTo('2027-03-01 08:00:00');
        $this->site();
        $invoice = \App\Models\Invoice::issue($this->client, [['description' => 'x', 'amount' => 10, 'plan_id' => $this->plan->id, 'period_start' => '2027-03-01', 'period_end' => '2027-04-01']], today());
        $notice = \App\Models\Notice::create(['key' => "invoice:{$invoice->id}:final", 'user_id' => $this->client->id, 'to' => 'client@example.com', 'type' => 'final',
            'subject' => 'x', 'body' => ['lines' => []] + \App\Support\Letter::body('en', 'x', ['x']), 'status' => 'failed']);
        $this->travelTo('2027-03-20 08:00:00');
        $this->actingAs($this->admin)->post(route('admin.settings.automation.resend', $notice));
        $this->assertSame('sent', $notice->refresh()->status);
        \App\Support\Billing::daily();
        $this->assertStringNotContainsString('suspend', $this->log());
        $this->travelTo('2027-03-22 08:00:00');
        \App\Support\Billing::daily();
        $this->assertStringContainsString('suspend shop.example.com shop', $this->log());
    }

    public function test_the_menu_opens_pro_pages_only_while_the_licence_is_valid(): void
    {
        // the Pro module stays installed when the licence ends, so its routes exist either way
        foreach (['admin.services.index', 'admin.services.create', 'admin.pro.brand', 'admin.pro.stripe', 'admin.pro.servers.create'] as $name) {
            \Illuminate\Support\Facades\Route::get('/x/'.$name, fn () => 'pro')->name($name);
        }
        \Illuminate\Support\Facades\Route::getRoutes()->refreshNameLookups();
        $pages = [route('admin.plans.index'), route('admin.settings.payments'), route('admin.invoices.create')];
        foreach ($pages as $page) {
            $this->actingAs($this->admin)->get($page)->assertOk()->assertDontSee('/x/admin.', false)->assertSee('Community Edition');
        }

        $keys = sodium_crypto_sign_keypair();
        config(['clientspace.license_public_key' => base64_encode(sodium_crypto_sign_publickey($keys))]);
        $body = json_encode(['domain' => \App\Support\License::domain(), 'plan' => 'gift', 'issued' => time(), 'until' => time() + 86400]);
        Setting::set('license_token', base64_encode($body).'.'.base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($keys))));
        $this->get($pages[0])->assertSee('/x/admin.services.index', false)->assertSee('/x/admin.pro.brand', false)->assertDontSee('Community Edition')->assertSee('>PRO</a>', false);
        $this->get($pages[1])->assertSee('/x/admin.pro.stripe', false);
        $this->get(route('admin.settings.license'))->assertOk()->assertSee('Licence without expiry.')->assertDontSee('Manage subscription');

        $paid = function (array $more) use ($keys) {
            $body = json_encode($more + ['domain' => \App\Support\License::domain(), 'plan' => 'year', 'issued' => time(), 'until' => strtotime('2030-05-06 12:00:00')]);
            Setting::set('license_token', base64_encode($body).'.'.base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($keys))));

            return $this->get(route('admin.settings.license'))->assertOk();
        };
        $billing = ['provider' => 'paypal', 'cancelled' => false, 'since' => strtotime('2029-05-06'), 'payments' => [['date' => strtotime('2029-05-06'), 'amount' => '99.00']]];
        $next = date(Setting::dateFormat(), strtotime('2030-05-06 12:00:00'));
        $paid(['billing' => $billing])->assertSee('Manage subscription')->assertSee('US$ 99.00')->assertSee('PayPal')->assertSee('Next payment')->assertSee("Paid until {$next}.");
        $paid(['billing' => ['cancelled' => true] + $billing])->assertSee("Cancelled: Pro until {$next}.")->assertDontSee('Next payment');
        $paid(['billing' => $billing, 'until' => time() - 86400])->assertSee('Payment late: Pro stops on');
        // licences signed before this version say nothing about the payments
        $paid([])->assertSee("Paid until {$next}.")->assertDontSee('Manage subscription');
    }

    public function test_the_system_answers_in_every_language(): void
    {
        $english = ['auth.failed', 'passwords.sent', 'passwords.user', 'validation.required', 'validation.min.string', 'validation.unique'];
        foreach (array_diff(array_keys(config('clientspace.locales')), ['en']) as $lang) {
            foreach ($english as $key) {
                $this->assertNotSame(__($key, [], 'en'), __($key, [], $lang), "{$lang} {$key}");
            }
            $this->assertSame(array_keys(require lang_path('pt/validation.php')), array_keys(require lang_path("{$lang}/validation.php")), $lang);
        }
        $this->from('/login')->withCookie('lang', 'pt')->post('/login', ['email' => 'client@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'O e-mail ou a palavra-passe não estão certos.']);
    }
}
