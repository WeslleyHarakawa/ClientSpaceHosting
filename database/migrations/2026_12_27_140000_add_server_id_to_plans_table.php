<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('plans', 'server_id')) {
            Schema::table('plans', fn (Blueprint $table) => $table->unsignedBigInteger('server_id')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('server_id'));
    }
};
