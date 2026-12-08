<?php

namespace App\Filament\Resources\Officials\Pages;

use App\Exceptions\SimpegException;
use App\Filament\Resources\Officials\OfficialResource;
use App\Models\Kelurahan;
use App\Services\SimpegService;
use App\Services\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListOfficials extends ListRecords
{
    protected static string $resource = OfficialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncSimpeg')
                ->label('Sinkronkan SIMPEG')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false)
                ->requiresConfirmation()
                ->modalHeading('Sinkronkan Data Pegawai SIMPEG?')
                ->modalDescription('Data ASN kelurahan akan diperbarui dari API SIMPEG. Data manual dan foto yang sudah diunggah tetap dipertahankan.')
                ->modalSubmitActionLabel('Sinkronkan Pegawai')
                ->action(function (SimpegService $simpegService): void {
                    $tenant = Filament::getTenant() ?? app(TenantContext::class)->get();

                    if (! $tenant instanceof Kelurahan) {
                        Notification::make()
                            ->danger()
                            ->title('Kelurahan aktif tidak ditemukan')
                            ->send();

                        return;
                    }

                    try {
                        $summary = $simpegService->syncForKelurahan($tenant);
                        Notification::make()
                            ->success()
                            ->title('Sinkronisasi SIMPEG berhasil')
                            ->body("{$summary['synced']} pegawai disinkronkan, {$summary['deactivated']} dinonaktifkan.")
                            ->send();
                    } catch (SimpegException $e) {
                        Notification::make()
                            ->danger()
                            ->title('Sinkronisasi SIMPEG gagal')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),
            CreateAction::make(),
        ];
    }
}
