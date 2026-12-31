<?php

namespace App\Http\Controllers;

use App\Services\SummaryService;
use App\Services\TradeAggregator;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, TradeAggregator $agg, SummaryService $sum)
    {
        $sourceCode = $request->string('source', TradeAggregator::DEFAULT_SOURCE_CODE)->toString();
        $hasSource = \App\Models\Source::where('code', $sourceCode)->exists();
        if (! $hasSource) {
            $sourceCode = TradeAggregator::DEFAULT_SOURCE_CODE;
        }

        // Tabel ringkasan kosong (database baru atau setelah migrasi baru): hitung sekali.
        if ($sum->isEmpty()) {
            $sum->rebuild();
        }

        // Angka utama berasal dari tabel ringkasan (query kecil), bukan scan jutaan baris.
        $totals = $sum->sourceTotals($sourceCode);
        $summary = [
            'export' => (float) ($totals->export_total ?? 0),
            'import' => (float) ($totals->import_total ?? 0),
        ];
        $summary['balance'] = $summary['export'] - $summary['import'];

        $yearly = $sum->yearly($sourceCode)->groupBy('year');

        // Dua panel yang masih butuh scan penuh di-cache; cache tidak berlaku saat data berubah.
        return view('dashboard', [
            'summary' => $summary,
            'topPartners' => $sum->topPartners($sourceCode, 5),
            'yearly' => $yearly,
            'trend' => $sum->topProductTrend($sourceCode, 5),
            'sourceComparison' => collect($agg->cached('source-comparison', fn () => $agg->sourceComparison(10)->all()))->map(fn ($r) => (object) $r),
            'statusCounts' => $agg->cached('status-counts', fn () => $agg->statusCounts()),
            'sourceCode' => $sourceCode,
            'sources' => \App\Models\Source::orderBy('name')->get(),
            'totalRows' => (int) ($totals->row_count ?? 0),
            'summaryRebuild' => route('summary.rebuild'),
        ]);
    }

    /** Jalankan ulang perhitungan tabel ringkasan (cadangan bila angka pernah tidak sinkron). */
    public function rebuildSummary(SummaryService $sum)
    {
        $sum->rebuild();

        return redirect()->route('dashboard')->with('success', 'Ringkasan dashboard dihitung ulang.');
    }
}
