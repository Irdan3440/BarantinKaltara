<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'species_id',
        'user_id',
        'temperature',
        'ph_level',
        'condition',
        'notes',
        'checked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'ph_level'    => 'decimal:1',
            'checked_at'  => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Relationships                                                      */
    /* ------------------------------------------------------------------ */

    /** Spesies yang diperiksa pada log ini. */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    /** Petugas yang melakukan pemeriksaan. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* ------------------------------------------------------------------ */
    /*  Accessors                                                          */
    /* ------------------------------------------------------------------ */

    /** Label kondisi kesehatan dalam Bahasa Indonesia. */
    public function getConditionLabelAttribute(): string
    {
        return match ($this->condition) {
            'sehat' => 'Sehat',
            'lemas' => 'Lemas',
            'sakit' => 'Sakit',
            'mati'  => 'Mati',
            default => $this->condition,
        };
    }

    /** Warna badge Tailwind CSS untuk kondisi kesehatan. */
    public function getConditionColorAttribute(): string
    {
        return match ($this->condition) {
            'sehat' => 'green',
            'lemas' => 'yellow',
            'sakit' => 'orange',
            'mati'  => 'red',
            default => 'gray',
        };
    }
}
