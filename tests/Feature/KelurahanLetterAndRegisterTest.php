<?php

namespace Tests\Feature;

use App\Models\Kelurahan;
use App\Models\Official;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Services\LetterDocumentService;
use App\Services\LetterRegisterExportService;
use App\Services\TenantContext;
use App\Support\LetterTemplatePresets;
use Database\Seeders\KelurahanSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelurahanLetterAndRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
    }

    public function test_seeds_18_kelurahan_services_without_desa_terminology(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        app(TenantContext::class)->set($samaenre);

        $this->seed(ServiceSeeder::class);

        $this->assertSame(18, Service::count());

        foreach (LetterTemplatePresets::standardCatalog() as $preset) {
            $this->assertStringNotContainsString('Kepala Desa', $preset['letter_template']);
            $this->assertStringNotContainsString('PEMERINTAH DESA', $preset['letter_template']);
        }
    }

    public function test_renders_kelurahan_header_and_asn_tte_specimen_and_snapshots_on_sign(): void
    {
        Storage::fake('local');
        config(['bsre.mock' => true]);

        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        app(TenantContext::class)->set($samaenre);

        Setting::create(['key' => 'village_name', 'value' => 'Samaenre']);
        Setting::create(['key' => 'district_name', 'value' => 'Sinjai Tengah']);
        Setting::create(['key' => 'regency_name', 'value' => 'Kabupaten Sinjai']);
        Setting::create(['key' => 'tte_village_code', 'value' => 'SMR']);

        $this->seed(ServiceSeeder::class);
        $service = Service::firstOrFail();

        $signer = Official::create([
            'name' => 'Andi Lurah, S.STP',
            'position' => 'Lurah Samaenre',
            'nip' => '198001012005011001',
            'nik' => '7307050101800001',
            'rank' => 'Penata, III/c',
            'level' => 1,
            'order' => 1,
            'source' => 'simpeg',
        ]);

        $request = ServiceRequest::create([
            'ticket_number' => 'KEL-2026-0001',
            'nik' => '7307051010950001',
            'name' => 'Warga Pemohon',
            'phone' => '081234567890',
            'service_id' => $service->id,
            'status' => 'Diproses',
            'signer_official_id' => $signer->id,
            'signer_name' => $signer->name,
            'signer_position' => $signer->position,
            'signer_nip' => $signer->nip,
            'signer_rank' => $signer->rank,
            'signer_mandate' => 'a.n. Lurah Samaenre',
        ]);

        $docService = app(LetterDocumentService::class);
        $html = $docService->renderHtml($request, true, 'verify-token-123', '400.12.2/001/SMR/2026');

        $this->assertStringContainsString('KELURAHAN SAMAENRE', $html);
        $this->assertStringNotContainsString('PEMERINTAH DESA', $html);
        $this->assertStringContainsString('a.n. Lurah Samaenre', $html);
        $this->assertStringContainsString('Penata, III/c', $html);
        $this->assertStringContainsString('NIP 19800101 200501 1 001', $html);

        // Pass empty NIK to verify auto-fallback to $signer->nik
        $signed = $docService->signWithBsre($request, $signer, '', 'valid-passphrase');

        $this->assertSame(ServiceRequest::TTE_SIGNED, $signed->tte_status);
        $this->assertSame('198001012005011001', $signed->signer_nip);
        $this->assertSame('Penata, III/c', $signed->signer_rank);
        $this->assertSame('730705******0001', $signed->signer_nik_masked);
        $this->assertStringContainsString('service-requests/samaenre/', (string) $signed->signed_pdf_path);
    }

    public function test_letter_register_exports_isolated_pdf_and_xlsx(): void
    {
        $samaenre = Kelurahan::where('slug', 'samaenre')->firstOrFail();
        $balangnipa = Kelurahan::where('slug', 'balangnipa')->firstOrFail();
        $tenantContext = app(TenantContext::class);

        $tenantContext->set($samaenre);
        $this->seed(ServiceSeeder::class);
        $serviceSamaenre = Service::firstOrFail();
        ServiceRequest::create([
            'ticket_number' => 'REG-SMR-001',
            'nik' => '7307051111900001',
            'name' => 'Pemohon Samaenre',
            'phone' => '081200000001',
            'service_id' => $serviceSamaenre->id,
            'status' => 'Selesai',
            'tte_status' => ServiceRequest::TTE_SIGNED,
            'letter_number' => '400.12.2/001/SMR/2026',
            'letter_date' => now()->toDateString(),
            'signer_name' => 'Andi Lurah',
        ]);

        $tenantContext->set($balangnipa);
        $this->seed(ServiceSeeder::class);
        $serviceBalangnipa = Service::firstOrFail();
        ServiceRequest::create([
            'ticket_number' => 'REG-BLG-001',
            'nik' => '7307012222900002',
            'name' => 'Pemohon Balangnipa',
            'phone' => '081200000002',
            'service_id' => $serviceBalangnipa->id,
            'status' => 'Selesai',
            'tte_status' => ServiceRequest::TTE_SIGNED,
            'letter_number' => '400.12.2/001/BLG/2026',
            'letter_date' => now()->toDateString(),
            'signer_name' => 'Lurah Balangnipa',
        ]);

        $tenantContext->set($samaenre);
        $exporter = app(LetterRegisterExportService::class);
        $records = $exporter->queryRecords();
        $this->assertCount(1, $records);
        $this->assertSame('Pemohon Samaenre', $records->first()->name);

        $pdfBinary = $exporter->exportPdf();
        $this->assertStringStartsWith('%PDF', $pdfBinary);

        $xlsxPath = $exporter->exportExcel();
        $this->assertFileExists($xlsxPath);
        $this->assertGreaterThan(1000, filesize($xlsxPath));
        @unlink($xlsxPath);
    }
}
