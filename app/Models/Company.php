<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable(['name', 'user_id', 'location', 'phone', 'uuids'])]
class Company extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected static function booted(): void
    {
        static::creating(function (Company $company): void {
            $company->uuid ??= (string) Str::uuid();
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('type')
            ->withTimestamps();
    }

    public function employees(): BelongsToMany
    {
        return $this->users()->wherePivot('type', 'employee');
    }

    public function representatives(): BelongsToMany
    {
        return $this->users()->wherePivot('type', 'customer');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}
