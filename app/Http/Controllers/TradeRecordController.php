<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Services\DuplicateDetector;
use Illuminate\Http\Request;

class TradeRecordController extends Controller
{
    /** Daftar data. Viewer hanya melihat data terpublikasi; operator melihat ajuan miliknya. */
    public function index(Request $request, \App\Services\TradeAggregator $agg)
    {
        $user = $request->user();
        $q = TradeRecord::query()->with(['partner', 'product', 'source']);

        if ($user->isViewer()) {
            $q->published();
        } elseif ($user->isOperator()) {
            $q->where(fn ($x) => $x->where(fn ($y) => $y->where('status', 'approved')->where('is_current', true))
                ->orWhere('submitted_by', $user->id));
        }

        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }
        if ($partner = $request->integer('partner_id')) {
            $q->where('partner_id', $partner);
        }
        if ($year = $request->integer('year')) {
            $q->where('year', $year);
        }
        if ($source = $request->integer('source_id')) {
            $q->where('source_id', $source);
        }
        if ($flow = $request->string('trade_flow')->toString()) {
            $q->where('trade_flow', $flow);
        }
        if ($hs = trim($request->string('hs_code')->toString())) {
            $q->whereHas('product', fn ($p) => $p->where('hs_code', 'like', $hs.'%'));
        }
        if ($search = trim($request->string('search')->toString())) {
            // Cari di tabel kecil (negara, produk) dulu, baru saring trade_records lewat id:
            // jauh lebih cepat daripada LIKE atas jutaan baris yang di-join.
            $partnerIds = Country::where('name', 'like', "%{$search}%")->pluck('id');
            $productIds = Product::where('hs_code', 'like', "%{$search}%")->orWhere('label', 'like', "%{$search}%")->pluck('id');
            $q->where(fn ($x) => $x->whereIn('partner_id', $partnerIds)->orWhereIn('product_id', $productIds));
        }

        $sortable = ['year', 'trade_value', 'status', 'id'];
        $requested = $request->string('sort')->toString();
        $sort = in_array($requested, $sortable, true) ? $requested : 'id';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        // simplePaginate menghindari COUNT(*) atas ~1,5 juta baris yang tidak diperlukan.
        $records = $q->orderBy($sort, $dir)->simplePaginate($request->integer('per_page', 25))->withQueryString();

        return view('records.index', [
            'records' => $records,
            'partners' => Country::orderBy('name')->get(),
            'sources' => Source::orderBy('name')->get(),
            'years' => $agg->cached('record-years', fn () => TradeRecord::distinct()->orderBy('year')->pluck('year')->all()),
            'sort' => $sort, 'dir' => $dir,
        ]);
    }

    public function create()
    {
        return view('records.form', $this->formData());
    }

    public function store(Request $request, DuplicateDetector $detector)
    {
        $data = $this->validateInput($request);
        $data['submitted_by'] = $request->user()->id;
        $data['status'] = 'pending';
        $data['is_current'] = false;

        $check = $detector->classify($data);
        if ($check['type'] === 'duplicate') {
            return back()->withInput()->withErrors(['trade_value' => 'Data duplikat persis sudah ada (kombinasi, sumber, dan nilai sama).']);
        }
        if ($check['type'] === 'revision' && $check['record']) {
            $data['revision_of'] = $check['record']->id;
        }

        $record = TradeRecord::create($data);
        \App\Models\AuditLog::record('record.create', 'TradeRecord', $record->id, ['revision_of' => $data['revision_of'] ?? null]);

        return redirect()->route('records.index')->with('success', 'Data diajukan dan menunggu verifikasi.');
    }

    public function show(TradeRecord $record)
    {
        $this->authorize('view', $record);
        $history = TradeRecord::where('revision_of', $record->id)->orWhere('id', $record->revision_of)
            ->with(['submitter', 'verifier'])->orderBy('id')->get();

        return view('records.show', ['record' => $record->load('partner', 'product', 'source', 'submitter', 'verifier', 'previousVersion'), 'history' => $history]);
    }

    /** Halaman revisi: form terisi data lama; hasilnya baris baru (versi lama tidak diubah). */
    public function edit(TradeRecord $record)
    {
        $this->authorize('update', $record);

        return view('records.form', $this->formData() + ['record' => $record]);
    }

    public function update(Request $request, TradeRecord $record)
    {
        $this->authorize('update', $record);
        $data = $this->validateInput($request);
        unset($data['reporter_id']);
        $new = TradeRecord::create([
            'reporter_id' => $record->reporter_id,
            'partner_id' => $data['partner_id'] ?? $record->partner_id,
            'product_id' => $data['product_id'] ?? $record->product_id,
            'source_id' => $data['source_id'] ?? $record->source_id,
            'year' => $data['year'] ?? $record->year,
            'trade_flow' => $data['trade_flow'] ?? $record->trade_flow,
            'trade_value' => $data['trade_value'],
            'submitted_by' => $request->user()->id,
            'status' => 'pending',
            'is_current' => false,
            'revision_of' => $record->id,
        ]);
        \App\Models\AuditLog::record('record.revise', 'TradeRecord', $new->id, ['from' => $record->id, 'old_value' => $record->trade_value, 'new_value' => $new->trade_value]);

        return redirect()->route('records.index')->with('success', 'Revisi diajukan. Data lama tetap terpublikasi sampai revisi disetujui.');
    }

    private function formData(): array
    {
        return [
            'partners' => Country::orderBy('name')->get(),
            'products' => Product::orderBy('hs_code')->get(),
            'sources' => Source::where('is_active', true)->orderBy('name')->get(),
            'years' => range(2020, 2025),
        ];
    }

    private function validateInput(Request $request): array
    {
        $rules = [
            'partner_id' => 'required|exists:countries,id',
            'product_id' => 'required|exists:products,id',
            'source_id' => 'required|exists:sources,id',
            'year' => 'required|integer|between:2000,2100',
            'trade_flow' => 'required|in:export,import',
            'trade_value' => 'required|numeric|min:0',
        ];
        $data = $request->validate($rules);
        $data['reporter_id'] = \App\Models\Country::firstOrCreate(['name' => 'Indonesia'])->id;

        return $data;
    }
}
