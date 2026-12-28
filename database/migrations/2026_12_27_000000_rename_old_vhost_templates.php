<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Plans saved with template names that CloudPanel no longer has would fail to create the site. */
return new class extends Migration
{
    public function up(): void
    {
        $renamed = ['Laravel 11' => 'Laravel 13', 'Mautic 6' => 'Mautic 7', 'Nextcloud 32' => 'Nextcloud 34'];

        foreach (DB::table('plans')->whereNotNull('allowed_vhost_templates')->get(['id', 'allowed_vhost_templates']) as $plan) {
            $old = json_decode($plan->allowed_vhost_templates, true) ?: [];
            $new = array_values(array_unique(array_map(fn ($name) => $renamed[$name] ?? $name, $old)));
            if ($new !== $old) {
                DB::table('plans')->where('id', $plan->id)->update(['allowed_vhost_templates' => json_encode($new)]);
            }
        }
    }

    public function down(): void
    {
    }
};
