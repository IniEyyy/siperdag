@extends('layouts.app')
@section('title', 'Verifikasi Data')
@section('content')
<h1>Verifikasi Data</h1>
<p class="subtitle">Alur: Input/Upload → Validasi Sistem → Pending Verification → Approved/Rejected. Anda tidak dapat memverifikasi data yang Anda ajukan sendiri.</p>

@forelse ($records as $r)
    <div class="panel" style="border-left:4px solid var(--accent);">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:center;">
            <div>
                <span class="badge b-pending" style="margin-right:8px;">pending</span>
                <strong>#{{ $r->id }}</strong> {{ $r->partner->name }} · HS {{ $r->product->hs_code }} · {{ $r->year }} · {{ $r->trade_flow }}
                · <span class="num" style="font-weight:600;">{{ number_format((float) $r->trade_value, 0, ',', '.') }}</span> · {{ $r->source->name }}
                <div class="muted" style="font-size:12px;margin-top:4px;">Diajukan {{ $r->submitter->name }} pada {{ $r->created_at }}@if ($r->revision_of) · revisi dari #{{ $r->revision_of }}@endif</div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                @can('verify', $r)
                    <form method="POST" action="{{ route('verification.approve', $r) }}" style="margin:0;">@csrf<button class="btn" type="submit">Setujui</button></form>
                    <form method="POST" action="{{ route('verification.reject', $r) }}" style="display:flex;gap:6px;margin:0;">@csrf
                        <input name="reason" placeholder="Alasan penolakan (wajib)" required>
                        <button class="btn danger" type="submit">Tolak</button>
                    </form>
                @else
                    <span class="muted" style="font-size:12px;">Tidak dapat diverifikasi oleh Anda (data sendiri atau sudah diproses).</span>
                @endcan
            </div>
        </div>
    </div>
@empty
    <div class="panel muted">Tidak ada data yang menunggu verifikasi.</div>
@endforelse
<div class="pagination">{{ $records->links('pagination.simple') }}</div>
@endsection
