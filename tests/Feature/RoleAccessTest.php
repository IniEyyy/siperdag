<?php

namespace Tests\Feature;

use App\Models\TradeRecord;
use App\Models\User;
use Tests\TestCase;

/** Kasus 1: kontrol akses berbasis role (viewer/operator/verifikator). */
class RoleAccessTest extends TestCase
{
    public function test_viewer_dapat_melihat_data_tetapi_tidak_dapat_menulis(): void
    {
        $viewer = $this->user('viewer');
        $this->record(['submitted_by' => $this->user('operator')->id]);

        $this->actingAs($viewer)->get('/records')->assertOk();
        $this->actingAs($viewer)->get('/records/create')->assertForbidden();
        $this->actingAs($viewer)->get('/verification')->assertForbidden();
        $this->actingAs($viewer)->get('/uploads')->assertForbidden();
    }

    public function test_operator_dapat_membuat_data_tetapi_tidak_dapat_memverifikasi(): void
    {
        $operator = $this->user('operator');
        $this->seedMasters();

        $this->actingAs($operator)->get('/records/create')->assertOk();
        $this->actingAs($operator)->get('/verification')->assertForbidden();
    }

    public function test_verifikator_tidak_dapat_membuat_data(): void
    {
        $verifikator = $this->user('verifikator');

        $this->actingAs($verifikator)->get('/verification')->assertOk();
        $this->actingAs($verifikator)->get('/records/create')->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/records')->assertRedirect('/login');
    }

    public function test_viewer_tidak_melihat_data_pending_di_daftar(): void
    {
        $viewer = $this->user('viewer');
        $operator = $this->user('operator');
        $this->record(['status' => 'pending', 'is_current' => false, 'submitted_by' => $operator->id]);

        $this->actingAs($viewer)->get('/records')->assertOk()->assertDontSee('0101');
    }
}
