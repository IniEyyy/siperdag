<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Kasus 5: unggah file lewat alur validasi -> impor. */
class UploadFlowTest extends TestCase
{
    private const CSV = "reporter,partner,hs_code,year,trade_flow,trade_value,source\n"
        ."Indonesia,Japan,0901,2024,export,1000,SB\n"
        ."Indonesia,Japan,0901,2024,export,1000,SB\n"
        ."Indonesia,China,0101,2023,import,500,SA\n"
        ."Indonesia,China,0101,abc,import,500,SA\n";

    public function test_unggah_file_sama_dua_kali_ditolak(): void
    {
        $operator = $this->user('operator');
        $this->seedMasters();
        $contents = self::CSV;

        $this->actingAs($operator)->post('/uploads/validate', ['file' => $this->csv($contents)])->assertOk();
        $this->actingAs($operator)->post('/uploads', ['tmp_path' => $this->tmpPath($contents)])->assertRedirect();
        $this->assertSame(1, \App\Models\UploadBatch::count());

        $this->actingAs($operator)->post('/uploads/validate', ['file' => $this->csv($contents)])
            ->assertOk()->assertSee('sudah pernah');
    }

    public function test_impor_menghasilkan_pending_dan_melewati_duplikat_dalam_file(): void
    {
        $operator = $this->user('operator');
        $this->seedMasters();
        $contents = self::CSV;

        $res = $this->actingAs($operator)->post('/uploads/validate', ['file' => $this->csv($contents)]);
        $res->assertOk()->assertSee('Hasil Validasi File');

        $this->actingAs($operator)->post('/uploads', ['tmp_path' => $this->tmpPath($contents)])->assertRedirect('/verification');

        // 4 baris: 1 valid, 1 duplikat (baris ganda dalam file), 1 valid, 1 tidak valid (tahun abc).
        $this->assertSame(2, \App\Models\TradeRecord::pending()->count());
        $this->assertSame(0, \App\Models\TradeRecord::where('status', 'approved')->count());
        $this->assertSame(2, \App\Models\UploadBatch::first()->valid_rows);
        $this->assertSame(1, \App\Models\UploadBatch::first()->invalid_rows);
    }

    public function test_tmp_path_di_luar_folder_uploads_ditolak(): void
    {
        $operator = $this->user('operator');
        $this->seedMasters();

        // File CSV valid ditaruh di luar folder uploads; traversal tidak boleh membacanya.
        file_put_contents(storage_path('app/private/sneaky.csv'), self::CSV);

        $this->actingAs($operator)
            ->post('/uploads', ['tmp_path' => '../sneaky.csv'])
            ->assertSessionHasErrors();

        $this->assertSame(0, \App\Models\UploadBatch::count());
    }

    public function test_file_tanpa_kolom_wajib_ditolak(): void
    {
        $operator = $this->user('operator');
        $this->seedMasters();

        $this->actingAs($operator)->post('/uploads/validate', ['file' => $this->csv("a,b,c\n1,2,3\n")])
            ->assertOk()->assertSee('Kolom wajib tidak ditemukan');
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
