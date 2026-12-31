<?php

namespace App\Models;

use App\Policies\TradeRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\HasPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reporter_id', 'partner_id', 'product_id', 'source_id', 'year', 'trade_flow',
    'trade_value', 'status', 'is_current', 'revision_of', 'rejection_reason',
    'submitted_by', 'verified_by', 'verified_at', 'upload_batch_id', 'checksum',
])]
#[HasPolicy(TradeRecordPolicy::class)]
class TradeRecord extends Model
{
    public const STATUS = ['pending', 'approved', 'rejected'];

    protected static function booted(): void
    {
        // Ringkasan dashboard diperbarui dalam transaksi yang sama dengan perubahan data,
        // sehingga angka di dashboard selalu mencerminkan baris yang terpublikasi.
        // getRawOriginal() = nilai sebelum perubahan (kosong untuk baris baru).
        static::saved(function (TradeRecord $record) {
            $summary = app(\App\Services\SummaryService::class);
            $summary->applyChange(
                $summary->publishedRow($record->getRawOriginal()),
                $summary->publishedRow($record->getAttributes())
            );
            static::bumpAggregationCache();
        });
        static::deleted(function (TradeRecord $record) {
            $summary = app(\App\Services\SummaryService::class);
            $summary->applyChange($summary->publishedRow($record->getRawOriginal()), null);
            static::bumpAggregationCache();
        });
    }

    /** Naikkan versi cache agregasi agar ringkasan non-tabel (perbandingan sumber, status) dihitung ulang. */
    public static function bumpAggregationCache(): void
    {
        \Illuminate\Support\Facades\Cache::increment('agg-version');
    }

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'trade_value' => 'decimal:2',
            'is_current' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'reporter_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'partner_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(TradeRecord::class, 'revision_of');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(UploadBatch::class, 'upload_batch_id');
    }

    /** Hanya data yang sudah disetujui dan merupakan versi terkini (dipakai dashboard & API). */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'approved')->where('is_current', true);
    }

    /** Data yang menunggu verifikasi. */
    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', 'pending');
    }
}
