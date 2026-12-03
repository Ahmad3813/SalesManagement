<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable(['type', 'final_price', 'status', 'description', 'user_id', 'company_id', 'submission_uuid'])]
class Contract extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $hidden = ['customer_care_payload'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_price' => 'decimal:2',
            'customer_care_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contractDetails(): HasMany
    {
        return $this->hasMany(ContractDetail::class);
    }

    public function contractNotes(): HasMany
    {
        return $this->hasMany(ContractNote::class);
    }
}
