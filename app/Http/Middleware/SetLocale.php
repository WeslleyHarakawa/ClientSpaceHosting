<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Language of the panel: ?lang= (kept in a cookie), then the default set in the panel, the country of the visitor, the browser, APP_LOCALE. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $supported = array_keys(config('clientspace.locales'));
        $asked = $request->query('lang');
        $asked = ['br' => 'pt_BR', 'zh' => 'zh_CN'][is_string($asked) ? $asked : ''] ?? $asked; // the short names of the menu

        if (is_string($asked) && in_array($asked, $supported, true)) {
            Cookie::queue('lang', $asked, 60 * 24 * 365);
            $locale = $asked;
        } elseif (in_array($request->cookie('lang'), $supported, true)) {
            $locale = $request->cookie('lang');
        } elseif (in_array($default = \App\Models\Setting::get('default_language'), $supported, true)) {
            $locale = $default;
        } else {
            $locale = $this->fromCountry($request, $supported) ?? $this->fromBrowser($request, $supported) ?? config('app.locale');
        }

        app()->setLocale($locale);

        // e-mails go out in the language the person uses here
        if ($request->isMethod('GET') && ($user = $request->user()) && $user->locale !== $locale) {
            try {
                $user->newQuery()->whereKey($user->id)->toBase()->update(['locale' => $locale]);
            } catch (\Throwable) {
                // in the middle of an update, before the migration
            }
        }

        return $next($request);
    }

    /** Cloudflare tells the country of the visitor. Where several languages are spoken, the browser decides. */
    private function fromCountry(Request $request, array $supported): ?string
    {
        $country = strtoupper((string) $request->header('CF-IPCountry'));
        $spoken = ['CH' => ['de', 'fr', 'it'], 'BE' => ['nl', 'fr', 'de'], 'LU' => ['fr', 'de'], 'CA' => ['en', 'fr']][$country] ?? null;
        $language = $spoken
            ? ($this->fromBrowser($request, $spoken) ?? $spoken[0])
            : \App\Support\CountryList::language($country);

        return in_array($language, $supported, true) ? $language : null;
    }

    private function fromBrowser(Request $request, array $supported): ?string
    {
        foreach ($request->getLanguages() as $wanted) {
            if (in_array($wanted, $supported, true)) {
                return $wanted;
            }
            $short = substr($wanted, 0, 2);
            foreach ($short === 'zh' ? ['zh_CN'] : [$short] as $candidate) {
                if (in_array($candidate, $supported, true)) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
