@extends('layouts.app')
@section('title', 'Unggah Data')
@section('content')
<h1>Unggah Data (CSV / Excel)</h1>
<p class="subtitle">File divalidasi dulu (duplikat, format, nilai) sebelum disimpan. Baris valid masuk status pending menunggu verifikasi.</p>
@if (config('demo.enabled'))
    <div class="alert success" style="max-width:720px;">Mode demo: unggahan dibatasi maksimal {{ config('demo.upload_max_rows') }} baris per file supaya aman di server demo.</div>
@endif

<div class="panel" style="max-width:720px;">
    <form method="POST" action="{{ route('uploads.validate') }}" enctype="multipart/form-data" style="display:grid;gap:12px;">
        @csrf
        <label style="display:grid;gap:4px;">File (CSV, XLS, XLSX, maks 10 MB)
            <input type="file" name="file" accept=".csv,.xls,.xlsx" required>
        </label>
        <div class="muted" style="font-size:12px;">
            Kolom wajib: <code>reporter, partner, hs_code, year, trade_flow, trade_value, source</code> (baris pertama = header).
            Contoh: <code>data/template_upload.csv</code>
        </div>
        <div><button class="btn" type="submit">Validasi File</button></div>
    </form>
</div>

<h2>Riwayat Unggahan</h2>
<div class="table-wrap">
<table class="data">
    <thead><tr><th>ID</th><th>File</th><th>Oleh</th><th class="num">Total</th><th class="num">Valid</th><th class="num">Duplikat/Revisi</th><th class="num">Tidak valid</th><th>Status</th><th>Waktu</th></tr></thead>
    <tbody>
    @foreach ($batches as $b)
        <tr>
            <td>{{ $b->id }}</td><td>{{ $b->file_name }}</td><td>{{ $b->user->name }}</td>
            <td class="num">{{ $b->total_rows }}</td><td class="num">{{ $b->valid_rows }}</td>
            <td class="num">{{ $b->duplicate_rows }}</td><td class="num">{{ $b->invalid_rows }}</td>
            <td><span class="badge b-approved">{{ $b->status }}</span></td><td>{{ $b->created_at }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
<div class="pagination">{{ $batches->links('pagination.simple') }}</div>
@endsection
