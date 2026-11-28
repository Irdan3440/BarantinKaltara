<?php

namespace App\Services;

use App\Jobs\ProcessSpeciesImageJob;
use App\Models\Species;
use App\Models\SpeciesImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SpeciesService
{
    public function __construct(
        private readonly QrCodeService $qrCodeService
    ) {}

    /**
     * Menyimpan spesies baru beserta foto dan QR Code dalam satu transaksi database.
     *
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $images
     */
    public function createSpecies(array $data, array $images = [], int $primaryIndex = 0): Species
    {
        return DB::transaction(function () use ($data, $images, $primaryIndex): Species {
            $species = Species::create($data);

            $this->storeUploadedImages($species, $images, $primaryIndex);

            // Pastikan QR Code sudah tersedia meskipun observer telah berjalan
            if (! $species->qr_code_path) {
                $qrPath = $this->qrCodeService->generateForSpecies($species);
                $species->forceFill(['qr_code_path' => $qrPath])->saveQuietly();
            }

            return $species->fresh(['tank', 'images', 'primaryImage']);
        });
    }

    /**
     * Memperbarui data spesies, mengelola penambahan/penghapusan foto, serta foto utama.
     *
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $newImages
     * @param array<int, int> $deleteImageIds
     */
    public function updateSpecies(
        Species $species,
        array $data,
        array $newImages = [],
        array $deleteImageIds = [],
        ?int $primaryImageId = null
    ): Species {
        return DB::transaction(function () use ($species, $data, $newImages, $deleteImageIds, $primaryImageId): Species {
            $species->update($data);

            // Hapus gambar yang ditandai untuk dihapus
            if (! empty($deleteImageIds)) {
                $imagesToDelete = $species->images()->whereIn('id', $deleteImageIds)->get();
                foreach ($imagesToDelete as $image) {
                    $this->deleteImageFile($image);
                    $image->delete();
                }
            }

            // Simpan gambar baru jika ada
            $hasExistingPrimary = $species->images()->where('is_primary', true)->exists();
            $this->storeUploadedImages($species, $newImages, $hasExistingPrimary ? -1 : 0);

            // Tetapkan foto utama jika dipilih secara eksplisit
            if ($primaryImageId !== null) {
                $this->setPrimaryImage($species, $primaryImageId);
            } elseif (! $species->images()->where('is_primary', true)->exists()) {
                // Pastikan selalu ada satu foto utama jika koleksi foto tidak kosong
                $firstImage = $species->images()->first();
                if ($firstImage) {
                    $firstImage->update(['is_primary' => true]);
                }
            }

            Cache::forget("species.{$species->slug}");

            return $species->fresh(['tank', 'images', 'primaryImage']);
        });
    }

    /**
     * Melakukan soft-delete spesies dan membersihkan cache halaman publiknya.
     */
    public function deleteSpecies(Species $species): void
    {
        DB::transaction(function () use ($species): void {
            Cache::forget("species.{$species->slug}");
            $species->delete();
        });
    }

    /**
     * Menetapkan salah satu foto sebagai foto utama spesies.
     */
    public function setPrimaryImage(Species $species, int $imageId): void
    {
        $species->images()->update(['is_primary' => false]);
        $species->images()->where('id', $imageId)->update(['is_primary' => true]);
    }

    /**
     * Mengambil daftar peringatan operasional karantina:
     * 1. Spesies observasi/karantina ketat yang telah melewati 14 hari.
     * 2. Spesies observasi/karantina ketat yang belum memiliki log pemeriksaan dalam 24 jam terakhir.
     *
     * @return array{
     *     completed_quarantine: Collection<int, Species>,
     *     overdue_monitoring: Collection<int, Species>,
     *     total_alerts: int
     * }
     */
    public function getQuarantineAlerts(): array
    {
        $activeQuarantine = Species::query()
            ->with(['tank', 'latestLog'])
            ->whereIn('quarantine_status', ['observasi', 'karantina_ketat'])
            ->get();

        $fourteenDaysAgo = now()->subDays(14)->startOfDay();
        $twentyFourHoursAgo = now()->subHours(24);

        $completedQuarantine = $activeQuarantine->filter(
            fn (Species $s): bool => $s->quarantine_start_date !== null
                && $s->quarantine_start_date->lte($fourteenDaysAgo)
        )->values();

        $overdueMonitoring = $activeQuarantine->filter(
            fn (Species $s): bool => $s->latestLog === null
                || $s->latestLog->checked_at->lt($twentyFourHoursAgo)
        )->values();

        $uniqueIds = $completedQuarantine->pluck('id')
            ->merge($overdueMonitoring->pluck('id'))
            ->unique()
            ->count();

        return [
            'completed_quarantine' => $completedQuarantine,
            'overdue_monitoring'   => $overdueMonitoring,
            'total_alerts'         => $uniqueIds,
        ];
    }

    /**
     * Menyimpan file gambar yang diunggah dan mengirim job konversi WebP ke antrean.
     *
     * @param array<int, UploadedFile> $images
     */
    private function storeUploadedImages(Species $species, array $images, int $primaryIndex): void
    {
        foreach (array_values($images) as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $storedPath = $file->store("species/{$species->slug}/raw", 'public');

            $speciesImage = SpeciesImage::create([
                'species_id' => $species->id,
                'image_path' => $storedPath,
                'is_primary' => $index === $primaryIndex,
                'caption'    => "{$species->local_name} ({$species->scientific_name})",
            ]);

            ProcessSpeciesImageJob::dispatch($speciesImage, $storedPath)->afterCommit();
        }
    }

    /**
     * Menghapus berkas fisik gambar dari disk publik.
     */
    private function deleteImageFile(SpeciesImage $image): void
    {
        if ($image->image_path && Storage::disk('public')->exists($image->image_path)) {
            Storage::disk('public')->delete($image->image_path);
        }
    }
}
