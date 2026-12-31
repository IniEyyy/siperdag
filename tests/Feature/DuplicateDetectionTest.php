<?php

namespace Tests\Feature;

use App\Models\Source;
use App\Models\TradeRecord;
use App\Services\DuplicateDetector;
use Tests\TestCase;

/** Kasus 3: deteksi duplikat vs revisi vs beda sumber. */
class DuplicateDetectionTest extends TestCase
{
    private function row(array $overrides = []): array
    {
        $base = TradeRecord::first() ?? $this->record();

        return array_merge([
            'reporter_id' => $base->reporter_id,
            'partner_id' => $base->partner_id,
            'product_id' => $base->product_id,
            'source_id' => $base->source_id,
            'year' => $base->year,
            'trade_flow' => $base->trade_flow,
            'trade_value' => (float) $base->trade_value,
        ], $overrides);
    }

    public function test_upload_ganda_dengan_nilai_sama_terdeteksi_duplikat(): void
    {
        $this->record(['trade_value' => 1000]);

        $result = app(DuplicateDetector::class)->classify($this->row(['trade_value' => 1000]));

        $this->assertSame('duplicate', $result['type']);
    }

    public function test_nilai_berbeda_sumber_sama_terdeteksi_revisi(): void
    {
        $this->record(['trade_value' => 1000]);

        $result = app(DuplicateDetector::class)->classify($this->row(['trade_value' => 1200]));

        $this->assertSame('revision', $result['type']);
        $this->assertNotNull($result['record']);
    }

    public function test_sumber_berbeda_bukan_duplikat(): void
    {
        $this->record(['trade_value' => 1000]);
        $sc = Source::where('code', 'SC')->value('id');

        $result = app(DuplicateDetector::class)->classify($this->row(['source_id' => $sc, 'trade_value' => 999]));

        $this->assertSame('other_source', $result['type']);
    }

    public function test_kombinasi_baru(): void
    {
        $this->record();

        $result = app(DuplicateDetector::class)->classify($this->row(['year' => 2021]));

        $this->assertSame('new', $result['type']);
    }
}
