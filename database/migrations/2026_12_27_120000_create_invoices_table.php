<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('number', 32)->unique();
            // the invoice outlives its client: the data it was issued with is kept in "client"
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->date('issued_at');
            $table->date('due_at');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('currency', 3);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('status', 16)->default('unpaid'); // unpaid, paid, cancelled
            $table->date('paid_at')->nullable();
            $table->json('lines');
            $table->json('company');
            $table->json('client');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['year', 'sequence']);
            $table->unique(['user_id', 'plan_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
