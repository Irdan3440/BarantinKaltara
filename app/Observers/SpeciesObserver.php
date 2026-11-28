<?php

namespace App\Observers;

use App\Models\Species;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SpeciesObserver
{
    public function __construct(
        private readonly QrCodeService $qrCodeService
    ) {}

    /**
     * Sebelum record dibuat: buat slug unik dan catat petugas pengubah.
     */
    public function creating(Species $species): void
    {
        if (empty($species->slug)) {
            $species->slug = $this->generateUniqueSlug($species->local_name);
        }

        if (Auth::check() && empty($species->updated_by)) {
            $species->updated_by = Auth::id();
        }
    }

    /**
     * Setelah record dibuat: generate QR Code pertama kali.
     */
    public function created(Species $species): void
    {
        $qrPath = $this->qrCodeService->generateForSpecies($species);

        $species->forceFill(['qr_code_path' => $qrPath])->saveQuietly();
    }

    /**
     * Sebelum record diperbarui: perbarui slug jika nama lokal berubah & catat audit trail.
     */
    public function updating(Species $species): void
    {
        if ($species->isDirty('local_name') && ! $species->isDirty('slug')) {
            $species->slug = $this->generateUniqueSlug($species->local_name, $species->id);
        }

        if (Auth::check()) {
            $species->updated_by = Auth::id();
        }
    }

    /**
     * Setelah record diperbarui: bersihkan cache publik & regenerate QR jika slug berubah.
     */
    public function updated(Species $species): void
    {
        if ($species->wasChanged('slug')) {
            $oldSlug = $species->getOriginal('slug');
            if (is_string($oldSlug) && $oldSlug !== '') {
                Cache::forget("species.{$oldSlug}");
            }

            $oldQrPath = $species->getOriginal('qr_code_path');
            $newQrPath = $this->qrCodeService->regenerateForSpecies(
                $species,
                is_string($oldQrPath) ? $oldQrPath : null
            );

            $species->forceFill(['qr_code_path' => $newQrPath])->saveQuietly();
        }

        Cache::forget("species.{$species->slug}");
    }

    /**
     * Saat record dihapus (soft-delete): bersihkan cache halaman publik.
     */
    public function deleted(Species $species): void
    {
        Cache::forget("species.{$species->slug}");
    }

    /**
     * Saat record dipulihkan dari soft-delete: bersihkan cache halaman publik.
     */
    public function restored(Species $species): void
    {
        Cache::forget("species.{$species->slug}");
    }

    /**
     * Menghasilkan slug unik termasuk memeriksa record yang sudah di-soft-delete.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        while (
            Species::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
