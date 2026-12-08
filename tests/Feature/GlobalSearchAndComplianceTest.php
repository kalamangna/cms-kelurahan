<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Kelurahan;
use App\Models\KelurahanPotential;
use App\Models\Post;
use App\Models\Service;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchAndComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_page_renders_and_finds_posts_and_services(): void
    {
        $kelurahan = Kelurahan::firstOrCreate(
            ['domain' => 'samaenre.sinjaikab.go.id'],
            [
                'name' => 'Samaenre',
                'slug' => 'samaenre',
                'district_name' => 'Sinjai Tengah',
                'is_active' => true,
            ]
        );
        app(TenantContext::class)->set($kelurahan);

        $category = Category::create(['name' => 'Berita Kelurahan', 'slug' => 'berita-kelurahan']);

        Post::create([
            'category_id' => $category->id,
            'title' => 'Pelatihan Pengelolaan Wisata Mangrove',
            'slug' => 'pelatihan-pengelolaan-wisata-mangrove',
            'content' => 'Kegiatan pelatihan masyarakat pesisir.',
            'published_at' => now()->subDay(),
        ]);

        Service::create([
            'title' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'category' => 'Ekonomi dan Sosial',
            'estimated_time' => '30 menit',
            'description' => 'Layanan penerbitan surat keterangan usaha warga.',
            'requirements' => 'KTP dan Pengantar RT',
            'is_active' => true,
        ]);

        $this->get('http://samaenre.sinjaikab.go.id/cari')
            ->assertOk()
            ->assertSee('Cari');

        $this->get('http://samaenre.sinjaikab.go.id/cari?q=Mangrove')
            ->assertOk()
            ->assertSee('Pelatihan Pengelolaan Wisata Mangrove');

        $this->get('http://samaenre.sinjaikab.go.id/cari?q=Usaha')
            ->assertOk()
            ->assertSee('Surat Keterangan Usaha');
    }

    public function test_homepage_displays_sinergi_program_links_and_layanan_displays_free_notice(): void
    {
        $kelurahan = Kelurahan::firstOrCreate(
            ['domain' => 'samaenre.sinjaikab.go.id'],
            [
                'name' => 'Samaenre',
                'slug' => 'samaenre',
                'district_name' => 'Sinjai Tengah',
                'is_active' => true,
            ]
        );
        app(TenantContext::class)->set($kelurahan);

        Service::create([
            'title' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'category' => 'Kependudukan',
            'estimated_time' => '30 menit',
            'description' => 'Layanan surat domisili warga.',
            'requirements' => 'KTP dan KK',
            'is_active' => true,
        ]);

        $this->get('http://samaenre.sinjaikab.go.id/')
            ->assertOk()
            ->assertSee('Sinergi')
            ->assertSee('Pemkab Sinjai')
            ->assertSee('Cek DPT Online');

        $this->get('http://samaenre.sinjaikab.go.id/layanan')
            ->assertOk()
            ->assertSee('Seluruh layanan administrasi kelurahan tidak dipungut biaya.')
            ->assertSee('Waktu Penyelesaian Layanan')
            ->assertSee('30 menit')
            ->assertSee('Gratis');
    }

    public function test_potensi_page_renders_standardized_categories(): void
    {
        $kelurahan = Kelurahan::firstOrCreate(
            ['domain' => 'samaenre.sinjaikab.go.id'],
            [
                'name' => 'Samaenre',
                'slug' => 'samaenre',
                'district_name' => 'Sinjai Tengah',
                'is_active' => true,
            ]
        );
        app(TenantContext::class)->set($kelurahan);

        KelurahanPotential::create([
            'title' => 'Tambak Udang Vaname',
            'category' => 'Perikanan & Kelautan',
            'description' => 'Budidaya udang vaname pesisir.',
            'is_active' => true,
        ]);

        KelurahanPotential::create([
            'title' => 'Produksi Gula Aren',
            'category' => 'UMKM & Ekonomi Kreatif',
            'description' => 'Olahan gula aren khas kelurahan.',
            'is_active' => true,
        ]);

        $this->get('http://samaenre.sinjaikab.go.id/potensi')
            ->assertOk()
            ->assertSee('Perikanan & Kelautan')
            ->assertSee('UMKM & Ekonomi Kreatif');
    }
}
