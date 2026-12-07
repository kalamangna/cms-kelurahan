<?php

namespace Tests\Feature;

use App\Models\Kelurahan;
use App\Models\Official;
use App\Services\SimpegService;
use App\Services\TenantContext;
use Database\Seeders\KelurahanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimpegSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
    }

    public function test_sync_for_kelurahan_filters_normalizes_encrypts_nik_and_preserves_manual_data(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();

        $tenantContext = app(TenantContext::class);
        $tenantContext->set($samaenre);

        Official::create([
            'name' => 'Kepala Lingkungan Manual',
            'position' => 'Kepala Lingkungan Talle-Talle',
            'level' => 4,
            'order' => 10,
            'source' => 'manual',
        ]);

        Official::create([
            'nip' => '198001012005011001',
            'name' => 'Lurah Lama',
            'position' => 'Lurah Samaenre',
            'rank' => 'Penata Tk. I, III/d',
            'photo' => 'officials/existing-lurah.webp',
            'level' => 1,
            'order' => 1,
            'source' => 'simpeg',
        ]);

        $tenantContext->reset();

        Http::fake([
            'https://apps.sinjaikab.go.id/api/pegawai/get_pegawai*' => Http::response([
                [
                    'nip' => '198001012005011001',
                    'nik' => '7307050101800001',
                    'nama' => 'Andi Lurah, S.STP',
                    'jabatan_nama' => 'Lurah   samaenre',
                    'jabatan_grup' => 'Kelurahan samaenre',
                    'jabatan_jenis_eselon' => 'IV.a',
                    'jabatan_status_id' => 1,
                    'jabatan_id' => '100',
                    'jabatan_atasan_id' => '99',
                    'pangkat_nama' => 'Penata',
                    'pangkat_golruang' => 'III/c',
                    'npwp' => '1234567890',
                    'rekening' => '9999999999',
                    'password' => 'secret',
                ],
                [
                    'nip' => '198505052010012002',
                    'nik' => '7307050505850002',
                    'nama' => 'Siti Seklur, S.Sos',
                    'jabatan_nama' => 'Sekretaris Lurah Samaenre Kec Sinjai Tengah',
                    'jabatan_grup' => 'Kelurahan samaenre',
                    'jabatan_jenis_eselon' => 'IV.b',
                    'jabatan_status_id' => 1,
                    'jabatan_id' => '101',
                    'jabatan_atasan_id' => '100',
                    'pangkat_nama' => 'Penata Muda Tk. I',
                    'pangkat_golruang' => 'III/b',
                ],
                [
                    'nip' => '199001012015011003',
                    'nik' => '7307050101900003',
                    'nama' => 'Budi Kasi, S.IP',
                    'jabatan_nama' => 'Kepala  seksi pelayanan umum kelurahan Samaenre',
                    'jabatan_grup' => 'Kelurahan samaenre',
                    'jabatan_jenis_eselon' => 'IV.b',
                    'jabatan_status_id' => 1,
                    'jabatan_id' => '102',
                    'jabatan_atasan_id' => '100',
                    'pangkat_nama' => 'Penata Muda',
                    'pangkat_golruang' => 'III/a',
                ],
                [
                    'nip' => '199202022019011004',
                    'nik' => '7307050202920004',
                    'nama' => 'Rahmat Staf',
                    'jabatan_nama' => 'Pengadministrasi Perkantoran',
                    'jabatan_grup' => 'Kepala  seksi pelayanan umum kelurahan Samaenre',
                    'jabatan_jenis_eselon' => null,
                    'jabatan_status_id' => 1,
                    'jabatan_id' => '103',
                    'jabatan_atasan_id' => '102',
                    'pangkat_nama' => 'Pengatur',
                    'pangkat_golruang' => 'II/c',
                ],
                [
                    'nip' => '197501012000011099',
                    'nik' => '7307050101750099',
                    'nama' => 'Camat Sinjai Tengah',
                    'jabatan_nama' => 'Camat Sinjai Tengah',
                    'jabatan_grup' => 'KANTOR KECAMATAN SINJAI TENGAH',
                    'jabatan_jenis_eselon' => 'III.a',
                    'jabatan_status_id' => 1,
                    'jabatan_id' => '99',
                ],
            ], 200),
        ]);

        $summary = app(SimpegService::class)->syncForKelurahan($samaenre);

        $this->assertSame(4, $summary['synced']);
        $this->assertSame(0, $summary['deactivated']);

        $tenantContext->set($samaenre);

        $lurah = Official::where('nip', '198001012005011001')->firstOrFail();
        $seklur = Official::where('nip', '198505052010012002')->firstOrFail();
        $kasi = Official::where('nip', '199001012015011003')->firstOrFail();
        $staf = Official::where('nip', '199202022019011004')->firstOrFail();
        $manual = Official::where('source', 'manual')->firstOrFail();

        $this->assertSame('Lurah', $lurah->position);
        $this->assertSame('Sekretaris Kelurahan', $seklur->position);
        $this->assertSame('Kepala Seksi Pelayanan Umum', $kasi->position);
        $simpegService = app(SimpegService::class);
        $this->assertSame(
            'Pengolah Data dan Informasi',
            $simpegService->normalizePosition('Pengolah Data Dan Informasi Seksi Pembangunan Dan Pemberdayaan Kelurahan Lappa', 'Lappa')
        );
        $this->assertSame(
            'Kepala Seksi Pembangunan dan Pemberdayaan Masyarakat',
            $simpegService->normalizePosition('Kepala Seksi Pembangunan dan Pemberdayan Masyarakat Kelurahan Lamatti Rilau Kec Sinjai Utara', 'Lamatti Rilau')
        );
        $this->assertSame(
            'Kepala Seksi Pelayanan Umum',
            $simpegService->normalizePosition('Kepala Seksi Pelayanaan Umum Kantor Kelurahan Lamatti Rilau', 'Lamatti Rilau')
        );
        $this->assertSame(
            'Kepala Seksi Pembangunan dan Pemberdayaan Masyarakat',
            $simpegService->normalizePosition('Kepala Seksi Pembengunan dan Pemberdayaan Masyarakat Kelurahan Pasir Putih', 'Pasir Putih')
        );
        $this->assertSame('Kepala Seksi Pemerintahan', $simpegService->normalizePosition('Kepala Seksi Pemerintahan Kantor Sangiasseri', 'Sangiasseri'));
        $this->assertSame('Penelaah Teknis Kebijakan', $simpegService->normalizePosition('Penelaah tehnis Kebijakan'));
        $this->assertSame('Pengolah Data dan Informasi', $simpegService->normalizePosition('Pengelolah data dan informasi'));

        // Uji normalisasi nama (uppercase), gelar, dan pangkat ASN
        $this->assertSame('Suparmi, S.E.', $simpegService->normalizeName('SUPARMI, SE.'));
        $this->assertSame('Suriani', $simpegService->normalizeName('SURIANI.'));
        $this->assertSame('A. Oja Indrawati, S.Pd., M.Si.', $simpegService->normalizeName('A.OJA INDRAWATI, S.Pd.,M.Si'));
        $this->assertSame('Andi Ade Mulawansyah, S.E.', $simpegService->normalizeName('ANDI ADE MULAWANSYAH.SE'));
        $this->assertSame('Wahid Nasrum, S.Sos.', $simpegService->normalizeName('WAHID NASRUM.S.Sos'));
        $this->assertSame('Ratnawati, S.IP.', $simpegService->normalizeName('RATNAWATI S.IP.'));
        $this->assertSame('Firman, S.Kep., Ns.', $simpegService->normalizeName('FIRMAN, S.Kep. Ns'));
        $this->assertSame('Ahmad Zulfikar, S.Ak.', $simpegService->normalizeName('AHMAD ZULFIKAR S. Ak'));
        $this->assertSame('Budi, S.Pd., M.Si.', $simpegService->normalizeName('BUDI S.Pd M.Si'));
        $this->assertSame('Hj. Andi Kurniati, S.Pi., M.Si.', $simpegService->normalizeName('Hj.andi Kurniati, S.Pi.M.Si'));
        $this->assertSame('Drs. Muh. Akbar Juhamran, AP., M.H.', $simpegService->normalizeName('Drs. Muh. Akbar Juhamran, AP.MH'));
        $this->assertSame('A. Adityawarman Atma Poetra, S.STP., M.Adm.KP.', $simpegService->normalizeName('A. ADITYAWARMAN ATMA POETRA, S.STP., M.Adm.KP'));
        $this->assertSame('Penata Muda Tk. I, III/b', $simpegService->normalizeRank('Penata Muda Tk. 1', 'III/b'));

        $this->assertSame('Penata Tk. I, III/d', $lurah->rank);
        $this->assertNull($seklur->rank);
        $this->assertSame(1, $lurah->level);
        $this->assertSame('officials/existing-lurah.webp', $lurah->photo);
        $this->assertNull($lurah->nik);
        $this->assertArrayNotHasKey('nik', $lurah->toArray());
        $this->assertNull(DB::table('officials')->where('id', $lurah->id)->value('nik'));

        $this->assertSame($lurah->id, $seklur->parent_id);
        $this->assertSame($lurah->id, $kasi->parent_id);
        $this->assertSame($kasi->id, $staf->parent_id);
        $this->assertSame('Kepala Lingkungan Talle-Talle', $manual->position);
        $this->assertNull(Official::where('nip', '197501012000011099')->first());

        $tenantContext->reset();

        $this->get('http://samaenre.sinjaikab.go.id/aparatur')
            ->assertOk()
            ->assertSee('Andi Lurah, S.STP.')
            ->assertSee('Penata Tk. I, III/d')
            ->assertSee('19800101 200501 1 001')
            ->assertDontSee('7307050101800001');
    }

    public function test_sync_all_kelurahans_batches_http_requests_by_kecamatan_unit_id(): void
    {
        Http::fake([
            'https://apps.sinjaikab.go.id/api/pegawai/get_pegawai*' => Http::response([], 200),
        ]);

        $results = app(SimpegService::class)->syncAllKelurahans();

        $this->assertCount(13, $results);

        // 13 kelurahan tersebar di 7 kecamatan induk -> hanya boleh 7 HTTP request
        Http::assertSentCount(7);
    }
}
