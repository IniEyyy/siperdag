<?php

namespace App\Services;

use App\Models\TradeRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menjaga tabel ringkasan dashboard tetap sama dengan trade_records yang terpublikasi.
 * - applyChange: pembaruan bertahap (dipanggil dari event TradeRecord) di dalam transaksi yang sama.
 * - rebuild: hitung ulang penuh (setelah impor massal atau saat ringkasan belum ada).
 */
class SummaryService
{
    public const TABLES = ['trade_source_summaries', 'trade_product_year_summaries', 'trade_partner_summaries'];

    /** Terapkan selisih satu baris: -1 hapus kunci lama, +1 tambah kunci baru. */
    public function applyChange(?array $old, ?array $new): void
    {
        $this->applyRow($old, -1);
        $this->applyRow($new, 1);
    }

    private function applyRow(?array $row, int $sign): void
    {
        if ($row === null) {
            return;
        }
        $value = $sign * (float) ($row['trade_value'] ?? 0);
        $clamp = fn (string $col) => DB::raw("CASE WHEN {$col} + {$value} < 0 THEN 0 ELSE {$col} + {$value} END");

        // Baris dibuat dulu (jika belum ada), baru diperbarui dengan ekspresi relatif.
        DB::table('trade_source_summaries')->insertOrIgnore([
            'source_id' => $row['source_id'], 'row_count' => 0, 'export_total' => 0, 'import_total' => 0,
        ]);
        $flowCol = $row['trade_flow'] === 'export' ? 'export_total' : 'import_total';
        DB::table('trade_source_summaries')->where('source_id', $row['source_id'])->update([
            'row_count' => DB::raw('MAX(row_count + '.$sign.', 0)'),
            $flowCol => $clamp($flowCol),
        ]);

        $key = ['source_id' => $row['source_id'], 'hs_code' => $row['hs_code'], 'year' => $row['year'], 'trade_flow' => $row['trade_flow']];
        DB::table('trade_product_year_summaries')->insertOrIgnore($key + ['total' => 0]);
        DB::table('trade_product_year_summaries')->where($key)->update(['total' => $clamp('total')]);

        $partnerKey = ['source_id' => $row['source_id'], 'partner_name' => $row['partner_name']];
        DB::table('trade_partner_summaries')->insertOrIgnore($partnerKey + ['total' => 0]);
        DB::table('trade_partner_summaries')->where($partnerKey)->update(['total' => $clamp('total')]);
    }

    /** Data terpublikasi dari atribut satu baris TradeRecord, atau null bila tidak terpublikasi. */
    public function publishedRow(?array $r): ?array
    {
        if (! $r || ($r['status'] ?? null) !== 'approved' || ! ($r['is_current'] ?? false)) {
            return null;
        }

        return [
            'source_id' => $r['source_id'],
            'hs_code' => \App\Models\Product::whereKey($r['product_id'])->value('hs_code') ?? '-',
            'partner_name' => \App\Models\Country::whereKey($r['partner_id'])->value('name') ?? '-',
            'year' => (int) $r['year'],
            'trade_flow' => $r['trade_flow'],
            'trade_value' => (float) $r['trade_value'],
        ];
    }

    public function isEmpty(): bool
    {
        return DB::table('trade_source_summaries')->count() === 0;
    }

    /** Hitung ulang seluruh ringkasan dari trade_records (satu kali scan per tabel). */
    public function rebuild(): void
    {
        DB::transaction(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }
            $published = fn () => TradeRecord::query()->published();

            $base = fn () => $published()
                ->selectRaw("source_id, COUNT(*) as row_count,
                    SUM(CASE WHEN trade_flow = 'export' THEN trade_value ELSE 0 END) as export_total,
                    SUM(CASE WHEN trade_flow = 'import' THEN trade_value ELSE 0 END) as import_total")
                ->groupBy('source_id');
            DB::table('trade_source_summaries')->insertUsing(
                ['source_id', 'row_count', 'export_total', 'import_total'],
                $base()
            );

            DB::table('trade_product_year_summaries')->insertUsing(
                ['source_id', 'hs_code', 'year', 'trade_flow', 'total'],
                $published()
                    ->join('products', 'products.id', '=', 'trade_records.product_id')
                    ->selectRaw('trade_records.source_id, products.hs_code, trade_records.year, trade_records.trade_flow, SUM(trade_records.trade_value)')
                    ->groupBy('trade_records.source_id', 'products.hs_code', 'trade_records.year', 'trade_records.trade_flow')
            );

            DB::table('trade_partner_summaries')->insertUsing(
                ['source_id', 'partner_name', 'total'],
                $published()
                    ->join('countries', 'countries.id', '=', 'trade_records.partner_id')
                    ->selectRaw('trade_records.source_id, countries.name, SUM(trade_records.trade_value)')
                    ->groupBy('trade_records.source_id', 'countries.name')
            );
        });
    }

    // ---- Pembacaan untuk dashboard ----

    public function sourceTotals(string $sourceCode): ?object
    {
        return DB::table('trade_source_summaries')
            ->join('sources', 'sources.id', '=', 'trade_source_summaries.source_id')
            ->where('sources.code', $sourceCode)
            ->select('trade_source_summaries.*')
            ->first();
    }

    /** Total per tahun dan jenis, berurutan tahun. */
    public function yearly(string $sourceCode): Collection
    {
        return DB::table('trade_product_year_summaries')
            ->join('sources', 'sources.id', '=', 'trade_product_year_summaries.source_id')
            ->where('sources.code', $sourceCode)
            ->groupBy('year', 'trade_flow')->orderBy('year')
            ->get(['year', 'trade_flow', DB::raw('SUM(total) as total')]);
    }

    /** Lima produk ekspor terbesar beserta seri per tahunnya. */
    public function topProductTrend(string $sourceCode, int $limit = 5): Collection
    {
        $query = fn () => DB::table('trade_product_year_summaries')
            ->join('sources', 'sources.id', '=', 'trade_product_year_summaries.source_id')
            ->where('sources.code', $sourceCode)
            ->where('trade_flow', 'export');

        $top = $query()->groupBy('hs_code')->orderByRaw('SUM(total) DESC')->limit($limit)->pluck('hs_code');
        if ($top->isEmpty()) {
            return collect();
        }
        $rows = $query()->whereIn('hs_code', $top)->orderBy('hs_code')->orderBy('year')
            ->get(['hs_code', 'year', DB::raw('SUM(total) as total')]);
        $labels = DB::table('products')->whereIn('hs_code', $top)->pluck('label', 'hs_code');

        return $rows->groupBy('hs_code')
            ->map(fn ($g, $hs) => ['hs_code' => $hs, 'label' => $labels[$hs] ?? '', 'data' => $g->map(fn ($r) => ['year' => $r->year, 'total' => (float) $r->total])->values()])
            ->sortByDesc(fn ($g) => collect($g['data'])->max('total'))
            ->values();
    }

    public function topPartners(string $sourceCode, int $limit = 5): Collection
    {
        return DB::table('trade_partner_summaries')
            ->join('sources', 'sources.id', '=', 'trade_partner_summaries.source_id')
            ->where('sources.code', $sourceCode)
            ->orderByDesc('total')->limit($limit)
            ->get(['partner_name as partner', 'total']);
    }
}
