<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nip',
        'email',
        'password',
        'role',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Relationships                                                      */
    /* ------------------------------------------------------------------ */

    /** Spesies yang terakhir diperbarui oleh user ini. */
    public function updatedSpecies(): HasMany
    {
        return $this->hasMany(Species::class, 'updated_by');
    }

    /** Log pemantauan yang dibuat oleh petugas ini. */
    public function monitoringLogs(): HasMany
    {
        return $this->hasMany(MonitoringLog::class);
    }

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                            */
    /* ------------------------------------------------------------------ */

    /** Periksa apakah user adalah superadmin. */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /** Periksa apakah user adalah petugas. */
    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }
}
