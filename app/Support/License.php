<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * ClientSpace Pro. The Community edition works on its own; a licence key from clientspace.info
 * unlocks more and downloads the Pro module into storage/app/pro.
 * The server signs every answer, and the module is signed when it is released.
 */
class License
{
    /** Days a paid licence keeps working when the period ended or the licence server is unreachable. */
    public const GRACE_DAYS = 7;

    public static function key(): string
    {
        return (string) Setting::get('license_key', '');
    }

    public static function domain(): string
    {
        return strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public static function moduleDir(): string
    {
        return storage_path('app/pro');
    }

    public static function moduleVersion(): string
    {
        return trim((string) @file_get_contents(self::moduleDir().'/VERSION'));
    }

    /** The last signed answer of the licence server, or null when there is none or it was tampered with. */
    public static function data(): ?array
    {
        return self::read((string) Setting::get('license_token', ''));
    }

    private static function read(string $token): ?array
    {
        [$body, $signature] = array_pad(explode('.', $token, 2), 2, '');
        $body = base64_decode($body, true);
        $signature = base64_decode($signature, true);
        if (! $body || ! $signature || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || ! sodium_crypto_sign_verify_detached($signature, $body, base64_decode(config('clientspace.license_public_key')))) {
            return null;
        }

        return json_decode($body, true) ?: null;
    }

    public static function pro(): bool
    {
        try {
            $data = self::data();
        } catch (\Throwable) {
            return false; // no database yet
        }
        if (! $data || ($data['domain'] ?? '') !== self::domain() || ($data['plan'] ?? '') === 'none') {
            return false;
        }

        return time() < (int) $data['until'] + self::GRACE_DAYS * 86400
            && time() < (int) $data['issued'] + self::GRACE_DAYS * 86400;
    }

    /** One line about the edition: free, free licence, next payment, cancelled or late. */
    public static function summary(): string
    {
        if (! self::pro()) {
            return __('Free edition: one server and PayPal.');
        }
        $data = self::data();
        $date = date(Setting::dateFormat(), (int) $data['until']);

        return match (true) {
            $data['plan'] === 'gift' => __('Licence without expiry.'),
            ! empty($data['billing']['cancelled']) => __('Cancelled: Pro until :date.', ['date' => $date]),
            time() >= (int) $data['until'] => __('Payment late: Pro stops on :date.', ['date' => date(Setting::dateFormat(), (int) $data['until'] + self::GRACE_DAYS * 86400)]),
            default => __('Paid until :date.', ['date' => $date]),
        };
    }

    /** A page of the Pro module opens only with the module installed and a valid licence: the module stays when the licence ends. */
    public static function opens(string $route): bool
    {
        return \Illuminate\Support\Facades\Route::has($route) && self::pro();
    }

    private static function post(string $path, array $data): array
    {
        $data += ['domain' => self::domain(), 'version' => Updates::current()];
        $request = fn (array $options) => Http::asForm()->acceptJson()->timeout(20)->withOptions($options)
            ->post(config('clientspace.license_url').$path, $data);
        try {
            // a key is tied to the server's address: always use the same one, IPv4 when there is one
            $response = $request(['force_ip_resolve' => 'v4']);
        } catch (ConnectionException) {
            $response = $request([]);
        }
        if (! $response->successful()) {
            throw new RuntimeException((string) ($response->json('error') ?: __('The licence server did not answer. Try again in a few minutes.')));
        }

        return (array) $response->json();
    }

    /** Saves a signed answer; refuses anything that is not signed for this domain. */
    private static function store(string $token): array
    {
        $data = self::read($token);
        if (! $data || ($data['domain'] ?? '') !== self::domain()) {
            throw new RuntimeException(__('The answer of the licence server could not be verified.'));
        }
        Setting::set('license_token', $token);
        Setting::set('license_error', '');

        return $data;
    }

    public static function activate(string $key): void
    {
        $key = strtoupper(trim($key));
        $answer = self::post('/check', ['key' => $key]);
        self::store((string) ($answer['token'] ?? ''));
        Setting::set('license_key', $key);
        Setting::set('license_checked', (string) time());
        self::installModule();
    }

    /** Asks the server again, at most once a day unless forced. Never throws. */
    public static function refresh(bool $force = false): void
    {
        try {
            if (self::key() === '' || (! $force && (int) Setting::get('license_checked', '0') > time() - 86400)) {
                return;
            }
            Setting::set('license_checked', (string) time());
            self::store((string) (self::post('/check', ['key' => self::key()])['token'] ?? ''));
            if (self::pro()) {
                self::installModule();
            }
        } catch (\Throwable $e) {
            Log::warning('Licence check failed: '.$e->getMessage());
            // shown in Settings > Licence: Pro stops some days after the last good answer
            if ($e instanceof RuntimeException) {
                Setting::set('license_error', $e->getMessage());
            }
        }
    }

    /**
     * clientspace.info gives this panel a licence, or takes back one it gave. The message only counts when it is
     * signed for this domain and fresh, and it never replaces a licence that somebody paid for here.
     *
     * @return string 'active', 'removed' or the reason why nothing changed
     */
    public static function receive(string $token): string
    {
        $data = self::read($token);
        if (! $data || ($data['domain'] ?? '') !== self::domain() || abs(time() - (int) ($data['issued'] ?? 0)) > 900) {
            return 'invalid';
        }
        $key = (string) ($data['key'] ?? '');
        if (self::key() !== '' && self::key() !== $key && self::pro()) {
            return 'other-licence';
        }
        if (($data['plan'] ?? '') === 'none') {
            if (self::key() !== $key) {
                return 'other-licence';
            }
            self::refresh(true);

            return self::pro() ? 'active' : 'removed';
        }
        $new = self::key() !== $key;
        self::activate($key);
        if ($new) {
            Notify::admin('admin_pro', [], route('admin.settings.license'));
        }

        return 'active';
    }

    public static function remove(): void
    {
        foreach (['license_key', 'license_token', 'license_checked', 'license_error'] as $setting) {
            Setting::set($setting, '');
        }
    }

    /** Downloads the Pro module when the licence server has another version of it. */
    public static function installModule(): void
    {
        $wanted = (string) (self::data()['module'] ?? '');
        if ($wanted === '' || $wanted === self::moduleVersion() || ! self::pro()) {
            return;
        }
        $answer = self::post('/download', ['key' => self::key()]);
        $zip = base64_decode((string) ($answer['zip'] ?? ''), true);
        $signature = base64_decode((string) ($answer['signature'] ?? ''), true);
        $version = (string) ($answer['version'] ?? '');
        if (! $zip || ! $signature || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || ! sodium_crypto_sign_verify_detached($signature, $version."\n".hash('sha256', $zip), base64_decode(config('clientspace.module_public_key')))) {
            throw new RuntimeException(__('The Pro module could not be verified, so it was not installed.'));
        }

        $new = self::moduleDir().'.new';
        $old = self::moduleDir().'.old';
        $file = self::moduleDir().'.zip';
        self::delete($new);
        self::delete($old);
        @mkdir(dirname($file), 0755, true);
        file_put_contents($file, $zip);
        $archive = new \ZipArchive();
        $ok = $archive->open($file) === true && $archive->extractTo($new) && $archive->close();
        @unlink($file);
        if (! $ok) {
            throw new RuntimeException(__('The Pro module could not be unpacked.'));
        }
        if (is_dir(self::moduleDir())) {
            rename(self::moduleDir(), $old);
        }
        rename($new, self::moduleDir());
        self::delete($old);
        // the new routes and views must not be hidden by what was cached before
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        Artisan::call('queue:restart');
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
    }

    private static function delete(string $dir): void
    {
        if (is_dir($dir)) {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }
}
