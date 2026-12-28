<?php

namespace App\Support;

use App\Models\Server;
use Throwable;

/** "Is everything all right with this server?", one line per thing that has to work. */
class ServerCheck
{
    /** @return array<int, array{0: string, 1: string, 2: string}> state (ok, warn, fail), label, detail */
    public static function run(Server $server): array
    {
        $checks = [];
        $local = Host::isLocal($server);
        try {
            Host::ensure($server);
            $checks[] = ['ok', __('Connection'), $local ? __('This is the server of the panel itself.') : __('Connected as root with the panel’s SSH key.')];
        } catch (Throwable $e) {
            $checks[] = ['fail', __('Connection'), $e->getMessage()];

            return array_merge($checks, self::dns($server));
        }

        $options = [];
        exec(($local ? 'sudo -n '.escapeshellarg(config('clientspace.provision_script')).' options' : Host::command($server, 'options')).' 2>/dev/null', $options);
        $php = array_map(fn ($l) => substr($l, 4), array_values(preg_grep('/^php=/', $options)));
        $checks[] = $php
            ? ['ok', 'CloudPanel', __('Ready to create sites. PHP :versions.', ['versions' => implode(', ', $php)])]
            : ['fail', 'CloudPanel', __('CloudPanel did not answer on this server.')];

        return array_merge($checks, self::dns($server));
    }

    private static function dns(Server $server): array
    {
        $domain = (string) $server->base_domain;
        if ($domain === '') {
            return [['warn', __('Subdomains'), __('No base domain: only hostings with their own domain can be created.')]];
        }
        $ip = self::ip($server);
        $checks = [];
        if ($server->dnsToken() !== '') {
            try {
                $current = Cloudflare::wildcard($server->dnsToken(), $domain);
                $checks[] = match (true) {
                    $current === $ip => ['ok', 'Cloudflare', __('*.:domain points to this server.', ['domain' => $domain])],
                    $current === null => ['warn', 'Cloudflare', __('*.:domain does not exist yet.', ['domain' => $domain])],
                    default => ['fail', 'Cloudflare', __('*.:domain already points to :ip. Change it in Cloudflare if that is wrong.', ['domain' => $domain, 'ip' => $current])],
                };
            } catch (Throwable $e) {
                // the general token of Settings may belong to other domains: that is not a fault of this server
                if ($server->cloudflare_token) {
                    $checks[] = ['fail', 'Cloudflare', $e->getMessage()];
                }
            }
        }
        $checks[] = gethostbyname('clientspace-check.'.$domain) !== 'clientspace-check.'.$domain
            ? ['ok', __('Subdomains'), __('New subdomains of :domain open.', ['domain' => $domain])]
            : ['fail', __('Subdomains'), __('Subdomains of :domain do not resolve: create an A record named * pointing to :ip.', ['domain' => $domain, 'ip' => $ip])];

        return $checks;
    }

    public static function ip(Server $server): string
    {
        return (string) (Host::isLocal($server) ? config('clientspace.server_ip') : gethostbyname($server->hostname_or_ip));
    }
}
