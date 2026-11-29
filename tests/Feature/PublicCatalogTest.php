<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_supports_ajax_search_and_filters(): void
    {
        $this->seed();

        // Pencarian AJAX berdasarkan nama ilmiah
        $response = $this->get('/?search=Scleropages', [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept'           => 'application/json',
        ]);

        $response->assertOk()
            ->assertJsonPath('total', 1);

        $this->assertStringContainsString('Arwana Super Red', $response->json('html'));

        // Filter jenis perairan air laut
        $marineResponse = $this->get('/?water_type=marine', [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept'           => 'application/json',
        ]);

        $marineResponse->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_public_species_detail_caches_data_and_displays_complete_info(): void
    {
        $this->seed();
        Cache::flush();

        $response = $this->get('/spesies/arwana-super-red');

        $response->assertOk()
            ->assertSee('Arwana Super Red')
            ->assertSee('Scleropages formosus')
            ->assertSee('Osteoglossidae')
            ->assertSee('CITES Appendix I')
            ->assertSee('AQ-01');

        $this->assertTrue(Cache::has('species.arwana-super-red'));

        // Request kedua (cache HIT) juga harus berhasil tanpa error serialisasi kelas
        $this->get('/spesies/arwana-super-red')
            ->assertOk()
            ->assertSee('Arwana Super Red');
    }

    public function test_unknown_species_slug_returns_404(): void
    {
        $this->get('/spesies/spesies-tidak-ada')->assertNotFound();
    }
}
