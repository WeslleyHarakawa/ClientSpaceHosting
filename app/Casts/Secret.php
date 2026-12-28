<?php

namespace App\Casts;

use App\Support\Secret as Box;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** A password kept encrypted in the database. */
class Secret implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return Box::open($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return Box::seal($value === null ? null : (string) $value);
    }
}
