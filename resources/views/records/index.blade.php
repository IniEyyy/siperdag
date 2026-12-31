@extends('layouts.app')
@section('title', 'Data Perdagangan')
@section('content')
<h1>Data Perdagangan</h1>
<p class="subtitle">
    @if (auth()->user()->isViewer()) Hanya data yang telah dipublikasikan.
    @elseif (auth()->user()->isOperator()) Data terpublikasi + pengajuan Anda (menunggu verifikasi).
    @else Seluruh data termasuk yang menunggu verifikasi. @endif
</p>

<form method="GET" class="filters">
    <label>Pencarian <input name="search" value="{{ request('search') }}" placeholder="negara, HS, label"></label>
    <label>Mitra
        <select name="partner_id"><option value="">Semua</option>
            @foreach ($partners as $p)<option value="{{ $p->id }}" @selected(request('partner_id') == $p->id)>{{ $p->name }}</option>@endforeach
        </select>
    </label>
    <label>Tahun
        <select name="year"><option value="">Semua</option>
            @foreach ($years as $y)<option value="{{ $y }}" @selected(request('year') == $y)>{{ $y }}</option>@endforeach
        </select>
    </label>
    <label>Sumber
        <select name="source_id"><option value="">Semua</option>
            @foreach ($sources as $s)<option value="{{ $s->id }}" @selected(request('source_id') == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    </label>
    <label>Jenis
        <select name="trade_flow"><option value="">Semua</option>
            <option value="export" @selected(request('trade_flow') === 'export')>Export</option>
            <option value="import" @selected(request('trade_flow') === 'import')>Import</option>
        </select>
    </label>
    <label>HS Code <input name="hs_code" value="{{ request('hs_code') }}" size="6"></label>
    @if (auth()->user()->isVerifikator())
        <label>Status
            <select name="status"><option value="">Semua</option>
                @foreach (['pending', 'approved', 'rejected'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>@endforeach
            </select>
        </label>
    @endif
    <button class="btn" type="submit">Terapkan</button>
    <a class="btn secondary" href="{{ route('records.index') }}">Reset</a>
    @can('create', App\Models\TradeRecord::class)
        <a class="btn" href="{{ route('records.create') }}">+ Tambah Data</a>
    @endcan
</form>

<div class="table-wrap">
<table class="data">
    <thead><tr>
        <th>ID</th><th>Mitra</th><th>HS</th><th>Produk</th><th>Tahun</th><th>Jenis</th>
        <th class="num"><a href="{{ request()->fullUrlWithQuery(['sort' => 'trade_value', 'dir' => $dir === 'asc' ? 'desc' : 'asc']) }}">Nilai</a></th>
        <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'year']) }}">Sumber</a></th>
        <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'status']) }}">Status</a></th>
        <th>Versi</th><th>Aksi</th>
    </tr></thead>
    <tbody>
    @forelse ($records as $r)
        <tr>
            <td>{{ $r->id }}</td>
            <td>{{ $r->partner->name }}</td>
            <td>{{ $r->product->hs_code }}</td>
            <td>{{ Str::limit($r->product->label, 40) }}</td>
            <td>{{ $r->year }}</td>
            <td>{{ $r->trade_flow }}</td>
            <td class="num">{{ $r->trade_value !== null ? number_format((float) $r->trade_value, 0, ',', '.') : '-' }}</td>
            <td>{{ $r->source->name }}</td>
            <td><span class="badge b-{{ $r->status }}">{{ $r->status }}</span></td>
            <td>
                @if ($r->is_current)<span class="badge b-approved">terkini</span>@endif
                @if ($r->revision_of)<span class="muted">revisi #{{ $r->revision_of }}</span>@endif
            </td>
            <td>
                <a class="btn small secondary" href="{{ route('records.show', $r) }}">Detail</a>
                @can('update', $r)<a class="btn small" href="{{ route('records.edit', $r) }}">Revisi</a>@endcan
            </td>
        </tr>
    @empty
        <tr><td colspan="11" class="muted">Tidak ada data yang cocok dengan filter.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="pagination">{{ $records->links('pagination.simple') }}</div>
@endsection
