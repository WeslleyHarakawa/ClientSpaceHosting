<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Plan;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Billing;
use App\Support\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The life of a paid hosting, day by day: order, invoice, reminders, suspension, payment, back online. */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Plan $plan;

    private string $dir;

    private array $seen = [];

    protected function setUp(): void
    {
        parent::setUp();
        // the server helper is replaced by one that writes down what it was asked, and fails when told to
        $dir = sys_get_temp_dir().'/cs-billing-'.getmypid();
        @mkdir($dir);
        file_put_contents("$dir/sudo", "#!/bin/sh\nshift\necho \"\$@\" >> $dir/log\n[ ! -f $dir/broken ] || { echo out of reach; exit 1; }\n");
        chmod("$dir/sudo", 0755);
        @unlink("$dir/log");
        @unlink("$dir/broken");
        putenv("PATH=$dir:/usr/bin:/bin");
        $this->dir = $dir;

        $this->travelTo('2027-03-01 08:00:00');
        foreach (['invoice_auto' => '1', 'suspend_auto' => '1', 'currency' => 'EUR'] as $key => $value) {
            Setting::set($key, $value);
        }
        User::factory()->create(['email' => 'admin@example.com'])->forceFill(['is_admin' => true])->save();
        $this->client = User::factory()->create(['email' => 'client@example.com', 'phone' => '1', 'address' => 'x']);
        Server::create(['name' => 'S', 'hostname_or_ip' => '127.0.0.1', 'is_default' => true, 'is_active' => true, 'install_status' => 'completed']);
        $this->plan = Plan::create(['name' => 'Basic', 'price_monthly' => 10, 'price_yearly' => 100, 'is_free' => false, 'is_active' => true,
            'allowed_site_types' => ['php', 'static', 'reverse-proxy'], 'allowed_php_versions' => ['8.4']]);
        config(['queue.default' => 'sync']);
        // a mail server of its own: messages stay in memory
        config(['mail.default' => 'test', 'mail.mailers.test' => ['transport' => 'array']]);
    }

    private function log(): string
    {
        return (string) @file_get_contents($this->dir.'/log');
    }

    private function site(array $extra = []): Subscription
    {
        return Subscription::create($extra + ['user_id' => $this->client->id, 'plan_id' => $this->plan->id, 'server_id' => Server::value('id'), 'domain' => 'shop.example.com',
            'cp_user' => 'shop', 'site_type' => 'php', 'status' => 'Active', 'next_due_date' => Subscription::firstDue($this->client->id, $this->plan)]);
    }

    /** @return string[] types sent to this address since the last call */
    private function sent(string $to = 'client@example.com'): array
    {
        $list = Notice::where('to', $to)->where('status', 'sent')->orderBy('id')->pluck('type')->all();
        $new = array_slice($list, $this->seen[$to] ?? 0);
        $this->seen[$to] = count($list);

        return $new;
    }

    private function day(string $date): void
    {
        $this->travelTo($date.' 06:37:00');
        Billing::daily();
        Billing::daily(); // twice a day changes nothing
    }

    public function test_the_whole_cycle(): void
    {
        $sub = $this->site();
        $this->day('2027-03-01');
        $invoice = Invoice::sole();
        $this->assertSame(['2027-03-01', 10.0], [$invoice->due_at->toDateString(), (float) $invoice->total], 'the first month is charged');
        $this->assertSame(['invoice'], $this->sent());

        $this->day('2027-03-02');
        $this->assertSame(['overdue'], $this->sent());
        $this->day('2027-03-05');
        $this->assertSame([], $this->sent());
        $this->day('2027-03-08');
        $this->assertSame(['overdue'], $this->sent());
        $this->day('2027-03-13');
        $this->assertSame(['final'], $this->sent());
        $this->assertStringContainsString('2027-03-15', implode(Notice::where('type', 'final')->first()->body['lines']));
        $this->day('2027-03-14');
        $this->assertSame('Active', $sub->refresh()->status);
        $this->day('2027-03-15');
        $this->assertSame(['Suspended', 'overdue'], [$sub->refresh()->status, $sub->suspended_by]);
        $this->assertSame(['suspended'], $this->sent());
        $this->assertStringContainsString(' suspend shop.example.com shop', ' '.$this->log());

        $this->day('2027-04-20');
        $this->assertSame(1, Invoice::count(), 'a suspended hosting is not charged again');

        $invoice->refresh()->setStatus('paid');
        $this->assertSame(['Active', null], [$sub->refresh()->status, $sub->suspended_by]);
        $this->assertSame(['paid', 'active'], $this->sent());
        $this->assertStringContainsString('unsuspend shop.example.com shop', $this->log());
        $this->assertContains('admin_suspended', $this->sent('admin@example.com'));
    }

    public function test_reminder_before_the_due_date_and_next_month(): void
    {
        $this->site();
        $this->day('2027-03-01');
        Invoice::sole()->setStatus('paid');
        $this->sent();
        $this->day('2027-03-20');
        $this->assertSame(1, Invoice::count());
        $this->day('2027-03-25');
        $this->assertSame('2027-04-01', Invoice::latest('id')->first()->due_at->toDateString());
        $this->assertSame(['invoice'], $this->sent());
        $this->day('2027-03-29');
        $this->assertSame(['soon'], $this->sent());
        $this->day('2027-04-01');
        $this->assertSame([], $this->sent());
    }

    public function test_two_payment_notices_give_one_receipt(): void
    {
        $this->site();
        $this->day('2027-03-01');
        $this->sent();
        $a = Invoice::sole();
        $b = Invoice::sole();
        $this->assertTrue($a->paidOnline('PayPal', 'X1'));
        $this->assertTrue($b->paidOnline('PayPal', 'X1'));
        $this->assertSame(['paid'], $this->sent());
        $this->assertSame(1, Notice::where('type', 'admin_paid')->count());
    }

    public function test_nobody_is_suspended_without_a_warning_that_arrived(): void
    {
        $sub = $this->site();
        $this->day('2027-03-01');
        config(['mail.default' => 'log']); // no mail server
        $this->day('2027-03-13');
        $this->day('2027-03-20');
        $this->assertSame('Active', $sub->refresh()->status);
        config(['mail.default' => 'test']);
        $this->day('2027-03-21');
        $this->assertStringContainsString('2027-03-23', implode(Notice::where('type', 'final')->first()->body['lines']));
        Notice::where('type', 'final')->update(['status' => 'failed']);
        $this->day('2027-03-25');
        $this->assertSame('Active', $sub->refresh()->status, 'the failed warning goes out again, with a new date');
        $this->day('2027-03-27');
        $this->assertSame('Suspended', $sub->refresh()->status);
    }

    public function test_what_the_server_refuses_is_not_shown_as_done(): void
    {
        $sub = $this->site();
        touch($this->dir.'/broken');
        $admin = User::where('is_admin', true)->first();
        $this->actingAs($admin)->from('/admin')->post(route('admin.subscriptions.suspend', $sub))->assertSessionHas('error');
        $this->assertSame('Active', $sub->refresh()->status);
        $edit = ['domain' => $sub->domain, 'user_id' => $sub->user_id, 'plan_id' => $sub->plan_id, 'status' => 'Suspended', 'next_due_date' => '05/04/2027'];
        Setting::set('date_format', 'd/m/Y');
        $this->put(route('admin.subscriptions.update', $sub), $edit)->assertSessionHas('error');
        $this->assertSame('Active', $sub->refresh()->status);
        unlink($this->dir.'/broken');
        $this->put(route('admin.subscriptions.update', $sub), $edit)->assertSessionHas('success');
        $this->assertSame(['Suspended', 'admin', '2027-04-05'], [$sub->refresh()->status, $sub->suspended_by, $sub->next_due_date->toDateString()]);
        // suspended by hand: paying does not bring it back
        $this->day('2027-04-05');
        Invoice::issue($this->client, Invoice::serviceLines($this->client), today())->setStatus('paid');
        $this->assertSame('Suspended', $sub->refresh()->status);
    }

    public function test_only_plans_suspend_and_never_the_administrator(): void
    {
        $sub = $this->site();
        Setting::set('invoice_auto', '0');
        Invoice::issue($this->client, [['description' => 'Logo', 'amount' => 50.0]], today());
        $admin = User::where('is_admin', true)->first();
        $own = $this->site(['user_id' => $admin->id, 'domain' => 'own.example.com', 'cp_user' => 'own']);
        $this->day('2027-04-30');
        $this->assertSame(['Active', 'Active'], [$sub->refresh()->status, $own->refresh()->status]);
        $this->assertSame(1, Invoice::generateDue(), 'only the client is charged');
    }

    public function test_invoices_from_before_the_update_stay_quiet(): void
    {
        $sub = $this->site();
        $this->day('2027-03-01');
        $this->sent();
        Setting::set('notices_since', (string) Invoice::max('id'));
        $this->day('2027-04-10');
        $this->assertNotContains('overdue', $this->sent());
        $this->assertSame('Active', $sub->refresh()->status);
    }

    public function test_ordering_again_does_not_charge_the_months_in_between(): void
    {
        $sub = $this->site();
        $this->day('2027-03-01');
        Invoice::sole()->setStatus('paid');
        $sub->delete();
        $this->travelTo('2027-08-10 09:00:00');
        $this->site();
        $this->day('2027-08-10');
        $this->day('2027-08-11');
        $this->assertSame(2, Invoice::count());
        $this->assertSame('2027-08-10', Invoice::latest('id')->first()->period_start->toDateString());
    }

    public function test_the_order_form_keeps_to_the_plan(): void
    {
        $order = fn (array $extra) => $this->actingAs($this->client)->from('/dashboard')->post(route('client.checkout.process'), $extra + ['plan_id' => $this->plan->id,
            'site_type' => 'php', 'site_user' => 'newone', 'site_password' => 'Secret-123', 'domain_type' => 'own', 'domain' => 'new.example.com', 'vhost_template' => 'Generic', 'php_version' => '8.4']);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $order(['site_type' => 'nodejs'])->assertSessionHasErrors('site_type');
        $order(['php_version' => '7.4'])->assertSessionHasErrors('php_version');
        $order(['vhost_template' => 'Nope'])->assertSessionHasErrors('vhost_template');
        foreach (['http://169.254.169.254/', 'http://127.0.0.1:8443', 'http://127.0.0.1:22', 'http://10.0.0.5', 'http://127.0.0.1:3000/;}'] as $url) {
            $order(['site_type' => 'reverse-proxy', 'reverse_proxy_url' => $url])->assertSessionHasErrors('reverse_proxy_url');
        }
        $this->site(['cp_user' => 'newone']);
        $order([])->assertSessionHasErrors('site_user');
        $this->plan->update(['is_active' => false]);
        $order(['site_user' => 'other'])->assertSessionHasErrors('plan_id');
        $this->assertSame(1, Subscription::count());
    }

    public function test_a_password_is_only_saved_when_the_server_changed_it(): void
    {
        $sub = $this->site(['cp_password' => 'old', 'db_name' => 'd', 'db_user' => 'du', 'db_password' => 'old']);
        touch($this->dir.'/broken');
        $this->actingAs($this->client)->post(route('client.subscription.changePassword', $sub), ['new_password' => "New'pass 1"])->assertSessionHas('error');
        $this->assertSame('old', $sub->refresh()->cp_password);
        unlink($this->dir.'/broken');
        $this->post(route('client.subscription.changePassword', $sub), ['new_password' => "New'pass 1"])->assertSessionHas('success');
        $this->post(route('client.subscription.changeDbPassword', $sub), ['new_db_password' => 'Other-456'])->assertSessionHas('success');
        $this->assertSame(["New'pass 1", 'Other-456'], [$sub->refresh()->cp_password, $sub->db_password]);
        $this->assertStringContainsString('change-db-password du Other-456 shop.example.com shop', $this->log());
    }

    public function test_a_client_stays_while_the_server_refuses_to_delete_a_site(): void
    {
        $this->site();
        $admin = User::where('is_admin', true)->first();
        touch($this->dir.'/broken');
        $this->actingAs($admin)->delete(route('admin.clients.destroy', $this->client))->assertSessionHas('error');
        $this->post(route('admin.clients.bulkDestroy'), ['ids' => [$this->client->id]])->assertSessionHas('error');
        $this->delete(route('admin.subscriptions.destroy', Subscription::value('id')))->assertSessionHas('error');
        $this->assertSame([1, true], [Subscription::count(), $this->client->fresh() !== null]);
        unlink($this->dir.'/broken');
        $this->delete(route('admin.clients.destroy', $this->client))->assertSessionHas('success');
        $this->assertSame([0, null], [Subscription::count(), $this->client->fresh()]);
        $this->assertStringContainsString('delete shop.example.com', $this->log());
    }

    public function test_only_a_paid_invoice_says_thank_you(): void
    {
        $this->site();
        $this->day('2027-03-01');
        $invoice = Invoice::sole();
        foreach (['paypal_enabled' => '1', 'paypal_client_id' => 'x', 'paypal_client_secret' => 'y', 'paypal_secret' => 'y'] as $k => $v) {
            Setting::set($k, $v);
        }
        $answers = [];
        \Illuminate\Support\Facades\Http::fake(function ($request) use (&$answers) {
            if (str_contains($request->url(), 'oauth2')) {
                return \Illuminate\Support\Facades\Http::response(['access_token' => 't']);
            }
            [$code, $status] = $answers[$request->method()];

            return \Illuminate\Support\Facades\Http::response(['purchase_units' => [['payments' => ['captures' => $status ? [['id' => 'C1', 'status' => $status,
                'custom_id' => (string) Invoice::value('id'), 'amount' => ['currency_code' => 'EUR', 'value' => '10.00']]] : []]]]], $code);
        });
        $back = fn () => $this->actingAs($this->client)->get(route('client.invoices.paid', $invoice).'?token=ORDER12345')->assertRedirect(route('client.invoices'));
        $answers = ['POST' => [422, null], 'GET' => [200, null]]; // refused
        $back()->assertSessionHas('error')->assertSessionMissing('success');
        $answers = ['POST' => [201, 'DECLINED'], 'GET' => [200, 'DECLINED']];
        $back()->assertSessionHas('error');
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $answers = ['POST' => [201, 'PENDING'], 'GET' => [200, 'PENDING']];
        $this->assertStringContainsString('still being confirmed', $back()->getSession()->get('success'));
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $answers = ['POST' => [422, null], 'GET' => [200, 'COMPLETED']]; // captured by the webhook, not yet saved here
        $this->assertStringContainsString('Thank you', $back()->getSession()->get('success'));
        $this->assertSame('paid', $invoice->refresh()->status);
    }

    public function test_reserved_names_cannot_be_ordered(): void
    {
        config(['clientspace.base_domains' => ['host.example.com'], 'app.url' => 'https://panel.example.net']);
        $this->site(['domain' => 'ana.host.example.com', 'cp_user' => 'ana']);
        $me = $this->client->id;
        foreach (['admin.host.example.com', 'x.mail.host.example.com', 'host.example.com', 'panel.example.net'] as $name) {
            $this->assertTrue(Subscription::reserved($name, $me), $name);
        }
        $this->assertTrue(Subscription::reserved('blog.ana.host.example.com', $me + 100));
        foreach (['blog.ana.host.example.com', 'shop.host.example.com', 'admin.mycompany.com'] as $name) {
            $this->assertFalse(Subscription::reserved($name, $me), $name);
        }
        $this->actingAs($this->client)->post(route('client.checkout.process'), ['plan_id' => $this->plan->id, 'site_type' => 'php', 'site_user' => 'newone', 'site_password' => 'Secret-123',
            'domain_type' => 'own', 'domain' => 'Cp.host.example.com', 'vhost_template' => 'Generic', 'php_version' => '8.4'])->assertSessionHasErrors('domain');
        $this->assertSame(1, Subscription::count());
    }

    public function test_an_account_with_sites_cannot_delete_itself(): void
    {
        $this->site();
        $this->actingAs($this->client)->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotNull($this->client->fresh());
    }

    public function test_a_gift_must_be_signed_fresh_and_for_this_domain(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['clientspace.license_public_key' => base64_encode(sodium_crypto_sign_publickey($pair)), 'app.url' => 'https://panel.example.com']);
        $token = function (array $data) use ($pair) {
            $body = json_encode($data + ['key' => 'CSP-X', 'domain' => 'panel.example.com', 'issued' => time(), 'plan' => 'gift', 'until' => time() + 86400 * 365, 'module' => '']);

            return base64_encode($body).'.'.base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($pair)));
        };
        $this->travelBack();
        \Illuminate\Support\Facades\Http::fake(fn () => \Illuminate\Support\Facades\Http::response(['token' => $token([])]));
        foreach ([$token(['domain' => 'other.example.com']), $token(['issued' => time() - 3600]), 'x.y', base64_encode('{}').'.'.base64_encode(str_repeat('a', 64))] as $bad) {
            $this->postJson('/webhooks/clientspace', ['token' => $bad])->assertStatus(422);
        }
        $this->assertFalse(License::pro());
        $this->postJson('/webhooks/clientspace', ['token' => $token([])])->assertOk()->assertJson(['result' => 'active']);
        $this->assertTrue(License::pro());
        $this->assertSame('CSP-X', License::key());
        $this->postJson('/webhooks/clientspace', ['token' => $token(['key' => 'CSP-Y'])])->assertStatus(422)->assertJson(['result' => 'other-licence']);
        config(['clientspace.gifts' => false]);
        $this->postJson('/webhooks/clientspace', ['token' => $token([])])->assertNotFound();
    }

    public function test_the_new_pages_open_in_every_language(): void
    {
        $this->site();
        $this->day('2027-03-10');
        $admin = User::where('is_admin', true)->first();
        foreach (array_keys(config('clientspace.locales')) as $lang) {
            foreach (['/admin', '/admin/settings/automation', '/admin/settings/general', '/admin/settings/smtp', '/admin/invoices'] as $page) {
                $this->actingAs($admin)->get($page.'?lang='.$lang)->assertOk();
            }
            foreach (['/dashboard', '/checkout/'.$this->plan->id, '/subscription/'.Subscription::value('id'), '/invoices'] as $page) {
                $this->actingAs($this->client)->get($page.'?lang='.$lang)->assertOk();
            }
        }
        $this->assertSame('zh_CN', $this->client->fresh()->locale);
    }
}
