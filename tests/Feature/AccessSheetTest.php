<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\AccessSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The page of a hosting: complete, in the language of the panel, and honest about what is not known. */
class AccessSheetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Server $server;

    private Subscription $site;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/cs-safety-'.getmypid();
        @mkdir($this->dir);
        file_put_contents($this->dir.'/sudo', "#!/bin/sh\necho \"\$@\" >> {$this->dir}/calls\n[ ! -f {$this->dir}/broken ] || { echo 'helper failed'; exit 1; }\n");
        chmod($this->dir.'/sudo', 0755);
        @unlink($this->dir.'/broken');
        @unlink($this->dir.'/calls');
        putenv("PATH={$this->dir}:/usr/bin:/bin");
        config(['clientspace.cloudpanel_url' => 'https://cp.example.com', 'clientspace.server_ip' => '203.0.113.10']);

        $this->admin = tap(User::factory()->create(['name' => 'Panel Owner']))->forceFill(['is_admin' => true]);
        $this->admin->save();
        Setting::updateOrCreate(['key' => 'company_name'], ['value' => 'Provider Company Ltd']);
        $this->server = Server::create(['name' => 'Main', 'hostname_or_ip' => '203.0.113.10', 'base_domain' => 'example.com', 'is_default' => true, 'is_active' => true, 'install_status' => 'completed']);
        $plan = Plan::create(['name' => 'Basic', 'price_monthly' => 5, 'price_yearly' => 50, 'cp_vhost_template' => 'Generic', 'is_active' => true]);
        $this->site = Subscription::create(['user_id' => $this->admin->id, 'plan_id' => $plan->id, 'server_id' => $this->server->id, 'domain' => 'shop.example.com', 'site_type' => 'php',
            'vhost_template' => 'Generic', 'php_version' => '8.3', 'status' => 'Active', 'cp_user' => 'shop', 'next_due_date' => now()->addMonth()]);
    }

    private function sheet(string $lang): string
    {
        $page = $this->actingAs($this->admin)->get(route('admin.subscriptions.show', $this->site).'?lang='.$lang)->assertOk()->getContent();
        preg_match('/<pre[^>]*>(.*?)<\/pre>/s', $page, $m);

        return html_entity_decode($m[1], ENT_QUOTES);
    }

    public function test_the_sheet_keeps_the_layout_of_the_owner(): void
    {
        $this->site->update(['cp_password' => 'site-pass', 'vhost_template' => 'Laravel 12', 'php_version' => '8.5', 'root_directory' => 'shop.example.com/public',
            'panel_user' => 'shopclient', 'panel_password' => 'panel-pass', 'db_name' => 'shop-db', 'db_user' => 'shop-user', 'db_password' => 'db{ip}$&1']);
        $this->assertSame(<<<'TEXT'
        Project: shop.example.com
        Platform: Laravel

        ==================================
        ACCOUNTS AND CREDENTIALS DETAILS
        ==================================

        * WEB HOSTING
        ---------------
        > Hosting provided by Main at cp.example.com via CloudPanel

        Domain: shop.example.com
        IP: 203.0.113.10

        > CloudPanel access
        --
        https://cp.example.com/login
        Username: shopclient
        Password: panel-pass

        Root Directory:
        shop.example.com/public

        Application: Laravel 12
        Domain name: shop.example.com
        PHP version: PHP 8.5
        Site User: shop
        Site Password: site-pass

        > sFTP
        --
        Server: 203.0.113.10
        Username: shop
        Password: site-pass
        Port: 22

        Home Directory:
        /home/shop/htdocs/shop.example.com/public

        > SSH access
        --
        Server: 203.0.113.10
        Username: shop
        Password: site-pass

        ssh shop@203.0.113.10
        Password: site-pass

        > Database SQL
        --
        Server: 127.0.0.1
        Database: shop-db
        Username: shop-user
        Password: db{ip}$&1

        > PHPMyAdmin
        --
        https://cp.example.com/phpmyadmin/index.php
        Username: shop-user
        Password: db{ip}$&1

        TEXT, $this->sheet('en'));
    }

    public function test_only_the_words_change_with_the_language(): void
    {
        $pt = $this->sheet('pt');
        foreach (['Projeto: shop.example.com', 'CONTAS E DADOS DE ACESSO', 'Versão do PHP: PHP 8.3', 'Utilizador: shop', "Palavra-passe: —"] as $text) {
            $this->assertStringContainsString($text, $pt);
        }
        foreach (['Password', 'Username', 'Generic', 'Panel Owner', 'Provider Company'] as $text) {
            $this->assertStringNotContainsString($text, $pt);
        }
        $lines = null;
        foreach (array_keys(config('clientspace.locales')) as $lang) {
            app()->setLocale($lang);
            preg_match_all('/\{\w+\}/', $text = AccessSheet::template(), $m);
            $shape = [substr_count($text, "\n"), $m[0]];
            sort($shape[1]);
            $this->assertSame($lines ??= $shape, $shape, $lang);
            $this->assertDoesNotMatchRegularExpression('/\{\w+\}|:\w+ /', preg_replace('#https?://#', '', AccessSheet::fill(['domain' => 'x'])), $lang);
        }
        $this->get(route('admin.subscriptions.create').'?lang=pt')->assertOk()->assertDontSee('ACCOUNTS AND CREDENTIALS');
        $this->get(route('admin.subscriptions.edit', $this->site))->assertOk()->assertSee('PHP 8.3');
    }

    public function test_the_login_of_the_client_in_cloudpanel_is_shown(): void
    {
        $page = route('admin.subscriptions.show', $this->site).'?lang=en';
        $this->actingAs($this->admin)->get($page)->assertSee('No login')->assertDontSee('Other sites');
        $this->get($page)->assertSee('href="'.route('admin.clients.show', $this->site->user).'"', false);
        $this->site->user->forceFill(['is_admin' => true])->save(); // an administrator with sites of their own
        $this->get($page)->assertSee('href="'.route('admin.clients.show', $this->site->user).'"', false);
        $this->get(route('admin.clients.show', $this->site->user))->assertOk();
        $this->site->update(['panel_user' => 'shopclient']);
        $this->get($page)->assertSee('shopclient')->assertDontSee('No login');
        // the password is known when a client of this panel has that login, whoever the site is under
        User::factory()->create(['cp_username' => 'shopclient', 'cp_password' => 'from-client']);
        $this->assertSame(['shopclient', 'from-client'], $this->site->refresh()->panelLogin());
    }

    public function test_a_password_already_known_is_only_saved(): void
    {
        $url = route('admin.subscriptions.password', $this->site);
        $this->actingAs($this->admin);
        foreach (['site' => 'cp_password', 'panel' => 'panel_password', 'db' => 'db_password'] as $of => $column) {
            $this->post($url, ['known' => $of, 'new_password' => "-old $of"])->assertSessionHas('success');
            $this->assertSame("-old $of", $this->site->refresh()->$column);
        }
        $this->post($url, ['known' => 'panel', 'panel_user' => 'shop-login', 'new_password' => 'by-hand'])->assertSessionHas('success');
        $this->assertSame(['shop-login', 'by-hand'], $this->site->refresh()->panelLogin());
        $this->post($url, ['known' => 'panel', 'panel_user' => '<b>', 'new_password' => 'x'])->assertSessionHasErrors('panel_user');
        $this->post($url, ['known' => 'user_id', 'new_password' => '1'])->assertSessionHasErrors('known');
        $this->assertFileDoesNotExist($this->dir.'/calls', 'the server was not touched');
    }

    public function test_an_unknown_password_is_said_and_can_be_set(): void
    {
        $page = route('admin.subscriptions.show', $this->site).'?lang=en';
        $this->actingAs($this->admin)->get($page)->assertOk()->assertSee('Not known')->assertSee('Set a new password')->assertDontSee('********');

        $url = route('admin.subscriptions.password', $this->site);
        $this->post($url, ['new_password' => 'short'])->assertSessionHasErrors('new_password');
        file_put_contents($this->dir.'/broken', '');
        $this->post($url, ['new_password' => 'Brand-new-1'])->assertSessionHas('error');
        $this->assertNull($this->site->refresh()->cp_password, 'only remembered when the server did it');
        unlink($this->dir.'/broken');
        $this->post($url, ['new_password' => 'Brand-new-1'])->assertSessionHas('success');
        $this->assertSame('Brand-new-1', $this->site->refresh()->cp_password);
        $this->assertStringContainsString('change-password shop Brand-new-1 shop.example.com', file_get_contents($this->dir.'/calls'));

        $this->actingAs(User::factory()->create())->post($url, ['new_password' => 'Brand-new-2'])->assertForbidden();
    }

    public function test_a_second_server_is_locked_without_pro(): void
    {
        \App\Support\Host::$remote = null;
        $other = Server::create(['name' => 'Second', 'hostname_or_ip' => '198.51.100.7', 'is_active' => true, 'install_status' => 'completed']);
        $this->assertSame('https://198.51.100.7:8443', $other->panelUrl());
        $this->actingAs($this->admin)->get(route('admin.servers.index').'?lang=en')->assertOk()->assertSee('Needs Pro');
        $hosted = Subscription::create(['user_id' => $this->admin->id, 'plan_id' => $this->site->plan_id, 'server_id' => $other->id, 'domain' => 'far.example.net', 'cp_user' => 'secretuser', 'cp_password' => 'secretpass',
            'site_type' => 'php', 'vhost_template' => 'Generic', 'status' => 'Active', 'next_due_date' => '2027-01-01']);
        foreach ([route('admin.servers.show', $other), route('admin.servers.edit', $other), route('admin.subscriptions.show', $hosted), route('admin.subscriptions.edit', $hosted), route('client.subscription.show', $hosted)] as $page) {
            $this->get($page)->assertForbidden()->assertSee('Unlock with Pro')->assertDontSee('secret')->assertDontSee('198.51.100.7');
        }
        foreach ([route('admin.subscriptions.index'), route('admin.servers.index'), route('admin.clients.show', $this->admin), route('admin.subscriptions.create'), route('admin.clients.create')] as $list) {
            $this->get($list)->assertOk()->assertSee('Needs Pro')->assertDontSee('198.51.100.7')->assertDontSee(route('admin.subscriptions.suspend', $hosted));
        }
        $this->getJson(route('admin.api.servers.details', $other))->assertForbidden();
        $this->getJson(route('admin.search').'?q=Second')->assertOk()->assertDontSee('198.51.100.7');
        foreach (['suspend', 'unsuspend', 'password'] as $action) {
            $this->post(route("admin.subscriptions.$action", $hosted), ['known' => 'site', 'new_password' => 'x'])->assertRedirect(route('admin.subscriptions.index'))->assertSessionHas('error');
        }
        $this->put(route('admin.subscriptions.update', $hosted), ['domain' => 'taken.example.net'])->assertSessionHas('error');
        $this->delete(route('admin.subscriptions.destroy', $hosted))->assertSessionHas('error');
        $this->post(route('admin.subscriptions.bulkDestroy'), ['ids' => [$hosted->id]])->assertSessionHas('error');
        $this->put(route('admin.servers.update', $other), ['name' => 'Mine'])->assertSessionHas('error');
        $this->delete(route('admin.servers.destroy', $other))->assertSessionHas('error');
        $this->assertDatabaseHas('servers', ['id' => $other->id]);
        $this->assertSame(['Second', 'far.example.net', 'secretpass', 'Active'], [$other->refresh()->name, $hosted->refresh()->domain, $hosted->cp_password, $hosted->status]);
        // tricks: the server of this panel pointed at the other one, or the other one left as primary when Pro ends
        $this->put(route('admin.servers.update', $this->server), ['name' => 'Main', 'hostname_or_ip' => '198.51.100.7'])->assertSessionHasErrors('hostname_or_ip');
        $this->server->refresh()->update(['is_default' => false]);
        $other->update(['is_default' => true]);
        $this->get(route('admin.servers.index'))->assertOk();
        $this->assertSame([true, false], [$this->server->refresh()->is_default, $other->refresh()->is_default]);
        // the site of this server stays open, and the client keeps seeing a hosting that is theirs
        $this->get(route('admin.subscriptions.show', $this->site))->assertOk();
        $client = User::factory()->create(['phone' => '1', 'address' => 'x']);
        $hosted->update(['user_id' => $client->id]);
        $this->actingAs($client)->get(route('client.subscription.show', $hosted))->assertOk();
        $this->actingAs($this->admin);
        // with Pro everything opens again
        \App\Support\Host::$remote = \stdClass::class;
        $this->get(route('admin.subscriptions.show', $hosted))->assertOk()->assertSee('secretuser');
        \App\Support\Host::$remote = null;
        $hosted->delete();
        $this->post(route('admin.servers.makeDefault', $other))->assertSessionHas('error');
        $this->assertTrue($this->server->refresh()->is_default);
        $this->post(route('admin.subscriptions.store'), ['user_id' => $this->admin->id, 'plan_id' => $this->site->plan_id, 'server_id' => $other->id, 'domain' => 'new.example.net', 'site_type' => 'static', 'site_user' => 'newsite', 'site_user_password' => 'Brand-new-1',
            'next_due_date' => '2027-01-01'])->assertSessionHasErrors('server_id');
        $this->assertSame(1, Subscription::count());
    }

    public function test_without_pro_the_other_server_can_be_taken_out_of_the_panel(): void
    {
        \App\Support\Host::$remote = null;
        $other = Server::create(['name' => 'Second', 'hostname_or_ip' => '198.51.100.7', 'is_active' => true, 'install_status' => 'completed']);
        $client = User::factory()->create(['server_id' => $other->id]);
        $plan = \App\Models\Plan::find($this->site->plan_id)->replicate();
        $plan->forceFill(['server_id' => $other->id])->save();
        $hosted = Subscription::create(['user_id' => $client->id, 'plan_id' => $plan->id, 'server_id' => $other->id, 'domain' => 'far.example.net', 'cp_user' => 'far', 'site_type' => 'php', 'vhost_template' => 'Generic', 'status' => 'Active', 'next_due_date' => '2027-01-01']);
        $show = route('admin.servers.show', $other);
        $this->actingAs($this->admin)->get(route('admin.servers.index').'?lang=en')->assertOk()->assertSee($show.'?remove=1');
        $this->get($show.'?remove=1')->assertForbidden()->assertSee('The hostings are not deleted.')->assertSee('(1)')->assertDontSee('198.51.100.7');
        $this->delete(route('admin.servers.destroy', $other), ['confirm_name' => 'Other'])->assertRedirect($show.'?remove=1')->assertSessionHas('error');
        $this->assertDatabaseHas('subscriptions', ['id' => $hosted->id]);
        \Illuminate\Support\Facades\Mail::fake();
        $this->delete(route('admin.servers.destroy', $other), ['confirm_name' => 'Second'])->assertRedirect(route('admin.servers.index'))->assertSessionHas('success');
        $this->assertFileDoesNotExist($this->dir.'/calls');
        \Illuminate\Support\Facades\Mail::assertNothingOutgoing();
        $this->assertDatabaseMissing('servers', ['id' => $other->id]);
        $this->assertDatabaseMissing('subscriptions', ['id' => $hosted->id]);
        $this->assertNotNull($client->fresh());
        $this->assertNull($plan->fresh()->server_id);
        // the server of this panel keeps its sites and is not removed while it has them
        $this->delete(route('admin.servers.destroy', $this->server), ['confirm_name' => $this->server->name])->assertSessionHas('error');
        $this->assertDatabaseHas('subscriptions', ['id' => $this->site->id]);
    }
}
