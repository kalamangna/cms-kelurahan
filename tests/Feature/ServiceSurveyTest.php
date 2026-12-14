<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceSurvey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceSurveyTest extends TestCase
{
    use RefreshDatabase;

    public function test_survey_page_is_accessible_and_displays_nine_elements(): void
    {
        $response = $this->get('/survei');

        $response->assertOk()
            ->assertSee('Survei Kepuasan Masyarakat')
            ->assertSee('Persyaratan')
            ->assertSee('Sarana dan Prasarana')
            ->assertSee('_hp_website', false)
            ->assertSee('_form_time', false);
    }

    public function test_survey_submission_stores_data_and_updates_ikm_summary_without_exposing_feedback(): void
    {
        $service = Service::create([
            'title' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'description' => 'Pembuatan surat keterangan domisili warga.',
        ]);

        $response = $this->post('/survei', [
            'respondent_name' => 'Budi Santoso',
            'gender' => 'Laki-laki',
            'age' => 32,
            'education' => 'S1',
            'occupation' => 'Wirausaha',
            'service_id' => $service->id,
            'u1' => 4,
            'u2' => 4,
            'u3' => 4,
            'u4' => 4,
            'u5' => 4,
            'u6' => 4,
            'u7' => 4,
            'u8' => 4,
            'u9' => 4,
            'feedback' => 'Masukan khusus hanya untuk admin desa',
        ]);

        $response->assertRedirect(route('survei.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('service_surveys', [
            'respondent_name' => 'Budi Santoso',
            'age' => 32,
            'education' => 'S1',
            'occupation' => 'Wirausaha',
            'service_id' => $service->id,
            'u1' => 4,
            'u9' => 4,
        ]);

        $page = $this->get('/survei');
        $page->assertOk()
            ->assertSee('100,00')
            ->assertSee('Mutu A')
            ->assertSee('Sangat Baik')
            ->assertDontSee('Masukan khusus hanya untuk admin desa')
            ->assertDontSee('Budi Santoso');
    }

    public function test_survey_submission_rejects_invalid_scores(): void
    {
        $response = $this->from('/survei')->post('/survei', [
            'respondent_name' => 'Siti Aminah',
            'gender' => 'Perempuan',
            'age' => 10,
            'u1' => 5,
        ]);

        $response->assertRedirect('/survei')
            ->assertSessionHasErrors(['age', 'education', 'occupation', 'u1', 'u2']);

        $this->assertSame(0, ServiceSurvey::count());
    }
}
