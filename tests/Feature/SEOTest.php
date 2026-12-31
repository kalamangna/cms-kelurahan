<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SEOTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_is_accessible(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/xml', $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false);
    }

    public function test_robots_txt_is_accessible(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('User-agent: *');
        $response->assertSee('Sitemap:');
    }

    public function test_homepage_has_meta_tags(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('<title>Pemerintah Kelurahan</title>', false);
        $response->assertSee('<meta name="description" content="Portal resmi Pemerintah Kelurahan. Akses layanan surat, statistik warga, berita, dan dokumen publik.">', false);
        $response->assertSee('<meta property="og:title" content="Pemerintah Kelurahan">', false);
        $response->assertDontSee('&amp;amp;', false);
        $response->assertDontSee('Kelurahan  |', false);
        $response->assertDontSee('Kec. ,', false);
    }

    public function test_homepage_meta_tags_normalize_region_names_when_settings_configured(): void
    {
        Setting::updateOrCreate(['key' => 'village_name'], ['value' => 'Bongki']);
        Setting::updateOrCreate(['key' => 'district_name'], ['value' => 'Sinjai Utara']);
        Setting::updateOrCreate(['key' => 'regency_name'], ['value' => 'Kabupaten Sinjai']);
        View::share('site_settings', Setting::pluck('value', 'key')->toArray());

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('<title>Kelurahan Bongki | Kabupaten Sinjai</title>', false);
        $response->assertSee('<meta name="description" content="Portal resmi Kelurahan Bongki, Kecamatan Sinjai Utara, Kabupaten Sinjai. Akses layanan surat, statistik warga, berita, dan dokumen publik.">', false);
        $response->assertDontSee('Kabupaten Kabupaten', false);
    }

    public function test_secondary_public_pages_normalize_village_title_and_description(): void
    {
        $emptyResponse = $this->get('/profil');
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertSee('<title>Profil Kelurahan | Pemerintah Kelurahan</title>', false);
        $emptyResponse->assertDontSee('| Kelurahan</title>', false);
        $emptyResponse->assertDontSee('pemerintahan Pemerintah', false);
        $emptyResponse->assertDontSee('Pemerintah Kelurahan .', false);

        Setting::updateOrCreate(['key' => 'village_name'], ['value' => 'Kelurahan Bongki']);
        View::share('site_settings', Setting::pluck('value', 'key')->toArray());

        $filledResponse = $this->get('/profil');
        $filledResponse->assertStatus(200);
        $filledResponse->assertSee('<title>Profil Kelurahan | Kelurahan Bongki</title>', false);
        $filledResponse->assertSee('<meta name="description" content="Visi, misi, sejarah, luas wilayah, serta gambaran umum pemerintahan dan kondisi geografis Kelurahan Bongki bagi seluruh warga.">', false);
        $filledResponse->assertSee('<meta property="og:title" content="Profil Kelurahan | Kelurahan Bongki">', false);
    }
}
