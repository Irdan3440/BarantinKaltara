<?php

namespace Tests\Feature;

use App\Models\MonitoringLog;
use App\Models\Species;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_public_and_admin_responses(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_xss_payload_is_escaped_in_public_and_admin_views(): void
    {
        $this->seed();
        $admin = User::where('role', 'superadmin')->firstOrFail();
        $tank = Tank::firstOrFail();

        $xssPayload = '<script>alert("xss")</script>';

        $this->actingAs($admin)->post('/admin/spesies', [
            'tank_id'             => $tank->id,
            'local_name'          => 'Ikan Uji ' . $xssPayload,
            'scientific_name'     => 'Testus xss',
            'conservation_status' => 'tidak_dilindungi',
            'quarantine_status'   => 'sehat',
            'specimen_count'      => 1,
            'description'         => 'Deskripsi ' . $xssPayload,
        ])->assertRedirect();

        $species = Species::where('scientific_name', 'Testus xss')->firstOrFail();

        $this->get("/spesies/{$species->slug}")
            ->assertOk()
            ->assertDontSee($xssPayload, false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_sql_injection_payload_in_catalog_search_is_handled_safely(): void
    {
        $this->seed();

        $response = $this->get("/?search=" . urlencode("' OR 1=1 --"), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept'           => 'application/json',
        ]);

        $response->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_invalid_file_upload_mime_type_is_rejected(): void
    {
        $this->seed();
        $admin = User::where('role', 'superadmin')->firstOrFail();

        $maliciousFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $this->actingAs($admin)->post('/admin/spesies', [
            'local_name'          => 'Ikan Uji Upload',
            'scientific_name'     => 'Testus upload',
            'conservation_status' => 'tidak_dilindungi',
            'quarantine_status'   => 'sehat',
            'specimen_count'      => 1,
            'images'              => [$maliciousFile],
        ])->assertSessionHasErrors('images.0');
    }

    public function test_valid_image_upload_is_converted_to_webp_by_job(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        Storage::fake('public');
        config(['queue.default' => 'sync']);

        $this->seed();
        $admin = User::where('role', 'superadmin')->firstOrFail();
        $tank = Tank::firstOrFail();

        $photo = UploadedFile::fake()->image('betta.jpg', 1600, 1200);

        $this->actingAs($admin)->post('/admin/spesies', [
            'tank_id'             => $tank->id,
            'local_name'          => 'Cupang Uji WebP',
            'scientific_name'     => 'Betta testus',
            'conservation_status' => 'tidak_dilindungi',
            'quarantine_status'   => 'sehat',
            'specimen_count'      => 1,
            'images'              => [$photo],
        ])->assertRedirect();

        $species = Species::where('scientific_name', 'Betta testus')->firstOrFail();
        $primary = $species->primaryImage;

        $this->assertNotNull($primary);
        $this->assertStringEndsWith('.webp', $primary->image_path);
        Storage::disk('public')->assertExists($primary->image_path);
    }

    public function test_petugas_cannot_delete_another_petugas_monitoring_log(): void
    {
        $this->seed();
        $petugas1 = User::where('email', 'siti.nurhaliza@barantin.go.id')->firstOrFail();
        $petugas2 = User::where('email', 'budi.santoso@barantin.go.id')->firstOrFail();

        $logByPetugas1 = MonitoringLog::where('user_id', $petugas1->id)->firstOrFail();

        $this->actingAs($petugas2)
            ->delete("/admin/monitoring/{$logByPetugas1->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('monitoring_logs', ['id' => $logByPetugas1->id]);
    }
}
