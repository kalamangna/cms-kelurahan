<?php

namespace App\Filament\Widgets;

use App\Models\VisitorLog;
use App\Services\TenantContext;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class VisitorStatsOverviewWidget extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $cacheKey = app(TenantContext::class)->cacheKey('visitor_stats_overview');

        $metrics = Cache::remember($cacheKey, 300, function (): array {
            $todayStr = now()->toDateString();
            $yesterdayStr = now()->subDay()->toDateString();
            $monthStart = now()->startOfMonth()->toDateString();
            $monthEnd = now()->endOfMonth()->toDateString();

            $today = VisitorLog::where('visit_date', $todayStr)->distinct('ip_hash')->count('ip_hash');
            $yesterday = VisitorLog::where('visit_date', $yesterdayStr)->distinct('ip_hash')->count('ip_hash');

            // Range query agar index visit_date tetap terpakai (bukan whereYear/whereMonth)
            $thisMonth = VisitorLog::whereBetween('visit_date', [$monthStart, $monthEnd])
                ->distinct('ip_hash')
                ->count('ip_hash');

            $totalUnique = VisitorLog::distinct('ip_hash')->count('ip_hash');

            return compact('today', 'yesterday', 'thisMonth', 'totalUnique');
        });

        $today = $metrics['today'];
        $yesterday = $metrics['yesterday'];
        $thisMonth = $metrics['thisMonth'];
        $totalUnique = $metrics['totalUnique'];

        // Persentase pertumbuhan dibanding kemarin
        $diff = $today - $yesterday;
        $description = $diff >= 0 ? "+{$diff} dibanding kemarin" : "{$diff} dibanding kemarin";
        $descriptionIcon = $diff >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';
        $color = $diff >= 0 ? 'success' : 'danger';

        return [
            Stat::make('Pengunjung Hari Ini', number_format($today, 0, ',', '.'))
                ->description($description)
                ->descriptionIcon($descriptionIcon)
                ->color($color),

            Stat::make('Pengunjung Kemarin', number_format($yesterday, 0, ',', '.')),

            Stat::make('Pengunjung Bulan Ini', number_format($thisMonth, 0, ',', '.'))
                ->description(now()->locale('id')->translatedFormat('F Y'))
                ->color('info'),

            Stat::make('Total Pengunjung Unik', number_format($totalUnique, 0, ',', '.'))
                ->description('Keseluruhan')
                ->color('warning'),
        ];
    }
}
