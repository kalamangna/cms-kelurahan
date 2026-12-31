<?php

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('export_csv')
                    ->label('Unduh CSV')
                    ->icon('heroicon-o-table-cells')
                    ->action(fn (): ?StreamedResponse => $this->exportCsv()),
                Action::make('export_json')
                    ->label('Unduh JSON')
                    ->icon('heroicon-o-code-bracket')
                    ->action(fn (): ?StreamedResponse => $this->exportJson()),
            ])
                ->label('Ekspor')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->tooltip('Unduh sesuai filter aktif')
                ->button()
                ->visible(fn (): bool => (bool) auth()->user()?->hasRole('super_admin')),
        ];
    }

    protected function exportCsv(): ?StreamedResponse
    {
        abort_unless((bool) auth()->user()?->hasRole('super_admin'), 403);

        $query = $this->buildExportQuery();
        $maxId = (clone $query)->max('id');
        $query->where('id', '<=', $maxId ?? 0);
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->notifyEmptyExport();

            return null;
        }

        $this->logExport('csv', $total);

        $filename = 'audit-log-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar karakter non-ASCII terbuka rapi di Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Waktu ('.AuditLogResource::timezoneLabel().')',
                'Pengguna',
                'Aksi',
                'Deskripsi',
                'Nilai Lama',
                'Nilai Baru',
                'Alamat IP',
                'Perangkat',
            ]);

            foreach ($query->cursor() as $record) {
                $time = $record->created_at instanceof \DateTimeInterface
                    ? Carbon::instance($record->created_at)->locale('id')->translatedFormat('d M Y, H:i:s')
                    : '';

                fputcsv($handle, [
                    $record->id,
                    $this->sanitizeCsvCell($time),
                    $this->sanitizeCsvCell((string) ($record->user_name ?: 'Sistem')),
                    $this->sanitizeCsvCell(AuditLogResource::eventLabel((string) $record->event)),
                    $this->sanitizeCsvCell((string) ($record->description ?: '-')),
                    $this->sanitizeCsvCell($record->old_values ? (json_encode($record->old_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '') : ''),
                    $this->sanitizeCsvCell($record->new_values ? (json_encode($record->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '') : ''),
                    $this->sanitizeCsvCell((string) ($record->ip_address ?: '-')),
                    $this->sanitizeCsvCell(AuditLogResource::parseUserAgent($record->user_agent)),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function exportJson(): ?StreamedResponse
    {
        abort_unless((bool) auth()->user()?->hasRole('super_admin'), 403);

        $query = $this->buildExportQuery();
        $maxId = (clone $query)->max('id');
        $query->where('id', '<=', $maxId ?? 0);
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->notifyEmptyExport();

            return null;
        }

        $this->logExport('json', $total);

        $filename = 'audit-log-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($query): void {
            echo "[\n";
            $first = true;

            foreach ($query->cursor() as $record) {
                if (! $first) {
                    echo ",\n";
                }
                $first = false;

                echo json_encode([
                    'id' => $record->id,
                    'created_at' => $record->created_at?->toIso8601String(),
                    'user_name' => $record->user_name ?: 'Sistem',
                    'event' => $record->event,
                    'event_label' => AuditLogResource::eventLabel((string) $record->event),
                    'description' => $record->description ?: '-',
                    'old_values' => $record->old_values,
                    'new_values' => $record->new_values,
                    'ip_address' => $record->ip_address,
                    'device' => AuditLogResource::parseUserAgent($record->user_agent),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            echo "\n]";
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    protected function buildExportQuery(): Builder
    {
        $query = $this->getFilteredTableQuery() ?? AuditLog::query();

        return $query
            ->select([
                'id',
                'created_at',
                'user_name',
                'event',
                'description',
                'old_values',
                'new_values',
                'ip_address',
                'user_agent',
            ])
            ->reorder()
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    protected function notifyEmptyExport(): void
    {
        Notification::make()
            ->title('Data ekspor kosong')
            ->body('Ubah filter atau rentang tanggal.')
            ->warning()
            ->send();
    }

    /**
     * Cegah formula injection saat berkas CSV dibuka di spreadsheet.
     */
    protected function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && $value !== '-' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    protected function logExport(string $format, int $total): void
    {
        try {
            $user = auth()->user();

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'Sistem',
                'event' => 'exported_audit_log',
                'description' => 'Ekspor audit log format '.strtoupper($format)." ({$total} data)",
                'new_values' => [
                    'format' => $format,
                    'total_rows' => $total,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal menulis audit log ekspor.', [
                'format' => $format,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
