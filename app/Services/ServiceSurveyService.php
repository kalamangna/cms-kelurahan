<?php

namespace App\Services;

use App\Models\ServiceSurvey;

class ServiceSurveyService
{
    /**
     * Hitung ringkasan Indeks Kepuasan Masyarakat dan rata-rata 9 unsur pelayanan.
     *
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        $count = ServiceSurvey::count();

        if ($count === 0) {
            $elements = [];
            foreach (ServiceSurvey::ELEMENTS as $key => $meta) {
                $elements[] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'average' => 0.0,
                    'percentage' => 0,
                ];
            }

            return [
                'total_respondents' => 0,
                'ikm_score' => 0.0,
                'ikm_formatted' => '0,00',
                'grade' => '-',
                'grade_label' => 'Belum Ada Data',
                'grade_color' => 'slate',
                'elements' => $elements,
            ];
        }

        $selects = collect(array_keys(ServiceSurvey::ELEMENTS))
            ->map(fn (string $key): string => "AVG({$key}) as avg_{$key}")
            ->implode(', ');

        $averages = ServiceSurvey::query()->selectRaw($selects)->first();

        $elements = [];
        $sumAverages = 0.0;

        foreach (ServiceSurvey::ELEMENTS as $key => $meta) {
            $avg = round((float) ($averages?->{"avg_{$key}"} ?? 0), 2);
            $sumAverages += $avg;
            $elements[] = [
                'key' => $key,
                'label' => $meta['label'],
                'average' => $avg,
                'percentage' => (int) round(($avg / 4) * 100),
            ];
        }

        $weightedAverage = $sumAverages / count(ServiceSurvey::ELEMENTS);
        $ikmScore = round($weightedAverage * 25, 2);
        $grade = ServiceSurvey::gradeForScore($ikmScore);

        return [
            'total_respondents' => $count,
            'ikm_score' => $ikmScore,
            'ikm_formatted' => number_format($ikmScore, 2, ',', '.'),
            'grade' => $grade['grade'],
            'grade_label' => $grade['label'],
            'grade_color' => $grade['color'],
            'elements' => $elements,
        ];
    }
}
