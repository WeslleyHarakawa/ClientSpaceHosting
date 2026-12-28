<?php

namespace App\Support;

use App\Models\Invoice;

/** The ways a client can pay an invoice online. PayPal comes with the product; a module may add more. */
class Gateways
{
    /** @var array<string, array{label: string, can: callable, route: string}> */
    private static array $list = [];

    public static function add(string $id, string $label, callable $can, string $route): void
    {
        self::$list[$id] = ['label' => $label, 'can' => $can, 'route' => $route];
    }

    /** @return string[] ways to pay that work right now */
    public static function names(): array
    {
        $sample = new Invoice(['status' => 'unpaid', 'total' => 1, 'currency' => \App\Models\Setting::get('currency', 'EUR')]);

        return collect(self::$list)->filter(fn ($g) => ($g['can'])($sample))->map(fn ($g) => __($g['label']))->values()->all();
    }

    /** @return array<int, array{label: string, url: string}> the buttons of this invoice */
    public static function for(Invoice $invoice): array
    {
        return collect(self::$list)->filter(fn ($g) => ($g['can'])($invoice))
            ->map(fn ($g) => ['label' => __($g['label']), 'url' => route($g['route'], $invoice)])
            ->values()->all();
    }
}
