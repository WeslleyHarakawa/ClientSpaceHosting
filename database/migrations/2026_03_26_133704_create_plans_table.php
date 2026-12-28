<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->default(0);
            $table->string('cp_vhost_template')->default('WordPress');
            $table->boolean('is_free')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('allowed_site_types')->nullable();
            $table->json('allowed_php_versions')->nullable();
            $table->json('allowed_vhost_templates')->nullable();
            $table->timestamps();
        });
    }
    public function down() { Schema::dropIfExists('plans'); }
};
