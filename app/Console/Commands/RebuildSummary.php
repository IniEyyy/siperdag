<?php

namespace App\Console\Commands;

use App\Services\SummaryService;
use Illuminate\Console\Command;

/**
 * Hitung ulang tabel ringkasan dashboard dari trade_records terpublikasi.
 * Diperlukan setelah impor massal (insert tanpa event) atau bila angka dicurigai tidak sinkron.
 */
class RebuildSummary extends Command
{
    protected $signature = 'summary:rebuild';

    protected $description = 'Hitung ulang tabel ringkasan dashboard dari data terpublikasi';

    public function handle(SummaryService $sum): int
    {
        $start = microtime(true);
        $sum->rebuild();
        $this->info(sprintf('Ringkasan dihitung ulang dalam %.1f detik.', microtime(true) - $start));

        return self::SUCCESS;
    }
}
