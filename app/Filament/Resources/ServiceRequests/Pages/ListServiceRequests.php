<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Actions\ServiceRecapAction;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Services\LetterRegisterExportService;
use App\Services\TenantContext;
use Filament\Actions\Action;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;

class ListServiceRequests extends ListRecords
{
    protected static string $resource = ServiceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ServiceRecapAction::make('service-requests', 'Rekap PDF Layanan'),
            Action::make('exportRegisterPdf')
                ->label('Unduh Rekap PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->form($this->getRegisterFilterFormSchema())
                ->action(function (array $data, LetterRegisterExportService $exportService) {
                    $pdfBinary = $exportService->exportPdf($data);
                    $slug = app(TenantContext::class)->slug();
                    $filename = "register-surat-{$slug}-".now()->format('Ymd').'.pdf';

                    return response()->streamDownload(function () use ($pdfBinary): void {
                        echo $pdfBinary;
                    }, $filename, ['Content-Type' => 'application/pdf']);
                }),
            Action::make('exportRegisterExcel')
                ->label('Unduh Rekap Excel')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->form($this->getRegisterFilterFormSchema())
                ->action(function (array $data, LetterRegisterExportService $exportService) {
                    $filePath = $exportService->exportExcel($data);
                    $slug = app(TenantContext::class)->slug();
                    $filename = "register-surat-{$slug}-".now()->format('Ymd').'.xlsx';

                    return response()->download($filePath, $filename)->deleteFileAfterSend(true);
                }),
        ];
    }

    /**
     * @return list<Component>
     */
    private function getRegisterFilterFormSchema(): array
    {
        return [
            DatePicker::make('start_date')
                ->label('Tanggal Mulai'),
            DatePicker::make('end_date')
                ->label('Tanggal Selesai'),
            Select::make('service_id')
                ->label('Jenis Layanan')
                ->placeholder('Semua Layanan')
                ->options(fn () => Service::orderBy('sort_order')->pluck('title', 'id')->all())
                ->searchable(),
            Select::make('tte_status')
                ->label('Status TTE')
                ->placeholder('Semua Status')
                ->options([
                    ServiceRequest::TTE_SIGNED => 'Tertandatangani TTE',
                    ServiceRequest::TTE_DRAFT => 'Draf',
                    ServiceRequest::TTE_REVOKED => 'Dicabut',
                ]),
        ];
    }
}
