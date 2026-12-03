<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['contract_id', 'item_type', 'item_id', 'description', 'quantity', 'price'])]
class ContractDetail extends Model
{
    
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'decimal:2',
        ];
    }
    
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    
}
