<?php

namespace Tests\Feature;

use App\Models\Species;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpeciesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_species_generates_slug_qr_code_and_audit_trail(): void
    {
        Storage::fake('public');
        $this->seed();

        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();
        $tank = Tank::firstOrFail();

        $response = $this->actingAs($admin)->post('/admin/spesies', [
            'tank_id'               => $tank->id,
            'local_name'            => 'Ikan Cupang Alam',
            'scientific_name'       => 'Betta hendra',
            'conservation_status'   => 'dilindungi',
            'quarantine_status'     => 'observasi',
            'specimen_count'        => 4,
            'quarantine_start_date' => now()->toDateString(),
            'taxonomy'              => [
                'kingdom' => 'Animalia',
                'phylum'  => 'Chordata',
                'class'   => 'Actinopterygii',
                'order'   => 'Anabantiformes',
                'family'  => 'Osphronemidae',
                'genus'   => 'Betta',
                'species' => 'Betta hendra',
            ],
            'ideal_water_params'    => [
                'min_temp' => 24.0,
                'max_temp' => 28.0,
                'min_ph'   => 5.5,
                'max_ph'   => 6.8,
                'salinity' => 'freshwater',
            ],
            'description'       => 'Cupang alam endemik Kalimantan Tengah.',
            'biosecurity_notes' => 'Perlu karantina standar 14 hari.',
        ]);

        $species = Species::where('local_name', 'Ikan Cupang Alam')->firstOrFail();
        $response->assertRedirect(route('admin.species.edit', $species));

        $this->assertSame('ikan-cupang-alam', $species->slug);
        $this->assertSame($admin->id, $species->updated_by);
        $this->assertSame('qrcodes/ikan-cupang-alam.svg', $species->qr_code_path);
        Storage::disk('public')->assertExists('qrcodes/ikan-cupang-alam.svg');
    }

    public function test_updating_local_name_regenerates_slug_qr_and_clears_cache(): void
    {
        Storage::fake('public');
        $this->seed();

        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();
        $species = Species::where('slug', 'arwana-super-red')->firstOrFail();

        Cache::put('species.arwana-super-red', $species, 600);

        $this->actingAs($admin)->put("/admin/spesies/{$species->id}", [
            'tank_id'             => $species->tank_id,
            'local_name'          => 'Arwana Merah Kalimantan',
            'scientific_name'     => $species->scientific_name,
            'conservation_status' => $species->conservation_status,
            'quarantine_status'   => $species->quarantine_status,
            'specimen_count'      => $species->specimen_count,
        ])->assertRedirect();

        $species->refresh();

        $this->assertSame('arwana-merah-kalimantan', $species->slug);
        $this->assertFalse(Cache::has('species.arwana-super-red'));
        Storage::disk('public')->assertMissing('qrcodes/arwana-super-red.svg');
        Storage::disk('public')->assertExists('qrcodes/arwana-merah-kalimantan.svg');
    }

    public function test_soft_deleting_species_archives_record_and_clears_cache(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();
        $species = Species::where('slug', 'arwana-super-red')->firstOrFail();

        Cache::put('species.arwana-super-red', $species, 600);

        $this->actingAs($admin)
            ->delete("/admin/spesies/{$species->id}")
            ->assertRedirect(route('admin.species.index'));

        $this->assertSoftDeleted('species', ['id' => $species->id]);
        $this->assertFalse(Cache::has('species.arwana-super-red'));
    }

    public function test_qr_print_sheet_renders_all_active_species(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/spesies/qr-print')
            ->assertOk()
            ->assertSee('Lembar Cetak Stiker QR Code Akuarium')
            ->assertSee('Arwana Super Red')
            ->assertSee('<svg', false);
    }
}
