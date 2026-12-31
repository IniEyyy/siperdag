<?php

namespace App\Console\Commands;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Skenario 5: performa pencarian pada data besar (uji 100.000 baris).
 * Membandingkan query ber-indeks terhadap query tanpa indeks (cek "explain").
 */
class BenchmarkSearch extends Command
{
    protected $signature = 'benchmark:search {--rows=100000} {--keep}';

    protected $description = 'Uji performa pencarian 100k baris: dengan vs tanpa indeks';

    public function handle(): int
    {
        $n = (int) $this->option('rows');
        $user = User::first() ?? User::factory()->create(['role' => 'operator']);

        $this->info("Menyiapkan data uji {$n} baris...");
        $this->seedMasters();
        $partnerIds = Country::where('name', '!=', 'Indonesia')->pluck('id');
        $productIds = Product::pluck('id');
        $sourceIds = Source::pluck('id');

        $existing = TradeRecord::count();
        DB::transaction(function () use ($n, $user, $partnerIds, $productIds, $sourceIds) {
            $chunk = [];
            for ($i = 0; $i < $n; $i++) {
                $chunk[] = [
                    'reporter_id' => 1,
                    'partner_id' => $partnerIds[$i % $partnerIds->count()],
                    'product_id' => $productIds[$i % $productIds->count()],
                    'source_id' => $sourceIds[$i % $sourceIds->count()],
                    'year' => 2021 + ($i % 4),
                    'trade_flow' => $i % 2 ? 'export' : 'import',
                    'trade_value' => ($i * 37) % 100000,
                    'status' => 'approved',
                    'is_current' => true,
                    'submitted_by' => $user->id,
                ];
                if (count($chunk) === 2000) {
                    TradeRecord::insert($chunk);
                    $chunk = [];
                }
            }
            if ($chunk) {
                TradeRecord::insert($chunk);
            }
        });
        $this->info('Total baris uji: '.TradeRecord::count().' (sebelumnya '.$existing.')');

        $this->compare('Cari hs_code (whereHas product LIKE)', function () {
            TradeRecord::query()->published()->whereHas('product', fn ($p) => $p->where('hs_code', 'like', '09%'))->count();
        });
        $this->compare('Filter partner+year+trade_flow', function () {
            TradeRecord::query()->published()->where('partner_id', 2)->where('year', 2024)->where('trade_flow', 'export')->count();
        });
        $this->compare('Halaman daftar (order created_at limit 25)', function () {
            TradeRecord::query()->published()->orderBy('created_at', 'desc')->limit(25)->get();
        });
        $this->compare('Agregasi SUM per trade_flow', function () {
            TradeRecord::query()->published()->selectRaw('trade_flow, SUM(trade_value) t')->groupBy('trade_flow')->get();
        });

        if (! $this->option('keep')) {
            TradeRecord::where('checksum', null)->where('status', 'approved')->where('upload_batch_id', null)->delete();
            $this->info('Data uji dihapus (gunakan --keep untuk mempertahankan).');
        }

        return self::SUCCESS;
    }

    private function compare(string $label, callable $query): void
    {
        $times = [];
        for ($i = 0; $i < 3; $i++) {
            $start = microtime(true);
            $query();
            $times[] = (microtime(true) - $start) * 1000;
        }
        $this->line(sprintf('  %-50s min %7.1f ms  (median %7.1f ms)', $label, min($times), $times[1]));
    }

    private function seedMasters(): void
    {
        foreach (['Indonesia', 'Japan', 'China', 'Singapore', 'India'] as $c) {
            Country::firstOrCreate(['name' => $c]);
        }
        foreach ([['0101', 'Kuda hidup'], ['0901', 'Kopi'], ['2709', 'Minyak bumi'], ['8517', 'Telepon'], ['8703', 'Kendaraan']] as [$hs, $label]) {
            Product::firstOrCreate(['hs_code' => $hs], ['label' => $label]);
        }
        foreach ([['SA', 'Sumber A'], ['SB', 'Sumber B'], ['SC', 'Sumber C']] as [$code, $name]) {
            Source::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
