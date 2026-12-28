<?php

namespace App\Support;

use App\Models\Server;
use App\Models\Subscription;
use Illuminate\Support\Facades\Log;

/** Actions on a hosting that already exists. What the panel says is what the server answered. */
class Hosting
{
    /** @return array{exit: int, output: string} */
    public static function run(?Server $server, string $action, array $args, bool $confirm = false): array
    {
        try {
            Host::ensure($server);
        } catch (\RuntimeException $e) {
            return ['exit' => 1, 'output' => $e->getMessage()];
        }
        $out = [];
        $exit = 0;
        exec(($confirm ? '/bin/echo yes | ' : '').Host::command($server, $action, $args).' 2>&1', $out, $exit);

        return ['exit' => $exit, 'output' => implode("\n", $out)];
    }

    /** Returns null when it worked, otherwise the reason. */
    public static function suspend(Subscription $sub, string $by = 'admin'): ?string
    {
        return self::change($sub, 'suspend', ['status' => 'Suspended', 'suspended_by' => $by]);
    }

    public static function unsuspend(Subscription $sub): ?string
    {
        return self::adopt($sub) ?? self::change($sub, 'unsuspend', ['status' => 'Active', 'suspended_by' => null]);
    }

    /** Removes the site from its server. A site that is no longer there counts as removed. Null, or the reason. */
    public static function delete(Subscription $sub): ?string
    {
        if (! $sub->on_server) {
            return null; // it was never created: a site with that name on the server belongs to somebody else
        }
        $r = self::run($sub->server, 'delete', array_filter([$sub->domain, $sub->cp_user]), true);
        Log::info("delete {$sub->domain}: exit={$r['exit']}", ['out' => $r['output']]);
        $gone = str_contains($r['output'], 'has been deleted')
            || (str_contains($r['output'], 'not found') && ! str_contains($r['output'], 'command not found'));

        return $r['exit'] === 0 || $gone ? null : (mb_substr(trim($r['output']), 0, 300) ?: "exit {$r['exit']}");
    }

    /** An order that failed, put right by hand in CloudPanel: it counts again only when that site is really there. */
    public static function adopt(Subscription $sub): ?string
    {
        if (! $sub->on_server) {
            $there = collect(config('clientspace.sites_override') ?? ($sub->server ? Host::sites($sub->server) : []))
                ->contains(fn ($s) => strcasecmp($s['domain'], $sub->domain) === 0 && $s['cp_user'] === $sub->cp_user);
            if (! $there) {
                return self::missing();
            }
            $sub->forceFill(['on_server' => true])->save();
        }

        return null;
    }

    private static function missing(): string
    {
        return __('This site was never created on the server.');
    }

    private static function change(Subscription $sub, string $action, array $state): ?string
    {
        if (! $sub->on_server) {
            return self::missing();
        }
        $r = self::run($sub->server, $action, [$sub->domain, $sub->cp_user]);
        Log::info("{$action} {$sub->domain}: exit={$r['exit']}", ['out' => $r['output']]);
        if ($r['exit'] !== 0) {
            return mb_substr(trim($r['output']), 0, 300) ?: "exit {$r['exit']}";
        }
        $sub->update($state);

        return null;
    }
}
