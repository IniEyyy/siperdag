<?php

namespace App\Policies;

use App\Models\TradeRecord;
use App\Models\User;

class TradeRecordPolicy
{
    /** Semua role boleh melihat data yang sudah disetujui (viewer hanya ini). */
    public function view(User $user, TradeRecord $record): bool
    {
        return $record->status === 'approved'
            || $user->isVerifikator()
            || ($user->isOperator() && $record->submitted_by === $user->id);
    }

    /** Operator membuat data baru. */
    public function create(User $user): bool
    {
        return $user->isOperator();
    }

    /** Operator mengajukan revisi atas data yang sudah terpublikasi. */
    public function update(User $user, TradeRecord $record): bool
    {
        return $user->isOperator() && $record->status === 'approved';
    }

    /**
     * Data yang diajukan sendiri tidak boleh disetujui sendiri (ketentuan 2C.a).
     */
    public function verify(User $user, TradeRecord $record): bool
    {
        return $user->isVerifikator()
            && $record->status === 'pending'
            && $record->submitted_by !== $user->id;
    }
}
