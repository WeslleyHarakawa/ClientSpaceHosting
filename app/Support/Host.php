<?php

namespace App\Support;

use App\Models\Server;
use RuntimeException;

/** Talks to the CloudPanel of this server through the sudo helper. */
class Host
{
    public static function isLocal(?Server $server): bool
    {
        $host = $server?->hostname_or_ip;

        return ! $host || in_array($host, ['127.0.0.1', 'localhost', '::1', config('clientspace.server_ip')], true);
    }

    public static function sudo(string $action, array $args = []): string
    {
        $cmd = 'sudo '.escapeshellarg(config('clientspace.provision_script')).' '.escapeshellarg($action);
        foreach ($args as $arg) {
            $cmd .= ' '.escapeshellarg((string) $arg);
        }

        return $cmd;
    }

    /** Other servers come with ClientSpace Pro: its module puts here the class that reaches them. */
    public static ?string $remote = null;

    /** Can this panel reach the server right now? */
    public static function available(?Server $server): bool
    {
        return self::isLocal($server) || self::$remote !== null;
    }

    public static function unavailable(): string
    {
        return __('Other servers are part of ClientSpace Pro. This one needs an active licence.');
    }

    /** The shell command that runs something on another server; without the module it only explains why it cannot. */
    private static function ssh(Server $server, string $remote): string
    {
        return self::$remote ? self::$remote::ssh($server, $remote)
            : 'sh -c '.escapeshellarg('echo '.escapeshellarg(self::unavailable()).' >&2; exit 1');
    }

    /** A helper action on the server it belongs to: through sudo here, over SSH elsewhere. */
    public static function command(?Server $server, string $action, array $args = []): string
    {
        if (self::isLocal($server)) {
            return self::sudo($action, $args);
        }
        $remote = escapeshellarg(config('clientspace.provision_script')).' '.escapeshellarg($action);
        foreach ($args as $arg) {
            $remote .= ' '.escapeshellarg((string) $arg);
        }

        return self::ssh($server, $remote);
    }

    /** Ready to receive commands, or an exception with a readable reason. */
    public static function ensure(?Server $server): void
    {
        if (self::isLocal($server)) {
            return;
        }
        if (! self::$remote) {
            throw new RuntimeException(self::unavailable());
        }
        self::$remote::ensure($server);
    }

    /** @return string[] "/home/<user>/htdocs/<domain>" for every site on the server */
    public static function sitePaths(Server $server): array
    {
        $paths = [];
        $cmd = self::isLocal($server)
            ? self::sudo('list-sites')
            : self::ssh($server, 'find /home/*/htdocs -maxdepth 1 -mindepth 1 -type d 2>/dev/null');
        exec($cmd, $paths);

        return $paths;
    }

    /**
     * Every site CloudPanel knows about, read from its database (folder listing as a fallback).
     *
     * @return array<int, array{domain: string, cp_user: string, type: string, proxy_url: string, application?: string, version?: string}>
     */
    public static function sites(Server $server): array
    {
        $sql = "SELECT s.domain_name, s.user, CASE WHEN s.application = 'WordPress' THEN 'wordpress' ELSE s.type END, COALESCE(s.application, ''), "
            ."COALESCE(p.php_version, n.nodejs_version, y.python_version, ''), COALESCE(s.reverse_proxy_url, '') FROM site s "
            .'LEFT JOIN php_settings p ON p.site_id = s.id LEFT JOIN nodejs_settings n ON n.site_id = s.id LEFT JOIN python_settings y ON y.site_id = s.id ORDER BY s.domain_name;';
        $remote = self::command($server, 'cp-sql');

        $lines = [];
        exec('echo '.escapeshellarg(base64_encode($sql)).' | '.$remote, $lines, $exit);

        $sites = [];
        if ($exit === 0) {
            foreach ($lines as $line) {
                [$domain, $user, $type, $app, $version, $url] = array_pad(explode('|', $line, 6), 6, '');
                if ($user !== '') {
                    $sites[] = ['domain' => $domain, 'cp_user' => $user, 'type' => $type, 'proxy_url' => $url, 'application' => $app, 'version' => $version];
                }
            }

            return $sites;
        }

        foreach (self::sitePaths($server) as $path) {
            if (preg_match('#^/home/([^/]+)/htdocs/([^/]+)$#', $path, $m) && str_contains($m[2], '.')) {
                $sites[] = ['domain' => $m[2], 'cp_user' => $m[1], 'type' => 'php', 'proxy_url' => ''];
            }
        }

        return $sites;
    }

    /**
     * What CloudPanel already has of a new site: 'domain', 'user' or null. Throws when CloudPanel cannot be asked, because
     * "I do not know" must never be read as "it is free".
     */
    public static function taken(?Server $server, string $domain, string $user): ?string
    {
        $sites = config('clientspace.sites_override');
        if ($sites === null) {
            self::ensure($server);
            exec('echo '.escapeshellarg(base64_encode('SELECT domain_name, user FROM site;')).' | '.self::command($server, 'cp-sql').' 2>&1', $lines, $exit);
            if ($exit !== 0) {
                throw new RuntimeException(__('CloudPanel could not be read: :error', ['error' => mb_substr(implode(' ', $lines), 0, 200)]));
            }
            $sites = array_map(fn ($line) => array_combine(['domain', 'cp_user'], array_pad(explode('|', $line, 2), 2, '')), $lines);
        }
        foreach ($sites as $site) {
            if (strcasecmp($site['domain'], $domain) === 0) {
                return 'domain';
            }
        }

        return in_array($user, array_column($sites, 'cp_user'), true) ? 'user' : null;
    }

    /** @return string[] */
    public static function discoverTech(Server $server, string $path): array
    {
        $output = [];
        $cmd = self::command($server, 'discover-tech', [$path]);
        exec($cmd, $output);

        return $output;
    }

    /** What the files of a site say about it: WordPress or not, and the database it uses. */
    public static function details(Server $server, string $path): array
    {
        $details = ['is_wp' => false];
        $output = self::discoverTech($server, $path);

        foreach ($output as $line) {
            if (str_contains($line, 'TYPE:WORDPRESS')) $details['is_wp'] = true;
            if (str_contains($line, 'DB_NAME=')) $details['db_name'] = explode('=', $line, 2)[1];
            if (str_contains($line, 'DB_USER=')) $details['db_user'] = explode('=', $line, 2)[1];
            if (str_contains($line, 'DB_PASSWORD=')) $details['db_pass'] = explode('=', $line, 2)[1];
            if (str_contains($line, 'DB_DATABASE=')) $details['db_name'] = explode('=', $line, 2)[1];
            if (str_contains($line, 'DB_USERNAME=')) $details['db_user'] = explode('=', $line, 2)[1];
        }
        return $details;
    }
}
