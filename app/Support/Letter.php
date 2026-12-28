<?php

namespace App\Support;

use App\Models\Setting;

/**
 * How every e-mail of this panel looks: the company that runs it signs it. The logo is the one set in
 * Settings > General, or the white label one; without a logo, its name. Community adds "Powered by ClientSpace"
 * at the bottom; ClientSpace Pro adds nothing.
 */
class Letter
{
    private const COLORS = ['info' => '#2563eb', 'good' => '#16a34a', 'bad' => '#dc2626'];

    /** The business as its clients know it. */
    public static function name(): string
    {
        return (Brand::white() ? Brand::name() : '') ?: (string) Setting::get('company_name', '')
            ?: (string) parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    public static function powered(): bool
    {
        return ! Brand::$pro && ! Brand::white();
    }

    public static function color(?string $tone): string
    {
        return self::COLORS[$tone] ?? self::COLORS['info'];
    }

    /** Company data for the footer. @return string[] */
    public static function company(): array
    {
        $c = Setting::company();

        return array_values(array_filter([
            implode(', ', array_filter([$c['address'], trim($c['zip'].' '.$c['city']), CountryList::name($c['country'])])),
            implode(' · ', array_filter([$c['email'], $c['phone'], preg_replace('#^https?://|/$#', '', $c['website'])])),
        ]));
    }

    /**
     * The logo, small enough for an e-mail and in a format every mail program shows.
     *
     * @return array{data: string, mime: string, width: int, height: int}|null
     */
    public static function logo(): ?array
    {
        $file = Brand::white() ? ltrim(strtok(Brand::logo(), '?') ?: '', '/') : '';
        $file = public_path($file ?: (string) Setting::get('company_logo', ''));
        $size = is_file($file) ? @getimagesize($file) : false;
        if (! $size || ! $size[0] || ! $size[1]) {
            return null;
        }
        [$w, $h] = $size;
        $scale = min(200 / $w, 56 / $h, 1);
        $logo = ['data' => (string) file_get_contents($file), 'mime' => $size['mime'], 'width' => max(1, (int) round($w * $scale)), 'height' => max(1, (int) round($h * $scale))];
        if (! function_exists('imagecreatefromstring') || $w * $h > 25_000_000 || ! ($from = @imagecreatefromstring($logo['data']))) {
            return $logo;
        }
        // twice the size it is shown at, for sharp screens
        $k = min(2 * $scale, 1);
        $to = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
        imagealphablending($to, false);
        imagesavealpha($to, true);
        imagefill($to, 0, 0, imagecolorallocatealpha($to, 255, 255, 255, 127));
        imagecopyresampled($to, $from, 0, 0, 0, 0, imagesx($to), imagesy($to), $w, $h);
        ob_start();
        imagepng($to, null, 9);

        return ['data' => (string) ob_get_clean(), 'mime' => 'image/png'] + $logo;
    }

    /** A message of the panel as HTML: whatever it carries is only text, except <strong>, which shows a user or password as typed. */
    public static function flash(mixed $message): string
    {
        return str_replace(['&lt;strong&gt;', '&lt;/strong&gt;'], ['<strong style="text-transform:none">', '</strong>'], e((string) $message, false));
    }

    /**
     * A link of this panel for an e-mail, always at its own address. The address of the request comes from whoever
     * made it: a password link built with it could send its secret to another site.
     */
    public static function link(?string $url): ?string
    {
        $home = rtrim((string) config('app.url'), '/');
        if (! $url || ! str_starts_with($home, 'http') || parse_url($home, PHP_URL_HOST) === 'localhost') {
            return $url;
        }

        return $home.preg_replace('#^https?://[^/?\#]*#i', '', $url);
    }

    /** Everything the template needs, for messages that are not in the list of Notify. */
    public static function body(string $lang, string $hello, array $lines, ?string $url = null, ?string $button = null, string $tone = 'info'): array
    {
        return ['lang' => str_replace('_', '-', $lang), 'brand' => self::name(), 'hello' => $hello, 'lines' => $lines, 'url' => $url, 'button' => $button,
            'tone' => $tone, 'facts' => [], 'footer' => __('You receive this message because you have an account at :brand.', ['brand' => self::name()], $lang)];
    }
}
