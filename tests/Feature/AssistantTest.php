<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Asisten menjawab tiap intent tanpa error dan hanya memakai data terpublikasi. */
class AssistantTest extends TestCase
{
    public function test_asisten_menjawab_semua_intent_tanpa_error(): void
    {
        $this->record(['year' => 2023, 'trade_value' => 100]);
        $this->record(['year' => 2024, 'trade_value' => 150]);

        $this->actingAs($this->user('viewer'));
        $answerable = [
            'Produk apa yang pertumbuhan ekspornya tertinggi?',
            'Ringkas data perdagangan yang tersedia.',
            'Bagaimana neraca perdagangan Indonesia?',
            'Negara mana saja yang datanya tersedia?',
            'Berapa nilai ekspor ke Jepang pada 2024?',
        ];
        // "Beda sumber" pada data satu sumber tetap terjawab: "tidak ada perbedaan" adalah jawabannya.
        $this->post('/assistant', ['question' => 'Apakah terdapat perbedaan nilai antar sumber?'])
            ->assertOk()->assertSee('Tidak ditemukan perbedaan antar-sumber')->assertSee('Jawaban');

        foreach ($answerable as $question) {
            $this->post('/assistant', ['question' => $question])->assertOk()->assertSee('Jawaban');
        }
    }

    public function test_pertumbuhan_mengabaikan_data_belum_terpublikasi(): void
    {
        $this->record(['year' => 2023, 'trade_value' => 100]);
        $this->record(['year' => 2024, 'trade_value' => 150]);
        $this->record(['year' => 2024, 'trade_value' => 9999, 'status' => 'pending', 'is_current' => false]);

        $this->actingAs($this->user('viewer'));
        $response = $this->post('/assistant', ['question' => 'Produk apa yang pertumbuhan ekspornya tertinggi?'])->assertOk();

        $response->assertSee('0901 (50,0%)', false);
        $response->assertDontSee('9999', false);
    }
}
