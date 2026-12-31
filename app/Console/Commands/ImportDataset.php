<?php

namespace App\Console\Commands;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDataset extends Command
{
    protected $signature = 'dataset:import
        {--file=data/processed/trade_long.csv : CSV hasil scripts/convert_dataset.py}
        {--multi-source : muat seluruh sumber (Sumber A/B/C); default hanya Sumber B (sumber utama)}
        {--max-rows=0 : batasi baris per kombinasi produk-negara-tahun-arah-sumber (0 = semua)}
        {--limit=0 : batasi total baris yang dimuat (0 = semua)}';

    protected $description = 'Memuat dataset perdagangan ke trade_records';

    public function handle(): int
    {
        $path = base_path($this->option('file'));
        if (! file_exists($path)) {
            $this->error("File {$path} tidak ditemukan.");

            return self::FAILURE;
        }
        if (TradeRecord::where('upload_batch_id', null)->where('checksum', 'like', 'ds-%')->exists()) {
            $this->error('Dataset sudah dimuat sebelumnya. Jalankan migrate:fresh dulu agar tidak terjadi duplikasi.');

            return self::FAILURE;
        }

        $operator = User::where('role', 'operator')->firstOrFail();
        $verifikator = User::where('role', 'verifikator')->firstOrFail();
        $reporter = Country::firstOrCreate(['name' => 'Indonesia']);

        // Siapkan master negara & produk sekali (bukan per baris): negara dari daftar folder dataset,
        // produk dari file XLS asli. DatasetSeeding tidak mengubah isinya.
        foreach (glob(base_path('../Dataset/*/*.xls')) as $xls) {
            $name = preg_replace('/(impor|import|export)$/i', '', preg_replace('/_(clean|impor|import|export)$/i', '', basename($xls, '.xls')));
            Country::firstOrCreate(['name' => trim($name, ' _')]);
        }
        if (Product::count() === 0 || ! Product::where('hs_code', '1511')->exists()) {
            $this->seedProductsFromXls();
        }

        foreach (['Sumber A' => 'SA', 'Sumber B' => 'SB', 'Sumber C' => 'SC'] as $name => $code) {
            Source::firstOrCreate(['code' => $code], ['name' => $name]);
        }
        $sourceQuery = $this->option('multi-source')
            ? Source::all()
            : Source::where('code', 'SB')->get();
        $sourceIds = $sourceQuery->pluck('id')->all();
        $sourceIdByName = Source::pluck('id', 'name')->all();
        $countryIdByName = Country::pluck('id', 'name')->all();
        $productIdByHs = Product::pluck('id', 'hs_code')->all();

        $maxRows = (int) $this->option('max-rows');
        $limit = (int) $this->option('limit');
        $countries = [];
        $products = [];
        $perKey = [];
        $buf = [];
        $count = 0;

        // Bulk load: kurangi biaya fsync per transaksi (khusus proses impor, bukan pengaturan aplikasi).
        // WAL (bukan MEMORY) tetap memberi performa tinggi namun file tidak rusak bila proses
        // dimatikan di tengah impor: transaksi yang belum commit dibatalkan saat database dibuka lagi.
        DB::statement('PRAGMA journal_mode = WAL');
        DB::statement('PRAGMA synchronous = NORMAL');

        $handle = fopen($path, 'r');
        fgetcsv($handle); // header
        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                if ($limit > 0 && $count + count($buf) >= $limit) {
                    break;
                }
                [, $partner, $direction, $hs, $label, $sourceName, $year, $value] = $row;
                $sourceId = $sourceIdByName[$sourceName] ?? null;
                if (! in_array($sourceId, $sourceIds, true)) {
                    continue;
                }
                // $value adalah string dari fgetcsv; OPcache dapat membuatnya interned
                // sehingga memori tidak meledak walaupun nilai banyak yang berulang.
                $key = "{$partner}|{$hs}|{$year}|{$direction}|{$sourceId}";
                if ($maxRows > 0) {
                    $perKey[$key] = ($perKey[$key] ?? 0) + 1;
                    if ($perKey[$key] > $maxRows) {
                        continue;
                    }
                }
                if (! isset($countries[$partner])) {
                    $countries[$partner] = $countryIdByName[$partner] ?? Country::firstOrCreate(['name' => $partner])->id;
                }
                if (! isset($products[$hs])) {
                    $products[$hs] = $productIdByHs[$hs] ?? Product::firstOrCreate(['hs_code' => $hs], ['label' => mb_substr($label, 0, 250)])->id;
                }

                $buf[] = [
                    'reporter_id' => $reporter->id,
                    'partner_id' => $countries[$partner],
                    'product_id' => $products[$hs],
                    'source_id' => $sourceId,
                    'year' => (int) $year,
                    'trade_flow' => $direction,
                    'trade_value' => $value,
                    'status' => 'approved',
                    'is_current' => true,
                    'submitted_by' => $operator->id,
                    'verified_by' => $verifikator->id,
                    'verified_at' => now(),
                    'checksum' => 'ds-'.sha1("{$partner}|{$direction}|{$hs}|{$sourceName}|{$year}|{$value}"),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (count($buf) >= 2000) {
                    TradeRecord::insert($buf);
                    $count += count($buf);
                    $buf = [];
                    $this->output->write('.');
                }
            }
            if ($buf) {
                TradeRecord::insert($buf);
                $count += count($buf);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        fclose($handle);
        $this->newLine();
        $this->info("Selesai: {$count} baris dimuat ke trade_records.");
        // Statistik sqlite_stat1 basi setelah 1,5 juta baris masuk; tanpa ini planner bisa memilih
        // indeks yang salah dan halaman daftar lambat.
        $this->info('Memperbarui statistik query (ANALYZE)...');
        DB::statement('ANALYZE');
        // Pemuatan massal memakai insert (tanpa event model), jadi ringkasan dibangun ulang.
        $this->call('summary:rebuild');

        return self::SUCCESS;
    }

    /** Ambil HS code + label produk dari satu file XLS asli (semua file berisi daftar produk yang sama). */
    private function seedProductsFromXls(): void
    {
        $files = glob(base_path('../Dataset/export/*.xls'));
        if (! $files) {
            return;
        }
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls;
        $sheet = $reader->load($files[0])->getActiveSheet();
        foreach ($sheet->toArray(null, true, false, false) as $i => $row) {
            if ($i === 0) {
                continue;
            }
            $hs = trim(ltrim((string) ($row[0] ?? ''), "'"));
            if ($hs === '') {
                continue;
            }
            Product::firstOrCreate(['hs_code' => str_pad($hs, 4, '0', STR_PAD_LEFT)], ['label' => mb_substr((string) ($row[1] ?? ''), 0, 250)]);
        }
    }
}
