<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Species extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tank_id',
        'slug',
        'local_name',
        'scientific_name',
        'taxonomy',
        'conservation_status',
        'quarantine_status',
        'ideal_water_params',
        'description',
        'biosecurity_notes',
        'specimen_count',
        'quarantine_start_date',
        'qr_code_path',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taxonomy'              => 'array',
            'ideal_water_params'    => 'array',
            'specimen_count'        => 'integer',
            'quarantine_start_date' => 'date',
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Relationships                                                      */
    /* ------------------------------------------------------------------ */

    /** Tangki tempat spesies ini ditampung saat ini. */
    public function tank(): BelongsTo
    {
        return $this->belongsTo(Tank::class);
    }

    /** Petugas terakhir yang mengubah data spesies ini. */
    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Semua gambar yang terkait dengan spesies ini. */
    public function images(): HasMany
    {
        return $this->hasMany(SpeciesImage::class);
    }

    /** Gambar utama (primary) spesies untuk tampilan katalog. */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(SpeciesImage::class)->where('is_primary', true);
    }

    /** Semua log pemantauan harian spesies ini. */
    public function monitoringLogs(): HasMany
    {
        return $this->hasMany(MonitoringLog::class)->orderByDesc('checked_at');
    }

    /** Log pemantauan terbaru (untuk tampilan publik). */
    public function latestLog(): HasOne
    {
        return $this->hasOne(MonitoringLog::class)->latestOfMany('checked_at');
    }

    /* ------------------------------------------------------------------ */
    /*  Scopes                                                             */
    /* ------------------------------------------------------------------ */

    /** Hanya spesies yang aktif (tidak di-soft-delete). */
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotNull('tank_id');
    }

    /** Filter berdasarkan status karantina. */
    public function scopeByQuarantineStatus(\Illuminate\Database\Eloquent\Builder $query, string $status): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('quarantine_status', $status);
    }

    /** Filter berdasarkan jenis air via relasi tangki. */
    public function scopeByWaterType(\Illuminate\Database\Eloquent\Builder $query, string $waterType): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereHas('tank', fn ($q) => $q->where('water_type', $waterType));
    }

    /* ------------------------------------------------------------------ */
    /*  Accessors                                                          */
    /* ------------------------------------------------------------------ */

    /** Label status konservasi dalam Bahasa Indonesia. */
    public function getConservationStatusLabelAttribute(): string
    {
        return match ($this->conservation_status) {
            'dilindungi'       => 'Dilindungi (Permen LHK)',
            'tidak_dilindungi' => 'Tidak Dilindungi',
            'invasif'          => 'Jenis Asing Invasif (JAI)',
            'cites_appendix_1' => 'CITES Appendix I',
            'cites_appendix_2' => 'CITES Appendix II',
            default            => $this->conservation_status,
        };
    }

    /** Label status karantina dalam Bahasa Indonesia. */
    public function getQuarantineStatusLabelAttribute(): string
    {
        return match ($this->quarantine_status) {
            'sehat'           => 'Sehat / Koleksi Pamer',
            'observasi'       => 'Dalam Observasi',
            'karantina_ketat' => 'Karantina Ketat',
            default           => $this->quarantine_status,
        };
    }

    /** Warna badge Tailwind CSS untuk status karantina. */
    public function getQuarantineStatusColorAttribute(): string
    {
        return match ($this->quarantine_status) {
            'sehat'           => 'green',
            'observasi'       => 'yellow',
            'karantina_ketat' => 'red',
            default           => 'gray',
        };
    }

    /** Warna badge Tailwind CSS untuk status konservasi. */
    public function getConservationStatusColorAttribute(): string
    {
        return match ($this->conservation_status) {
            'dilindungi'       => 'red',
            'invasif'          => 'orange',
            'cites_appendix_1' => 'purple',
            'cites_appendix_2' => 'indigo',
            'tidak_dilindungi' => 'green',
            default            => 'gray',
        };
    }

    /** URL publik penuh untuk halaman detail spesies (target QR Code). */
    public function getPublicUrlAttribute(): string
    {
        return url("/spesies/{$this->slug}");
    }

    /** Jumlah hari sejak masa karantina dimulai. */
    public function getQuarantineDaysAttribute(): ?int
    {
        if (! $this->quarantine_start_date) {
            return null;
        }

        return $this->quarantine_start_date->diffInDays(now());
    }
}
