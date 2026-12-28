<?php

namespace App\Console\Commands;

use App\Models\Server;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class MakeAdmin extends Command
{
    protected $signature = 'clientspace:admin {email} {--name=Administrator} {--server= : also register this CloudPanel server (IP)}';

    protected $description = 'Create an administrator, or promote an existing account';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $password = getenv('CLIENTSPACE_ADMIN_PASSWORD') ?: $this->secret('Password (min. 10 characters)');
            if (strlen((string) $password) < 10) {
                $this->error('The password needs at least 10 characters.');

                return self::FAILURE;
            }
            $user = new User(['name' => $this->option('name'), 'email' => $email, 'password' => Hash::make($password)]);
        }

        $user->is_admin = true;
        $user->email_verified_at ??= now();
        $user->save();
        $this->info("{$email} is an administrator.");

        if ($ip = $this->option('server')) {
            Server::firstOrCreate(['hostname_or_ip' => $ip], [
                'name' => 'This server', 'is_default' => true, 'install_status' => 'completed',
            ]);
        }

        return self::SUCCESS;
    }
}
