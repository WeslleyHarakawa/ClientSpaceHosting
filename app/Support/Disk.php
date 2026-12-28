<?php

namespace App\Support;

use App\Models\Notice;
use App\Models\Server;
use App\Models\Subscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Disk space: CloudPanel lets any site fill the whole server, so the panel measures every site (files and databases),
 * and warns the owner before a server is full. Limits per plan come with Pro. It never deletes anything.
 */
class Disk
{
    public const GB = 1073741824;

    /** Class of the Pro module that applies the disk space of the plans; without it every plan is unlimited. */
    public static ?string $plans = null;

    /** Percentages that bring a warning. */
    public const WARN = 80;

    public const FULL = 100;

    public const SERVER_FULL = 95;

    public static function human(int|float|null $bytes): string
    {
        if ($bytes === null) {
            return '—';
        }

        return match (true) {
            $bytes >= self::GB => round($bytes / self::GB, 1).' GB',
            $bytes >= 1048576 => round($bytes / 1048576).' MB',
            $bytes > 0 => max(1, round($bytes / 1024)).' KB',
            default => '0 MB',
        };
    }

    /** Bytes the sites of this client on this plan take. */
    public static function used(int $userId, int $planId): int
    {
        return (int) Subscription::where('user_id', $userId)->where('plan_id', $planId)
            ->sum(DB::raw('coalesce(disk_files, 0) + coalesce(disk_db, 0)'));
    }

    /** How full, in %, rounded down: 100 only when it really is full. Null without a limit. */
    public static function percent(int $used, ?int $total): ?int
    {
        return $total ? (int) floor($used * 100 / $total) : null;
    }

    /** Every client over this percentage of a plan with a limit. */
    public static function over(int $percent): array
    {
        return self::$plans ? self::$plans::over($percent) : [];
    }

    /** Measures every server and sends the warnings. @return array{sites: int, errors: string[]} */
    public static function measure(): array
    {
        $done = ['sites' => 0, 'errors' => []];
        if (config('clientspace.demo')) {
            return $done;
        }

        return Cache::lock('disk-measure', 3600)->get(function () use ($done) {
            foreach (Server::where('is_active', true)->get() as $server) {
                try {
                    if (Host::available($server)) {
                        $done['sites'] += self::server($server);
                    }
                } catch (\Throwable $e) {
                    // one server that does not answer keeps its last numbers and does not stop the others
                    $done['errors'][] = "{$server->name}: ".$e->getMessage();
                }
            }
            self::warn();

            return $done;
        }) ?: $done;
    }

    private static function server(Server $server): int
    {
        Host::ensure($server);
        exec(Host::command($server, 'disk-usage').' 2>&1', $lines, $exit);
        if ($exit !== 0) {
            throw new RuntimeException(mb_substr(implode(' ', $lines), 0, 200));
        }
        $files = $databases = $kinds = $names = $logins = [];
        $complete = $readable = false;
        foreach ($lines as $line) {
            $p = explode('|', $line);
            match (count($p) >= 2 ? $p[0] : '') {
                'disk' => $server->forceFill(['disk_total' => (int) $p[1], 'disk_used' => (int) ($p[2] ?? 0), 'disk_at' => now()])->save(),
                'files' => $files[$p[1]] = (int) ($p[2] ?? 0),
                'db' => $databases[strtolower($p[1])] = (int) ($p[2] ?? 0),
                'kind' => $kinds[strtolower($p[1])] = array_pad(array_slice($p, 2), 5, ''),
                'login' => $logins[strtolower($p[1])] ??= mb_substr($p[2] ?? '', 0, 64),
                'dbname' => $names[strtolower($p[1])][] = [$p[2] ?? '', $p[3] ?? ''],
                'databases' => $readable = $p[1] === 'ok',
                'end' => $complete = true,
                default => null,
            };
        }
        if (! $complete) {
            throw new RuntimeException('the measurement did not finish');
        }

        $count = 0;
        foreach (Subscription::where('server_id', $server->id)->where('on_server', true)->orderBy('id')->get() as $sub) {
            $domain = strtolower($sub->domain);
            $new = isset($kinds[$domain]) ? $sub->runs(...array_slice($kinds[$domain], 0, 4)) : [];
            if (($logins[$domain] ?? '') !== '' && $logins[$domain] !== $sub->panel_user) { // one written by hand stays until CloudPanel links another
                $new += ['panel_user' => $logins[$domain], 'panel_password' => null];
            }
            if (($kinds[$domain][4] ?? '') !== '') {
                $new['root_directory'] = mb_substr($kinds[$domain][4], 0, 255);
            }
            if (! $sub->db_name && isset($names[$domain])) {
                $new += self::database($server, $sub, $names[$domain]);
            }
            if (array_key_exists($sub->cp_user, $files)) {
                $new['disk_files'] = $files[$sub->cp_user];
                $files[$sub->cp_user] = 0; // two sites under one user: the folder counts once
            }
            // databases that could not be read keep their last number: not knowing is not zero
            if ($readable) {
                $new['disk_db'] = $databases[strtolower($sub->domain)] ?? 0;
            }
            $measured = isset($new['disk_files']);
            if ($measured) {
                $new['disk_at'] = now();
                $count++;
            } else {
                unset($new['disk_db']);
            }
            $sub->timestamps = false;
            $sub->forceFill($new)->save();
        }

        return $count;
    }

    /**
     * The database of an imported site: name and user from CloudPanel, and the password when the files of the site have it.
     *
     * @param  array<int, array{0: string, 1: string}>  $known  name and user of each database of the site
     */
    private static function database(Server $server, Subscription $sub, array $known): array
    {
        $files = Host::details($server, "/home/{$sub->cp_user}/htdocs/{$sub->domain}");
        foreach ($known as [$name, $user]) {
            $password = (string) ($files['db_pass'] ?? '');
            // the client writes these files: they only count for a database that CloudPanel says is of this site
            if ($name !== '' && [$name, $user] === [$files['db_name'] ?? '', $files['db_user'] ?? ''] && $password !== '' && mb_strlen($password) <= 200) {
                return ['db_name' => $name, 'db_user' => $user, 'db_password' => $password];
            }
        }

        return ['db_name' => $known[0][0] ?: null, 'db_user' => $known[0][1] ?: null];
    }

    /** One message when a limit is reached, not one per measurement; it can be sent again after there was room. */
    public static function warn(): void
    {
        if (self::$plans) {
            self::$plans::warn();
        }
        foreach (Server::where('is_active', true)->whereNotNull('disk_total')->get() as $server) {
            $percent = $server->diskPercent() ?? 0;
            $group = "server-disk:{$server->id}";
            if ($percent < self::WARN - 5) {
                Notice::where('key', 'like', $group.':%')->update(['key' => null]);
            } elseif ($percent >= self::WARN) {
                $full = $percent >= self::SERVER_FULL;
                if ($full || ! Notice::where('key', 'like', $group.':%')->exists()) {
                    Notify::admin('admin_disk', ['server' => $server->name, 'percent' => $percent, 'free' => self::human(max(0, $server->disk_total - $server->disk_used))],
                        route('admin.servers.index'), $group.($full ? ':full' : ':soon'));
                }
            }
        }
    }
}
