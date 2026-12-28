<?php

use App\Models\Setting;
use App\Support\Secret;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'servers' => ['cloudflare_token'],
        'subscriptions' => ['cp_password', 'db_password', 'panel_password'],
        'users' => ['cp_password'],
    ];

    public function up(): void
    {
        // encrypted, they are longer than the 255 characters of a string
        $this->columns('text');
        $this->each(fn ($value) => Secret::seal($value));
    }

    public function down(): void
    {
        $this->each(fn ($value) => Secret::open($value));
        $this->columns('string');
    }

    private function columns(string $type): void
    {
        // SQLite has no length limit, and changing a column there rebuilds the table, with what hangs from it
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        foreach (self::COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns, $type) {
                foreach ($columns as $column) {
                    $table->$type($column)->nullable()->change();
                }
            });
        }
    }

    private function each(callable $change): void
    {
        $rows = fn (string $table, array $columns, $query) => $query->select(['id', ...$columns])->orderBy('id')->each(
            fn ($row) => DB::table($table)->where('id', $row->id)->update(array_map($change, array_intersect_key((array) $row, array_flip($columns))))
        );
        $rows('settings', ['value'], DB::table('settings')->whereIn('key', Setting::SECRETS));
        foreach (self::COLUMNS as $table => $columns) {
            $rows($table, $columns, DB::table($table));
        }
    }
};
