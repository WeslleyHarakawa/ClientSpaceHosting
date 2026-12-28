<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\Setting;
use App\Models\User;
use App\Support\Brand;
use App\Support\Notify;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** What the e-mails of a panel look like, and whose name is on them. */
class LetterTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://panel.example.com', 'queue.default' => 'sync', 'mail.default' => 'test', 'mail.mailers.test' => ['transport' => 'array']]);
        url()->forceRootUrl('https://panel.example.com');
        Setting::set('company_name', 'Acme Web');
        Setting::set('company_address', 'Example Street 1');
        $image = imagecreatetruecolor(900, 300);
        ob_start();
        imagepng($image);
        file_put_contents(public_path('letter-test.png'), ob_get_clean());
        Setting::set('company_logo', 'letter-test.png');
        $this->client = User::factory()->create(['name' => 'Ana <b>', 'locale' => 'pt']);
    }

    protected function tearDown(): void
    {
        @unlink(public_path('letter-test.png'));
        Brand::$custom = [];
        Brand::$pro = false;
        parent::tearDown();
    }

    private function everything(): array
    {
        $data = ['number' => '2027-0001', 'total' => '€19.90', 'date' => '2027-03-01', 'limit' => '2027-03-15', 'domains' => 'shop.example.com', 'domain' => 'shop.example.com', 'email' => 'ana@example.com'];
        foreach (['welcome', 'ready', 'removed', 'invoice', 'soon', 'overdue', 'final', 'paid', 'suspended', 'active'] as $type) {
            $this->assertNotNull(Notify::client($this->client, $type, $data, 'https://panel.example.com/invoices/1'), $type);
        }
        Password::sendResetLink(['email' => $this->client->email]);
        $this->assertSame(10, Notice::where('status', 'sent')->count());
        $all = Mail::mailer('test')->getSymfonyTransport()->messages()->map(fn ($m) => $m->getOriginalMessage())->all();
        $this->assertCount(11, $all);

        return $all;
    }

    public function test_community_signs_with_the_company_and_a_small_credit(): void
    {
        foreach ($this->everything() as $mail) {
            $html = $mail->getHtmlBody();
            $this->assertStringContainsString('cid:', $html);
            $this->assertCount(1, $mail->getAttachments());
            $size = getimagesizefromstring($mail->getAttachments()[0]->getBody());
            $this->assertSame([336, 112], [$size[0], $size[1]], 'the logo is made small');
            $this->assertStringContainsString('Acme Web', $html);
            $this->assertStringContainsString('Example Street 1', $html);
            $this->assertStringContainsString('Ana &lt;b&gt;', $html);
            $this->assertSame(1, preg_match_all('/Powered by/', $html));
            $this->assertStringContainsString('Powered by ClientSpace', $mail->getTextBody());
            $this->assertStringNotContainsString('&lt;', $mail->getTextBody());
        }
    }

    public function test_pro_never_names_the_product(): void
    {
        Brand::$pro = true;
        Brand::$custom = ['name' => 'Nice Hosting', 'logo' => 'letter-test.png'];
        Setting::set('smtp_from_name', 'ClientSpace');
        Setting::set('smtp_host', 'localhost');
        Setting::applyMail();
        $this->assertSame('Nice Hosting', config('mail.from.name'));
        config(['mail.default' => 'test']);
        Setting::set('smtp_host', '');
        foreach ($this->everything() as $mail) {
            $all = $mail->getSubject().$mail->getHtmlBody().$mail->getTextBody().$mail->getFrom()[0]->getName();
            $this->assertStringNotContainsStringIgnoringCase('clientspace', $all);
            $this->assertStringContainsString('Nice Hosting', $all);
        }
    }

    public function test_without_a_logo_the_name_is_written(): void
    {
        Setting::set('company_logo', '');
        Notify::client($this->client, 'ready', ['domain' => 'shop.example.com'], 'https://panel.example.com');
        $mail = Mail::mailer('test')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertStringNotContainsString('<img', $mail->getHtmlBody());
        $this->assertStringContainsString('Acme Web', $mail->getHtmlBody());
    }

    public function test_the_preview_opens(): void
    {
        $admin = User::factory()->create()->forceFill(['is_admin' => true]);
        $admin->save();
        $this->actingAs($admin)->get('/admin/settings/automation/preview')->assertOk()->assertSee('data:image/png;base64', false);
        $this->actingAs($this->client)->get('/admin/settings/automation/preview')->assertForbidden();
    }
}
