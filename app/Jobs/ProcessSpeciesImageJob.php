<?php

namespace App\Jobs;

use App\Models\SpeciesImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

class ProcessSpeciesImageJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    /**
     * Jumlah percobaan ulang maksimum jika pemrosesan gagal.
     */
    public int $tries = 3;

    public function __construct(
        public readonly SpeciesImage $speciesImage,
        public readonly string $sourcePath
    ) {}

    /**
     * Mengubah ukuran foto spesies dan mengonversinya ke format .webp ringan
     * agar halaman detail publik tetap cepat diakses di jaringan seluler.
     */
    public function handle(): void
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($this->sourcePath)) {
            Log::warning("ProcessSpeciesImageJob: File sumber tidak ditemukan di {$this->sourcePath}");
            return;
        }

        $species = $this->speciesImage->species;
        if (! $species) {
            return;
        }

        // Jika ekstensi GD tidak tersedia, pertahankan file asli agar aplikasi tetap berjalan
        if (! extension_loaded('gd')) {
            Log::info('ProcessSpeciesImageJob: Ekstensi GD tidak aktif, melewati konversi WebP.');
            return;
        }

        try {
            $manager = ImageManager::usingDriver(GdDriver::class);
            $absoluteSource = $disk->path($this->sourcePath);

            $image = $manager->decodePath($absoluteSource);
            $image->scaleDown(width: 1200, height: 900);

            $encoded = $image->encodeUsingMediaType('image/webp', quality: 82);
            $targetPath = "species/{$species->slug}/" . Str::uuid() . '.webp';

            $disk->put($targetPath, (string) $encoded);

            $this->speciesImage->update([
                'image_path' => $targetPath,
            ]);

            // Hapus file mentah sementara setelah konversi WebP berhasil
            if ($this->sourcePath !== $targetPath && $disk->exists($this->sourcePath)) {
                $disk->delete($this->sourcePath);
            }

            Cache::forget("species.{$species->slug}");
        } catch (\Throwable $e) {
            Log::error("ProcessSpeciesImageJob gagal mengonversi {$this->sourcePath}: {$e->getMessage()}");
            throw $e;
        }
    }
}
