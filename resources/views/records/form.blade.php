@extends('layouts.app')
@section('title', isset($record) ? 'Revisi Data' : 'Tambah Data')
@section('content')
<h1>{{ isset($record) ? "Ajukan Revisi Data #{$record->id}" : 'Tambah Data Perdagangan' }}</h1>
@if (isset($record))
    <p class="subtitle">Revisi dibuat sebagai baris baru. Data lama tetap terpublikasi sampai revisi disetujui.</p>
@endif

<form method="POST" action="{{ isset($record) ? route('records.update', $record) : route('records.store') }}" class="panel" style="display:grid;gap:14px;max-width:640px;">
    @csrf
    @if (isset($record)) @method('PUT') @endif
    <label style="display:grid;gap:4px;">Negara Mitra
        <select name="partner_id" required>
            @foreach ($partners as $p)
                <option value="{{ $p->id }}" @selected(old('partner_id', $record->partner_id ?? null) == $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </label>
    <label style="display:grid;gap:4px;">Produk (HS Code - Label)
        <select name="product_id" required>
            @foreach ($products as $p)
                <option value="{{ $p->id }}" @selected(old('product_id', $record->product_id ?? null) == $p->id)>{{ $p->hs_code }} - {{ Str::limit($p->label, 70) }}</option>
            @endforeach
        </select>
    </label>
    <label style="display:grid;gap:4px;">Sumber Data
        <select name="source_id" required>
            @foreach ($sources as $s)
                <option value="{{ $s->id }}" @selected(old('source_id', $record->source_id ?? null) == $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </label>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
        <label style="display:grid;gap:4px;">Tahun
            <select name="year" required>
                @foreach ($years as $y)<option value="{{ $y }}" @selected(old('year', $record->year ?? null) == $y)>{{ $y }}</option>@endforeach
            </select>
        </label>
        <label style="display:grid;gap:4px;">Jenis
            <select name="trade_flow" required>
                <option value="export" @selected(old('trade_flow', $record->trade_flow ?? null) === 'export')>Export</option>
                <option value="import" @selected(old('trade_flow', $record->trade_flow ?? null) === 'import')>Import</option>
            </select>
        </label>
        <label style="display:grid;gap:4px;">Nilai (USD)
            <input name="trade_value" type="number" step="0.01" min="0" value="{{ old('trade_value', $record->trade_value ?? null) }}" required>
        </label>
    </div>
    <div><button class="btn" type="submit">{{ isset($record) ? 'Ajukan Revisi' : 'Ajukan Data' }}</button>
        <a class="btn secondary" href="{{ route('records.index') }}">Batal</a></div>
</form>
@endsection
