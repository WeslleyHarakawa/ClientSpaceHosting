<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An e-mail to a client or to the administrator, and what became of it. */
class Notice extends Model
{
    protected $fillable = ['key', 'user_id', 'to', 'type', 'subject', 'body', 'status', 'error'];

    protected $casts = ['body' => 'array'];
}
