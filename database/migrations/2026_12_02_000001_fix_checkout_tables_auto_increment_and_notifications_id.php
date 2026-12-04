<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensure checkout-related tables imported from SQL dumps have AUTO_INCREMENT on `id`,
 * and ensure `notifications.id` uses CHAR(36) for Laravel UUID database notifications.
 */
return new class extends Migration
{
    private array $autoIncrementTables = [
        'addons',
        'addresses',
        'affiliate_configs',
        'affiliate_options',
        'affiliate_payments',
        'affiliate_users',
        'attributes',
    ];

    public function up(): void
    {
        $dbName = DB::getDatabaseName();

        foreach ($this->autoIncrementTables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $col = DB::selectOne(
                "SELECT COLUMN_TYPE, COLUMN_KEY, EXTRA
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'id'",
                [$dbName, $table]
            );

            if (!$col || stripos((string) $col->EXTRA, 'auto_increment') !== false) {
                continue;
            }

            // Reassign any sentinel id=0 row before enabling AUTO_INCREMENT.
            if (DB::table($table)->where('id', 0)->exists()) {
                $nextId = ((int) DB::table($table)->max('id')) + 1;
                DB::table($table)->where('id', 0)->update(['id' => max(1, $nextId)]);
            }

            if ($col->COLUMN_KEY !== 'PRI') {
                DB::statement("ALTER TABLE `{$table}` ADD PRIMARY KEY (`id`)");
            }

            $nextAutoIncrement = max(1, ((int) DB::table($table)->max('id')) + 1);
            DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$col->COLUMN_TYPE} NOT NULL AUTO_INCREMENT, AUTO_INCREMENT = {$nextAutoIncrement}");
        }

        if (Schema::hasTable('notifications')) {
            $notifCol = DB::selectOne(
                "SELECT DATA_TYPE
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'id'",
                [$dbName]
            );

            if ($notifCol && !in_array(strtolower($notifCol->DATA_TYPE), ['char', 'varchar'], true)) {
                DB::statement("ALTER TABLE `notifications` MODIFY `id` CHAR(36) NOT NULL");
            }
        }
    }

    public function down(): void
    {
        // Schema repair migration; intentionally irreversible to avoid breaking inserts.
    }
};
