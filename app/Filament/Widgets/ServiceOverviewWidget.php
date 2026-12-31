<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Complaints\ComplaintResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\Complaint;
use App\Models\ServiceRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ServiceOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|array|null $columns = ['default' => 1, 'md' => 2];

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasRole('super_admin')
            || $user->can('ViewAny:ServiceRequest')
            || $user->can('ViewAny:Complaint')
        );
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];

        if ($user !== null && ($user->hasRole('super_admin') || $user->can('ViewAny:ServiceRequest'))) {
            $counts = ServiceRequest::selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $pending = (int) ($counts['Menunggu'] ?? 0);
            $processing = (int) ($counts['Diproses'] ?? 0);
            $completed = (int) ($counts['Selesai'] ?? 0);
            $rejected = (int) ($counts['Ditolak'] ?? 0);
            $total = $pending + $processing + $completed + $rejected;

            $desc = "{$pending} menunggu • {$processing} diproses • {$completed} selesai";
            if ($rejected > 0) {
                $desc .= " • {$rejected} ditolak";
            }

            $stats[] = Stat::make('Permohonan Layanan', number_format($total, 0, ',', '.'))
                ->description($desc)
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color($pending > 0 ? 'warning' : 'success')
                ->url(ServiceRequestResource::getUrl('index'));
        }

        if ($user !== null && ($user->hasRole('super_admin') || $user->can('ViewAny:Complaint'))) {
            $counts = Complaint::selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $pending = (int) ($counts['Menunggu'] ?? 0);
            $processing = (int) ($counts['Diproses'] ?? 0);
            $completed = (int) ($counts['Selesai'] ?? 0);
            $total = $pending + $processing + $completed;

            $stats[] = Stat::make('Pengaduan Warga', number_format($total, 0, ',', '.'))
                ->description("{$pending} menunggu • {$processing} diproses • {$completed} selesai")
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color($pending > 0 ? 'warning' : 'success')
                ->url(ComplaintResource::getUrl('index'));
        }

        return $stats;
    }
}
