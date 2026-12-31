@extends('layouts.app')
@section('title', 'Asisten Data')
@section('content')
<div class="panel" style="background:linear-gradient(135deg,#0b3d54,#11607f);color:#fff;border:none;">
    <h1 style="color:#fff;margin:0 0 4px;">Asisten Data</h1>
    <p style="margin:0;color:#c8dde8;font-size:13px;">Tanya-jawab data perdagangan. Setiap jawaban disertai angka, SQL yang dijalankan, dan baris bukti agar dapat diperiksa langsung terhadap database. Pertanyaan Anda tidak diubah menjadi SQL bebas.</p>
</div>

<div class="panel" style="max-width:860px;">
    <form id="ask-form" method="POST" action="{{ route('assistant.ask') }}" style="display:flex;gap:10px;">
        @csrf
        <input name="question" value="{{ $question }}" placeholder="Contoh: Berapa nilai ekspor ke Jepang pada 2024?" required maxlength="300" style="flex:1;padding:11px 14px;">
        <button class="btn" type="submit">Tanya</button>
    </form>
    <p class="muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.6px;font-weight:600;margin:16px 0 8px;">Coba contoh pertanyaan</p>
    <div class="chips">
        @foreach ($supported as $intent => $example)
            <button type="button" class="chip" data-fill="{{ $example }}">{{ $example }}</button>
        @endforeach
    </div>
</div>

@if ($result)
    @if ($result['answerable'] ?? false)
        <div class="panel" style="max-width:860px;">
            <div class="panel-head">
                <h2 style="margin:0;">Jawaban</h2>
                @if (isset($result['verified']))
                    <span class="verified">{{ $result['verified'] ? 'Terverifikasi terhadap baris sumber' : 'Perlu pemeriksaan manual' }}</span>
                @endif
            </div>
            <p style="font-size:15px;margin:0 0 6px;">{{ $result['answer'] }}</p>
            @if (isset($result['verified']))
                <p class="muted" style="font-size:12px;margin:0 0 16px;">{{ $result['verification_note'] }}</p>
            @endif

            <div data-tabbed class="tabbed">
                <div class="tabs" role="tablist">
                    <button type="button" class="tab" role="tab" aria-selected="true" data-pane="bukti">Bukti baris ({{ count($result['evidence'] ?? []) }})</button>
                    <button type="button" class="tab" role="tab" aria-selected="false" data-pane="sql">SQL yang dijalankan</button>
                </div>
                <div class="tab-pane" role="tabpanel" data-pane="bukti" style="overflow:auto;">
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr>
                                @foreach (array_keys((array) (($result['evidence'] ?? [])[0] ?? ['nilai' => ''])) as $k)<th>{{ $k }}</th>@endforeach
                            </tr></thead>
                            <tbody>
                            @foreach ($result['evidence'] ?? [] as $row)
                                <tr>@foreach ((array) $row as $v)<td class="num">{{ is_scalar($v) ? $v : json_encode($v) }}</td>@endforeach</tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane" role="tabpanel" data-pane="sql" hidden>
                    <div class="toolbar">
                        <button type="button" class="copy-btn" data-copy="#sql-body">Salin SQL</button>
                    </div>
                    <pre id="sql-body">{{ $result['sql'] }}</pre>
                    <p class="muted" style="font-size:12px;margin:10px 0 0;">Query ini dijalankan apa adanya oleh aplikasi (Query Builder dengan parameter terikat), bukan dikarang oleh model bahasa. Bandingkan hasilnya dengan tabel bukti di tab sebelah.</p>
                </div>
            </div>
        </div>
    @else
        <div class="panel" style="max-width:860px;">
            <div class="alert error" style="margin:0 0 10px;">{{ $result['reason'] ?? 'Pertanyaan tidak dapat dijawab dari data.' }}</div>
            @if (! empty($result['hint']))
                <p class="muted" style="font-size:12px;margin:0;">Coba salah satu contoh pertanyaan di atas.</p>
            @endif
        </div>
    @endif
@endif
@endsection
