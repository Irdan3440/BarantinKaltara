<?php

namespace Tests\Feature;

use App\Models\Species;
use App\Models\Tank;
use App\Models\User;
use App\Services\SpeciesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TankAndMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_delete_tank_that_still_has_species(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();
        $occupiedTank = Tank::has('species')->firstOrFail();

        $this->actingAs($admin)
            ->delete("/admin/tangki/{$occupiedTank->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tanks', ['id' => $occupiedTank->id]);
    }

    public function test_can_create_and_delete_empty_tank(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();

        $this->actingAs($admin)->post('/admin/tangki', [
            'tank_code'       => 'AQ-99',
            'location'        => 'Lantai 2 — Ruang Baru',
            'water_type'      => 'brackish',
            'capacity_liters' => 400,
            'is_active'       => true,
        ])->assertRedirect(route('admin.tanks.index'));

        $tank = Tank::where('tank_code', 'AQ-99')->firstOrFail();

        $this->actingAs($admin)
            ->delete("/admin/tangki/{$tank->id}")
            ->assertRedirect(route('admin.tanks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tanks', ['id' => $tank->id]);
    }

    public function test_storing_monitoring_log_invalidates_species_public_cache(): void
    {
        $this->seed();
        $petugas = User::where('role', 'petugas')->firstOrFail();
        $species = Species::where('slug', 'arwana-super-red')->firstOrFail();

        Cache::put('species.arwana-super-red', $species, 600);

        $this->actingAs($petugas)->post('/admin/monitoring', [
            'species_id'  => $species->id,
            'temperature' => 27.8,
            'ph_level'    => 7.0,
            'condition'   => 'sehat',
            'notes'       => 'Pemeriksaan rutin pagi.',
        ])->assertRedirect(route('admin.monitoring.index'));

        $this->assertFalse(Cache::has('species.arwana-super-red'));
        $this->assertDatabaseHas('monitoring_logs', [
            'species_id'  => $species->id,
            'user_id'     => $petugas->id,
            'temperature' => 27.8,
        ]);
    }

    public function test_quarantine_monitoring_command_detects_overdue_or_completed_quarantine(): void
    {
        $this->seed();

        $alerts = app(SpeciesService::class)->getQuarantineAlerts();

        // Kura-kura Moncong Babi di seeder memiliki quarantine_start_date = 16 hari lalu
        $this->assertGreaterThanOrEqual(1, $alerts['completed_quarantine']->count());

        $this->artisan('quarantine:monitor')
            ->assertSuccessful();

        $this->assertTrue(Cache::has('admin.quarantine_alerts'));
    }
}
