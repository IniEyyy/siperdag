<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indeks urutan daftar.
     * - Tunggal (trade_value, year): melayani skema tanpa filter status (verifikator/operator).
     * - Komposit (status, is_current, kolom): melayani scope published milik viewer.
     * Keduanya perlu karena planner SQLite memilih satu indeks per query; versi tunggal saja
     * membuat viewer kembali memakai temp B-tree, versi komposit saja membuat query tanpa
     * filter status memindai seluruh tabel.
     */
    public function up(): void
    {
        Schema::table('trade_records', function (Blueprint $table) {
            $table->index('trade_value', 'trade_records_trade_value_index');
            $table->index('year', 'trade_records_year_index');
            $table->index(['status', 'is_current', 'trade_value'], 'trade_records_pub_value_index');
            $table->index(['status', 'is_current', 'year'], 'trade_records_pub_year_index');
        });

        // Statistik segar agar planner tidak salah memakai indeks komposit untuk ORDER BY id.
        DB::statement('ANALYZE');
    }

    public function down(): void
    {
        Schema::table('trade_records', function (Blueprint $table) {
            $table->dropIndex('trade_records_trade_value_index');
            $table->dropIndex('trade_records_year_index');
            $table->dropIndex('trade_records_pub_value_index');
            $table->dropIndex('trade_records_pub_year_index');
        });
    }
};
