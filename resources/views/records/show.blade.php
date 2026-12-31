@extends('layouts.app')
@section('title', 'Detail Data')
@section('content')
<h1>Detail Data #{{ $record->id }}</h1>
<div class="panel" style="max-width:760px;">
    <table class="data">
        <tr><th>Mitra</th><td>{{ $record->partner->name }}</td></tr>
        <tr><th>Produk</th><td>{{ $record->product->hs_code }} - {{ $record->product->label }}</td></tr>
        <tr><th>Tahun / Jenis</th><td>{{ $record->year }} / {{ $record->trade_flow }}</td></tr>
        <tr><th>Nilai</th><td>{{ $record->trade_value !== null ? number_format((float) $record->trade_value, 2, ',', '.') : '-' }}</td></tr>
        <tr><th>Sumber</th><td>{{ $record->source->name }}</td></tr>
        <tr><th>Status</th><td><span class="badge b-{{ $record->status }}">{{ $record->status }}</span> {{ $record->is_current ? '(versi terkini)' : '' }}</td></tr>
        @if ($record->rejection_reason)<tr><th>Alasan ditolak</th><td>{{ $record->rejection_reason }}</td></tr>@endif
        <tr><th>Diajukan oleh</th><td>{{ $record->submitter->name }} ({{ $record->created_at }})</td></tr>
        <tr><th>Diverifikasi oleh</th><td>{{ $record->verifier?->name ?? '-' }} ({{ $record->verified_at ?? '-' }})</td></tr>
        @if ($record->previousVersion)<tr><th>Revisi dari</th><td><a href="{{ route('records.show', $record->previousVersion) }}">#{{ $record->previousVersion->id }}</a> nilai lama {{ number_format((float) $record->previousVersion->trade_value, 0, ',', '.') }}</td></tr>@endif
    </table>
</div>

<h2>Riwayat Versi</h2>
<table class="data">
    <thead><tr><th>ID</th><th>Nilai</th><th>Status</th><th>Terkini</th><th>Diajukan</th><th>Diverifikasi</th></tr></thead>
    <tbody>
    @foreach ($history as $h)
        <tr>
            <td><a href="{{ route('records.show', $h) }}">#{{ $h->id }}</a></td>
            <td class="num">{{ number_format((float) $h->trade_value, 0, ',', '.') }}</td>
            <td><span class="badge b-{{ $h->status }}">{{ $h->status }}</span></td>
            <td>{{ $h->is_current ? 'ya' : '-' }}</td>
            <td>{{ $h->submitter->name }}</td>
            <td>{{ $h->verifier?->name ?? '-' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<a class="btn secondary" href="{{ route('records.index') }}" style="margin-top:14px;">Kembali</a>
@endsection
