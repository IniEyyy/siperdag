<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIPERDAG') - {{ config('app.name') }}</title>
    <script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
    <style>
        :root {
            --primary:#0b3d54; --primary-600:#0e4f6b; --accent:#f0a73a;
            --bg:#eef2f6; --surface:#ffffff; --border:#dbe3ea; --text:#10222e; --muted:#5b6b78;
            --ok:#17724a; --warn:#a86a00; --bad:#ad2b20;
            --radius:12px; --radius-sm:8px;
            --shadow:0 1px 2px rgba(16,34,46,.05), 0 8px 24px -12px rgba(16,34,46,.18);
            --shadow-lift:0 2px 4px rgba(16,34,46,.06), 0 16px 32px -16px rgba(16,34,46,.28);
            --ring:0 0 0 3px rgba(240,167,58,.35);
        }
        * { box-sizing: border-box; }
        body { margin:0; font:14px/1.55 "Segoe UI", system-ui, -apple-system, sans-serif; color:var(--text); background:var(--bg); }
        a { color:var(--primary-600); text-decoration:none; }
        a:hover { text-decoration:underline; }
        :focus-visible { outline:none; box-shadow:var(--ring); border-radius:6px; }

        header.topbar { position:sticky; top:0; z-index:900; background:linear-gradient(135deg,#0b3d54 0%,#0e4f6b 70%,#11607f 100%); color:#fff; padding:10px 24px; display:flex; align-items:center; gap:22px; flex-wrap:wrap; box-shadow:0 6px 20px -12px rgba(11,61,84,.65); }
        header.topbar .brand { display:flex; align-items:center; gap:10px; font-weight:700; font-size:16px; color:#fff; margin-right:4px; text-decoration:none; }
        header.topbar .brand .tile { width:30px; height:30px; border-radius:8px; background:var(--accent); color:#3a2400; display:grid; place-items:center; font-size:15px; font-weight:800; letter-spacing:.5px; }
        header.topbar .brand small { display:block; font-size:10px; font-weight:600; color:#bcd6e2; letter-spacing:1.4px; text-transform:uppercase; }
        header.topbar nav { display:flex; gap:4px; flex-wrap:wrap; flex:1; }
        header.topbar nav a { color:#cfe3ec; padding:7px 12px; border-radius:999px; transition:background .18s ease, color .18s ease; text-decoration:none; }
        header.topbar nav a.active, header.topbar nav a:hover { color:#fff; background:rgba(255,255,255,.14); text-decoration:none; }
        header.topbar .who { font-size:12px; color:#cfe3ec; display:flex; align-items:center; gap:8px; }
        header.topbar .who .dot { width:8px; height:8px; border-radius:50%; background:#6fe3a8; box-shadow:0 0 0 3px rgba(111,227,168,.25); }
        header.topbar form { margin:0; }
        header.topbar button.link { background:none; border:1px solid #6d94a5; color:#fff; border-radius:999px; padding:5px 14px; cursor:pointer; font:inherit; font-size:13px; transition:background .18s ease; }
        header.topbar button.link:hover { background:rgba(255,255,255,.12); }

        main { padding:24px; max-width:1400px; margin:0 auto; }
        main > * { animation:rise .32s ease both; }
        main > *:nth-child(2) { animation-delay:.03s; }
        main > *:nth-child(3) { animation-delay:.06s; }
        main > *:nth-child(4) { animation-delay:.09s; }
        @keyframes rise { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:none; } }
        @media (prefers-reduced-motion: reduce) { main > * { animation:none; } }

        h1 { font-size:22px; margin:0 0 4px; letter-spacing:-.2px; }
        h2 { font-size:15px; margin:0 0 12px; letter-spacing:-.1px; }
        .subtitle { color:var(--muted); margin:0 0 20px; }

        .cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-bottom:20px; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:16px 18px; box-shadow:var(--shadow); }
        .card .k { color:var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.5px; font-weight:600; }
        .card .v { font-size:24px; font-weight:700; margin-top:6px; font-variant-numeric:tabular-nums; letter-spacing:-.4px; }
        .card.kpi { position:relative; overflow:hidden; transition:transform .18s ease, box-shadow .18s ease; }
        .card.kpi:hover { transform:translateY(-2px); box-shadow:var(--shadow-lift); }
        .card.kpi::before { content:""; position:absolute; inset:0 auto 0 0; width:4px; }
        .card.kpi .v::after { content:""; display:block; width:44px; height:3px; border-radius:2px; margin-top:10px; background:currentColor; opacity:.25; }
        .kpi-export::before { background:var(--ok); } .kpi-export .v { color:var(--ok); }
        .kpi-import::before { background:var(--bad); } .kpi-import .v { color:var(--bad); }
        .kpi-balance::before { background:var(--accent); } .kpi-balance .v { color:#a2700a; }

        .panel { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:18px; margin-bottom:18px; box-shadow:var(--shadow); }
        .panel-head { display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-bottom:12px; flex-wrap:wrap; }
        .panel-head h2 { margin:0; }
        .panel-head .hint { color:var(--muted); font-size:12px; }

        .table-wrap { border:1px solid var(--border); border-radius:var(--radius-sm); overflow:auto; background:var(--surface); }
        table.data { width:100%; border-collapse:collapse; background:var(--surface); font-size:13px; }
        table.data th, table.data td { border-bottom:1px solid var(--border); padding:9px 10px; text-align:left; vertical-align:top; }
        table.data th { background:#f3f7fa; font-weight:600; white-space:nowrap; position:sticky; top:0; z-index:1; font-size:12px; text-transform:uppercase; letter-spacing:.4px; color:#42535f; }
        table.data th a { color:#42535f; }
        table.data tbody tr { transition:background .15s ease; }
        table.data tr:hover td { background:#f7fafc; }
        table.data tbody tr:last-child td { border-bottom:none; }

        .badge { display:inline-flex; align-items:center; gap:6px; padding:2px 10px; border-radius:999px; font-size:11px; font-weight:600; }
        .badge::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
        .b-pending { background:#fff3d6; color:var(--warn); }
        .b-approved { background:#dcf1e4; color:var(--ok); }
        .b-rejected { background:#fbdcd9; color:var(--bad); }
        .b-valid { background:#dcf1e4; color:var(--ok); }
        .b-duplicate { background:#fbdcd9; color:var(--bad); }
        .b-revision { background:#e3e8fb; color:#3346a1; }
        .b-other_source { background:#fff3d6; color:var(--warn); }
        .b-invalid { background:#fbdcd9; color:var(--bad); }
        .badge.plain::before { display:none; }

        .alert { padding:11px 14px; border-radius:var(--radius-sm); margin-bottom:16px; border:1px solid transparent; border-left-width:4px; }
        .alert.success { background:#e7f6ee; color:var(--ok); border-color:#bfe6d1; }
        .alert.error { background:#fdecea; color:var(--bad); border-color:#f3c6c1; }
        .num { text-align:right; font-variant-numeric:tabular-nums; }

        form.filters { display:flex; gap:12px; flex-wrap:wrap; align-items:end; margin-bottom:18px; background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:14px 16px; box-shadow:var(--shadow); }
        form.filters label { display:flex; flex-direction:column; font-size:12px; color:var(--muted); gap:4px; font-weight:600; }
        input, select, textarea { padding:8px 10px; border:1px solid var(--border); border-radius:var(--radius-sm); font:inherit; background:#fff; color:var(--text); transition:border-color .15s ease, box-shadow .15s ease; }
        input:hover, select:hover { border-color:#b9c7d2; }
        input:focus, select:focus, textarea:focus { outline:none; border-color:var(--primary-600); box-shadow:var(--ring); }
        .btn { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:var(--radius-sm); border:1px solid var(--primary); background:linear-gradient(180deg,#0e4f6b,#0b3d54); color:#fff; cursor:pointer; font:inherit; font-size:13px; font-weight:600; text-decoration:none; transition:transform .12s ease, box-shadow .18s ease, background .18s ease; }
        .btn:hover { text-decoration:none; box-shadow:0 6px 16px -8px rgba(11,61,84,.7); background:linear-gradient(180deg,#11607f,#0e4f6b); }
        .btn:active { transform:translateY(1px); }
        .btn.secondary { background:#fff; color:var(--primary-600); border-color:var(--border); }
        .btn.secondary:hover { background:#f3f7fa; border-color:#b9c7d2; box-shadow:none; }
        .btn.danger { background:linear-gradient(180deg,#c23a2e,#a32a20); border-color:#a32a20; }
        .btn.danger:hover { background:linear-gradient(180deg,#b3352a,#8f241b); }
        .btn.small { padding:4px 11px; font-size:12px; border-radius:6px; }
        .grid2 { display:grid; grid-template-columns:repeat(auto-fit,minmax(470px,1fr)); gap:18px; }
        .grid2 > .panel { margin-bottom:0; }
        .muted { color:var(--muted); }
        .pagination { margin-top:14px; display:flex; flex-wrap:wrap; gap:4px; }
        .pagination a, .pagination span { display:inline-block; padding:5px 10px; border:1px solid var(--border); border-radius:6px; background:#fff; font-size:12px; text-decoration:none; }
        .pagination a:hover { border-color:#b9c7d2; background:#f3f7fa; }
        .pagination .current { background:var(--primary); color:#fff; border-color:var(--primary); }
        code { background:#eef3f7; border:1px solid #e2e9ee; padding:1px 6px; border-radius:5px; font-size:12px; font-family:ui-monospace,Consolas,monospace; }
        pre { background:#12242f; color:#dbe9f1; padding:14px 16px; border-radius:var(--radius-sm); overflow:auto; font-size:12px; font-family:ui-monospace,Consolas,monospace; line-height:1.6; margin:0; }

        /* Chips */
        .chips { display:flex; flex-wrap:wrap; gap:8px; }
        .chip { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border:1px solid var(--border); border-radius:999px; background:#fff; color:var(--primary-600); font:inherit; font-size:12px; cursor:pointer; transition:all .16s ease; }
        .chip:hover { border-color:var(--primary-600); background:#f3f7fa; transform:translateY(-1px); }
        .chip::before { content:"→"; color:var(--accent); font-weight:700; }

        /* Tabs */
        .tabbed { }
        .tabs { display:flex; gap:6px; border-bottom:1px solid var(--border); margin-bottom:14px; }
        .tab { background:none; border:none; border-bottom:2px solid transparent; padding:9px 14px; font:inherit; font-size:13px; font-weight:600; color:var(--muted); cursor:pointer; transition:color .15s ease, border-color .15s ease; margin-bottom:-1px; }
        .tab:hover { color:var(--text); }
        .tab[aria-selected="true"] { color:var(--primary-600); border-bottom-color:var(--accent); }
        .tab-pane[hidden] { display:none; }

        .toolbar { display:flex; align-items:center; gap:8px; justify-content:flex-end; margin-bottom:8px; }
        .copy-btn { background:#fff; border:1px solid var(--border); color:var(--muted); border-radius:6px; padding:4px 11px; font:inherit; font-size:12px; cursor:pointer; transition:all .15s ease; }
        .copy-btn:hover { border-color:var(--primary-600); color:var(--primary-600); }
        .copy-btn.done { border-color:var(--ok); color:var(--ok); }

        .verified { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; background:#e7f6ee; color:var(--ok); border-radius:999px; font-size:12px; font-weight:600; }
        .verified::before { content:""; width:7px; height:7px; border-radius:50%; background:currentColor; }

        /* Status memuat antar-halaman: batang tipis selalu, skeleton hanya bila lambat */
        #progressbar { position:fixed; top:0; left:0; height:3px; width:0; background:var(--accent); z-index:1001; transition:width .25s ease; }
        #page-loading { position:fixed; inset:0; background:var(--bg); z-index:1000; display:none; padding:20px 24px; }
        #page-loading.on { display:block; }
        .sk { background:linear-gradient(90deg,#e2e9ee 25%,#f0f4f7 37%,#e2e9ee 63%); background-size:400% 100%; border-radius:8px; animation:sk 1.2s ease infinite; }
        @keyframes sk { 0% { background-position:100% 50%; } 100% { background-position:0 50%; } }
        @media (prefers-reduced-motion: reduce) { .sk { animation:none; } }
    </style>
</head>
<body>
<div id="progressbar"></div>
<div id="page-loading" aria-hidden="true">
    <div class="sk" style="height:28px;width:40%;margin-bottom:20px;"></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:18px;">
        <div class="sk" style="height:86px;"></div>
        <div class="sk" style="height:86px;"></div>
        <div class="sk" style="height:86px;"></div>
    </div>
    <div class="sk" style="height:300px;margin-bottom:16px;"></div>
    <div class="sk" style="height:200px;"></div>
</div>
@auth
<header class="topbar">
    <a class="brand" href="{{ route('dashboard') }}">
        <span class="tile">S</span>
        <span>SIPERDAG<small>Perdagangan Internasional</small></span>
    </a>
    <nav>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard*') ? 'active' : '' }}">Dashboard</a>
        <a href="{{ route('records.index') }}" class="{{ request()->routeIs('records.*') ? 'active' : '' }}">Data Perdagangan</a>
        @if (auth()->user()->isOperator())
            <a href="{{ route('uploads.create') }}" class="{{ request()->routeIs('uploads.*') ? 'active' : '' }}">Unggah Data</a>
        @endif
        @if (auth()->user()->isVerifikator())
            <a href="{{ route('verification.index') }}" class="{{ request()->routeIs('verification.*') ? 'active' : '' }}">Verifikasi</a>
            <a href="{{ route('audit.index') }}" class="{{ request()->routeIs('audit.*') ? 'active' : '' }}">Audit Log</a>
        @endif
        <a href="{{ route('assistant.index') }}" class="{{ request()->routeIs('assistant.*') ? 'active' : '' }}">Asisten Data</a>
    </nav>
    <span class="who"><span class="dot"></span>{{ auth()->user()->name }} · {{ auth()->user()->role }}</span>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="link" type="submit">Keluar</button></form>
</header>
@endauth
<main>
    @if (session('success'))<div class="alert success">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert error">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    @yield('content')
</main>
<script>
// Halaman biasa tetap server-rendered penuh; indikator ini hanya untuk navigasi berikutnya.
(() => {
    const bar = document.getElementById('progressbar');
    const overlay = document.getElementById('page-loading');
    let timer = null;
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link || e.ctrlKey || e.metaKey || e.shiftKey || link.target === '_blank') return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || url.pathname === location.pathname) return;
        bar.style.width = '70%';
        // Skeleton baru muncul bila halaman butuh lebih dari 400 ms, agar halaman cepat tidak berkedip.
        timer = setTimeout(() => overlay.classList.add('on'), 400);
    });
    document.addEventListener('submit', () => { bar.style.width = '70%'; });
    window.addEventListener('pageshow', () => {
        clearTimeout(timer);
        overlay.classList.remove('on');
        bar.style.width = '0';
    });

    // Salin teks ke papan klip dengan fallback untuk browser tanpa Clipboard API.
    const copyText = async (text) => {
        try { await navigator.clipboard.writeText(text); return true; }
        catch {
            try {
                const t = document.createElement('textarea');
                t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
                document.body.appendChild(t); t.select();
                const ok = document.execCommand('copy'); t.remove(); return ok;
            } catch { return false; }
        }
    };
    document.addEventListener('click', async (e) => {
        // Tombol salin.
        const btn = e.target.closest('[data-copy]');
        if (btn) {
            const target = document.querySelector(btn.dataset.copy);
            if (!target) return;
            const ok = await copyText(target.textContent.trim());
            const label = btn.dataset.label || (btn.dataset.label = btn.textContent);
            btn.textContent = ok ? 'Tersalin' : 'Gagal menyalin';
            btn.classList.toggle('done', ok);
            setTimeout(() => { btn.textContent = label; btn.classList.remove('done'); }, 1600);
            return;
        }
        // Tab di dalam wadah bertanda data-tabbed.
        const tab = e.target.closest('.tab');
        if (tab && tab.dataset.pane) {
            const root = tab.closest('[data-tabbed]');
            root.querySelectorAll('.tab').forEach(t => t.setAttribute('aria-selected', String(t === tab)));
            root.querySelectorAll('.tab-pane').forEach(p => { p.hidden = p.dataset.pane !== tab.dataset.pane; });
            return;
        }
        // Chip contoh pertanyaan: isi kolom lalu kirim.
        const chip = e.target.closest('[data-fill]');
        if (chip) {
            const form = chip.closest('form') || document.getElementById('ask-form');
            const input = form && form.querySelector('input[name="question"]');
            if (input) { input.value = chip.dataset.fill; form.requestSubmit ? form.requestSubmit() : form.submit(); }
        }
    });
})();
</script>
</body>
</html>
