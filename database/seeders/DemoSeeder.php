<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh kecil untuk demo di shared hosting.
 * Dataset penuh (5,35 juta baris) tidak cocok untuk hosting bersama:
 * impornya berat dan database hasilnya ratusan MB. Seeder ini membuat
 * ratusan baris yang cukup untuk dashboard, daftar data, verifikasi,
 * audit log, dan asisten data berfungsi. Deterministik dan aman diulang.
 */
class DemoSeeder extends Seeder
{
    private const PARTNERS = [
        'China' => 1.00, 'India' => 0.72, 'Japan' => 0.55, 'Netherlands' => 0.48,
        'United States' => 0.42, 'Spain' => 0.31, 'Pakistan' => 0.26, 'Italy' => 0.18,
    ];

    private const PRODUCTS = [
        '1511' => ['Palm oil and its fractions', 1.00],
        '1513' => ['Palm kernel and coconut oils', 0.62],
        '1207' => ['Oil seeds and oleaginous fruits', 0.28],
        '2306' => ['Oilcake and solid residues', 0.16],
        '0801' => ['Coconuts, Brazil nuts, cashew nuts', 0.09],
    ];

    public function run(): void
    {
        $this->call(UserSeeder::class);

        if (TradeRecord::exists()) {
            $this->command?->warn('trade_records sudah berisi data; DemoSeeder dilewati.');

            return;
        }

        $operator = User::where('role', 'operator')->firstOrFail();
        $verifikator = User::where('role', 'verifikator')->firstOrFail();

        $indonesia = Country::firstOrCreate(['name' => 'Indonesia'], ['iso_code' => 'IDN']);
        $partners = [];
        foreach (array_keys(self::PARTNERS) as $name) {
            $partners[$name] = Country::firstOrCreate(['name' => $name]);
        }
        $products = [];
        foreach (self::PRODUCTS as $code => [$label]) {
            $products[$code] = Product::firstOrCreate(['hs_code' => $code], ['label' => $label]);
        }
        $sumberA = Source::firstOrCreate(['code' => 'SA'], ['name' => 'Sumber A', 'is_active' => true]);
        $sumberB = Source::firstOrCreate(['code' => 'SB'], ['name' => 'Sumber B', 'is_active' => true]);
        $sumberC = Source::firstOrCreate(['code' => 'SC'], ['name' => 'Sumber C', 'is_active' => true]);

        $approved = [
            'status' => 'approved',
            'is_current' => true,
            'verified_by' => $verifikator->id,
            'submitted_by' => $operator->id,
            'verified_at' => now(),
        ];

        foreach ([2021, 2022, 2023, 2024] as $year) {
            foreach (self::PRODUCTS as $hs => [, $weight]) {
                foreach (self::PARTNERS as $partner => $factor) {
                    foreach (['export', 'import'] as $flow) {
                        $value = $this->value($weight, $factor, $year, $flow);
                        TradeRecord::create($approved + [
                            'reporter_id' => $indonesia->id,
                            'partner_id' => $partners[$partner]->id,
                            'product_id' => $products[$hs]->id,
                            'source_id' => $sumberB->id,
                            'year' => $year,
                            'trade_flow' => $flow,
                            'trade_value' => $value,
                            'checksum' => $this->checksum($indonesia->id, $partners[$partner]->id, $products[$hs]->id, $sumberB->id, $year, $flow, $value),
                        ]);
                    }
                }
            }
        }

        // Sumber pembanding untuk panel perbandingan sumber di dashboard.
        foreach ([['China', '1511', 1.05], ['India', '1511', 0.93], ['Netherlands', '1513', 0.88], ['China', '1513', 1.02]] as [$partner, $hs, $scale]) {
            foreach ([2022, 2023, 2024] as $year) {
                $value = round($this->value(self::PRODUCTS[$hs][1], self::PARTNERS[$partner], $year, 'export') * $scale, 2);
                TradeRecord::create($approved + [
                    'reporter_id' => $indonesia->id,
                    'partner_id' => $partners[$partner]->id,
                    'product_id' => $products[$hs]->id,
                    'source_id' => $sumberA->id,
                    'year' => $year,
                    'trade_flow' => 'export',
                    'trade_value' => $value,
                    'checksum' => $this->checksum($indonesia->id, $partners[$partner]->id, $products[$hs]->id, $sumberA->id, $year, 'export', $value),
                ]);
            }
        }

        // Data menunggu verifikasi supaya alur operator -> verifikator bisa dicoba.
        $pending = [
            ['China', '1511', 2024, 'export', 512000000],
            ['India', '1513', 2024, 'import', 74200000],
            ['Japan', '2306', 2023, 'export', 28600000],
        ];
        foreach ($pending as [$partner, $hs, $year, $flow, $value]) {
            $previous = TradeRecord::query()->published()
                ->where('partner_id', $partners[$partner]->id)
                ->where('product_id', $products[$hs]->id)
                ->where('source_id', $sumberB->id)
                ->where('year', $year)
                ->where('trade_flow', $flow)
                ->first();

            TradeRecord::create([
                'status' => 'pending',
                'is_current' => false,
                'reporter_id' => $indonesia->id,
                'partner_id' => $partners[$partner]->id,
                'product_id' => $products[$hs]->id,
                'source_id' => $sumberB->id,
                'year' => $year,
                'trade_flow' => $flow,
                'trade_value' => $value,
                'submitted_by' => $operator->id,
                'revision_of' => $previous?->id,
                'checksum' => $this->checksum($indonesia->id, $partners[$partner]->id, $products[$hs]->id, $sumberB->id, $year, $flow, $value),
            ]);
        }

        // Satu penolakan beralasan untuk halaman audit.
        $rejected = [
            'status' => 'rejected',
            'is_current' => false,
            'reporter_id' => $indonesia->id,
            'partner_id' => $partners['Spain']->id,
            'product_id' => $products['0801']->id,
            'source_id' => $sumberC->id,
            'year' => 2022,
            'trade_flow' => 'export',
            'trade_value' => 5400000,
            'submitted_by' => $operator->id,
            'rejection_reason' => 'Nilai tidak sesuai dengan sumber; baris ganda dengan Sumber B.',
        ];
        $rejected = TradeRecord::create($rejected + [
            'checksum' => $this->checksum($rejected['reporter_id'], $rejected['partner_id'], $rejected['product_id'], $rejected['source_id'], 2022, 'export', 5400000),
        ]);

        AuditLog::create([
            'user_id' => $verifikator->id,
            'action' => 'verify.reject',
            'entity' => 'TradeRecord',
            'entity_id' => $rejected->id,
            'changes' => ['reason' => $rejected->rejection_reason],
            'ip_address' => '127.0.0.1',
        ]);

        app(\App\Services\SummaryService::class)->rebuild();
    }

    private function value(float $productWeight, float $partnerFactor, int $year, string $flow): float
    {
        $yearFactor = [2021 => 0.74, 2022 => 0.91, 2023 => 0.86, 2024 => 1.0][$year] ?? 1.0;
        $flowFactor = $flow === 'export' ? 1.0 : 0.47;

        return round(920000000 * $productWeight * $partnerFactor * $yearFactor * $flowFactor, 2);
    }

    private function checksum(int|string ...$parts): string
    {
        return sha1(implode('|', $parts));
    }
}
