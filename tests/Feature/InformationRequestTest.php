<?php

namespace Tests\Feature;

use App\Models\InformationRequest;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class InformationRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_ppid_page_renders_request_and_tracking_sections(): void
    {
        $response = $this->get('/ppid');

        $response->assertOk()
            ->assertSee('Permohonan Informasi Publik')
            ->assertSee('Ajukan Permohonan')
            ->assertSee('Lacak Status');
    }

    public function test_public_user_can_submit_ppid_information_request(): void
    {
        $response = $this->post('/ppid/permohonan', [
            'applicant_name' => '<b>Budi Santoso</b>',
            'applicant_phone' => '0812-3456-7890',
            'applicant_email' => 'budi@gmail.com',
            'applicant_address' => 'Lingkungan Selatan',
            'information_requested' => 'Salinan dokumen anggaran kelurahan 2026 <script>alert(1)</script>',
            'purpose' => 'Pengawasan anggaran kelurahan',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'privacy_consent' => '1',
        ]);

        $response->assertRedirect(route('ppid.index'))
            ->assertSessionHas('success', 'Permohonan Informasi Terkirim')
            ->assertSessionHas('ticket_number');

        $record = InformationRequest::first();

        $this->assertNotNull($record);
        $this->assertMatchesRegularExpression('/^PPID-\d{8}-[A-F0-9]{6}$/', $record->ticket_number);
        $this->assertSame('Budi Santoso', $record->applicant_name);
        $this->assertSame('081234567890', $record->applicant_phone);
        $this->assertSame('Salinan dokumen anggaran kelurahan 2026', $record->information_requested);
        $this->assertSame('Menunggu', $record->status);
    }

    public function test_email_is_required_when_delivery_method_is_email(): void
    {
        $invalid = $this->post('/ppid/permohonan', [
            'applicant_name' => 'Siti Aminah',
            'applicant_phone' => '081234567890',
            'applicant_email' => '',
            'applicant_address' => 'Lingkungan Utara',
            'information_requested' => 'Data realisasi program kelurahan',
            'purpose' => 'Referensi penelitian',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'privacy_consent' => '1',
        ]);

        $invalid->assertSessionHasErrors(['applicant_email']);

        $valid = $this->post('/ppid/permohonan', [
            'applicant_name' => 'Siti Aminah',
            'applicant_phone' => '081234567890',
            'applicant_email' => '',
            'applicant_address' => 'Lingkungan Utara',
            'information_requested' => 'Data realisasi program kelurahan',
            'purpose' => 'Referensi penelitian',
            'delivery_format' => 'Digital',
            'delivery_method' => 'WhatsApp',
            'privacy_consent' => '1',
        ]);

        $valid->assertRedirect(route('ppid.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_ppid_request_requires_privacy_consent(): void
    {
        $response = $this->post('/ppid/permohonan', [
            'applicant_name' => 'Dina',
            'applicant_phone' => '081234567890',
            'applicant_email' => 'dina@gmail.com',
            'applicant_address' => 'Lingkungan Utara',
            'information_requested' => 'Data anggaran',
            'purpose' => 'Kajian',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
        ]);

        $response->assertSessionHasErrors(['privacy_consent']);
    }

    public function test_public_user_can_track_ppid_request_without_exposing_pii(): void
    {
        $record = InformationRequest::create([
            'applicant_name' => 'Pemohon Rahasia',
            'applicant_phone' => '081999888777',
            'applicant_email' => 'rahasia@gmail.com',
            'applicant_address' => 'Jalan Mawar Nomor 10',
            'information_requested' => 'Salinan Keputusan Lurah Tahun 2026',
            'purpose' => 'Kajian warga',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'status' => 'Diproses',
            'response_note' => 'Sedang disiapkan oleh sekretariat PPID.',
        ]);

        $response = $this->getJson('/ppid/lacak?ticket_number='.$record->ticket_number);

        $response->assertOk()
            ->assertJson([
                'found' => true,
                'ticket_number' => $record->ticket_number,
                'information_requested' => 'Salinan Keputusan Lurah Tahun 2026',
                'status' => 'Diproses',
                'response_note' => 'Sedang disiapkan oleh sekretariat PPID.',
            ])
            ->assertJsonMissing(['applicant_name' => 'Pemohon Rahasia'])
            ->assertJsonMissing(['applicant_phone' => '081999888777'])
            ->assertJsonMissing(['applicant_email' => 'rahasia@gmail.com'])
            ->assertJsonMissing(['applicant_address' => 'Jalan Mawar Nomor 10']);
    }

    public function test_public_user_can_download_ppid_response_file_via_ticket(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ppid-responses/jawaban.pdf', 'dummy-pdf-content');

        $record = InformationRequest::create([
            'applicant_name' => 'Andi',
            'applicant_phone' => '081234567890',
            'applicant_email' => 'andi@gmail.com',
            'applicant_address' => 'Lingkungan Barat',
            'information_requested' => 'Laporan Realisasi Kegiatan',
            'purpose' => 'Informasi publik',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'status' => 'Selesai',
            'response_file' => 'ppid-responses/jawaban.pdf',
        ]);

        $trackResponse = $this->getJson('/ppid/lacak?ticket_number='.$record->ticket_number);
        $trackResponse->assertOk()
            ->assertJson([
                'found' => true,
                'has_response_file' => true,
            ]);

        $downloadResponse = $this->get('/ppid/unduh?ticket_number='.$record->ticket_number);
        $downloadResponse->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_ppid_page_uses_dynamic_settings_and_sanitizes_html(): void
    {
        $this->get('/ppid')
            ->assertOk()
            ->assertDontSee('Portal PPID Sinjai')
            ->assertSee('Daftar Informasi Publik (DIP)');

        Setting::updateOrCreate(['key' => 'ppid_sk_number'], ['value' => '140/01/SK/2026']);
        Setting::updateOrCreate(['key' => 'ppid_parent_portal_url'], ['value' => 'https://ppid.contoh.go.id']);
        Setting::updateOrCreate(['key' => 'ppid_parent_portal_label'], ['value' => 'Portal PPID Kabupaten']);
        Setting::updateOrCreate(['key' => 'ppid_maklumat'], ['value' => '<p>Melayani transparan</p><script>alert(1)</script>']);
        View::share('site_settings', Setting::pluck('value', 'key')->toArray());

        $this->get('/ppid')
            ->assertOk()
            ->assertSee('140/01/SK/2026')
            ->assertSee('https://ppid.contoh.go.id')
            ->assertSee('Portal PPID Kabupaten')
            ->assertSee('Melayani transparan')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_deleting_ppid_request_removes_response_file_from_disk(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ppid-responses/hapus.pdf', 'dummy');

        $record = InformationRequest::create([
            'applicant_name' => 'Eko',
            'applicant_phone' => '081234567890',
            'applicant_email' => 'eko@gmail.com',
            'applicant_address' => 'Lingkungan Selatan',
            'information_requested' => 'Dokumen uji',
            'purpose' => 'Uji hapus',
            'delivery_format' => 'Digital',
            'delivery_method' => 'Email',
            'response_file' => 'ppid-responses/hapus.pdf',
        ]);

        $record->delete();

        Storage::disk('local')->assertMissing('ppid-responses/hapus.pdf');
    }
}
