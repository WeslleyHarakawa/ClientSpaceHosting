<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->nullable()->unique(); // the same notice never goes out twice
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('to');
            $table->string('type', 40);
            $table->string('subject');
            $table->json('body');
            $table->string('status', 20)->default('queued'); // queued, sent, failed
            $table->text('error')->nullable();
            $table->timestamps();
        });
        Schema::table('users', fn (Blueprint $table) => $table->string('locale', 10)->nullable());
        // "overdue": suspended by itself, so a payment brings it back. Anything else waits for the administrator.
        Schema::table('subscriptions', fn (Blueprint $table) => $table->string('suspended_by', 20)->nullable());

        // invoices from before this version get no automatic reminders: nobody expects them
        DB::table('settings')->updateOrInsert(['key' => 'notices_since'], ['value' => (string) (DB::table('invoices')->max('id') ?? 0)]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notices');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('suspended_by'));
        DB::table('settings')->where('key', 'notices_since')->delete();
    }
};
