<?php

namespace Tests\Feature;

use App\Models\TradeRecord;
use Tests\TestCase;

/** Mode demo publik: unggahan dibatasi jumlah baris agar aman di shared hosting. */
class DemoModeTest extends TestCase
{
    private const CSV = "reporter,partner,hs_code,year,trade_flow,trade_value,source\n"
        ."Indonesia,Japan,0901,2024,export,1000,SB\n"
        ."Indonesia,China,0101,2023,import,500,SA\n"
        ."Indonesia,China,0101,2022,import,400,SA\n";

    public function test_unggahan_melebihi_batas_demo_ditolak_di_langkah_validasi(): void
    {
        config(['demo.enabled' => true, 'demo.upload_max_rows' => 2]);
        $operator = $this->user('operator');
        $this->seedMasters();

        $this->actingAs($operator)
            ->post('/uploads/validate', ['file' => $this->csv(self::CSV)])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, \App\Models\UploadBatch::count());
    }

    public function test_unggahan_melebihi_batas_demo_ditolak_saat_impor(): void
    {
        config(['demo.enabled' => true, 'demo.upload_max_rows' => 2]);
        $operator = $this->user('operator');
        $this->seedMasters();

        $this->actingAs($operator)
            ->post('/uploads', ['tmp_path' => $this->tmpPath(self::CSV)])
            ->assertRedirect('/uploads')
            ->assertSessionHasErrors('file');

        $this->assertSame(0, TradeRecord::count());
    }

    public function test_unggahan_di_bawah_batas_demo_tetap_diproses(): void
    {
        config(['demo.enabled' => true, 'demo.upload_max_rows' => 2]);
        $operator = $this->user('operator');
        $this->seedMasters();
        $csv = "reporter,partner,hs_code,year,trade_flow,trade_value,source\n"
            ."Indonesia,Japan,0901,2024,export,1000,SB\n"
            ."Indonesia,China,0101,2023,import,500,SA\n";

        $this->actingAs($operator)->post('/uploads/validate', ['file' => $this->csv($csv)])->assertOk();
        $this->actingAs($operator)->post('/uploads', ['tmp_path' => $this->tmpPath($csv)])->assertRedirect('/verification');

        $this->assertSame(2, TradeRecord::pending()->count());
    }

    public function test_tanpa_mode_demo_batas_tidak_berlaku(): void
    {
        config(['demo.enabled' => false, 'demo.upload_max_rows' => 2]);
        $operator = $this->user('operator');
        $this->seedMasters();

        $this->actingAs($operator)->post('/uploads/validate', ['file' => $this->csv(self::CSV)])->assertOk();
    }

    public function test_halaman_unggah_tanpa_mode_demo_tidak_menampilkan_batas(): void
    {
        config(['demo.enabled' => false]);
        $operator = $this->user('operator');

        $this->actingAs($operator)->get('/uploads')->assertOk()->assertDontSee('Mode demo: unggahan dibatasi');
    }

    public function test_halaman_unggah_menampilkan_batas_demo(): void
    {
        config(['demo.enabled' => true, 'demo.upload_max_rows' => 500]);
        $operator = $this->user('operator');

        $this->actingAs($operator)->get('/uploads')->assertOk()->assertSee('Mode demo')->assertSee('500');
    }

    private function csv(string $content): \Illuminate\Http\UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'up').'.csv';
        file_put_contents($path, $content);

        return new \Illuminate\Http\UploadedFile($path, 'data.csv', 'text/csv', null, true);
    }

    private function tmpPath(string $content): string
    {
        $name = 'uploads/'.hash('sha256', $content).'.csv';
        @mkdir(storage_path('app/private/uploads'), 0777, true);
        file_put_contents(storage_path('app/private/'.$name), $content);

        return $name;
    }
}
