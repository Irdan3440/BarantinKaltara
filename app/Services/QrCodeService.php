<?php

namespace App\Services;

use App\Models\Species;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    /**
     * Direktori penyimpanan file QR Code di disk 'public'.
     */
    private const STORAGE_DIR = 'qrcodes';

    /**
     * Membuat atau memperbarui file QR Code SVG untuk spesies tertentu
     * yang mengarah ke halaman detail publik `/spesies/{slug}`.
     */
    public function generateForSpecies(Species $species): string
    {
        $url = url("/spesies/{$species->slug}");
        $relativePath = self::STORAGE_DIR . "/{$species->slug}.svg";

        $svgContent = QrCode::format('svg')
            ->size(320)
            ->margin(2)
            ->errorCorrection('H')
            ->color(11, 57, 84) // Primary Deep Sea (#0B3954)
            ->backgroundColor(255, 255, 255)
            ->generate($url);

        Storage::disk('public')->put($relativePath, (string) $svgContent);

        return $relativePath;
    }

    /**
     * Menghapus file QR Code lama dan membuat yang baru (misalnya saat slug berubah).
     */
    public function regenerateForSpecies(Species $species, ?string $oldPath = null): string
    {
        if ($oldPath !== null && $oldPath !== '') {
            $this->delete($oldPath);
        }

        return $this->generateForSpecies($species);
    }

    /**
     * Menghapus file QR Code dari storage publik jika ada.
     */
    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Mengambil konten SVG mentah untuk keperluan unduhan atau pratinjau inline.
     */
    public function getSvgContent(Species $species): string
    {
        if ($species->qr_code_path && Storage::disk('public')->exists($species->qr_code_path)) {
            return (string) Storage::disk('public')->get($species->qr_code_path);
        }

        $path = $this->generateForSpecies($species);
        $species->forceFill(['qr_code_path' => $path])->saveQuietly();

        return (string) Storage::disk('public')->get($path);
    }
}
