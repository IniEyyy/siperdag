<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Product;
use App\Models\TradeRecord;

/**
 * Asisten tanya-jawab data perdagangan.
 *
 * Desain keamanan: pertanyaan pengguna TIDAK diubah menjadi SQL bebas. Parser mengenali
 * maksud pertanyaan lalu menjalankan query Eloquent yang sudah ditentukan dengan parameter
 * terikat. Setiap jawaban menyertakan angka, SQL yang dijalankan, dan baris sumber sehingga
 * dapat diverifikasi terhadap database.
 */
class AiAssistant
{
    private const SUPPORTED = [
        'nilai_perdagangan' => 'Berapa nilai ekspor/impor ke Jepang pada 2024?',
        'pertumbuhan_tertinggi' => 'Produk apa yang pertumbuhan ekspornya tertinggi?',
        'beda_sumber' => 'Apakah terdapat perbedaan nilai antar sumber?',
        'neraca' => 'Bagaimana neraca perdagangan Indonesia?',
        'daftar_negara' => 'Negara mana saja yang datanya tersedia?',
        'ringkasan' => 'Ringkas data perdagangan yang tersedia.',
    ];

    public function supportedIntents(): array
    {
        return self::SUPPORTED;
    }

    public function ask(string $question, string $sourceCode = TradeAggregator::DEFAULT_SOURCE_CODE): array
    {
        $q = mb_strtolower($question);

        $partner = $this->findCountry($q);
        $year = preg_match('/\b(20\d{2})\b/', $q, $m) ? (int) $m[1] : null;
        $flow = $this->findFlow($q);

        if ($partner && $year && $flow) {
            return $this->tradeValue($partner, $year, $flow, $sourceCode);
        }
        if (str_contains($q, 'pertumbuhan') || str_contains($q, 'tumbuh')) {
            return $this->topGrowth($sourceCode);
        }
        if (str_contains($q, 'sumber') || str_contains($q, 'perbedaan') || str_contains($q, 'beda')) {
            return $this->sourceDiff($sourceCode);
        }
        if (str_contains($q, 'neraca') || str_contains($q, 'balance')) {
            return $this->balance($sourceCode);
        }
        if (str_contains($q, 'negara') && (str_contains($q, 'mana') || str_contains($q, 'daftar') || str_contains($q, 'tersedia'))) {
            return $this->countries();
        }
        if (str_contains($q, 'ringkas')) {
            return $this->summary($sourceCode);
        }

        return [
            'answerable' => false,
            'reason' => 'Pertanyaan tidak dikenali atau tidak didukung oleh data yang tersedia.',
            'hint' => self::SUPPORTED,
        ];
    }

    private function tradeValue(Country $partner, int $year, string $flow, string $sourceCode): array
    {
        $rows = TradeRecord::query()->published()
            ->where('partner_id', $partner->id)->where('year', $year)->where('trade_flow', $flow)
            ->whereHas('source', fn ($s) => $s->where('code', $sourceCode))
            ->with('product', 'source')
            ->get();
        if ($rows->isEmpty()) {
            return ['answerable' => false, 'reason' => "Tidak ada data {$flow} ke {$partner->name} tahun {$year} pada sumber {$sourceCode}."];
        }
        $total = $rows->sum(fn ($r) => (float) $r->trade_value);
        $top = $rows->sortByDesc(fn ($r) => (float) $r->trade_value)->take(3)->values();

        return [
            'answerable' => true,
            'answer' => sprintf('Total %s ke %s tahun %d: %s (dari %d produk, sumber %s).',
                $flow === 'export' ? 'ekspor' : 'impor', $partner->name, $year, number_format($total, 0, ',', '.'), $rows->count(), $sourceCode),
            'sql' => sprintf("SELECT SUM(trade_value) FROM trade_records r JOIN sources s ON s.id=r.source_id WHERE r.partner_id=%d AND r.year=%d AND r.trade_flow='%s' AND s.code='%s' AND r.status='approved' AND r.is_current=1", $partner->id, $year, $flow, $sourceCode),
            'evidence' => $top->map(fn ($r) => ['hs_code' => $r->product->hs_code, 'label' => $r->product->label, 'value' => (float) $r->trade_value])->all(),
            'total' => $total,
        ];
    }

    private function topGrowth(string $sourceCode): array
    {
        // Dibaca dari trade_product_year_summaries (dijaga dalam transaksi yang sama dengan verifikasi),
        // bukan SUM atas 1,5 juta baris: hasilnya identik dan menjawab dalam hitungan milidetik.
        $rows = \Illuminate\Support\Facades\DB::table('trade_product_year_summaries as t')
            ->join('products', 'products.hs_code', '=', 't.hs_code')
            ->join('sources', 'sources.id', '=', 't.source_id')
            ->where('sources.code', $sourceCode)
            ->where('t.trade_flow', 'export')
            ->whereIn('t.year', [2023, 2024])
            ->selectRaw('t.hs_code, products.label,
                SUM(CASE WHEN t.year=2023 THEN t.total END) as v2023,
                SUM(CASE WHEN t.year=2024 THEN t.total END) as v2024')
            ->groupBy('t.hs_code', 'products.label')
            ->havingRaw('v2023 > 0 AND v2024 IS NOT NULL')
            ->get()
            ->map(fn ($r) => ['hs_code' => $r->hs_code, 'label' => $r->label, 'v2023' => (float) $r->v2023, 'v2024' => (float) $r->v2024, 'growth' => (($r->v2024 - $r->v2023) / $r->v2023) * 100])
            ->sortByDesc('growth')->take(5)->values();

        return [
            'answerable' => true,
            'answer' => 'Lima produk ekspor dengan pertumbuhan 2023→2024 tertinggi: '.$rows->map(fn ($r) => $r['hs_code'].' ('.number_format($r['growth'], 1, ',', '.').'%)')->implode(', ').'.',
            'sql' => "SELECT t.hs_code, SUM(CASE WHEN t.year=2023 THEN t.total END) v2023, SUM(CASE WHEN t.year=2024 THEN t.total END) v2024 FROM trade_product_year_summaries t JOIN sources s ON s.id=t.source_id WHERE s.code='{$sourceCode}' AND t.trade_flow='export' GROUP BY t.hs_code HAVING v2023>0",
            'evidence' => $rows->all(),
        ];
    }

    private function sourceDiff(string $sourceCode): array
    {
        $rows = app(TradeAggregator::class)->sourceComparison(5);
        $combos = $rows->groupBy(fn ($r) => $r['partner'].'|'.$r['hs_code'].'|'.$r['year'].'|'.$r['trade_flow'])->count();

        return [
            // Pertanyaan selalu terjawab: bila tidak ada selisih, itu jawabannya.
            'answerable' => true,
            'answer' => $rows->isNotEmpty()
                ? 'Ya, ditemukan '.$combos.' kombinasi (negara, HS, tahun, jenis) yang nilainya tercatat di lebih dari satu sumber. Baris bukti menampilkan nilai tiap sumber terpisah.'
                : 'Tidak ditemukan perbedaan antar-sumber pada data terpublikasi.',
            'sql' => "SELECT c.name partner, p.hs_code, r.year, r.trade_flow, s.code source, SUM(r.trade_value) value FROM trade_records r JOIN sources s ON s.id=r.source_id JOIN countries c ON c.id=r.partner_id JOIN products p ON p.id=r.product_id WHERE r.status='approved' AND r.is_current=1 GROUP BY c.name, p.hs_code, r.year, r.trade_flow, s.code",
            'evidence' => $rows->map(fn ($r) => (array) $r)->all(),
        ];
    }

    private function balance(string $sourceCode): array
    {
        $s = $this->sourceTotals($sourceCode);

        return [
            'answerable' => true,
            'answer' => sprintf('Neraca perdagangan (sumber %s): ekspor %s - impor %s = %s.', $sourceCode, number_format($s['export'], 0, ',', '.'), number_format($s['import'], 0, ',', '.'), number_format($s['balance'], 0, ',', '.')),
            'sql' => "SELECT t.export_total, t.import_total FROM trade_source_summaries t JOIN sources s ON s.id=t.source_id WHERE s.code='".$sourceCode."'",
            'evidence' => [$s],
        ];
    }

    /** Total ekspor/impor/neraca dari tabel ringkasan (dijaga oleh SummaryService saat verifikasi). */
    private function sourceTotals(string $sourceCode): array
    {
        $sum = app(\App\Services\SummaryService::class);
        if ($sum->isEmpty()) {
            $sum->rebuild();
        }
        $t = $sum->sourceTotals($sourceCode);
        $export = (float) ($t->export_total ?? 0);
        $import = (float) ($t->import_total ?? 0);

        return ['source' => $sourceCode, 'export' => $export, 'import' => $import, 'balance' => $export - $import];
    }

    private function countries(): array
    {
        $names = Country::orderBy('name')->pluck('name');

        return ['answerable' => true, 'answer' => 'Tersedia data untuk '.$names->count().' negara mitra.', 'sql' => 'SELECT name FROM countries ORDER BY name', 'evidence' => $names->take(20)->all()];
    }

    private function summary(string $sourceCode): array
    {
        $sum = app(\App\Services\SummaryService::class);
        if ($sum->isEmpty()) {
            $sum->rebuild();
        }
        $t = $sum->sourceTotals($sourceCode);
        $export = (float) ($t->export_total ?? 0);
        $import = (float) ($t->import_total ?? 0);
        $s = ['source' => $sourceCode, 'export' => $export, 'import' => $import, 'balance' => $export - $import];
        $n = (int) ($t->row_count ?? 0);

        return ['answerable' => true, 'answer' => sprintf('Ada %s baris data terpublikasi (sumber %s). Ekspor %s, impor %s, neraca %s.', number_format($n, 0, ',', '.'), $sourceCode, number_format($s['export'], 0, ',', '.'), number_format($s['import'], 0, ',', '.'), number_format($s['balance'], 0, ',', '.')), 'sql' => "SELECT row_count, export_total, import_total FROM trade_source_summaries t JOIN sources s ON s.id=t.source_id WHERE s.code='".$sourceCode."'", 'evidence' => [$s]];
    }

    private function findCountry(string $q): ?Country
    {
        // Cocokkan nama negara yang ada di database (alias umum untuk Jepang, AS, Korsel, Tiongkok).
        $aliases = ['jepang' => 'Japan', 'amerika' => 'United States', 'as ' => 'United States', 'korea selatan' => 'Korea, Republic of', 'korsel' => 'Korea, Republic of', 'tiongkok' => 'China'];
        foreach ($aliases as $alias => $name) {
            if (str_contains($q, $alias)) {
                $c = Country::firstWhere('name', $name);
                if ($c) {
                    return $c;
                }
            }
        }
        foreach (Country::orderByRaw('LENGTH(name) DESC')->get(['id', 'name']) as $c) {
            if (mb_strlen($c->name) >= 4 && str_contains($q, mb_strtolower($c->name))) {
                return $c;
            }
        }

        return null;
    }

    private function findFlow(string $q): ?string
    {
        if (str_contains($q, 'impor') || str_contains($q, 'import')) {
            return 'import';
        }
        if (str_contains($q, 'ekspor') || str_contains($q, 'export')) {
            return 'export';
        }

        return null;
    }
}
