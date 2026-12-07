<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Kelurahan;
use App\Models\Service;
use App\Models\Setting;
use App\Services\TenantContext;
use Database\Seeders\KelurahanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitKelurahanCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
    }

    public function test_init_single_kelurahan_isolates_settings_categories_and_services(): void
    {
        $this->artisan('kelurahan:init', ['slug' => 'samaenre'])
            ->assertSuccessful();

        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();
        $tenantContext = app(TenantContext::class);

        $tenantContext->set($samaenre);
        $this->assertSame('Samaenre', Setting::where('key', 'village_name')->value('value'));
        $this->assertSame('Sinjai Tengah', Setting::where('key', 'district_name')->value('value'));
        $this->assertSame(2, Category::count());
        $this->assertSame(18, Service::count());

        $tenantContext->set($balangnipa);
        $this->assertNull(Setting::where('key', 'village_name')->value('value'));
        $this->assertSame(0, Category::count());
        $this->assertSame(0, Service::count());

        $tenantContext->reset();
    }

    public function test_init_all_provisions_all_13_kelurahans_idempotently(): void
    {
        $this->artisan('kelurahan:init', ['--all' => true])
            ->assertSuccessful();

        // Jalankan ulang untuk memastikan idempoten
        $this->artisan('kelurahan:init', ['--all' => true])
            ->assertSuccessful();

        $this->assertSame(13 * 18, Service::withoutGlobalScope('kelurahan')->whereNotNull('kelurahan_id')->count());
        $this->assertSame(13 * 2, Category::withoutGlobalScope('kelurahan')->whereNotNull('kelurahan_id')->count());
    }
}
