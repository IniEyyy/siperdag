<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('entity'), fn ($q) => $q->where('entity', $request->entity))
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->action.'%'))
            ->latest()->paginate(30)->withQueryString();

        return view('audit.index', ['logs' => $logs]);
    }

    /** Riwayat perubahan untuk satu record perdagangan (produk, negara, tahun, sumber). */
    public function recordHistory(Request $request)
    {
        $request->validate(['record_id' => 'required|integer']);
        return view('audit.index', ['logs' => AuditLog::with('user')->where('entity', 'TradeRecord')->where('entity_id', $request->integer('record_id'))->latest()->paginate(30), 'recordId' => $request->integer('record_id')]);
    }
}
