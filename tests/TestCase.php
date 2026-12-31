<?php

namespace Tests;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\After;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
    }

    protected function tearDown(): void
    {
        @unlink($this->uploadTmpPath());
        parent::tearDown();
    }

    #[After]
    public function cleanStorage(): void
    {
        // File sementara hasil upload validasi tidak boleh ikut tersimpan di storage asli.
        $dir = storage_path('app/private/uploads');
        if (is_dir($dir)) {
            foreach (glob($dir.'/*') as $f) {
                @unlink($f);
            }
        }
        @unlink(storage_path('app/private/sneaky.csv'));
    }

    protected function uploadTmpPath(): string
    {
        return storage_path('app/private/uploads');
    }

    protected function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function seedMasters(): void
    {
        Country::insert([
            ['name' => 'Indonesia', 'iso_code' => 'IDN'],
            ['name' => 'Japan', 'iso_code' => 'JPN'],
            ['name' => 'China', 'iso_code' => 'CHN'],
        ]);
        Product::insert([
            ['hs_code' => '0101', 'label' => 'Kuda, keledai hidup'],
            ['hs_code' => '0901', 'label' => 'Kopi'],
        ]);
        Source::insert([
            ['code' => 'SA', 'name' => 'Sumber A', 'is_active' => true],
            ['code' => 'SB', 'name' => 'Sumber B', 'is_active' => true],
            ['code' => 'SC', 'name' => 'Sumber C', 'is_active' => true],
        ]);
    }

    protected function record(array $overrides = []): TradeRecord
    {
        $this->seedMastersOnce();

        return TradeRecord::create(array_merge([
            'reporter_id' => Country::where('name', 'Indonesia')->value('id'),
            'partner_id' => Country::where('name', 'Japan')->value('id'),
            'product_id' => Product::where('hs_code', '0901')->value('id'),
            'source_id' => Source::where('code', 'SB')->value('id'),
            'year' => 2024,
            'trade_flow' => 'export',
            'trade_value' => 1000,
            'status' => 'approved',
            'is_current' => true,
            'submitted_by' => User::factory()->create(['role' => 'operator'])->id,
        ], $overrides));
    }

    private bool $mastersSeeded = false;

    private function seedMastersOnce(): void
    {
        if (! $this->mastersSeeded) {
            $this->seedMasters();
            $this->mastersSeeded = true;
        }
    }
}
