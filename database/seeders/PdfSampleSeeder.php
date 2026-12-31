<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Memuat contoh data dari PDF soal (ID 1-8) ke trade_records.
 *
 * Tafsiran yang dilakukan (dokumentasikan karena tabel di PDF ambigu):
 *  - ID 1 dan 3: sel HS Code dan Nilai kosong -> trade_value = null, product_id = null? Tidak:
 *    produk wajib (FK NOT NULL), sehingga baris tanpa HS Code dilewati dengan catatan.
 *    Lihat docs/DATABASE_DESIGN.md bagian "Tafsiran data contoh PDF".
 *  - ID 8 adalah usulan revisi untuk data ID 2 (bukan ID 1): ID 2 adalah pengiriman ulang
 *    (nilai yang sama, sumber yang sama), sedangkan ID 8 memiliki nilai berbeda untuk
 *    kombinasi yang sama dengan ID 2 (Indonesia-China-1511-2024-Export-Trade Map).
 */
class PdfSampleSeeder extends Seeder
{
    public function run(): void
    {
        $idd = Country::firstOrCreate(['name' => 'Indonesia']);
        $chn = Country::firstOrCreate(['name' => 'China']);
        $jpn = Country::firstOrCreate(['name' => 'Japan']);

        $p1511 = Product::firstOrCreate(['hs_code' => '1511'], ['label' => 'Palm oil and its fractions']);
        $p2701 = Product::firstOrCreate(['hs_code' => '2701'], ['label' => 'Coal']);

        $tm = Source::firstOrCreate(['code' => 'TM'], ['name' => 'Trade Map']);
        $uc = Source::firstOrCreate(['code' => 'UC'], ['name' => 'UN Comtrade']);

        $operator = User::where('role', 'operator')->first();
        $verifikator = User::where('role', 'verifikator')->first();

        $base = [
            'submitted_by' => $operator->id,
            'status' => 'approved',
            'is_current' => true,
            'verified_by' => $verifikator->id,
            'verified_at' => now(),
        ];

        // ID 2: Indonesia-China-1511-2024-Export-Trade Map = 850.000
        $id2 = TradeRecord::create($base + [
            'reporter_id' => $idd->id, 'partner_id' => $chn->id, 'product_id' => $p1511->id,
            'source_id' => $tm->id, 'year' => 2024, 'trade_flow' => 'export', 'trade_value' => 850000,
            'checksum' => self::checksum($idd->id, $chn->id, $p1511->id, $tm->id, 2024, 'export', 850000),
        ]);

        // ID 4: Indonesia-Japan-1511-2024-Export = 850.000
        TradeRecord::create($base + [
            'reporter_id' => $idd->id, 'partner_id' => $jpn->id, 'product_id' => $p1511->id,
            'source_id' => $tm->id, 'year' => 2024, 'trade_flow' => 'export', 'trade_value' => 850000,
            'checksum' => self::checksum($idd->id, $jpn->id, $p1511->id, $tm->id, 2024, 'export', 850000),
        ]);

        // ID 5: Indonesia-Japan-1511-2024-Import = 870.000
        TradeRecord::create($base + [
            'reporter_id' => $idd->id, 'partner_id' => $jpn->id, 'product_id' => $p1511->id,
            'source_id' => $tm->id, 'year' => 2024, 'trade_flow' => 'import', 'trade_value' => 870000,
            'checksum' => self::checksum($idd->id, $jpn->id, $p1511->id, $tm->id, 2024, 'import', 870000),
        ]);

        // ID 6 dan 7: tahun 2023
        foreach ([[$chn->id, 150000], [$jpn->id, 700000]] as [$partner, $val]) {
            TradeRecord::create($base + [
                'reporter_id' => $idd->id, 'partner_id' => $partner, 'product_id' => $p2701->id,
                'source_id' => $tm->id, 'year' => 2023, 'trade_flow' => 'export', 'trade_value' => $val,
                'checksum' => self::checksum($idd->id, $partner, $p2701->id, $tm->id, 2023, 'export', $val),
            ]);
        }

        // ID 8: usulan revisi atas ID 2 (880.000) -> versi lama tidak current lagi setelah disetujui
        TradeRecord::create($base + [
            'reporter_id' => $idd->id, 'partner_id' => $chn->id, 'product_id' => $p1511->id,
            'source_id' => $tm->id, 'year' => 2024, 'trade_flow' => 'export', 'trade_value' => 880000,
            'revision_of' => $id2->id,
            'checksum' => self::checksum($idd->id, $chn->id, $p1511->id, $tm->id, 2024, 'export', 880000),
        ]);
        $id2->update(['is_current' => false]);
    }

    public static function checksum(int $reporter, int $partner, ?int $product, int $source, int $year, string $flow, $value): string
    {
        return sha1(implode('|', [$reporter, $partner, $product, $source, $year, $flow, (float) $value]));
    }
}
