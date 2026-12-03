<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['contract_id', 'note'])]
class ContractNote extends Model
{
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
