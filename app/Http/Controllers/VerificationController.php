<?php

namespace App\Http\Controllers;

use App\Models\TradeRecord;
use App\Services\VerificationService;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function index(Request $request)
    {
        $records = TradeRecord::pending()
            ->with(['partner', 'product', 'source', 'submitter'])
            ->orderBy('created_at')
            ->paginate(20);

        return view('verification.index', ['records' => $records]);
    }

    public function approve(Request $request, TradeRecord $record, VerificationService $service)
    {
        $this->authorize('verify', $record);
        try {
            $service->approve($record, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['record' => $e->getMessage()]);
        }

        return back()->with('success', "Data #{$record->id} disetujui dan dipublikasikan.");
    }

    public function reject(Request $request, TradeRecord $record, VerificationService $service)
    {
        $this->authorize('verify', $record);
        $request->validate(['reason' => 'required|string|max:500']);
        try {
            $service->reject($record, $request->user(), $request->input('reason'));
        } catch (\DomainException $e) {
            return back()->withErrors(['record' => $e->getMessage()]);
        }

        return back()->with('success', "Data #{$record->id} ditolak.");
    }
}
