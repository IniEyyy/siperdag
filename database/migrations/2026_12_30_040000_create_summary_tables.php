<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel ringkasan agregasi dashboard. Dihitung dari trade_records yang terpublikasi
     * (approved + is_current) dan diperbarui bertahap setiap data berubah, sehingga
     * dashboard tidak perlu menjumlahkan jutaan baris setiap kali dibuka.
     */
    public function up(): void
    {
        Schema::create('trade_source_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->unique()->constrained('sources')->cascadeOnDelete();
            $table->unsignedBigInteger('row_count')->default(0);
            $table->decimal('export_total', 24, 2)->default(0);
            $table->decimal('import_total', 24, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('trade_product_year_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('sources')->cascadeOnDelete();
            $table->string('hs_code', 10);
            $table->unsignedSmallInteger('year');
            $table->enum('trade_flow', ['export', 'import']);
            $table->decimal('total', 24, 2)->default(0);
            $table->unique(['source_id', 'hs_code', 'year', 'trade_flow'], 'uq_product_year_summary');
            $table->index(['source_id', 'trade_flow']);
        });

        Schema::create('trade_partner_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('sources')->cascadeOnDelete();
            $table->string('partner_name', 255);
            $table->decimal('total', 24, 2)->default(0);
            $table->unique(['source_id', 'partner_name'], 'uq_partner_summary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_partner_summaries');
        Schema::dropIfExists('trade_product_year_summaries');
        Schema::dropIfExists('trade_source_summaries');
    }
};
