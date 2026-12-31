<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Ringkasan dashboard di-cache, tetapi cache tidak boleh menyajikan angka lama setelah data berubah. */
class DashboardCacheTest extends TestCase
{
    public function test_cache_dashboard_diperbarui_setelah_data_baru_disetujui(): void
    {
        $operator = $this->user('operator');
        $verifikator = $this->user('verifikator');
        $this->record(['submitted_by' => $operator->id, 'status' => 'approved', 'is_current' => true, 'trade_value' => 100, 'trade_flow' => 'export']);

        $this->actingAs($operator);
        $this->get('/dashboard')->assertOk();
        // Load kedua memakai cache: nilainya harus sama.
        $this->get('/dashboard')->assertOk();

        $this->record(['submitted_by' => $operator->id, 'status' => 'approved', 'is_current' => true, 'trade_value' => 50, 'trade_flow' => 'export']);

        $response = $this->get('/dashboard')->assertOk();
        $response->assertSee('150', false);
    }

    public function test_dashboard_tetap_menampilkan_data_terpublikasi(): void
    {
        $user = $this->user('viewer');
        $this->record(['status' => 'approved', 'is_current' => true, 'trade_value' => 75]);
        $this->record(['status' => 'pending', 'is_current' => false, 'trade_value' => 999]);

        $this->actingAs($user);
        $response = $this->get('/dashboard')->assertOk();
        $response->assertSee('75', false);
        $response->assertDontSee('1.074', false);
    }
}
