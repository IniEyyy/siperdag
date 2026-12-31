<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\UploadBatch;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Validasi dan impor file CSV/Excel berisi data perdagangan.
 *
 * Format yang diterima (header huruf kecil bebas urutan):
 *   reporter, partner, hs_code, product_label(opsional), year, trade_flow(export/import),
 *   trade_value, source
 * Contoh: data/processed/sample/Japan_export.csv (format wide dataset) tidak didukung di sini;
 * gunakan format long seperti data/processed/sample/template_upload.csv.
 */
class DataImportService
{
    public const REQUIRED = ['reporter', 'partner', 'hs_code', 'year', 'trade_flow', 'trade_value', 'source'];

    public function validateFile(UploadedFile $file, User $user): array
    {
        $hash = hash_file('sha256', $file->getRealPath());
        $existing = UploadBatch::where('user_id', $user->id)->where('file_hash', $hash)->first();
        if ($existing) {
            return ['file_hash' => $hash, 'blocked' => true,
                'message' => "File ini sudah pernah diunggah (batch #{$existing->id}). Unggahan ulang ditolak untuk mencegah data ganda.",
                'rows' => []];
        }

        $rows = $this->readRows($file);
        if (isset($rows['error'])) {
            return ['file_hash' => $hash, 'blocked' => true, 'message' => $rows['error'], 'rows' => []];
        }

        $detector = app(DuplicateDetector::class);
        $results = [];
        $seen = [];
        foreach ($rows as $i => $row) {
            $parsed = $this->parseRow($row);
            if (isset($parsed['error'])) {
                $results[] = ['line' => $i + 2, 'status' => 'invalid', 'message' => $parsed['error'], 'data' => $row];
                continue;
            }
            $key = implode('|', [$parsed['partner_id'] ?? $parsed['partner'], $parsed['hs_code'], $parsed['year'], $parsed['trade_flow'], $parsed['source'], $parsed['trade_value']]);
            if (isset($seen[$key])) {
                $results[] = ['line' => $i + 2, 'status' => 'duplicate', 'message' => "Duplikat di dalam file (sama dengan baris {$seen[$key]}).", 'data' => $row];
                continue;
            }
            $seen[$key] = $i + 2;
            $classified = isset($parsed['partner_id']) ? $detector->classify($parsed) : ['type' => 'new', 'message' => 'Baru (negara/produk belum ada di database).'];
            $status = match ($classified['type']) {
                'duplicate' => 'duplicate',
                'revision' => 'revision',
                'other_source' => 'other_source',
                default => 'valid',
            };
            $results[] = ['line' => $i + 2, 'status' => $status, 'message' => $classified['message'], 'data' => $row, 'parsed' => $parsed];
        }

        $counts = array_count_values(array_column($results, 'status'));

        return ['file_hash' => $hash, 'blocked' => false, 'rows' => $results, 'counts' => $counts, 'file_name' => $file->getClientOriginalName()];
    }

    public function import(UploadedFile $file, User $user, array $validation): UploadBatch
    {
        return DB::transaction(function () use ($file, $user, $validation) {
            $batch = UploadBatch::create([
                'user_id' => $user->id,
                'file_name' => $file->getClientOriginalName(),
                'file_hash' => $validation['file_hash'],
                'total_rows' => count($validation['rows']),
                'valid_rows' => $validation['counts']['valid'] ?? 0,
                'duplicate_rows' => ($validation['counts']['duplicate'] ?? 0) + ($validation['counts']['revision'] ?? 0),
                'invalid_rows' => $validation['counts']['invalid'] ?? 0,
                'status' => 'imported',
            ]);
            foreach ($validation['rows'] as $r) {
                if (! in_array($r['status'], ['valid', 'revision', 'other_source'], true)) {
                    continue;
                }
                $p = $r['parsed'];
                $prev = $r['status'] === 'revision' && isset($p['partner_id'])
                    ? TradeRecord::query()->published()
                        ->where('partner_id', $p['partner_id'])->where('product_id', $p['product_id'])
                        ->where('source_id', $p['source_id'])->where('year', $p['year'])->where('trade_flow', $p['trade_flow'])
                        ->first()
                    : null;
                TradeRecord::create([
                    ...$p,
                    'status' => 'pending',
                    'is_current' => false,
                    'revision_of' => $prev?->id,
                    'submitted_by' => $user->id,
                    'upload_batch_id' => $batch->id,
                    'checksum' => sha1(implode('|', [$p['reporter_id'], $p['partner_id'], $p['product_id'], $p['source_id'], $p['year'], $p['trade_flow'], $p['trade_value']])),
                ]);
            }
            \App\Models\AuditLog::record('upload.import', 'UploadBatch', $batch->id, ['file' => $batch->file_name]);

            return $batch;
        });
    }

    /** Baca CSV atau XLSX/XLS menjadi array asosiatif. */
    public function readRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'csv') {
            $handle = fopen($file->getRealPath(), 'r');
            $header = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle));
            $missing = array_diff(self::REQUIRED, $header);
            if ($missing) {
                return ['error' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing)];
            }
            $rows = [];
            while (($line = fgetcsv($handle)) !== false) {
                if (count($line) !== count($header)) {
                    $rows[] = array_combine($header, array_pad(array_slice($line, 0, count($header)), count($header), ''));
                    continue;
                }
                $rows[] = array_combine($header, $line);
            }
            fclose($handle);

            return $rows;
        }
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            $reader = $ext === 'xlsx' ? new \PhpOffice\PhpSpreadsheet\Reader\Xlsx : new \PhpOffice\PhpSpreadsheet\Reader\Xls;
            $data = $reader->load($file->getRealPath())->getActiveSheet()->toArray(null, true, false, false);
            $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($data));
            $missing = array_diff(self::REQUIRED, $header);
            if ($missing) {
                return ['error' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing)];
            }
            $rows = [];
            foreach ($data as $line) {
                if (count(array_filter($line, fn ($v) => $v !== null && $v !== '')) === 0) {
                    continue;
                }
                $rows[] = array_combine($header, array_pad(array_slice($line, 0, count($header)), count($header), ''));
            }

            return $rows;
        }

        return ['error' => 'Format file tidak didukung (gunakan CSV, XLS, atau XLSX).'];
    }

    public function parseRow(array $row): array
    {
        $year = (int) ($row['year'] ?? 0);
        $flow = strtolower(trim((string) ($row['trade_flow'] ?? '')));
        $value = trim((string) ($row['trade_value'] ?? ''));
        $hs = trim((string) ($row['hs_code'] ?? ''));
        $partnerName = trim((string) ($row['partner'] ?? ''));
        $sourceName = trim((string) ($row['source'] ?? ''));
        $reporterName = trim((string) ($row['reporter'] ?? 'Indonesia'));

        if ($year < 2000 || $year > 2100) {
            return ['error' => 'Tahun tidak valid.'];
        }
        if (! in_array($flow, ['export', 'import'], true)) {
            return ['error' => 'trade_flow harus export atau import.'];
        }
        if (! is_numeric($value) || $value < 0) {
            return ['error' => 'trade_value harus angka >= 0.'];
        }
        if (! preg_match('/^\d{2,6}$/', $hs)) {
            return ['error' => 'hs_code harus 2-6 digit angka.'];
        }
        if ($partnerName === '' || $sourceName === '') {
            return ['error' => 'partner dan source wajib diisi.'];
        }
        $reporter = Country::firstOrCreate(['name' => $reporterName]);
        $partner = Country::firstWhere('name', $partnerName);
        $product = Product::firstWhere('hs_code', str_pad($hs, 4, '0', STR_PAD_LEFT));
        $source = Source::firstWhere('name', $sourceName) ?? Source::firstWhere('code', $sourceName);

        $parsed = ['reporter_id' => $reporter->id, 'year' => $year, 'trade_flow' => $flow, 'trade_value' => (float) $value,
            'partner' => $partnerName, 'hs_code' => $hs, 'source' => $sourceName];
        if ($partner && $product && $source) {
            $parsed['partner_id'] = $partner->id;
            $parsed['product_id'] = $product->id;
            $parsed['source_id'] = $source->id;
        }

        return $parsed;
    }
}
