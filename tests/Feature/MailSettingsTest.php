<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_smtp_settings_are_used_for_outgoing_mail(): void
    {
        Setting::set('smtp_host', 'smtp-relay.brevo.com');
        Setting::set('smtp_user', 'login@example.com');
        Setting::applyMail();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp-relay.brevo.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
    }
}
