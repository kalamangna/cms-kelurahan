<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Exceptions\BsreException;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\Citizen;
use App\Models\Service;
use App\Models\Setting;
use App\Services\LetterDocumentService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Throwable;

class EditServiceRequest extends EditRecord
{
    protected static string $resource = ServiceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncCitizenData')
                ->label('Isi Data')
                ->icon('heroicon-o-identification')
                ->color('gray')
                ->visible(fn (): bool => ! $this->record->isTteSigned() && $this->isApplicantRegistered())
                ->action(function (LetterDocumentService $letterService): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $freshRecord = $this->record->fresh();
                    $found = $letterService->syncCitizenPayload($freshRecord);
                    $this->reloadRecord();
                    $this->refreshFormData(['letter_payload']);

                    if ($found) {
                        Notification::make()
                            ->success()
                            ->title('Data warga berhasil dimuat')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->warning()
                        ->title('Data warga tidak ditemukan')
                        ->body('NIK belum terdaftar. Lengkapi data surat manual.')
                        ->send();
                }),

            Action::make('generateDraftPdf')
                ->label('Buat Draf')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->visible(fn (): bool => $this->isSelectedServiceTteEnabled() && ! $this->record->isTteSigned() && ! $this->isRejected())
                ->action(function (LetterDocumentService $letterService): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    try {
                        $letterService->generateDraftPdf($this->record->fresh(), auth()->user());
                        $this->reloadRecord();
                        $this->refreshFormData(['letter_number', 'letter_date', 'letter_payload', 'status', 'tte_status']);

                        Notification::make()
                            ->success()
                            ->title('Draf PDF surat berhasil dibuat')
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->danger()
                            ->title('Draf PDF gagal dibuat')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),

            Action::make('signWithBsre')
                ->label('Tandatangani')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->visible(fn (LetterDocumentService $letterService): bool => $letterService->isGlobalTteEnabled() && $this->isSelectedServiceTteEnabled() && ! $this->record->isTteSigned() && ! $this->isRejected())
                ->modalHeading('Tandatangani Surat')
                ->modalDescription('Sistem tidak menyimpan passphrase. Nilai ini hanya dikirim sekali ke BSrE BSSN.')
                ->modalSubmitActionLabel('Tandatangani')
                ->form([
                    Placeholder::make('bsre_mock_notice')
                        ->label('Mode Simulasi')
                        ->content('Aktif. Tanpa sertifikat resmi BSrE.')
                        ->visible(fn (): bool => (bool) config('bsre.mock')),
                    Placeholder::make('manual_completed_notice')
                        ->label('Perhatian Status')
                        ->content('Permohonan ini sudah berstatus Selesai manual. Melanjutkan TTE akan menerbitkan surat elektronik resmi.')
                        ->visible(fn (): bool => ($this->data['status'] ?? $this->record->status) === 'Selesai' && ! $this->record->isTteSigned()),
                    Placeholder::make('signer_info')
                        ->label('Pejabat Penanda Tangan')
                        ->content(function (LetterDocumentService $letterService): string {
                            $nik = preg_replace('/\D/', '', (string) Setting::where('key', 'tte_default_signer_nik')->value('value'));
                            $official = $letterService->resolveDefaultSigner();

                            if (! $official || strlen($nik) !== 16) {
                                return 'Belum diatur pada menu Pengaturan.';
                            }

                            $maskedNik = substr($nik, 0, 6).'******'.substr($nik, -4);

                            return $official->name.' - '.$official->position.' • NIK '.$maskedNik;
                        }),
                    TextInput::make('passphrase')
                        ->label('Passphrase BSrE')
                        ->password()
                        ->revealable()
                        ->required(),
                ])
                ->action(function (array $data, LetterDocumentService $letterService): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $signerNik = preg_replace('/\D/', '', (string) Setting::where('key', 'tte_default_signer_nik')->value('value'));
                    $official = $letterService->resolveDefaultSigner();

                    if (! $official || strlen($signerNik) !== 16) {
                        Notification::make()
                            ->danger()
                            ->title('Konfigurasi penanda tangan belum lengkap')
                            ->body('Data Lurah di Aparatur Kelurahan dan NIK 16 digit di Pengaturan wajib dilengkapi.')
                            ->send();

                        return;
                    }

                    try {
                        $letterService->signWithBsre(
                            $this->record->fresh(),
                            $official,
                            $signerNik,
                            (string) $data['passphrase'],
                            auth()->user()
                        );
                        // Refresh the record to ensure latest data (e.g., status, payload) is loaded
                        $this->reloadRecord();

                        $this->refreshFormData([
                            'letter_number',
                            'letter_date',
                            'letter_payload',
                            'status',
                            'tte_status',
                        ]);

                        $previewUrl = route('admin.service-request-letters.preview', [
                            'serviceRequest' => $this->record,
                            'type' => 'signed',
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Surat berhasil ditandatangani melalui BSrE')
                            ->actions([
                                Action::make('openSignedPreview')
                                    ->label('Lihat Surat')
                                    ->url($previewUrl, shouldOpenInNewTab: true)
                                    ->button(),
                            ])
                            ->send();

                        $this->js('window.open('.json_encode($previewUrl).', "_blank", "noopener,noreferrer")');
                    } catch (BsreException $e) {
                        $this->reloadRecord();
                        $this->refreshFormData([
                            'letter_number',
                            'letter_date',
                            'letter_payload',
                            'status',
                            'tte_status',
                        ]);

                        $notification = Notification::make()
                            ->danger()
                            ->title($e->isServerUnavailable ? 'Server BSrE sedang gangguan' : 'Penandatanganan BSrE gagal')
                            ->body($e->getMessage());

                        if ($e->isServerUnavailable && filled($this->record->draft_pdf_path)) {
                            $notification
                                ->persistent()
                                ->actions([
                                    Action::make('openDraftManual')
                                        ->label('Buka Draf PDF')
                                        ->url(route('admin.service-request-letters.preview', [
                                            'serviceRequest' => $this->record,
                                            'type' => 'draft',
                                        ]), shouldOpenInNewTab: true)
                                        ->button(),
                                ]);
                        }

                        $notification->send();
                    } catch (Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Terjadi kendala saat memproses TTE')
                            ->body('Sistem tidak dapat menyelesaikan proses TTE. Coba lagi atau hubungi pengelola.')
                            ->send();
                    }
                }),

            DeleteAction::make()
                ->visible(fn (): bool => ! $this->record->isTteSigned()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->isTteSigned()) {
            $data['status'] = $this->record->status;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->reloadRecord();
    }

    private function reloadRecord(): void
    {
        // Gunakan refresh() in-place agar referensi record di cachedSchemas Filament ikut terbarui
        $this->record->refresh();
        $this->record->load(['service', 'attachments']);
    }

    private function isSelectedServiceTteEnabled(): bool
    {
        $selectedServiceId = $this->data['service_id'] ?? null;
        if (blank($selectedServiceId) || (int) $selectedServiceId === (int) $this->record->service_id) {
            return (bool) $this->record->service?->is_tte_enabled;
        }

        return (bool) Service::whereKey($selectedServiceId)->value('is_tte_enabled');
    }

    private function isRejected(): bool
    {
        return ($this->data['status'] ?? $this->record->status) === 'Ditolak';
    }

    private function isApplicantRegistered(): bool
    {
        $nik = preg_replace('/\D/', '', (string) ($this->data['nik'] ?? $this->record->nik ?? ''));

        return strlen($nik) === 16 && Citizen::where('nik', $nik)->exists();
    }
}
