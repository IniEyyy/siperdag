<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dataset berisi jutaan baris; agregasi dashboard memfilter status+is_current+sumber.
 * Index komposit ini memungkinkan SQLite menjawab agregasi lewat index (tanpa membaca tabel).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS trade_records_published_covering
            ON trade_records (source_id, status, is_current, partner_id, product_id, year, trade_flow, trade_value)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS trade_records_published_covering');
    }
};
