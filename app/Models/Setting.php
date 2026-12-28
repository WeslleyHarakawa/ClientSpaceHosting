<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model {
    protected $fillable = ['key', 'value'];
    public $timestamps = false;
    /** Encrypted in the database. */
    public const SECRETS = ['cloudflare_token', 'smtp_pass', 'paypal_secret', 'stripe_secret', 'stripe_webhook_secret'];

    public static function dateFormat(): string
    {
        return (string) static::get('date_format', 'Y-m-d');
    }

    /** Data of the company that runs this installation, for documents and invoices. */
    public const COMPANY_FIELDS = ['company_name', 'company_tax_id', 'company_address', 'company_zip', 'company_city', 'company_country', 'company_email', 'company_phone', 'company_website'];

    /** @return array<string, string> name, tax_id, address, zip, city, country, email, phone, website, logo (path under public/) */
    public static function company(): array
    {
        $company = [];
        foreach ([...self::COMPANY_FIELDS, 'company_logo'] as $key) {
            $company[substr($key, 8)] = (string) static::get($key, '');
        }

        $company['country'] = \App\Support\CountryList::code($company['country']);

        return $company;
    }

    public static function currencySymbol(?string $code = null): string
    {
        $code = $code ?: (string) static::get('currency', 'EUR');
        $known = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'BRL' => 'R$'];
        if (isset($known[$code])) {
            return $known[$code];
        }
        if (! class_exists(\NumberFormatter::class)) {
            return $code.' ';
        }
        $symbol = (new \NumberFormatter('en@currency='.$code, \NumberFormatter::CURRENCY))->getSymbol(\NumberFormatter::CURRENCY_SYMBOL);

        // "CHF 10.00", not "CHF10.00"
        return preg_match('/^[A-Z]{3}$/', $symbol) ? $symbol.' ' : $symbol;
    }

    /** An amount in the currency of the installation. */
    public static function money($value, int $decimals = 2): string
    {
        return static::currencySymbol().number_format((float) $value, $decimals);
    }

    public static function get($key, $default = null) {
        $setting = static::where('key', $key)->first();
        return $setting ? (in_array($key, self::SECRETS, true) ? \App\Support\Secret::open($setting->value) : $setting->value) : $default;
    }
    public static function set($key, $value) {
        if (in_array($key, self::SECRETS, true)) {
            $value = \App\Support\Secret::seal((string) $value);
        }

        return static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** E-mail settings saved in the admin panel override .env for every message */
    public static function applyMail(): void
    {
        if (! static::get('smtp_host')) {
            return;
        }

        config([
            'mail.default'               => 'smtp',
            'mail.mailers.smtp.host'     => static::get('smtp_host'),
            'mail.mailers.smtp.port'     => (int) static::get('smtp_port', 587),
            'mail.mailers.smtp.username' => static::get('smtp_user', ''),
            'mail.mailers.smtp.password' => static::get('smtp_pass', ''),
            'mail.from.address'          => static::get('smtp_from_address') ?: config('mail.from.address'),
            // "ClientSpace" was what the form suggested: clients should read the name of the business
            'mail.from.name'             => in_array($name = (string) static::get('smtp_from_name'), ['', 'ClientSpace'], true) ? \App\Support\Letter::name() : $name,
        ]);
    }
}
