@extends('layouts.app')
@section('title', 'Hasil Validasi File')
@section('content')
<h1>Hasil Validasi File</h1>

@if ($result['blocked'])
    <div class="alert error">{{ $result['message'] }}</div>
    <a class="btn secondary" href="{{ route('uploads.create') }}">Kembali</a>
@else
    @php($counts = $result['counts'])
    <div class="cards">
        <div class="card"><div class="k">Total baris</div><div class="v">{{ count($result['rows']) }}</div></div>
        <div class="card"><div class="k">Valid</div><div class="v">{{ $counts['valid'] ?? 0 }}</div></div>
        <div class="card"><div class="k">Duplikat / Revisi</div><div class="v">{{ ($counts['duplicate'] ?? 0) + ($counts['revision'] ?? 0) }}</div></div>
        <div class="card"><div class="k">Tidak valid</div><div class="v">{{ $counts['invalid'] ?? 0 }}</div></div>
    </div>
    <div class="alert success" style="font-size:12px;">Baris valid, revisi, dan sumber berbeda akan disimpan sebagai pending. Baris duplikat dan tidak valid dilewati.</div>

    <table class="data">
        <thead><tr><th>Baris</th><th>Status</th><th>Keterangan</th><th>Data</th></tr></thead>
        <tbody>
        @foreach (array_slice($result['rows'], 0, 100) as $r)
            <tr>
                <td>{{ $r['line'] }}</td>
                <td><span class="badge b-{{ $r['status'] }}">{{ $r['status'] }}</span></td>
                <td>{{ $r['message'] }}</td>
                <td class="muted" style="font-size:12px;">{{ implode(' | ', array_map(fn ($v) => is_scalar($v) ? $v : json_encode($v), array_slice($r['data'], 0, 7))) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if (count($result['rows']) > 100)<p class="muted">Menampilkan 100 baris pertama dari {{ count($result['rows']) }}.</p>@endif

    <form method="POST" action="{{ route('uploads.store') }}" style="margin-top:14px;">
        @csrf
        <input type="hidden" name="tmp_path" value="{{ $tmp_path }}">
        <button class="btn" type="submit">Impor Baris Valid (menunggu verifikasi)</button>
        <a class="btn secondary" href="{{ route('uploads.create') }}">Batal</a>
    </form>
@endif
@endsection
