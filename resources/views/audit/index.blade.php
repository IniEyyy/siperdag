@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<h1>Audit Log @isset($recordId) · Record #{{ $recordId }} @endisset</h1>
<p class="subtitle">Setiap aksi penting (login, tambah/ubah, setujui/tolak, impor) tercatat beserta pengguna, waktu, dan IP.</p>

<form method="GET" action="{{ route('audit.index') }}" class="filters">
    <label>Entity <input name="entity" value="{{ request('entity') }}" placeholder="mis. TradeRecord"></label>
    <label>Aksi <input name="action" value="{{ request('action') }}" placeholder="mis. approve"></label>
    <button class="btn secondary" type="submit">Filter</button>
</form>

<div class="table-wrap">
<table class="data">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entity</th><th>ID</th><th>Perubahan</th><th>IP</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td>{{ $log->created_at }}</td>
            <td>{{ $log->user?->name ?? '-' }}</td>
            <td><span class="badge">{{ $log->action }}</span></td>
            <td>{{ $log->entity }}</td>
            <td>{{ $log->entity_id }}</td>
            <td class="muted" style="font-size:12px;max-width:360px;">{{ $log->changes ? json_encode($log->changes, JSON_UNESCAPED_UNICODE) : '-' }}</td>
            <td>{{ $log->ip_address }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">Belum ada log.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="pagination">{{ $logs->links('pagination.simple') }}</div>
@endsection
