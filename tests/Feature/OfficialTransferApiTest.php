<?php

namespace Tests\Feature;

use App\Models\Kelurahan;
use App\Models\Official;
use Database\Seeders\KelurahanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialTransferApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
        config(['services.monitoring.token' => 'secret-transfer-token']);
    }

    public function test_transfer_and_revoke_official_endpoints_respect_token_and_avoid_duplicates(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();

        Official::create([
            'kelurahan_id' => $samaenre->id,
            'name' => 'SUPARMI, S.E.',
            'position' => 'Lurah',
            'level' => 1,
            'order' => 1,
            'source' => 'simpeg',
        ]);

        // Entri manual tanpa NIP dengan nama dasar yang sama harus ter-link, bukan diduplikasi
        $manual = Official::create([
            'kelurahan_id' => $samaenre->id,
            'name' => 'Nurcahaya',
            'position' => 'Penata Layanan Operasional',
            'level' => 5,
            'order' => 0,
            'source' => 'manual',
        ]);

        $this->withHeaders(['X-Monitoring-Key' => 'wrong'])
            ->postJson('http://'.$samaenre->domain.'/api/v1/internal/officials/transfer', [])
            ->assertUnauthorized();

        $this->withHeaders(['X-Monitoring-Key' => 'secret-transfer-token'])
            ->postJson('http://'.$samaenre->domain.'/api/v1/internal/officials/transfer', [
                'nip' => '199601152025212089',
                'name' => 'NURCAHAYA, S.Pd.',
                'position' => 'Penata Layanan Operasional',
                'level' => 5,
            ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'official_id' => $manual->id]);

        $this->assertSame(2, Official::where('kelurahan_id', $samaenre->id)->count());
        $manual->refresh();
        $this->assertSame('199601152025212089', $manual->nip);
        $this->assertSame('kecamatan', $manual->source);

        // Revoke harus men-soft-delete pegawai tersebut
        $this->withHeaders(['X-Monitoring-Key' => 'secret-transfer-token'])
            ->postJson('http://'.$samaenre->domain.'/api/v1/internal/officials/revoke', [
                'nip' => '199601152025212089',
            ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'revoked' => true]);

        $this->assertSoftDeleted('officials', ['id' => $manual->id]);
    }
}
