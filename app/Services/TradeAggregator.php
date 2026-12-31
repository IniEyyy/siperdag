<?php

namespace App\Services;

use App\Models\TradeRecord;
use Illuminate\Support\Facades\Cache;

/**
 * Satu titik keputusan untuk agregasi perdagangan:
 * hanya data yang sudah disetujui (approved) dan merupakan versi terkini (is_current),
 * dari sumber yang dipilih (default Sumber B), agar tidak terjadi penghitungan ganda.
 */
class TradeAggregator
{
    public const DEFAULT_SOURCE_CODE = 'SB';

    private const CACHE_PREFIX = 'agg:v2:';

    /**
     * Hasil agregasi berat disimpan sementara karena query SUM atas jutaan baris memakan
     * belasan detik. Versi cache naik setiap data berubah (lihat TradeRecord::bumpAggregationCache),
     * sehingga hasil lama otomatis tidak terpakai.
     */
    public function cached(string $key, callable $compute): mixed
    {
        $version = (int) Cache::get('agg-version', 0);
        $cacheKey = self::CACHE_PREFIX.$version.':'.$key;
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }
        $value = $compute();
        // Hanya data biasa yang boleh masuk cache: objek Eloquent (Model/Collection)
        // tidak dapat di-unserialize dengan andal dari cache database.
        if ($value instanceof \Illuminate\Support\Collection) {
            $value = $value->toArray();
        }
        Cache::put($cacheKey, $value, now()->addDay());

        return $value;
    }

    public function publishedQuery(?string $sourceCode = null)
    {
        $code = $sourceCode ?: self::DEFAULT_SOURCE_CODE;

        return TradeRecord::query()
            ->published()
            ->whereHas('source', fn ($q) => $q->where('code', $code));
    }

    /** Nilai ekspor, impor dan neraca (ekspor - impor) dari data terpublikasi. */
    public function summary(?string $sourceCode = null): array
    {
        $rows = $this->publishedQuery($sourceCode)
            ->selectRaw("trade_flow, SUM(trade_value) as total")
            ->groupBy('trade_flow')
            ->pluck('total', 'trade_flow');

        $export = (float) ($rows['export'] ?? 0);
        $import = (float) ($rows['import'] ?? 0);

        return ['export' => $export, 'import' => $import, 'balance' => $export - $import];
    }

    public function topPartners(int $limit = 5, ?string $sourceCode = null)
    {
        return $this->publishedQuery($sourceCode)
            ->join('countries', 'countries.id', '=', 'trade_records.partner_id')
            ->selectRaw('countries.name as partner, SUM(trade_records.trade_value) as total')
            ->groupBy('countries.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }

    /**
     * Tren ekspor per produk per tahun. Bila $limit > 0, hanya produk teratas (berdasarkan total)
     * yang diagregasi: agregasi atas jutaan baris untuk semua produk lalu dibuang jauh lebih mahal.
     */
    public function trendByProductYear(?string $sourceCode = null, int $limit = 0)
    {
        $query = fn () => $this->publishedQuery($sourceCode)
            ->join('products', 'products.id', '=', 'trade_records.product_id')
            ->where('trade_records.trade_flow', 'export');

        if ($limit > 0) {
            $topIds = $query()
                ->select('trade_records.product_id')
                ->groupBy('trade_records.product_id')
                ->orderByRaw('SUM(trade_records.trade_value) DESC')
                ->limit($limit)
                ->pluck('product_id');

            return $query()
                ->whereIn('trade_records.product_id', $topIds)
                ->selectRaw('products.hs_code, products.label, trade_records.year, SUM(trade_records.trade_value) as total')
                ->groupBy('products.hs_code', 'products.label', 'trade_records.year')
                ->orderBy('products.hs_code')
                ->orderBy('trade_records.year')
                ->get();
        }

        return $query()
            ->selectRaw('products.hs_code, products.label, trade_records.year, SUM(trade_records.trade_value) as total')
            ->groupBy('products.hs_code', 'products.label', 'trade_records.year')
            ->orderBy('products.hs_code')
            ->orderBy('trade_records.year')
            ->get();
    }

    /**
     * Perbandingan nilai antar-sumber untuk kombinasi yang sama (menunjukkan beda nilai antar sumber).
     *
     * Satu baris per (kombinasi, sumber) dalam format panjang, sehingga nilai tiap sumber yang
     * benar-benar ada terlihat apa adanya. Kandidat dicari dengan probe dari sumber terkecil
     * (memakai indeks published_covering); GROUP BY penuh atas 1,5 juta baris memakan belasan detik.
     */
    public function sourceComparison(int $limit = 50)
    {
        $summary = app(SummaryService::class);
        if ($summary->isEmpty()) {
            $summary->rebuild();
        }
        $sources = \Illuminate\Support\Facades\DB::table('trade_source_summaries')
            ->orderBy('row_count')->pluck('source_id')->all();

        $keys = [];
        foreach ($sources as $i => $small) {
            foreach (array_slice($sources, $i + 1) as $other) {
                if (count($keys) >= $limit) {
                    break 2;
                }
                $rows = \Illuminate\Support\Facades\DB::select(
                    "select distinct a.partner_id, a.product_id, a.year, a.trade_flow
                     from trade_records a
                     join trade_records b on b.partner_id=a.partner_id and b.product_id=a.product_id
                         and b.year=a.year and b.trade_flow=a.trade_flow and b.source_id=?
                     where a.source_id=? and a.status='approved' and a.is_current=1
                         and b.status='approved' and b.is_current=1
                     limit ".(int) ($limit - count($keys)),
                    [$other, $small]
                );
                foreach ($rows as $r) {
                    $keys[$r->partner_id.'|'.$r->product_id.'|'.$r->year.'|'.$r->trade_flow] = $r;
                }
            }
        }
        if ($keys === []) {
            return collect();
        }
        $in = fn (string $col) => array_values(array_unique(array_map(fn ($k) => $k->{$col}, $keys)));

        return \Illuminate\Support\Facades\DB::table('trade_records')
            ->where('trade_records.status', 'approved')
            ->where('trade_records.is_current', 1)
            ->join('sources', 'sources.id', '=', 'trade_records.source_id')
            ->join('countries', 'countries.id', '=', 'trade_records.partner_id')
            ->join('products', 'products.id', '=', 'trade_records.product_id')
            ->whereIn('trade_records.partner_id', $in('partner_id'))
            ->whereIn('trade_records.product_id', $in('product_id'))
            ->whereIn('trade_records.year', $in('year'))
            ->whereIn('trade_records.trade_flow', $in('trade_flow'))
            ->selectRaw('countries.name as partner, products.hs_code, trade_records.year, trade_records.trade_flow,
                         sources.code as source, SUM(trade_records.trade_value) as value')
            ->groupBy('countries.name', 'products.hs_code', 'trade_records.year', 'trade_records.trade_flow', 'sources.code')
            ->orderBy('countries.name')->orderBy('products.hs_code')->orderBy('sources.code')
            // Array datar: cache database tidak dapat meng-unserialize stdClass dengan andal.
            ->get()->map(fn ($r) => (array) $r);
    }

    public function statusCounts(): array
    {
        return TradeRecord::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }
}
