<?php
namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ProvisionSubscription extends Command
{
    protected $signature = 'subscription:provision {id : Subscription ID to provision} {--proxy-url= : Target of a reverse proxy site} {--app-port= : Port of a Node.js or Python application}';
    protected $description = 'Run CloudPanel provisioning for a subscription in the background and update its status.';

    private ?\App\Models\Server $server = null;

    public function handle(): int
    {
        $id = (int) $this->argument('id');
        $sub = Subscription::find($id);
        if (!$sub) {
            $this->error("Subscription {$id} not found");
            return 1;
        }

        $this->line('[' . date('Y-m-d H:i:s') . "] Provisioning subscription #{$id} ({$sub->domain})");

        try {
            $domain     = $sub->domain;
            $phpVersion = $sub->php_version ?: '8.4';
            $template   = $sub->vhost_template ?: 'Generic';
            $siteUser   = $sub->cp_user;
            $sitePass   = $sub->cp_password;

            if (!$siteUser || !$sitePass) {
                throw new \RuntimeException("Subscription missing cp_user/cp_password");
            }

            // everything below runs on the server chosen for this hosting
            $this->server = $sub->server;
            \App\Support\Host::ensure($this->server);

            // a site that was there before this order is somebody else's, and is never touched
            if (! $sub->on_server) {
                $taken = \App\Support\Host::taken($this->server, $domain, $siteUser);
                if ($taken !== null) {
                    throw new \RuntimeException($taken === 'domain'
                        ? __('CloudPanel already has a site with this domain. Nothing was changed on it.')
                        : __('CloudPanel already has a site with this user. Nothing was changed on it.'));
                }
                $sub->forceFill(['on_server' => true])->save();
            }

            // 1. Create the site, of the same type CloudPanel offers
            $d = escapeshellarg($domain);
            $who = [escapeshellarg($siteUser), escapeshellarg($sitePass)];
            // "Node.js 22" and "Python 3.12" keep the version after the last space
            $version = escapeshellarg(Str::afterLast((string) $sub->vhost_template, ' '));

            $exit = match ($sub->site_type) {
                'redirect' => $this->runStep('create-redirect', $d, escapeshellarg($phpVersion), ...[...$who, escapeshellarg((string) $sub->redirect_url)]),
                'static' => $this->runStep('create-static', $d, ...$who),
                'nodejs' => $this->runStep('create-nodejs', $d, $version, ...[...$who, escapeshellarg($this->option('app-port') ?: '3000')]),
                'python' => $this->runStep('create-python', $d, $version, ...[...$who, escapeshellarg($this->option('app-port') ?: '8000')]),
                'reverse-proxy' => $this->runStep('create-reverse-proxy', $d, escapeshellarg((string) $this->option('proxy-url')), ...$who),
                default => $this->runStep('create-php', $d, escapeshellarg($phpVersion), escapeshellarg($template), ...$who),
            };
            if ($exit !== 0) {
                throw new \RuntimeException('CloudPanel could not create the site. See the output above.');
            }

            // 2. Database provisioning (WordPress/WooCommerce, or any template if db_name requested)
            $isWp = in_array($template, ['WordPress', 'WooCommerce'], true);
            $hasDb = $isWp || !empty($sub->db_name);
            if ($hasDb) {
                $dbName = $sub->db_name ?: Str::lower(Str::limit(preg_replace('/[^a-z0-9]/i', '', $domain), 16, ''));
                $dbUser = $sub->db_user ?: $dbName . 'usr';
                $dbPass = $sub->db_password ?: (Str::random(16) . '!A1');

                $dbExit = $this->runStep('add-db',
                    escapeshellarg($domain), escapeshellarg($dbName),
                    escapeshellarg($dbUser), escapeshellarg($dbPass)
                );

                if ($dbExit !== 0) {
                    throw new \RuntimeException('The site was created, but its database could not be created. See the output above.');
                }

                if ($isWp && $sub->wp_user) {
                    $wpUser  = $sub->wp_user;
                    $wpPass  = $sub->wp_password ?: $sitePass;
                    $wpEmail = optional($sub->user)->email ?: ('admin@' . $domain);

                    $wpExit = $this->runStep('wp-install',
                        escapeshellarg($domain), escapeshellarg($siteUser),
                        escapeshellarg($dbName), escapeshellarg($dbUser), escapeshellarg($dbPass),
                        escapeshellarg($wpUser), escapeshellarg($wpPass), escapeshellarg($wpEmail)
                    );
                    if ($wpExit !== 0) {
                        throw new \RuntimeException('The site was created, but WordPress could not be installed. See the output above.');
                    }
                }

                $sub->forceFill([
                    'db_name'     => $dbName,
                    'db_user'     => $dbUser,
                    'db_password' => $dbPass,
                ])->save();
            }

            // 3. SSL (Let's Encrypt — can fail silently if DNS not pointing yet)
            $this->runStep('ssl', escapeshellarg($domain));

            // 4. Link site to CloudPanel user (sqlite tweak)
            $client = $sub->user;
            if ($client && $client->cp_username) {
                try {
                    $cloudPanel = new \App\Http\Controllers\Admin\ClientController;
                    // the client may be new to this server
                    if ($client->cp_password) {
                        $cloudPanel->createCloudPanelUser($sub->server, $client->cp_username, (string) Str::before($client->name, ' '), (string) Str::after($client->name, ' '), $client->email, password_hash($client->cp_password, PASSWORD_BCRYPT, ['cost' => 13]));
                    }
                    $cloudPanel->linkSiteToUser($sub->server, $client->cp_username, $domain);
                } catch (\Throwable $e) {
                    $this->warn("linkSiteToUser failed: " . $e->getMessage());
                }
            }

            $sub->update(['status' => 'Active']);
            $this->info('[' . date('Y-m-d H:i:s') . "] Subscription #{$id} ACTIVE");
            \App\Support\Notify::client($sub->user, 'ready', ['domain' => $sub->domain], route('client.subscription.show', $sub), "site:{$sub->id}:ready");
            // the first month is charged when the hosting is delivered, never for one that failed
            if (\App\Models\Setting::get('invoice_auto', '0') === '1') {
                try {
                    \App\Models\Invoice::generateDue(7, (int) $sub->user_id);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            return 0;
        } catch (\Throwable $e) {
            $sub->update(['status' => 'Failed']);
            $this->error('[' . date('Y-m-d H:i:s') . "] Subscription #{$id} FAILED: " . $e->getMessage());
            \App\Support\Notify::admin('admin_failed', ['domain' => $sub->domain, 'error' => $e->getMessage()], route('admin.subscriptions.show', $sub));

            return 1;
        }
    }

    private function runStep(string $action, string ...$args): int
    {
        // the callers quote their arguments for the shell already; here they are taken as they are
        $plain = array_map(fn (string $a) => str_replace("'\\''", "'", substr($a, 1, -1)), $args);
        $cmd = \App\Support\Host::command($this->server, $action, $plain) . ' 2>&1';
        $this->line('> ' . $action);
        $output = [];
        $exit = 0;
        exec($cmd, $output, $exit);
        foreach ($output as $line) {
            $this->line('  ' . $line);
        }
        if ($exit !== 0) {
            $this->warn("  (step `{$action}` exited {$exit})");
        }

        return $exit;
    }
}
