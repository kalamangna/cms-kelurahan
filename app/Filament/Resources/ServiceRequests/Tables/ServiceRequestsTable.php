<?php

namespace App\Filament\Resources\ServiceRequests\Tables;

use App\Models\ServiceRequest;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ServiceRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withExists('citizen'))
            ->columns([
                TextColumn::make('ticket_number')->label('Nomor Tiket')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nik')->label('NIK')
                    ->searchable()
                    ->formatStateUsing(fn ($state) => $state && strlen($state) >= 16 ? substr($state, 0, 6).'******'.substr($state, -4) : ($state ? substr($state, 0, 4).'***' : null))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')->label('Nama Pemohon')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('citizen_exists')
                    ->label('Kependudukan')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'Terdaftar' : 'Belum Terdaftar')
                    ->color(fn ($state): string => $state ? 'success' : 'warning')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('service.title')->label('Layanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('attachments_count')
                    ->label('Berkas')
                    ->counts('attachments')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "{$state} berkas" : 'Tidak ada')
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Menunggu' => 'gray',
                        'Diproses' => 'warning',
                        'Selesai' => 'success',
                        'Ditolak' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('tte_status')->label('Status TTE')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        ServiceRequest::TTE_DRAFT => 'Draf',
                        ServiceRequest::TTE_SIGNED => 'Sudah TTE',
                        ServiceRequest::TTE_REVOKED => 'Dicabut',
                        default => 'Belum Ada',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        ServiceRequest::TTE_DRAFT => 'warning',
                        ServiceRequest::TTE_SIGNED => 'success',
                        ServiceRequest::TTE_REVOKED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Diajukan Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'Menunggu' => 'Menunggu',
                        'Diproses' => 'Diproses',
                        'Selesai' => 'Selesai',
                        'Ditolak' => 'Ditolak',
                    ]),
                SelectFilter::make('tte_status')
                    ->label('Status TTE')
                    ->options([
                        ServiceRequest::TTE_NONE => 'Belum Ada',
                        ServiceRequest::TTE_DRAFT => 'Draf',
                        ServiceRequest::TTE_SIGNED => 'Sudah TTE',
                        ServiceRequest::TTE_REVOKED => 'Dicabut',
                    ]),
                SelectFilter::make('service_id')
                    ->label('Layanan')
                    ->relationship('service', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->url(fn (ServiceRequest $record): string => $record->buildWhatsAppNotification()['url'] ?? '')
                    ->openUrlInNewTab()
                    ->visible(fn (ServiceRequest $record): bool => preg_replace('/[^0-9]/', '', (string) ($record->phone ?? '')) !== ''),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (ServiceRequest $record): bool => ! $record->isTteSigned()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (Collection $records, DeleteBulkAction $action): void {
                            if ($records->contains(fn (ServiceRequest $record): bool => $record->isTteSigned())) {
                                Notification::make()
                                    ->danger()
                                    ->title('Permohonan bertanda tangan TTE tidak dapat dihapus')
                                    ->body('Cabut surat TTE sebelum menghapus permohonan.')
                                    ->send();

                                $action->cancel();
                            }
                        }),
                ]),
            ]);
    }
}
