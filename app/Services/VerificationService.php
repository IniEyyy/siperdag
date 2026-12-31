<?php

namespace App\Services;

use App\Models\TradeRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Alur status: pending -> approved | rejected.
 * Aturan:
 *  - data yang disetujui menjadi is_current; versi lama (revision_of) dinonaktifkan
 *    hanya pada saat persetujuan (data lama tetap terpublikasi sampai revisi disetujui).
 *  - penolakan wajib beralasan.
 *  - pengaju tidak boleh menyetujui data sendiri.
 */
class VerificationService
{
    public function approve(TradeRecord $record, User $verifier): TradeRecord
    {
        if (! $verifier->isVerifikator()) {
            throw new \DomainException('Hanya verifikator yang dapat menyetujui data.');
        }
        if ($record->submitted_by === $verifier->id) {
            throw new \DomainException('Anda tidak dapat menyetujui data yang Anda ajukan sendiri.');
        }
        if ($record->status !== 'pending') {
            throw new \DomainException('Data ini sudah diproses.');
        }

        return DB::transaction(function () use ($record, $verifier) {
            // Kunci baris agar dua verifikator tidak memproses bersamaan.
            $locked = TradeRecord::whereKey($record->id)->lockForUpdate()->first();
            if ($locked->status !== 'pending') {
                throw new \DomainException('Data ini sudah diproses oleh pengguna lain.');
            }
            $locked->update([
                'status' => 'approved',
                'is_current' => true,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
            ]);
            if ($locked->revision_of) {
                TradeRecord::whereKey($locked->revision_of)->update(['is_current' => false]);
            }
            \App\Models\AuditLog::record('verify.approve', 'TradeRecord', $locked->id, ['status' => 'approved']);

            return $locked;
        });
    }

    public function reject(TradeRecord $record, User $verifier, string $reason): TradeRecord
    {
        if (! $verifier->isVerifikator()) {
            throw new \DomainException('Hanya verifikator yang dapat menolak data.');
        }
        if ($record->submitted_by === $verifier->id) {
            throw new \DomainException('Anda tidak dapat menolak data yang Anda ajukan sendiri.');
        }
        if (trim($reason) === '') {
            throw new \DomainException('Alasan penolakan wajib diisi.');
        }
        if ($record->status !== 'pending') {
            throw new \DomainException('Data ini sudah diproses.');
        }

        $record->update([
            'status' => 'rejected',
            'is_current' => false,
            'rejection_reason' => mb_substr($reason, 0, 500),
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
        \App\Models\AuditLog::record('verify.reject', 'TradeRecord', $record->id, ['status' => 'rejected', 'reason' => $reason]);

        return $record;
    }
}
