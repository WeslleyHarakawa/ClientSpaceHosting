<?php

namespace App\Support;

use App\Models\Subscription;
use Illuminate\Support\Facades\Http;

/** How far the creation of a hosting is, read from the log the worker writes. */
class Provisioning
{
    /** @return array{state: string, percent: int, next: int, text: string, label: string, url: ?string} */
    public static function progress(Subscription $sub): array
    {
        $log = (string) @file_get_contents(storage_path("logs/provision_{$sub->id}.log"));
        // only the last attempt counts
        $at = strrpos($log, 'Provisioning subscription #');
        $log = $at === false ? '' : substr($log, $at);
        $url = 'https://'.$sub->domain;
        $answer = fn (string $state, int $percent, int $next, string $text, ?string $link = null) => [
            'state' => $state, 'percent' => $percent, 'next' => $next, 'text' => $text, 'label' => __($sub->status), 'url' => $link,
        ];

        if ($sub->status === 'Failed') {
            preg_match('/FAILED: (.*)$/m', $log, $m);

            return $answer('failed', 100, 100, __('It did not work: :error', ['error' => mb_substr(trim($m[1] ?? ''), 0, 250)]));
        }
        if ($sub->status !== 'Provisioning') {
            // "done" is only said when the address really answers
            $code = self::answers($url);
            if ($code === 0 || $code >= 500) {
                return $answer('warn', 100, 100, __('The site was created on the server :name, but its address does not answer yet (:code). Check the DNS of the domain.', ['name' => $sub->server?->name, 'code' => $code ?: '—']), $url);
            }

            return preg_match('/could not be validated|error occurred while requesting/i', $log)
                ? $answer('warn', 100, 100, __('The site was created, but the SSL certificate was not issued. Check that the domain points to the server.'), $url)
                : $answer('done', 100, 100, __('Done! The site is online.'), $url);
        }
        foreach ([
            '> ssl' => [85, 100, __('Issuing the SSL certificate…')],
            '> wp-install' => [65, 85, __('Installing WordPress…')],
            '> add-db' => [55, 65, __('Creating the database…')],
            'has been added' => [45, 55, __('Site created.')],
            '> create-' => [20, 45, __('Creating the site in CloudPanel…')],
        ] as $mark => [$percent, $next, $text]) {
            if (str_contains($log, $mark)) {
                return $answer('running', $percent, $next, $text);
            }
        }

        return $answer('running', 5, 20, __('Connecting to the server…'));
    }

    /** HTTP status of the address, 0 when nothing answers. */
    private static function answers(string $url): int
    {
        try {
            return Http::withoutRedirecting()->timeout(10)->get($url)->status();
        } catch (\Exception $e) {
            return 0;
        }
    }
}
