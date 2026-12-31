@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1>Dashboard Perdagangan Internasional</h1>
<p class="subtitle">Data terpublikasi (status disetujui, versi terkini) dari sumber {{ $sourceCode }}.</p>
@if ($sourceCode === 'SC')
    <div class="alert error" style="font-size:12px;">Catatan kualitas data: pada file dataset ekspor, kelompok kolom ketiga (Sumber C) berisi nilai yang identik untuk semua negara. Angka Sumber C sebaiknya tidak dipakai sebagai pembanding utama.</div>
@endif

<form method="GET" class="filters">
    <label>Sumber data
        <select name="source" onchange="this.form.submit()">
            @foreach ($sources as $s)
                <option value="{{ $s->code }}" @selected($s->code === $sourceCode)>{{ $s->name }}</option>
            @endforeach
        </select>
    </label>
    <span class="muted" style="font-size:12px;">{{ number_format($totalRows, 0, ',', '.') }} baris terpublikasi</span>
    @if (auth()->user()->isVerifikator())
        <form method="POST" action="{{ $summaryRebuild }}" style="margin-left:auto;">
            @csrf
            <button class="btn secondary small" type="submit" title="Hitung ulang tabel ringkasan bila angka dicurigai tidak sinkron">Hitung ulang ringkasan</button>
        </form>
    @endif
</form>

<div class="cards">
    <div class="card kpi kpi-export"><div class="k">Nilai Ekspor</div><div class="v">{{ number_format($summary['export'], 0, ',', '.') }}</div></div>
    <div class="card kpi kpi-import"><div class="k">Nilai Impor</div><div class="v">{{ number_format($summary['import'], 0, ',', '.') }}</div></div>
    <div class="card kpi kpi-balance"><div class="k">Neraca (Ekspor - Impor)</div><div class="v">{{ number_format($summary['balance'], 0, ',', '.') }}</div></div>
</div>

<div class="grid2">
    <div class="panel">
        <div class="panel-head"><h2>Lima Negara Mitra Terbesar</h2><span class="hint">nilai total</span></div>
        <canvas id="partners" height="220"></canvas>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Tren Ekspor-Impor per Tahun</h2><span class="hint">2021–2024</span></div>
        <canvas id="yearly" height="220"></canvas>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Tren Ekspor 5 Produk Teratas</h2><span class="hint">per tahun</span></div>
        <canvas id="productTrend" height="240"></canvas>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Jumlah Data per Status Verifikasi</h2></div>
        <canvas id="status" height="220"></canvas>
        <p class="muted" style="font-size:12px;margin:10px 0 0;">Pending = menunggu verifikasi; Approved = dipublikasikan; Rejected = ditolak.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Perbandingan Nilai antar Sumber Data</h2></div>
    <p class="muted" style="font-size:12px;margin:0 0 12px;">Kombinasi yang sama (produk, negara, tahun, jenis) memiliki nilai berbeda dari sumber berbeda. Bukan duplikat; perlu dipilih satu sumber untuk agregasi.</p>
    @php
        $comparisonCodes = $sourceComparison->pluck('source')->unique()->sort()->values();
        $comparisonRows = $sourceComparison->groupBy(fn ($r) => $r->partner.'|'.$r->hs_code.'|'.$r->year.'|'.$r->trade_flow);
    @endphp
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Mitra</th><th>HS</th><th>Tahun</th><th>Jenis</th>@foreach ($comparisonCodes as $code)<th class="num">{{ $code }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($comparisonRows as $group)
                @php $first = $group->first(); $byCode = $group->keyBy('source'); @endphp
                <tr>
                    <td>{{ $first->partner }}</td><td>{{ $first->hs_code }}</td><td>{{ $first->year }}</td><td>{{ $first->trade_flow }}</td>
                    @foreach ($comparisonCodes as $code)
                        <td class="num">{{ isset($byCode[$code]) ? number_format((float) $byCode[$code]->value, 0, ',', '.') : '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
            @if ($sourceComparison->isEmpty())<tr><td colspan="7" class="muted">Tidak ada perbedaan antar-sumber pada data terpublikasi.</td></tr>@endif
            </tbody>
        </table>
    </div>
</div>

<script>
const fmt = n => new Intl.NumberFormat('id-ID').format(Math.round(n));
const palette = { ink:'#0b3d54', navy:'#0e4f6b', amber:'#f0a73a', green:'#17724a', red:'#ad2b20', violet:'#6b4fa0', grid:'#e6edf2', muted:'#5b6b78' };
Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
Chart.defaults.font.size = 11;
Chart.defaults.color = palette.muted;
const axis = { grid: { color: palette.grid }, border: { display:false }, ticks: { color: palette.muted } };
const tip = { backgroundColor:'#10222e', padding:10, cornerRadius:8, titleFont:{ weight:'600' } };

const partners = @json($topPartners);
new Chart(document.getElementById('partners'), {
    type: 'bar',
    data: { labels: partners.map(p => p.partner), datasets: [{ label: 'Nilai total', data: partners.map(p => Number(p.total)), backgroundColor: palette.navy, borderRadius: 6, maxBarThickness: 26 }] },
    options: { plugins: { legend: { display: false }, tooltip: tip }, scales: { x: axis, y: { ...axis, ticks: { callback: fmt, color: palette.muted } } } }
});
const yearly = @json($yearly);
const years = Object.keys(yearly);
new Chart(document.getElementById('yearly'), {
    type: 'line',
    data: { labels: years, datasets: [
        { label: 'Ekspor', data: years.map(y => Number((yearly[y].find(r => r.trade_flow === 'export') || {}).total || 0)), borderColor: palette.green, backgroundColor: 'rgba(23,114,74,.08)', fill: true, tension: .35, pointRadius: 3, pointHoverRadius: 5 },
        { label: 'Impor', data: years.map(y => Number((yearly[y].find(r => r.trade_flow === 'import') || {}).total || 0)), borderColor: palette.red, backgroundColor: 'rgba(173,43,32,.06)', fill: true, tension: .35, pointRadius: 3, pointHoverRadius: 5 }
    ]},
    options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tip }, scales: { x: axis, y: { ...axis, ticks: { callback: fmt, color: palette.muted } } } }
});
const trend = @json($trend);
const trendYears = [...new Set(trend.flatMap(t => t.data.map(d => d.year)))].sort();
const colors = [palette.ink, palette.amber, palette.green, palette.red, palette.violet];
new Chart(document.getElementById('productTrend'), {
    type: 'line',
    data: { labels: trendYears, datasets: trend.map((t, i) => ({
        label: t.hs_code + ' ' + (t.label || '').slice(0, 28),
        data: trendYears.map(y => Number((t.data.find(d => d.year == y) || {}).total || 0)),
        borderColor: colors[i % colors.length], backgroundColor: colors[i % colors.length] + '14', tension: .3, pointRadius: 2.5, pointHoverRadius: 4, borderWidth: 2
    }))},
    options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tip }, scales: { x: axis, y: { ...axis, ticks: { callback: fmt, color: palette.muted } } } }
});
const status = @json($statusCounts);
new Chart(document.getElementById('status'), {
    type: 'doughnut',
    data: { labels: Object.keys(status), datasets: [{ data: Object.values(status).map(Number), backgroundColor: [palette.amber, palette.green, palette.red], borderWidth: 2, borderColor: '#fff', hoverOffset: 6 }] },
    options: { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tip } }
});
</script>
@endsection
