<?php

namespace Tests\Feature;

use App\Models\Kelurahan;
use App\Models\KelurahanPotential;
use App\Models\Lingkungan;
use App\Services\TenantContext;
use Database\Seeders\KelurahanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LingkunganDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
    }

    public function test_profil_displays_lingkungan_rt_rw_directory_and_respects_privacy_toggle(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();
        $tenantContext = app(TenantContext::class);

        $tenantContext->set($samaenre);
        Lingkungan::create([
            'name' => 'Talle-Talle',
            'head_name' => 'Andi Baso',
            'head_phone' => '081111111111',
            'total_rt' => 4,
            'total_rw' => 2,
            'show_public_contacts' => true,
            'rt_rw_directory' => [
                ['role' => 'Ketua RW 01', 'name' => 'Muh. Yusuf', 'phone' => '082222222222'],
            ],
        ]);

        Lingkungan::create([
            'name' => 'Kassi',
            'head_name' => 'H. Darwis',
            'head_phone' => '083333333333',
            'total_rt' => 3,
            'total_rw' => 1,
            'show_public_contacts' => false,
            'rt_rw_directory' => [
                ['role' => 'Ketua RT 001', 'name' => 'Rahmat', 'phone' => '084444444444'],
            ],
        ]);

        $tenantContext->set($balangnipa);
        Lingkungan::create([
            'name' => 'Larea-Rea',
            'head_name' => 'Baharuddin',
            'head_phone' => '085555555555',
            'total_rt' => 5,
            'total_rw' => 2,
            'show_public_contacts' => true,
        ]);

        $tenantContext->reset();

        $response = $this->get('http://samaenre.sinjaikab.go.id/profil');

        $response->assertOk()
            ->assertSee('Talle-Talle')
            ->assertSee('Andi Baso')
            ->assertSee('081111111111')
            ->assertSee('Ketua RW 01')
            ->assertSee('Muh. Yusuf')
            ->assertSee('082222222222')
            ->assertSee('Kassi')
            ->assertSee('H. Darwis')
            ->assertSee('Ketua RT 001')
            ->assertSee('Rahmat')
            ->assertDontSee('083333333333')
            ->assertDontSee('084444444444')
            ->assertDontSee('Larea-Rea')
            ->assertDontSee('Baharuddin');
    }

    public function test_potensi_page_isolates_kelurahan_potentials(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();
        $tenantContext = app(TenantContext::class);

        $tenantContext->set($samaenre);
        KelurahanPotential::create([
            'title' => 'Agrowisata Samaenre',
            'category' => 'Pariwisata',
            'description' => '<p>Potensi wisata Samaenre.</p>',
            'is_active' => true,
        ]);

        $tenantContext->set($balangnipa);
        KelurahanPotential::create([
            'title' => 'Sentra Niaga Balangnipa',
            'category' => 'UMKM',
            'description' => '<p>Potensi niaga Balangnipa.</p>',
            'is_active' => true,
        ]);

        $tenantContext->reset();

        $this->get('http://samaenre.sinjaikab.go.id/potensi')
            ->assertOk()
            ->assertSee('Agrowisata Samaenre')
            ->assertDontSee('Sentra Niaga Balangnipa');
    }
}
