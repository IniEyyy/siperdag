<?php

namespace Tests\Feature;

use App\Models\TradeRecord;
use App\Services\VerificationService;
use Tests\TestCase;

/** Kasus 2: alur verifikasi dan aturan "tidak boleh menyetujui data sendiri". */
class VerificationFlowTest extends TestCase
{
    public function test_pengaju_tidak_dapat_menyetujui_data_sendiri(): void
    {
        $verifikator = $this->user('verifikator');
        $record = $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $verifikator->id]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('tidak dapat menyetujui data yang Anda ajukan sendiri');

        app(VerificationService::class)->approve($record, $verifikator);
    }

    public function test_penyetujuan_mempublikasikan_data_dan_menonaktifkan_versi_lama(): void
    {
        $operator = $this->user('operator');
        $verifikator = $this->user('verifikator');
        $lama = $this->record(['submitted_by' => $operator->id, 'status' => 'approved', 'is_current' => true]);
        $revisi = $this->record([
            'submitted_by' => $operator->id, 'status' => 'pending', 'is_current' => false,
            'revision_of' => $lama->id, 'trade_value' => 1500,
        ]);

        app(VerificationService::class)->approve($revisi, $verifikator);

        $this->assertSame('approved', $revisi->fresh()->status);
        $this->assertTrue($revisi->fresh()->is_current);
        $this->assertFalse($lama->fresh()->is_current, 'versi lama harus tidak lagi is_current setelah revisi disetujui');
        $this->assertDatabaseHas('audit_logs', ['action' => 'verify.approve', 'entity_id' => $revisi->id]);
    }

    public function test_penolakan_wajib_beralasan(): void
    {
        $operator = $this->user('operator');
        $verifikator = $this->user('verifikator');
        $record = $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $operator->id]);

        $this->expectException(\DomainException::class);
        app(VerificationService::class)->reject($record, $verifikator, '   ');
    }

    public function test_data_yang_sudah_diproses_tidak_dapat_disetujui_lagi(): void
    {
        $operator = $this->user('operator');
        $verifikator = $this->user('verifikator');
        $record = $this->record(['status' => 'approved', 'is_current' => true, 'submitted_by' => $operator->id]);

        $this->expectException(\DomainException::class);
        app(VerificationService::class)->approve($record, $verifikator);
    }

    public function test_endpoint_approve_mengubah_status_lewat_http(): void
    {
        $operator = $this->user('operator');
        $verifikator = $this->user('verifikator');
        $record = $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $operator->id]);

        $this->actingAs($verifikator)->post("/verification/{$record->id}/approve")->assertRedirect();

        $this->assertSame('approved', $record->fresh()->status);
    }

    public function test_halaman_verifikasi_tidak_menampilkan_tombol_untuk_data_sendiri(): void
    {
        $verifikator = $this->user('verifikator');
        $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $verifikator->id]);

        $this->actingAs($verifikator)->get('/verification')
            ->assertOk()
            ->assertSee('Tidak dapat diverifikasi oleh Anda')
            ->assertDontSee('action="'.route('verification.approve', TradeRecord::first()).'"', false);
    }
}
