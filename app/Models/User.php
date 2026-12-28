<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'password',
        'company', 'phone', 'address', 'address2', 'city', 'state', 'zip', 'country',
        'cp_username', 'cp_password', 'server_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'is_admin' => 'boolean', 'password' => 'hashed', 'cp_password' => \App\Casts\Secret::class];
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }
}
