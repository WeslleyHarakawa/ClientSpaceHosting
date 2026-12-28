<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // null: unlimited in a plan, not measured yet in a site or a server
        Schema::table('plans', fn (Blueprint $table) => $table->unsignedInteger('disk_gb')->nullable());
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('disk_files')->nullable();
            $table->unsignedBigInteger('disk_db')->nullable();
            $table->timestamp('disk_at')->nullable();
        });
        Schema::table('servers', function (Blueprint $table) {
            $table->unsignedBigInteger('disk_total')->nullable();
            $table->unsignedBigInteger('disk_used')->nullable();
            $table->timestamp('disk_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('disk_gb'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn(['disk_files', 'disk_db', 'disk_at']));
        Schema::table('servers', fn (Blueprint $table) => $table->dropColumn(['disk_total', 'disk_used', 'disk_at']));
    }
};
