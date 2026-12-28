<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // read from CloudPanel: the folder it serves, such as "example.com/public", and the login that sees the site there
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('root_directory')->nullable();
            $table->string('panel_user')->nullable();
            $table->string('panel_password')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn(['root_directory', 'panel_user', 'panel_password']));
    }
};
