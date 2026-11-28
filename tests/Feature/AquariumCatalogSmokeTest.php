<?php

namespace Tests\Feature;

use App\Models\Species;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AquariumCatalogSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_and_login_pages_render_successfully(): void
    {
        $this->seed();

        $this->get('/')->assertOk()->assertSee('Arwana Super Red');
        $this->get('/spesies/arwana-super-red')->assertOk()->assertSee('Scleropages formosus');
        $this->get('/login')->assertOk()->assertSee('Masuk Sistem Karantina');
    }

    public function test_authenticated_admin_pages_and_ai_agent_work(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();
        $species = Species::firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard Operasional');

        $this->actingAs($admin)
            ->get('/admin/spesies')
            ->assertOk()
            ->assertSee($species->local_name);

        $this->actingAs($admin)
            ->get('/admin/spesies/create')
            ->assertOk();

        $this->actingAs($admin)
            ->get("/admin/spesies/{$species->id}/edit")
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/tangki')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/monitoring')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/monitoring/create')
            ->assertOk();

        $this->actingAs($admin)
            ->postJson('/admin/spesies/ai-autofill', ['query' => 'Scleropages formosus'])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.conservation_status', 'cites_appendix_1');

        $this->actingAs($admin)
            ->get("/admin/spesies/{$species->id}/qr-download")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }
}
