<?php

namespace App\Filament\Actions;

use App\Exceptions\BsreException;
use App\Models\Setting;
use App\Services\LetterDocumentService;
use App\Services\ServiceRecapPdfService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Throwable;

class ServiceRecapAction
{
    public static function make(string $module): Action
    {
        return Action::make('recapPdf')
            ->label('Rekap PDF')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->outlined()
            ->modalHeading(ServiceRecapPdfService::moduleTitle($module))
            ->modalDescription('Pilih periode tanggal. PDF terbuka di tab baru, maks. '.ServiceRecapPdfService::MAX_ROWS.' baris.')
            ->modalSubmitActionLabel('Buat dan Buka PDF')
            ->modalWidth('lg')
            ->visible(fn (): bool => app(ServiceRecapPdfService::class)->canAccess($module, auth()->user()))
            ->schema(self::schema())
            ->action(function (array $data, $livewire) use ($module): void {
                if (! empty($data['start_date']) && ! empty($data['end_date']) && $data['start_date'] > $data['end_date']) {
                    Notification::make()
                        ->danger()
                        ->title('Rentang tanggal tidak valid')
                        ->body('Tanggal awal melewati tanggal akhir. Perbaiki rentang tanggal.')
                        ->send();

                    return;
                }

                $withTte = (bool) ($data['with_tte'] ?? false);
                $passphrase = (string) ($data['passphrase'] ?? '');
                unset($data['with_tte'], $data['passphrase']);

                $filters = array_filter($data, fn (mixed $value): bool => filled($value));
                $service = app(ServiceRecapPdfService::class);
                $count = $service->countMatching($module, $filters);

                if ($count === 0) {
                    Notification::make()
                        ->warning()
                        ->title('Data kosong')
                        ->body('Perluas rentang tanggal.')
                        ->send();

                    return;
                }

                if ($count > ServiceRecapPdfService::MAX_ROWS) {
                    Notification::make()
                        ->warning()
                        ->title('Data melebihi batas cetak PDF')
                        ->body("{$count} data melebihi batas ".ServiceRecapPdfService::MAX_ROWS.' baris. Persempit rentang tanggal.')
                        ->send();

                    return;
                }

                if ($withTte) {
                    try {
                        $document = $service->signWithBsre($module, $filters, $passphrase, auth()->user());
                        $url = route('admin.service-recap.signed', $document);

                        Notification::make()
                            ->success()
                            ->title('Rekap TTE tersimpan')
                            ->send();

                        $livewire->js('window.open('.json_encode($url).', "_blank", "noopener,noreferrer")');
                    } catch (BsreException $e) {
                        $notification = Notification::make()
                            ->danger()
                            ->title($e->isServerUnavailable ? 'Server BSrE sedang gangguan' : 'Penandatanganan BSrE gagal')
                            ->body($e->getMessage());

                        if ($e->isServerUnavailable) {
                            $manualUrl = route('admin.service-recap.preview', array_merge(['module' => $module], $filters));
                            $notification
                                ->persistent()
                                ->actions([
                                    Action::make('openManualRecap')
                                        ->label('Buka PDF Manual')
                                        ->url($manualUrl, shouldOpenInNewTab: true)
                                        ->button(),
                                ]);
                        }

                        $notification->send();
                    } catch (Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Gagal memproses TTE rekap')
                            ->body('Sistem tidak dapat menyimpan rekap TTE. Coba lagi atau hubungi pengelola.')
                            ->send();
                    }

                    return;
                }

                $url = route('admin.service-recap.preview', array_merge(['module' => $module], $filters));
                $livewire->js('window.open('.json_encode($url).', "_blank", "noopener,noreferrer")');
            });
    }

    /**
     * @return array<int, Component|Field>
     */
    private static function schema(): array
    {
        return [
            Grid::make(['default' => 1, 'sm' => 2])
                ->schema([
                    DatePicker::make('start_date')
                        ->label('Tanggal Awal')
                        ->default(fn (): string => now()->startOfMonth()->toDateString()),
                    DatePicker::make('end_date')
                        ->label('Tanggal Akhir')
                        ->default(fn (): string => now()->toDateString()),
                ]),
            Toggle::make('with_tte')
                ->label('Tanda Tangani BSrE')
                ->helperText('Cetak QR verifikasi dan simpan arsip PDF.')
                ->default(false)
                ->live(),
            Placeholder::make('bsre_mock_notice')
                ->label('Mode Simulasi')
                ->content('Aktif. Tanpa sertifikat resmi BSrE.')
                ->visible(fn (Get $get): bool => (bool) $get('with_tte') && (bool) config('bsre.mock')),
            Placeholder::make('tte_signer_info')
                ->label('Penanda Tangan')
                ->visible(fn (Get $get): bool => (bool) $get('with_tte'))
                ->content(function (LetterDocumentService $letterService): string {
                    $nik = preg_replace('/\D/', '', (string) Setting::where('key', 'tte_default_signer_nik')->value('value')) ?? '';
                    $official = $letterService->resolveDefaultSigner();

                    if (! $official || strlen($nik) !== 16) {
                        return 'Atur Lurah di Aparatur Kelurahan dan NIK 16 digit di Pengaturan.';
                    }

                    return $official->name.' - '.$official->position.' • NIK '.substr($nik, 0, 6).'******'.substr($nik, -4);
                }),
            TextInput::make('passphrase')
                ->label('Passphrase BSrE')
                ->password()
                ->revealable()
                ->required(fn (Get $get): bool => (bool) $get('with_tte'))
                ->visible(fn (Get $get): bool => (bool) $get('with_tte'))
                ->helperText('Sistem mengirim passphrase ke BSrE tanpa menyimpannya.'),
        ];
    }
}
