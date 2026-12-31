<?php

namespace Tests\Feature;

use App\Exceptions\BsreException;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\GuestBook;
use App\Models\InformationRequest;
use App\Models\Kelurahan;
use App\Models\Official;
use App\Models\Service;
use App\Models\ServiceRecapDocument;
use App\Models\ServiceRequest;
use App\Models\ServiceSurvey;
use App\Models\Setting;
use App\Models\User;
use App\Services\ServiceRecapPdfService;
use App\Services\TenantContext;
use Database\Seeders\KelurahanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceRecapPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KelurahanSeeder::class);
    }

    private function setTenant(string $slug = 'samaenre'): Kelurahan
    {
        $tenant = Kelurahan::where('slug', $slug)->firstOrFail();
        app(TenantContext::class)->set($tenant);

        return $tenant;
    }

    private function createSuperAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'super_admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_unauthenticated_and_unauthorized_requests_are_blocked(): void
    {
        $this->setTenant();

        $this->get(route('admin.service-recap.preview', ['module' => 'service-requests']))
            ->assertRedirect();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('admin.service-recap.preview', ['module' => 'service-requests']))
            ->assertForbidden();

        $admin = $this->createSuperAdmin();
        $this->actingAs($admin)
            ->get(route('admin.service-recap.preview', ['module' => 'invalid-module']))
            ->assertNotFound();
    }

    public function test_all_service_modules_render_inline_pdf_with_security_headers_and_audit_log(): void
    {
        $this->setTenant();
        Setting::updateOrCreate(['key' => 'village_name'], ['value' => 'Kelurahan Uji']);
        Official::create(['name' => 'H. Ahmad', 'position' => 'Lurah', 'level' => 1, 'order' => 1]);

        $service = Service::create([
            'title' => 'Surat Keterangan Domisili',
            'description' => 'Layanan surat domisili.',
        ]);

        ServiceRequest::create([
            'ticket_number' => 'LAY-20261231-ABC123',
            'nik' => '7307011234560001',
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'service_id' => $service->id,
            'status' => 'Selesai',
            'tte_status' => ServiceRequest::TTE_SIGNED,
        ]);

        Complaint::create([
            'name' => 'Siti Aminah',
            'phone' => '085299887766',
            'title' => 'Lampu jalan mati',
            'content' => 'Di depan kantor.',
            'status' => 'Diproses',
        ]);

        $overdueRequest = InformationRequest::create([
            'applicant_name' => 'Andi Wijaya',
            'applicant_phone' => '081344556677',
            'applicant_email' => 'andi.wijaya@example.com',
            'applicant_address' => 'Jl. Poros No. 1',
            'information_requested' => 'Dokumen tahun lalu',
            'purpose' => 'Riset layanan',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'status' => 'Menunggu',
        ]);
        $overdueRequest->forceFill(['created_at' => now()->subDays(20)])->saveQuietly();

        ServiceSurvey::create([
            'service_id' => $service->id,
            'respondent_name' => 'Rina Marlina',
            'gender' => 'Perempuan',
            'age' => 30,
            'u1' => 4,
            'u2' => 4,
            'u3' => 4,
            'u4' => 4,
            'u5' => 4,
            'u6' => 4,
            'u7' => 4,
            'u8' => 4,
            'u9' => 4,
            'feedback' => 'Pelayanan cepat.',
        ]);

        GuestBook::create([
            'name' => 'Darmawan',
            'institution_address' => 'Dinas PMD Sinjai',
            'phone' => '082112233445',
            'purpose' => 'Koordinasi program.',
        ]);

        $admin = $this->createSuperAdmin();

        foreach (array_keys(ServiceRecapPdfService::MODULES) as $module) {
            $response = $this->actingAs($admin)->get(route('admin.service-recap.preview', [
                'module' => $module,
            ]));

            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/pdf');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('inline;', (string) $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
        }

        $logs = AuditLog::where('event', 'exported_recap')->get();
        $this->assertCount(5, $logs);
        $encodedLogs = json_encode($logs->pluck('new_values'));
        $this->assertStringNotContainsString('7307011234560001', (string) $encodedLogs);
        $this->assertStringNotContainsString('081234567890', (string) $encodedLogs);
    }

    public function test_pii_is_masked_and_domain_metrics_are_included(): void
    {
        $this->setTenant();
        $service = Service::create([
            'title' => 'Surat Keterangan Usaha',
            'description' => 'SKU warga.',
        ]);

        ServiceRequest::create([
            'ticket_number' => 'LAY-20261231-MASK01',
            'nik' => '7307011234569876',
            'name' => 'Budi',
            'phone' => '081234567890',
            'service_id' => $service->id,
            'status' => 'Menunggu',
        ]);

        $overdue = InformationRequest::create([
            'applicant_name' => 'Andi',
            'applicant_phone' => '081355556666',
            'applicant_email' => 'secretperson@example.com',
            'applicant_address' => 'Jl. Poros No. 2',
            'information_requested' => 'Daftar proyek',
            'purpose' => 'Transparansi',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'status' => 'Menunggu',
        ]);
        $overdue->forceFill(['created_at' => now()->subDays(25)])->saveQuietly();

        ServiceSurvey::create([
            'service_id' => $service->id,
            'respondent_name' => 'Rina',
            'gender' => 'Perempuan',
            'age' => 28,
            'u1' => 4,
            'u2' => 4,
            'u3' => 4,
            'u4' => 4,
            'u5' => 4,
            'u6' => 4,
            'u7' => 4,
            'u8' => 4,
            'u9' => 4,
        ]);

        $recap = app(ServiceRecapPdfService::class);

        $srData = $recap->buildViewData('service-requests', []);
        $srRow = json_encode($srData['rows']);
        $this->assertStringNotContainsString('7307011234569876', (string) $srRow);
        $this->assertStringContainsString('730701******9876', (string) $srRow);
        $this->assertStringNotContainsString('081234567890', (string) $srRow);
        $this->assertStringContainsString('0812****7890', (string) $srRow);

        $ppidData = $recap->buildViewData('information-requests', []);
        $ppidRow = json_encode($ppidData['rows']);
        $this->assertStringNotContainsString('081355556666', (string) $ppidRow);
        $this->assertStringContainsString('0813****6666', (string) $ppidRow);
        $this->assertSame('se***@example.com', ServiceRecapPdfService::maskEmail('secretperson@example.com'));
        $this->assertStringContainsString('Terlambat', (string) $ppidRow);

        $surveyData = $recap->buildViewData('service-surveys', []);
        $summaryJson = json_encode($surveyData['summary']);
        $this->assertStringContainsString('100,00', (string) $summaryJson);
        $this->assertStringContainsString('A (Sangat Baik)', (string) $summaryJson);
    }

    public function test_export_rejects_requests_exceeding_row_limit(): void
    {
        $tenant = $this->setTenant();
        $rows = [];
        $now = now();
        for ($i = 0; $i < ServiceRecapPdfService::MAX_ROWS + 1; $i++) {
            $rows[] = [
                'kelurahan_id' => $tenant->id,
                'name' => "Tamu {$i}",
                'institution_address' => 'Instansi',
                'phone' => '081200000000',
                'purpose' => 'Kunjungan',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        GuestBook::insert($rows);

        $admin = $this->createSuperAdmin();
        $this->actingAs($admin)
            ->get(route('admin.service-recap.preview', ['module' => 'guest-books']))
            ->assertStatus(422);
    }

    public function test_recap_can_be_signed_with_bsre_and_verified_publicly_without_pii_and_isolated_by_tenant(): void
    {
        Storage::fake('local');
        config(['bsre.mock' => true]);

        $tenant = $this->setTenant('samaenre');
        Official::create(['name' => 'H. Ahmad', 'position' => 'Lurah', 'level' => 1, 'order' => 1]);
        Setting::updateOrCreate(['key' => 'village_name'], ['value' => 'Kelurahan Uji']);
        Setting::updateOrCreate(['key' => 'tte_default_signer_nik'], ['value' => '7307019999990001']);

        $service = Service::create([
            'title' => 'Surat Keterangan Domisili',
            'description' => 'Domisili warga.',
        ]);

        ServiceRequest::create([
            'ticket_number' => 'LAY-20261231-TTE001',
            'nik' => '7307011234560001',
            'name' => 'Warga Rahasia',
            'phone' => '081234567890',
            'service_id' => $service->id,
            'status' => 'Selesai',
        ]);

        $admin = $this->createSuperAdmin();
        $document = app(ServiceRecapPdfService::class)->signWithBsre(
            'service-requests',
            [],
            'passphrase-test',
            $admin
        );

        $this->assertSame($tenant->id, $document->kelurahan_id);
        $this->assertDatabaseCount('service_recap_documents', 1);
        $this->assertTrue(Storage::disk('local')->exists($document->signed_pdf_path));
        $this->assertSame('730701******0001', $document->signer_nik_masked);

        $audit = AuditLog::where('event', 'tte_signed')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('passphrase-test', (string) json_encode($audit->new_values));
        $this->assertStringNotContainsString('7307019999990001', (string) json_encode($audit->new_values));

        $download = $this->actingAs($admin)->get(route('admin.service-recap.signed', $document));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/pdf');
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline;', (string) $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $download->headers->get('Cache-Control'));

        $verify = $this->get(route('letters.verify', $document->verification_token));
        $verify->assertOk();
        $verify->assertSee('Dokumen Terverifikasi');
        $verify->assertSee('Rekap Permohonan Layanan');
        $verify->assertSee('H. Ahmad');
        $verify->assertDontSee('Warga Rahasia');
        $verify->assertDontSee('7307011234560001');

        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)
            ->get(route('admin.service-recap.signed', $document))
            ->assertForbidden();

        // Isolasi tenant lain
        $this->setTenant('balangnipa');
        $this->assertNull(ServiceRecapDocument::whereKey($document->id)->first());

        $this->setTenant('samaenre');
        $signedPath = $document->signed_pdf_path;
        $document->delete();
        $this->assertFalse(Storage::disk('local')->exists($signedPath));
    }

    public function test_sign_fails_when_default_signer_nik_is_missing(): void
    {
        $this->setTenant();
        Official::create(['name' => 'H. Ahmad', 'position' => 'Lurah', 'level' => 1, 'order' => 1]);
        Setting::where('key', 'tte_default_signer_nik')->delete();

        $this->expectException(BsreException::class);

        app(ServiceRecapPdfService::class)->signWithBsre('guest-books', [], 'secret');
    }
}
