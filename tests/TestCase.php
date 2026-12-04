<?php

namespace Tests;

use App\Models\Kelurahan;
use App\Services\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('kelurahans')) {
            $kelurahan = Kelurahan::query()->first() ?? Kelurahan::create([
                'name' => 'Samaenre',
                'slug' => 'samaenre',
                'district_name' => 'Sinjai Tengah',
                'domain' => 'samaenre.sinjaikab.go.id',
                'simpeg_unit_id' => '730735',
                'simpeg_keyword' => 'Samaenre',
                'is_active' => true,
            ]);

            app(TenantContext::class)->set($kelurahan);
            Filament::setTenant($kelurahan, isQuiet: true);
        }
    }
}
