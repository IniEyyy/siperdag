<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * trade_records menyimpan setiap versi data, bukan hanya nilai terkini.
     * Satu baris = satu (reporter, partner, produk, tahun, jenis, sumber) pada satu versi.
     * Versi terbaru yang disetujui ditandai is_current = 1; versi lama tetap tersimpan
     * dengan is_current = 0 sehingga riwayat perubahan dapat ditelusuri.
     */
    public function up(): void
    {
        Schema::create('trade_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('countries');
            $table->foreignId('partner_id')->constrained('countries');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('source_id')->constrained('sources');
            $table->unsignedSmallInteger('year');
            $table->enum('trade_flow', ['export', 'import']);
            $table->decimal('trade_value', 20, 2)->nullable(); // null = tidak ada laporan
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->boolean('is_current')->default(false);
            $table->foreignId('revision_of')->nullable()->constrained('trade_records')->nullOnDelete();
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('submitted_by')->constrained('users');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('upload_batch_id')->nullable()->constrained('upload_batches')->nullOnDelete();
            $table->string('checksum', 40)->nullable(); // sha1 isi baris untuk deteksi duplikat
            $table->timestamps();

            $table->unique(['reporter_id', 'partner_id', 'product_id', 'source_id', 'year', 'trade_flow', 'revision_of'], 'uq_trade_record_version');
            $table->index(['reporter_id', 'partner_id', 'year', 'trade_flow']);
            $table->index(['product_id', 'year', 'trade_flow']);
            $table->index(['status', 'is_current']);
            $table->index('checksum');
            $table->index(['source_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_records');
    }
};
