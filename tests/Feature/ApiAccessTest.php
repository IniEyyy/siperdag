<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Kasus 4: akses API.
 * GET bersifat publik (read-only, hanya data terpublikasi); POST memakai auth sesi
 * dan hanya operator yang boleh menulis.
 */
class ApiAccessTest extends TestCase
{
    public function test_get_publik_mengembalikan_json_dan_hanya_data_terpublikasi(): void
    {
        $operator = $this->user('operator');
        $this->record(['status' => 'approved', 'is_current' => true, 'submitted_by' => $operator->id]);
        $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $operator->id, 'trade_value' => 777]);

        $res = $this->getJson('/api/trade-records');
        $res->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertCount(1, $res->json('data'));
    }

    public function test_get_detail_data_pending_404(): void
    {
        $record = $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $this->user('operator')->id]);

        $this->getJson("/api/trade-records/{$record->id}")->assertNotFound();
    }

    public function test_post_tanpa_login_ditolak_401_json_bukan_redirect(): void
    {
        $this->postJson('/api/trade-records')->assertUnauthorized();
    }

    public function test_post_oleh_viewer_ditolak_403(): void
    {
        $viewer = $this->user('viewer');

        $this->actingAs($viewer)->postJson('/api/trade-records')->assertForbidden();
    }

    public function test_post_oleh_operator_diterima_202(): void
    {
        $operator = $this->user('operator');

        $this->actingAs($operator)->postJson('/api/trade-records')->assertStatus(202);
    }

    public function test_api_publik_dibatasi_rate_limit(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/trade-records')->assertOk();
        }

        $this->getJson('/api/trade-records')->assertStatus(429);
    }

    public function test_filter_api_berdasarkan_negara_dan_tahun(): void
    {
        $operator = $this->user('operator');
        $this->record(['submitted_by' => $operator->id, 'year' => 2024]);
        $this->record(['submitted_by' => $operator->id, 'year' => 2023]);

        $this->getJson('/api/trade-records?partner=Japan&year=2024')->assertOk()->assertJsonPath('meta.total', 1);
    }
}
