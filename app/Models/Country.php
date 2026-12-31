<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'iso_code'])]
class Country extends Model
{
    public function exportRecords(): HasMany
    {
        return $this->hasMany(TradeRecord::class, 'reporter_id');
    }
}
