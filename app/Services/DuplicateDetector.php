<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Product;
use App\Models\Source;
use App\Models\TradeRecord;

/**
 * Mendeteksi kemungkinan duplikasi sebelum penyimpanan.
 * Tiga jenis yang dibedakan:
 *  - duplikat persis   : kombinasi + nilai + sumber sama (mis. file yang sama diunggah ulang)
 *  - beda sumber       : kombinasi sama, nilai berbeda, sumber berbeda (bukan duplikat)
 *  - revisi            : kombinasi + sumber sama, nilai berbeda dari versi terpublikasi
 */
class DuplicateDetector
{
    public function classify(array $row): array
    {
        $base = TradeRecord::query()
            ->where('reporter_id', $row['reporter_id'])
            ->where('partner_id', $row['partner_id'])
            ->where('product_id', $row['product_id'])
            ->where('year', $row['year'])
            ->where('trade_flow', $row['trade_flow']);

        $sameSource = (clone $base)->where('source_id', $row['source_id'])->whereNull('revision_of')->get();

        if ($sameSource->contains(fn ($r) => (float) $r->trade_value === (float) $row['trade_value'])) {
            return ['type' => 'duplicate', 'message' => 'Duplikat persis: data dengan nilai dan sumber sama sudah ada.', 'record' => $sameSource->first()];
        }
        if ($sameSource->isNotEmpty()) {
            return ['type' => 'revision', 'message' => 'Revisi: nilai berbeda untuk sumber yang sama.', 'record' => $sameSource->first()];
        }
        $otherSource = (clone $base)->where('source_id', '!=', $row['source_id'])->exists();
        if ($otherSource) {
            return ['type' => 'other_source', 'message' => 'Sumber berbeda: bukan duplikat, nilai antar sumber perlu dibandingkan.', 'record' => null];
        }

        return ['type' => 'new', 'message' => 'Baru.', 'record' => null];
    }
}
