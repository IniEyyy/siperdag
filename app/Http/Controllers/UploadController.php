<?php

namespace App\Http\Controllers;

use App\Models\UploadBatch;
use App\Services\DataImportService;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function create()
    {
        return view('uploads.create', ['batches' => UploadBatch::with('user')->latest()->paginate(10)]);
    }

    /** Langkah 1: validasi file (deteksi duplikat) sebelum disimpan. */
    public function validateFile(Request $request, DataImportService $service)
    {
        $request->validate(['file' => 'required|file|mimes:csv,xls,xlsx|max:10240']);
        $result = $service->validateFile($request->file('file'), $request->user());
        if ($this->exceedsDemoLimit(count($result['rows']))) {
            return back()->withErrors(['file' => $this->demoLimitMessage()]);
        }

        // Simpan file sementara agar bisa diimpor setelah pengguna melihat hasil validasi.
        $tmp = $request->file('file')->storeAs('uploads', $result['file_hash'].'.'.$request->file('file')->getClientOriginalExtension());
        $result['tmp_path'] = $tmp;

        return view('uploads.validation', ['result' => $result, 'tmp_path' => $tmp]);
    }

    /** Langkah 2: impor baris valid (status pending, menunggu verifikasi). */
    public function store(Request $request, DataImportService $service)
    {
        // Hanya terima nama berkas yang dibuat server (uploads/<sha256>.<ext>): mencegah path traversal.
        $request->validate(['tmp_path' => ['required', 'string', 'regex:/^uploads\/[a-f0-9]{64}\.(csv|xls|xlsx)$/']]);
        $path = storage_path('app/private/'.$request->input('tmp_path'));
        if (! is_file($path)) {
            return back()->withErrors(['file' => 'File sementara tidak ditemukan, unggah ulang.']);
        }
        $uploaded = new \Illuminate\Http\UploadedFile($path, basename($path), null, null, true);
        $validation = $service->validateFile($uploaded, $request->user());
        if (! empty($validation['blocked'])) {
            return redirect()->route('uploads.create')->withErrors(['file' => $validation['message']]);
        }
        if ($this->exceedsDemoLimit(count($validation['rows']))) {
            return redirect()->route('uploads.create')->withErrors(['file' => $this->demoLimitMessage()]);
        }
        $batch = $service->import($uploaded, $request->user(), $validation);

        return redirect()->route('verification.index')->with('success', "File {$batch->file_name} diimpor: {$batch->valid_rows} baris valid menunggu verifikasi.");
    }

    /** Di mode demo, unggahan dibatasi supaya proses impor tidak melewati batas CPU hosting. */
    private function exceedsDemoLimit(int $rows): bool
    {
        return config('demo.enabled') && $rows > config('demo.upload_max_rows');
    }

    private function demoLimitMessage(): string
    {
        return 'Mode demo: file yang diunggah maksimal '.config('demo.upload_max_rows').' baris. Contoh kecil ada di data/template_upload.csv.';
    }
}
