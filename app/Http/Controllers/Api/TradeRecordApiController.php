<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TradeRecord;
use Illuminate\Http\Request;

/**
 * REST API data perdagangan yang sudah dipublikasikan (approved + is_current).
 * Filter: reporter, partner, year, hs_code, trade_flow, source + pagination.
 * Dokumentasi: docs/API.md
 */
class TradeRecordApiController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'partner' => 'nullable|string|max:120',
            'reporter' => 'nullable|string|max:120',
            'year' => 'nullable|integer|between:2000,2100',
            'hs_code' => 'nullable|string|max:6',
            'trade_flow' => 'nullable|in:export,import',
            'source' => 'nullable|string|max:30',
            'per_page' => 'nullable|integer|between:1,100',
        ]);

        $q = TradeRecord::query()->published()
            ->with(['reporter:id,name', 'partner:id,name', 'product:id,hs_code,label', 'source:id,code,name'])
            ->when($request->filled('reporter'), fn ($x) => $x->whereHas('reporter', fn ($r) => $r->where('name', 'like', '%'.$request->reporter.'%')))
            ->when($request->filled('partner'), fn ($x) => $x->whereHas('partner', fn ($r) => $r->where('name', 'like', '%'.$request->partner.'%')))
            ->when($request->filled('year'), fn ($x) => $x->where('year', $request->integer('year')))
            ->when($request->filled('hs_code'), fn ($x) => $x->whereHas('product', fn ($p) => $p->where('hs_code', 'like', $request->hs_code.'%')))
            ->when($request->filled('trade_flow'), fn ($x) => $x->where('trade_flow', $request->trade_flow))
            ->when($request->filled('source'), fn ($x) => $x->whereHas('source', fn ($s) => $s->where('code', $request->source)))
            ->orderBy('id');

        $page = $q->paginate($request->integer('per_page', 25))->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn (TradeRecord $r) => [
                'id' => $r->id,
                'reporter' => $r->reporter->name,
                'partner' => $r->partner->name,
                'hs_code' => $r->product->hs_code,
                'product_label' => $r->product->label,
                'year' => $r->year,
                'trade_flow' => $r->trade_flow,
                'trade_value' => (float) $r->trade_value,
                'source' => $r->source->name,
                'verified_at' => $r->verified_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function show(TradeRecord $record)
    {
        abort_unless($record->status === 'approved' && $record->is_current, 404);

        return response()->json([
            'data' => [
                'id' => $record->id,
                'reporter' => $record->reporter->name,
                'partner' => $record->partner->name,
                'hs_code' => $record->product->hs_code,
                'product_label' => $record->product->label,
                'year' => $record->year,
                'trade_flow' => $record->trade_flow,
                'trade_value' => (float) $record->trade_value,
                'source' => $record->source->name,
                'verified_at' => $record->verified_at?->toIso8601String(),
            ],
        ]);
    }

    /** Endpoint tulis: sengaja 403 untuk semua role kecuali operator (dan viewer selalu ditolak). */
    public function store(Request $request)
    {
        abort_unless($request->user()?->isOperator(), 403, 'Hanya operator yang boleh mengirim data melalui API.');

        return response()->json(['message' => 'Gunakan aplikasi web untuk pengajuan yang melalui verifikasi.'], 202);
    }
}
