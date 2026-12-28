<?php

namespace App\Support;

/**
 * The name and logo the panel shows. A module may replace them (white label, ClientSpace Pro);
 * without it they are those of the product.
 */
class Brand
{
    /** @var array{name?: string, logo?: string, logo_dark?: string, favicon?: string} paths under public/ */
    public static array $custom = [];

    /** A Pro licence is active: the footer asks for nothing and names only the product. */
    public static bool $pro = false;

    public static function white(): bool
    {
        return ! empty(self::$custom['name']);
    }

    public static function name(): string
    {
        return self::$custom['name'] ?? 'ClientSpace Hosting';
    }

    public static function logo(bool $dark = false): string
    {
        if (! self::white()) {
            return '/theme/logo-'.($dark ? 'dark' : 'light').'.png?v=2';
        }
        $file = ($dark ? (self::$custom['logo_dark'] ?? '') : '') ?: (self::$custom['logo'] ?? '');

        return $file !== '' ? '/'.$file : '';
    }

    public static function favicon(): string
    {
        return ! empty(self::$custom['favicon']) ? '/'.self::$custom['favicon'] : '';
    }

    /** The title of a page: the product's own wording, or just the brand. */
    public static function title(string $default): string
    {
        return self::white() ? self::name() : $default;
    }
}
