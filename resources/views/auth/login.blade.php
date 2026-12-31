@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="panel" style="max-width:860px;margin:48px auto;padding:0;overflow:hidden;display:grid;grid-template-columns:1fr;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));">
        <div style="background:linear-gradient(135deg,#0b3d54,#11607f);color:#fff;padding:36px 32px;display:flex;flex-direction:column;justify-content:space-between;gap:24px;">
            <div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:22px;">
                    <span style="width:34px;height:34px;border-radius:9px;background:var(--accent);color:#3a2400;display:grid;place-items:center;font-weight:800;">S</span>
                    <span style="font-weight:700;letter-spacing:.4px;">SIPERDAG</span>
                </div>
                <h1 style="font-size:24px;color:#fff;line-height:1.3;margin:0 0 10px;">Sistem Informasi<br>Perdagangan Internasional</h1>
                <p style="color:#bcd6e2;margin:0;font-size:13px;">Data ekspor-impor dengan alur verifikasi berjenjang, dashboard, REST API, dan asisten data yang dapat diverifikasi.</p>
            </div>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:10px;font-size:12px;color:#d6e7ef;">
                <li>✓ Satu sumber kebenaran: data terverifikasi terbaru</li>
                <li>✓ Setiap revisi tercatat, tidak menimpa riwayat</li>
                <li>✓ Jawaban asisten disertai bukti baris dan SQL</li>
            </ul>
        </div>
        <div style="padding:36px 32px;">
            <h2 style="font-size:20px;margin:0 0 4px;">Masuk</h2>
            <p class="subtitle" style="margin-bottom:20px;">Gunakan akun yang sesuai peran Anda.</p>
            <form method="POST" action="{{ route('login.store') }}" style="display:grid;gap:14px;">
                @csrf
                <label style="display:grid;gap:5px;font-size:12px;font-weight:600;color:var(--muted);">Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus>
                </label>
                <label style="display:grid;gap:5px;font-size:12px;font-weight:600;color:var(--muted);">Kata sandi
                    <input type="password" name="password" required>
                </label>
                <label style="display:flex;gap:8px;align-items:center;font-size:13px;color:var(--muted);font-weight:400;"><input type="checkbox" name="remember" value="1" style="width:auto;"> Ingat saya</label>
                <button class="btn" type="submit" style="justify-content:center;">Masuk</button>
            </form>
            <div style="margin-top:22px;">
                <p class="muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.6px;font-weight:600;margin:0 0 8px;">Akun demo (klik untuk mengisi)</p>
                <div class="chips">
                    @foreach (['operator' => 'Operator', 'verifikator' => 'Verifikator', 'viewer' => 'Viewer'] as $role => $label)
                        <button type="button" class="chip" data-email="{{ $role }}@example.com">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('[data-email]').forEach(b => b.addEventListener('click', () => {
    const form = document.querySelector('form[action$="/login"]');
    if (!form) return;
    form.querySelector('input[name="email"]').value = b.dataset.email;
    form.querySelector('input[name="password"]').value = 'password';
    form.querySelector('input[name="password"]').focus();
}));
</script>
@endsection
