<?php

namespace App\Support;

class CountryList
{
    /** Code => name in the interface language, in that language's alphabetical order. */
    public static function all(): array
    {
        static $cache = [];
        $locale = app()->getLocale();

        return $cache[$locale] ??= self::localized($locale);
    }

    public static function name(?string $code): string
    {
        return $code ? (self::all()[strtoupper($code)] ?? $code) : '';
    }

    /**
     * What a country suggests for the rest of the settings.
     *
     * @return array{currency: string, date_format: string, language: string}
     */
    public static function defaults(string $code): array
    {
        $code = strtoupper($code);
        $currency = '';
        if (class_exists(\NumberFormatter::class)) {
            $currency = (string) (new \NumberFormatter('en_'.$code, \NumberFormatter::CURRENCY))->getTextAttribute(\NumberFormatter::CURRENCY_CODE);
        }
        $is = fn (string $list) => in_array($code, explode(' ', $list), true);

        return [
            'currency' => preg_match('/^[A-Z]{3}$/', $currency) && $currency !== 'XXX' ? $currency : 'USD',
            'date_format' => match (true) {
                $is('US PH FM MH PW') => 'm/d/Y',
                $is('CN JP KR KP TW HU LT MN SE CA ZA IR NP BT') => 'Y-m-d',
                $is('DE AT CH RU UA BY PL CZ SK NO FI EE LV RO RS HR SI BA BG MK ME AL TR GE AM AZ KZ KG IS LI') => 'd.m.Y',
                $is('NL DK') => 'd-m-Y',
                default => 'd/m/Y',
            },
            'language' => self::language($code) ?? 'en',
        ];
    }

    /** The panel language of a country; null when none of ours is spoken there. */
    public static function language(string $code): ?string
    {
        $is = fn (string $list) => in_array(strtoupper($code), explode(' ', $list), true);

        return match (true) {
            $is('US GB IE AU NZ CA') => 'en',
            $is('BR') => 'pt_BR',
            $is('PT AO MZ CV GW ST TL') => 'pt',
            $is('ES MX AR CO CL PE VE EC BO PY UY CR PA DO GT HN SV NI CU PR GQ') => 'es',
            $is('FR MC SN CI ML BF NE TG BJ GA CG CD CM MG HT LU BE TD GN GP MQ RE GF NC PF') => 'fr',
            $is('DE AT CH LI') => 'de',
            $is('IT SM VA') => 'it',
            $is('NL SR AW CW') => 'nl',
            $is('RU BY KZ KG') => 'ru',
            $is('CN TW HK MO') => 'zh_CN',
            default => null,
        };
    }

    /** Code of a value that may have been typed as a name ("Portugal") before the lists existed. */
    public static function code(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '' || isset(self::english()[strtoupper($value)])) {
            return strtoupper($value);
        }
        foreach ([self::english(), self::all()] as $names) {
            foreach ($names as $code => $name) {
                if (mb_strtolower($name) === mb_strtolower($value)) {
                    return $code;
                }
            }
        }

        return $value;
    }

    private static function localized(string $locale): array
    {
        $names = self::english();
        if (! class_exists(\Locale::class)) {
            return $names;
        }
        foreach ($names as $code => $english) {
            $name = \Locale::getDisplayRegion('-'.$code, $locale);
            $names[$code] = $name && $name !== $code ? $name : $english;
        }
        (new \Collator($locale))->asort($names);

        return $names;
    }

    private const DIAL = 'AF93 AL355 DZ213 AD376 AO244 AG1268 AR54 AM374 AU61 AT43 AZ994 BS1242 BH973 BD880 BB1246 BY375 BE32 BZ501 BJ229 BT975 BO591 BA387 BW267 BR55 BN673 BG359 BF226 BI257 CV238 KH855 CM237 CA1 CF236 TD235 CL56 CN86 CO57 KM269 CG242 CD243 CR506 CI225 HR385 CU53 CY357 CZ420 DK45 DJ253 DM1767 DO1809 EC593 EG20 SV503 GQ240 ER291 EE372 SZ268 ET251 FJ679 FI358 FR33 GA241 GM220 GE995 DE49 GH233 GR30 GD1473 GT502 GN224 GW245 GY592 HT509 HN504 HK852 HU36 IS354 IN91 ID62 IR98 IQ964 IE353 IL972 IT39 JM1876 JP81 JO962 KZ7 KE254 KI686 KW965 KG996 LA856 LV371 LB961 LS266 LR231 LY218 LI423 LT370 LU352 MO853 MG261 MW265 MY60 MV960 ML223 MT356 MH692 MR222 MU230 MX52 FM691 MD373 MC377 MN976 ME382 MA212 MZ258 MM95 NA264 NR674 NP977 NL31 NZ64 NI505 NE227 NG234 KP850 MK389 NO47 OM968 PK92 PW680 PS970 PA507 PG675 PY595 PE51 PH63 PL48 PT351 PR1787 QA974 RO40 RU7 RW250 KN1869 LC1758 VC1784 WS685 SM378 ST239 SA966 SN221 RS381 SC248 SL232 SG65 SK421 SI386 SB677 SO252 ZA27 KR82 SS211 ES34 LK94 SD249 SR597 SE46 CH41 SY963 TW886 TJ992 TZ255 TH66 TL670 TG228 TO676 TT1868 TN216 TR90 TM993 TV688 UG256 UA380 AE971 GB44 US1 UY598 UZ998 VU678 VA379 VE58 VN84 YE967 ZM260 ZW263';

    /** International dialing code of a country, without the "+". */
    public static function dial(string $code): string
    {
        return preg_match('/\b'.preg_quote(strtoupper($code), '/').'(\d+)/', self::DIAL, $m) ? $m[1] : '';
    }

    private static function english(): array
    {
        return [
            'AF' => 'Afghanistan', 'AL' => 'Albania', 'DZ' => 'Algeria', 'AD' => 'Andorra', 'AO' => 'Angola',
            'AG' => 'Antigua and Barbuda', 'AR' => 'Argentina', 'AM' => 'Armenia', 'AU' => 'Australia', 'AT' => 'Austria',
            'AZ' => 'Azerbaijan', 'BS' => 'Bahamas', 'BH' => 'Bahrain', 'BD' => 'Bangladesh', 'BB' => 'Barbados',
            'BY' => 'Belarus', 'BE' => 'Belgium', 'BZ' => 'Belize', 'BJ' => 'Benin', 'BT' => 'Bhutan',
            'BO' => 'Bolivia', 'BA' => 'Bosnia and Herzegovina', 'BW' => 'Botswana', 'BR' => 'Brazil', 'BN' => 'Brunei',
            'BG' => 'Bulgaria', 'BF' => 'Burkina Faso', 'BI' => 'Burundi', 'CV' => 'Cabo Verde', 'KH' => 'Cambodia',
            'CM' => 'Cameroon', 'CA' => 'Canada', 'CF' => 'Central African Republic', 'TD' => 'Chad', 'CL' => 'Chile',
            'CN' => 'China', 'CO' => 'Colombia', 'KM' => 'Comoros', 'CG' => 'Congo', 'CD' => 'Congo (DRC)',
            'CR' => 'Costa Rica', 'CI' => "Côte d'Ivoire", 'HR' => 'Croatia', 'CU' => 'Cuba', 'CY' => 'Cyprus',
            'CZ' => 'Czechia', 'DK' => 'Denmark', 'DJ' => 'Djibouti', 'DM' => 'Dominica', 'DO' => 'Dominican Republic',
            'EC' => 'Ecuador', 'EG' => 'Egypt', 'SV' => 'El Salvador', 'GQ' => 'Equatorial Guinea', 'ER' => 'Eritrea',
            'EE' => 'Estonia', 'SZ' => 'Eswatini', 'ET' => 'Ethiopia', 'FJ' => 'Fiji', 'FI' => 'Finland',
            'FR' => 'France', 'GA' => 'Gabon', 'GM' => 'Gambia', 'GE' => 'Georgia', 'DE' => 'Germany',
            'GH' => 'Ghana', 'GR' => 'Greece', 'GD' => 'Grenada', 'GT' => 'Guatemala', 'GN' => 'Guinea',
            'GW' => 'Guinea-Bissau', 'GY' => 'Guyana', 'HT' => 'Haiti', 'HN' => 'Honduras', 'HK' => 'Hong Kong',
            'HU' => 'Hungary', 'IS' => 'Iceland', 'IN' => 'India', 'ID' => 'Indonesia', 'IR' => 'Iran',
            'IQ' => 'Iraq', 'IE' => 'Ireland', 'IL' => 'Israel', 'IT' => 'Italy', 'JM' => 'Jamaica',
            'JP' => 'Japan', 'JO' => 'Jordan', 'KZ' => 'Kazakhstan', 'KE' => 'Kenya', 'KI' => 'Kiribati',
            'KW' => 'Kuwait', 'KG' => 'Kyrgyzstan', 'LA' => 'Laos', 'LV' => 'Latvia', 'LB' => 'Lebanon',
            'LS' => 'Lesotho', 'LR' => 'Liberia', 'LY' => 'Libya', 'LI' => 'Liechtenstein', 'LT' => 'Lithuania',
            'LU' => 'Luxembourg', 'MO' => 'Macao', 'MG' => 'Madagascar', 'MW' => 'Malawi', 'MY' => 'Malaysia',
            'MV' => 'Maldives', 'ML' => 'Mali', 'MT' => 'Malta', 'MH' => 'Marshall Islands', 'MR' => 'Mauritania',
            'MU' => 'Mauritius', 'MX' => 'Mexico', 'FM' => 'Micronesia', 'MD' => 'Moldova', 'MC' => 'Monaco',
            'MN' => 'Mongolia', 'ME' => 'Montenegro', 'MA' => 'Morocco', 'MZ' => 'Mozambique', 'MM' => 'Myanmar',
            'NA' => 'Namibia', 'NR' => 'Nauru', 'NP' => 'Nepal', 'NL' => 'Netherlands', 'NZ' => 'New Zealand',
            'NI' => 'Nicaragua', 'NE' => 'Niger', 'NG' => 'Nigeria', 'KP' => 'North Korea', 'MK' => 'North Macedonia',
            'NO' => 'Norway', 'OM' => 'Oman', 'PK' => 'Pakistan', 'PW' => 'Palau', 'PS' => 'Palestine',
            'PA' => 'Panama', 'PG' => 'Papua New Guinea', 'PY' => 'Paraguay', 'PE' => 'Peru', 'PH' => 'Philippines',
            'PL' => 'Poland', 'PT' => 'Portugal', 'PR' => 'Puerto Rico', 'QA' => 'Qatar', 'RO' => 'Romania',
            'RU' => 'Russia', 'RW' => 'Rwanda', 'KN' => 'Saint Kitts and Nevis', 'LC' => 'Saint Lucia',
            'VC' => 'Saint Vincent and the Grenadines', 'WS' => 'Samoa', 'SM' => 'San Marino', 'ST' => 'São Tomé and Príncipe',
            'SA' => 'Saudi Arabia', 'SN' => 'Senegal', 'RS' => 'Serbia', 'SC' => 'Seychelles', 'SL' => 'Sierra Leone',
            'SG' => 'Singapore', 'SK' => 'Slovakia', 'SI' => 'Slovenia', 'SB' => 'Solomon Islands', 'SO' => 'Somalia',
            'ZA' => 'South Africa', 'KR' => 'South Korea', 'SS' => 'South Sudan', 'ES' => 'Spain', 'LK' => 'Sri Lanka',
            'SD' => 'Sudan', 'SR' => 'Suriname', 'SE' => 'Sweden', 'CH' => 'Switzerland', 'SY' => 'Syria',
            'TW' => 'Taiwan', 'TJ' => 'Tajikistan', 'TZ' => 'Tanzania', 'TH' => 'Thailand', 'TL' => 'Timor-Leste',
            'TG' => 'Togo', 'TO' => 'Tonga', 'TT' => 'Trinidad and Tobago', 'TN' => 'Tunisia', 'TR' => 'Türkiye',
            'TM' => 'Turkmenistan', 'TV' => 'Tuvalu', 'UG' => 'Uganda', 'UA' => 'Ukraine', 'AE' => 'United Arab Emirates',
            'GB' => 'United Kingdom', 'US' => 'United States', 'UY' => 'Uruguay', 'UZ' => 'Uzbekistan', 'VU' => 'Vanuatu',
            'VA' => 'Vatican City', 'VE' => 'Venezuela', 'VN' => 'Vietnam', 'YE' => 'Yemen', 'ZM' => 'Zambia', 'ZW' => 'Zimbabwe',
        ];
    }

    /** Emoji da bandeira a partir do código ISO. */
    public static function flag(string $code): string
    {
        $code = strtoupper(trim($code));
        if (strlen($code) !== 2) {
            return '🏳️';
        }

        return mb_chr(0x1F1E6 + ord($code[0]) - 65, 'UTF-8').mb_chr(0x1F1E6 + ord($code[1]) - 65, 'UTF-8');
    }

    /** Lista pronta para pickers: [{code, name, flag}, ...]. */
    public static function forPicker(): array
    {
        $out = [];
        foreach (self::all() as $code => $name) {
            $out[] = ['code' => $code, 'name' => $name, 'flag' => self::flag($code), 'dial' => self::dial($code)];
        }

        return $out;
    }
}
