<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

class SetCloudflare extends Command
{
    protected $signature = 'clientspace:cloudflare';

    protected $description = 'Save the Cloudflare API token, read from the standard input';

    public function handle(): int
    {
        $token = trim((string) stream_get_contents(STDIN));
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $token)) {
            $this->error('No valid token was received.');

            return self::FAILURE;
        }
        Setting::set('cloudflare_token', $token);
        $this->info('Cloudflare token saved.');

        return self::SUCCESS;
    }
}
