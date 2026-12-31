<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Seeder demo harus cukup untuk semua halaman utama tanpa butuh dataset penuh. */
class DemoSeederTest extends TestCase
{
    public function test_seeder_demo_mengisi_data_untuk_dashboard_dan_verifikasi(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);

        $this->assertGreaterThan(100, \App\Models\TradeRecord::query()->published()->count());
        $this->assertSame(3, \App\Models\TradeRecord::pending()->count());
        $this->assertSame(1, \App\Models\TradeRecord::where('status', 'rejected')->count());

        $operator = $this->user('viewer');
        $this->actingAs($operator)->get('/dashboard')->assertOk()->assertSee('Sumber B');
        $this->actingAs($operator)->get('/records')->assertOk();
        $this->actingAs($operator)->get('/assistant')->assertOk();
        $this->actingAs($operator)->post('/assistant', ['question' => 'negara mitra terbesar'])->assertOk();
    }

    public function test_seeder_demo_tidak_menggandakan_data_bila_dijalankan_ulang(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $first = \App\Models\TradeRecord::count();

        $this->seed(\Database\Seeders\DemoSeeder::class);

        $this->assertSame($first, \App\Models\TradeRecord::count());
    }

    public function test_verifikator_bisa_menyetujui_data_pending_hasil_seeder(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $verifikator = \App\Models\User::where('role', 'verifikator')->firstOrFail();
        $pending = \App\Models\TradeRecord::pending()->firstOrFail();

        $this->actingAs($verifikator)
            ->post("/verification/{$pending->id}/approve")
            ->assertRedirect();

        $this->assertSame('approved', $pending->fresh()->status);
    }
}
