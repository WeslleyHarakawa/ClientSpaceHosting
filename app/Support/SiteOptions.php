<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * What can be chosen when creating a site, read from the CloudPanel that ClientSpace is connected to
 * (templates and versions change with each CloudPanel release). config/clientspace.php is the fallback.
 */
class SiteOptions
{
    public static function get(string $key): array
    {
        $live = Cache::remember('cloudpanel.options', 600, fn () => self::read());

        return ($live[$key] ?? []) ?: config("clientspace.{$key}");
    }

    private static function read(): array
    {
        $lines = [];
        exec('sudo -n ' . escapeshellarg(config('clientspace.provision_script')) . ' options 2>/dev/null', $lines);

        return self::parse($lines);
    }

    /** Lines like "template=Laravel 13", "php=8.4", "node=22", "python=3.12". */
    public static function parse(array $lines): array
    {
        $keys = ['template' => 'vhost_templates', 'php' => 'php_versions', 'node' => 'nodejs_versions', 'python' => 'python_versions'];
        $options = [];
        foreach ($lines as $line) {
            [$kind, $value] = array_pad(explode('=', trim($line), 2), 2, '');
            if (isset($keys[$kind]) && $value !== '') {
                $options[$keys[$kind]][] = $value;
            }
        }

        foreach ($options as $key => $values) {
            $values = array_values(array_unique($values));
            natcasesort($values);
            // versions newest first; templates in CloudPanel's order, Generic on top
            $values = $key === 'vhost_templates'
                ? array_values(array_merge(array_intersect($values, ['Generic']), array_diff($values, ['Generic'])))
                : array_reverse(array_values($values));
            $options[$key] = $values;
        }

        return $options;
    }
}
