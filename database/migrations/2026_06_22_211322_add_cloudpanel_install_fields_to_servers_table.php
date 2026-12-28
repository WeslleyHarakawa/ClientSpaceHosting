<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->string('ssh_user')->default('root')->after('api_key');
            $table->text('ssh_password')->nullable()->after('ssh_user');
            $table->integer('ssh_port')->default(22)->after('ssh_password');
            $table->string('install_status')->default('existing')->after('ssh_port'); // 'existing', 'pending', 'installing', 'completed', 'failed'
            $table->longText('install_log')->nullable()->after('install_status');
        });
    }

    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn(['ssh_user', 'ssh_password', 'ssh_port', 'install_status', 'install_log']);
        });
    }
};
