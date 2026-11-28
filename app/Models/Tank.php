<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tank extends Model
{
    use HasFactory;

    protected $fillable = [
        'tank_code',
        'location',
        'water_type',
        'capacity_liters',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity_liters' => 'integer',
            'is_active'       => 'boolean',
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Relationships                                                      */
    /* ------------------------------------------------------------------ */

    /** Daftar spesies yang saat ini ditampung di tangki ini. */
    public function species(): HasMany
    {
        return $this->hasMany(Species::class);
    }

    /* ------------------------------------------------------------------ */
    /*  Scopes                                                             */
    /* ------------------------------------------------------------------ */

    /** Hanya tangki yang aktif/beroperasi. */
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_active', true);
    }

    /* ------------------------------------------------------------------ */
    /*  Accessors                                                          */
    /* ------------------------------------------------------------------ */

    /** Label jenis air dalam Bahasa Indonesia. */
    public function getWaterTypeLabelAttribute(): string
    {
        return match ($this->water_type) {
            'freshwater' => 'Air Tawar',
            'marine'     => 'Air Laut',
            'brackish'   => 'Air Payau',
            default      => $this->water_type,
        };
    }
}
