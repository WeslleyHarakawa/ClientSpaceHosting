<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

class Updates
{
    private const LATEST = 'https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/VERSION';

    public static function current(): string
    {
        return trim((string) @file_get_contents(base_path('VERSION')));
    }

    /** The version published on GitHub, or null if it cannot be read. */
    public static function latest(): ?string
    {
        try {
            $version = trim(Http::timeout(10)->get(self::LATEST)->throw()->body());
        } catch (\Throwable) {
            return null;
        }

        return preg_match('/^\d+\.\d+\.\d+$/', $version) ? $version : null;
    }

    /** Only something newer: a copy that is ahead of what is published never goes back. */
    public static function newer(?string $latest): bool
    {
        return $latest !== null && version_compare($latest, self::current(), '>');
    }

    public static function logFile(): string
    {
        return storage_path('logs/update.log');
    }

    /** Runs update.sh as root in the background, through the provisioning helper. */
    public static function start(): void
    {
        $command = 'sudo -n ' . escapeshellarg(config('clientspace.provision_script'))
            . ' self-update > ' . escapeshellarg(self::logFile()) . ' 2>&1';
        exec('setsid nohup sh -c ' . escapeshellarg($command) . ' > /dev/null 2>&1 &');
    }
}
