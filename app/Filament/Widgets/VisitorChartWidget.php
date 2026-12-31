<?php

namespace App\Filament\Widgets;

use App\Models\VisitorLog;
use App\Services\TenantContext;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class VisitorChartWidget extends ChartWidget
{
    protected ?string $heading = 'Tren Kunjungan Harian';

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected function getFilters(): ?array
    {
        return [
            '7' => '7 Hari Terakhir',
            '15' => '15 Hari Terakhir',
            '30' => '30 Hari Terakhir',
        ];
    }

    protected function getData(): array
    {
        $days = in_array((int) ($this->filter ?? '7'), [7, 15, 30], true)
            ? (int) ($this->filter ?? '7')
            : 7;

        $cacheKey = app(TenantContext::class)->cacheKey("visitor_chart_{$days}");

        $data = Cache::remember($cacheKey, 300, function () use ($days): array {
            $startDate = now()->subDays($days - 1)->toDateString();
            $endDate = now()->toDateString();

            // Satu query agregat agar tetap memakai index visit_date tanpa N+1 per hari
            $rows = VisitorLog::query()
                ->selectRaw('visit_date, COUNT(*) as views, COUNT(DISTINCT ip_hash) as visitors')
                ->whereBetween('visit_date', [$startDate, $endDate])
                ->groupBy('visit_date')
                ->toBase()
                ->get()
                ->keyBy(fn (object $row): string => substr((string) $row->visit_date, 0, 10));

            $labels = [];
            $views = [];
            $visitors = [];

            for ($i = $days - 1; $i >= 0; $i--) {
                $day = now()->subDays($i);
                $dateKey = $day->toDateString();
                $row = $rows->get($dateKey);

                $labels[] = $day->locale('id')->translatedFormat('d M');
                $views[] = (int) ($row->views ?? 0);
                $visitors[] = (int) ($row->visitors ?? 0);
            }

            return compact('labels', 'views', 'visitors');
        });

        return [
            'datasets' => [
                [
                    'label' => 'Total Kunjungan',
                    'data' => $data['views'],
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.05)',
                    'fill' => 'start',
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Pengunjung Unik',
                    'data' => $data['visitors'],
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.05)',
                    'fill' => 'start',
                    'tension' => 0.4,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
