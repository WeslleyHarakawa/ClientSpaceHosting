<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run daily by cron: installs a newer version when "Update automatically" is on
Artisan::command('clientspace:update {--auto}', function () {
    $latest = \App\Support\Updates::latest();
    $newer = \App\Support\Updates::newer($latest);
    if ($newer && (! $this->option('auto') || \App\Models\Setting::get('auto_update', '0') === '1')) {
        \App\Support\Updates::start();
        $this->info("Updating to {$latest}");
    }
})->purpose('Update ClientSpace to the latest version');

// Daily by cron: invoices, reminders and suspensions (see App\Support\Billing)
Artisan::command('clientspace:invoices {--auto}', function () {
    \App\Support\License::refresh(); // once a day, also when no administrator signs in
    if ($this->option('auto')) {
        $done = \App\Support\Billing::daily();
        $this->info("{$done['invoices']} invoices, {$done['reminders']} reminders, {$done['suspended']} sites suspended");

        return;
    }
    $this->info(\App\Models\Invoice::generateDue().' invoices generated');
})->purpose('The daily round: invoices, reminders and suspensions, as chosen in Settings');

// Every three hours by cron: how much disk every site takes, and the warnings (see App\Support\Disk)
Artisan::command('clientspace:disk', function () {
    $done = \App\Support\Disk::measure();
    $this->info("{$done['sites']} sites measured");
    foreach ($done['errors'] as $error) {
        $this->error($error);
    }

    return $done['errors'] ? 1 : 0;
})->purpose('Measure the disk space of every site and warn who is near the limit');
