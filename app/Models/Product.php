<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['hs_code', 'label'])]
class Product extends Model
{
    public function records(): HasMany
    {
        return $this->hasMany(TradeRecord::class);
    }
}
