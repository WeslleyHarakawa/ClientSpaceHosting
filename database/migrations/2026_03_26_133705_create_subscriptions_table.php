<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->foreignId('server_id')->constrained();
            $table->string('domain')->unique();
            $table->string('cp_user')->nullable();
            $table->string('cp_password')->nullable();
            $table->string('db_name')->nullable();
            $table->string('db_user')->nullable();
            $table->string('db_password')->nullable();
            $table->string('wp_user')->nullable();
            $table->string('wp_password')->nullable();
            $table->string('vhost_template')->nullable();
            $table->string('php_version')->nullable();
            $table->string('site_type', 32)->nullable();
            $table->boolean('delete_requested')->nullable()->default(false);
            $table->string('status')->default('Pending'); // Active, Suspended, Pending, Cancelled
            $table->date('next_due_date')->nullable();
            $table->timestamps();
        });
    }
    public function down() { Schema::dropIfExists('subscriptions'); }
};
