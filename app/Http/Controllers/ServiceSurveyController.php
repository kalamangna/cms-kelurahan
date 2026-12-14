<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceSurvey;
use App\Services\ServiceSurveyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceSurveyController extends Controller
{
    public function index(ServiceSurveyService $surveyService): View
    {
        return view('pages.survei', [
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->orderBy('title')->get(['id', 'title']),
            'summary' => $surveyService->getSummary(),
            'elements' => ServiceSurvey::ELEMENTS,
            'scaleLabels' => ServiceSurvey::SCALE_LABELS,
            'educations' => ServiceSurvey::EDUCATIONS,
            'occupations' => ServiceSurvey::OCCUPATIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'respondent_name' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'age' => ['required', 'integer', 'between:15,100'],
            'education' => ['required', Rule::in(ServiceSurvey::EDUCATIONS)],
            'occupation' => ['required', Rule::in(ServiceSurvey::OCCUPATIONS)],
            'service_id' => ['required', 'exists:services,id'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];

        foreach (array_keys(ServiceSurvey::ELEMENTS) as $key) {
            $rules[$key] = ['required', 'integer', 'between:1,4'];
        }

        $validated = $request->validate($rules, [
            'respondent_name.required' => 'Nama responden wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'age.required' => 'Usia wajib diisi.',
            'age.between' => 'Usia harus antara 15 sampai 100 tahun.',
            'education.required' => 'Pendidikan terakhir wajib dipilih.',
            'occupation.required' => 'Pekerjaan wajib dipilih.',
            'service_id.required' => 'Layanan yang dinilai wajib dipilih.',
            'u1.required' => 'Penilaian unsur persyaratan wajib dipilih.',
            'u2.required' => 'Penilaian unsur prosedur wajib dipilih.',
            'u3.required' => 'Penilaian unsur waktu penyelesaian wajib dipilih.',
            'u4.required' => 'Penilaian unsur biaya dan tarif wajib dipilih.',
            'u5.required' => 'Penilaian unsur produk layanan wajib dipilih.',
            'u6.required' => 'Penilaian unsur kompetensi pelaksana wajib dipilih.',
            'u7.required' => 'Penilaian unsur perilaku pelaksana wajib dipilih.',
            'u8.required' => 'Penilaian unsur penanganan pengaduan wajib dipilih.',
            'u9.required' => 'Penilaian unsur sarana dan prasarana wajib dipilih.',
        ]);

        $clean = fn (?string $v): ?string => $v !== null
            ? trim(strip_tags(preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $v) ?? $v))
            : null;

        $payload = [
            'service_id' => $validated['service_id'] ?? null,
            'respondent_name' => $clean($validated['respondent_name']),
            'gender' => $validated['gender'],
            'age' => (int) $validated['age'],
            'education' => $validated['education'],
            'occupation' => $validated['occupation'],
            'feedback' => $clean($validated['feedback'] ?? null),
            'ip_address' => $request->ip(),
        ];

        foreach (array_keys(ServiceSurvey::ELEMENTS) as $key) {
            $payload[$key] = (int) $validated[$key];
        }

        ServiceSurvey::create($payload);

        return redirect()
            ->route('survei.index')
            ->with('success', 'Penilaian survei kepuasan layanan berhasil disimpan.');
    }
}
