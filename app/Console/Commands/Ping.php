<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/** Tells the project that this installation exists. CLIENTSPACE_NO_PING=1 in .env turns it off. */
class Ping extends Command
{
    protected $signature = 'clientspace:ping {event=update : install or update} {--show : print what would be sent, send nothing}';

    protected $description = 'Send the installation notice to the ClientSpace Hosting project';

    public function handle(): int
    {
        if (! config('clientspace.ping')) {
            $this->line('Installation notice is off.');

            return self::SUCCESS;
        }
        $os = @parse_ini_file('/etc/os-release') ?: [];
        $data = [
            'event' => $this->argument('event') === 'install' ? 'install' : 'update',
            'domain' => (string) parse_url((string) config('app.url'), PHP_URL_HOST),
            'version' => trim((string) @file_get_contents(base_path('VERSION'))),
            'email' => (string) User::where('is_admin', true)->orderBy('id')->value('email'),
            'company' => (string) Setting::get('company_name', ''),
            'country' => (string) (Setting::get('company_country') ?: Setting::get('country', '')),
            'os' => (string) ($os['PRETTY_NAME'] ?? PHP_OS),
            'php' => PHP_VERSION,
            'cloudpanel' => trim((string) @shell_exec("dpkg-query -W -f='\${Version}' cloudpanel 2>/dev/null")),
            'clients' => User::where('is_admin', false)->count(),
            'sites' => Subscription::count(),
        ];
        $this->line('Sent to clientspace.info: domain, version, administrator e-mail, company name and country, system versions and the number of clients and sites. CLIENTSPACE_NO_PING=1 in .env turns this off.');
        if ($this->option('show')) {
            $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }
        // IPv4 first, so the address that arrives is the one people know the server by
        foreach ([['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]], []] as $options) {
            try {
                Http::asForm()->timeout(8)->withOptions($options)->post(config('clientspace.ping_url'), $data)->throw();
                break;
            } catch (\Throwable $e) {
                // never stops an installation or an update
            }
        }

        return self::SUCCESS;
    }
}
