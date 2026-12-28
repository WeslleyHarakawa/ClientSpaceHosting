<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** Keys kept in the database, encrypted with the APP_KEY of the installation. */
class Secret
{
    private const MARK = 'enc:';

    public static function seal(?string $value): ?string
    {
        return $value === null || $value === '' || str_starts_with($value, self::MARK) ? $value : self::MARK.Crypt::encryptString($value);
    }

    /** What was saved before it was encrypted is returned as it is. With another APP_KEY there is nothing to read. */
    public static function open(?string $value): ?string
    {
        if ($value === null || ! str_starts_with($value, self::MARK)) {
            return $value;
        }
        try {
            return Crypt::decryptString(substr($value, strlen(self::MARK)));
        } catch (DecryptException) {
            return '';
        }
    }
}
