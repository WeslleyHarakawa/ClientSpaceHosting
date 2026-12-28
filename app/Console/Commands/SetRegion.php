<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\CountryList;
use Illuminate\Console\Command;

/** Default country of the installation, and what follows from it. */
class SetRegion extends Command
{
    protected $signature = 'clientspace:region {country : two letters, e.g. PT} {language? : panel language; from the country when omitted}';

    protected $description = 'Set the default country, currency, date format and language';

    public function handle(): int
    {
        $country = strtoupper($this->argument('country'));
        if (! isset(CountryList::all()[$country])) {
            $this->error("Unknown country code: {$country}");

            return self::FAILURE;
        }
        $defaults = CountryList::defaults($country);
        $language = $this->argument('language') ?: $defaults['language'];
        if (! isset(config('clientspace.locales')[$language])) {
            $this->error("Unknown language: {$language}. Use one of: ".implode(', ', array_keys(config('clientspace.locales'))));

            return self::FAILURE;
        }

        Setting::set('country', $country);
        Setting::set('currency', $defaults['currency']);
        Setting::set('date_format', $defaults['date_format']);
        Setting::set('default_language', $language);
        $this->info("{$country}: {$defaults['currency']}, {$defaults['date_format']}, {$language}");

        return self::SUCCESS;
    }
}
