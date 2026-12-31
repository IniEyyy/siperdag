<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Memuat dataset Google Drive (data/processed/trade_long.csv hasil scripts/convert_dataset.py)
 * ke trade_records. Semua baris masuk berstatus approved + is_current karena dataset
 * dianggap data resmi yang sudah dipublikasikan.
 *
 * Pemakaian: php artisan db:seed --class=DatasetSeeder [--max-rows per-kombinasi]
 */
class DatasetSeeder extends Seeder
{
    // Dataset dibangun dengan reporter Indonesia; nama "partner" di file dataset
    // sebenarnya adalah negara yang datanya diambil (Afghanistan, Albania, ...).
    // Dataset tidak menjelaskan arah mitra, sehingga disimpan apa adanya sebagai partner
    // dan didokumentasikan sebagai keterbatasan (docs/DATASET_NOTES.md).
    public function run(): void
    {
        $path = base_path('data/processed/trade_long.csv');
        if (! file_exists($path)) {
            $this->command->error("File {$path} tidak ditemukan. Jalankan scripts/convert_dataset.py lebih dulu.");
            return;
        }

        $operator = User::where('role', 'operator')->first();
        $verifikator = User::where('role', 'verifikator')->first();

        $countries = [];
        $products = [];
        $sources = [];
        foreach (['Sumber A' => 'SA', 'Sumber B' => 'SB', 'Sumber C' => 'SC'] as $name => $code) {
            $sources[$name] = Source::firstOrCreate(['code' => $code], ['name' => $name]);
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        $buf = [];
        $count = 0;
        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                [$reporter, $partner, $direction, $hs, $label, $sourceName, $year, $value] = $row;
                $countries[$partner] ??= Country::firstOrCreate(['name' => $partner]);
                $products[$hs] ??= Product::firstOrCreate(['hs_code' => $hs], ['label' => mb_substr($label, 0, 250)]);
                $buf[] = [
                    'reporter_id' => 1,
                    'partner_id' => $countries[$partner]->id,
                    'product_id' => $products[$hs]->id,
                    'source_id' => $sources[$sourceName]->id,
                    'year' => (int) $year,
                    'trade_flow' => $direction,
                    'trade_value' => $value,
                    'status' => 'approved',
                    'is_current' => true,
                    'submitted_by' => $operator->id,
                    'verified_by' => $verifikator->id,
                    'verified_at' => now(),
                    'checksum' => sha1("{$partner}|{$direction}|{$hs}|{$sourceName}|{$year}|{$value}"),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (count($buf) >= 2000) {
                    TradeRecord::insert($buf);
                    $count += count($buf);
                    $buf = [];
                }
            }
            if ($buf) {
                TradeRecord::insert($buf);
                $count += count($buf);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            throw $e;
        }
        fclose($handle);
        Country::firstOrCreate(['name' => 'Indonesia']);
        $this->command->info("Dataset dimuat: {$count} baris.");
    }
}
