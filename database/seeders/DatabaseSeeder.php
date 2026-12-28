<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Starter plans. No users here: create the administrator with `php artisan clientspace:admin`. */
    public function run(): void
    {
        // a new installation charges and follows up by itself; an existing one keeps what was chosen
        if (! User::exists()) {
            foreach (['invoice_auto', 'suspend_auto'] as $key) {
                Setting::firstOrCreate(['key' => $key], ['value' => '1']);
            }
        }
        foreach ([
            ['Starter', 'A first website with 1 GB of disk.', 0, true, 1],
            ['Basic', '10 GB SSD, SSL, 1 domain.', 5, false, 10],
            ['Professional', '50 GB SSD, SSL, unlimited domains.', 15, false, 50],
        ] as [$name, $description, $price, $free, $disk]) {
            Plan::firstOrCreate(['name' => $name], [
                'description' => $description,
                'price_monthly' => $price,
                'price_yearly' => $price * 10,
                'is_free' => $free,
                'disk_gb' => $disk,
                'allowed_site_types' => ['php', 'wordpress', 'static', 'nodejs', 'python'],
                'allowed_php_versions' => ['8.4', '8.3', '8.2'],
                'allowed_vhost_templates' => ['WordPress', 'Generic', 'Laravel 13'],
            ]);
        }
    }
}
