<?php

namespace App\Console\Commands;

use App\Services\SpeciesService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class QuarantineMonitoringCommand extends Command
{
    /**
     * Nama dan signature perintah Artisan.
     */
    protected $signature = 'quarantine:monitor';

    /**
     * Deskripsi perintah Artisan.
     */
    protected $description = 'Memeriksa spesies karantina yang telah melewati 14 hari atau belum memiliki log pemeriksaan dalam 24 jam terakhir.';

    /**
     * Menjalankan pengecekan karantina harian dan menyimpan ringkasan peringatan ke cache dashboard.
     */
    public function handle(SpeciesService $speciesService): int
    {
        $this->info('Memulai pemeriksaan status karantina harian Barantin...');

        $alerts = $speciesService->getQuarantineAlerts();

        Cache::put('admin.quarantine_alerts', [
            'checked_at'                 => now()->toIso8601String(),
            'completed_quarantine_count' => $alerts['completed_quarantine']->count(),
            'overdue_monitoring_count'   => $alerts['overdue_monitoring']->count(),
            'total_alerts'               => $alerts['total_alerts'],
        ], now()->addHours(24));

        if ($alerts['completed_quarantine']->isNotEmpty()) {
            $this->warn('Spesies dengan masa karantina >= 14 hari:');
            $this->table(
                ['Kode Tangki', 'Nama Lokal', 'Nama Ilmiah', 'Status', 'Hari Karantina'],
                $alerts['completed_quarantine']->map(fn ($s) => [
                    $s->tank?->tank_code ?? '-',
                    $s->local_name,
                    $s->scientific_name,
                    $s->quarantine_status_label,
                    ($s->quarantine_days ?? 0) . ' hari',
                ])->toArray()
            );
        }

        if ($alerts['overdue_monitoring']->isNotEmpty()) {
            $this->error('Spesies belum diperiksa dalam 24 jam terakhir:');
            $this->table(
                ['Kode Tangki', 'Nama Lokal', 'Pemeriksaan Terakhir'],
                $alerts['overdue_monitoring']->map(fn ($s) => [
                    $s->tank?->tank_code ?? '-',
                    $s->local_name,
                    $s->latestLog?->checked_at?->diffForHumans() ?? 'Belum pernah diperiksa',
                ])->toArray()
            );
        }

        if ($alerts['total_alerts'] === 0) {
            $this->info('Semua spesies karantina dalam kondisi terpantau dan sesuai jadwal.');
        }

        return self::SUCCESS;
    }
}
