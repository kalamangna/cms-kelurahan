<?php

namespace App\Filament\Resources\InformationRequests\Tables;

use App\Models\InformationRequest;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InformationRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ticket_number')
                    ->label('Nomor Tiket')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('applicant_name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('applicant_phone')
                    ->label('WhatsApp')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('information_requested')
                    ->label('Informasi Diminta')
                    ->limit(35)
                    ->searchable(),
                TextColumn::make('delivery_method')
                    ->label('Pengiriman')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Menunggu' => 'gray',
                        'Diproses' => 'warning',
                        'Selesai' => 'success',
                        'Ditolak' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sla_due')
                    ->label('Jatuh Tempo SLA')
                    ->state(function (InformationRequest $record): string {
                        $label = $record->dueAt()->locale('id')->translatedFormat('d M Y');

                        return $record->isOverdue() ? "Terlambat ({$label})" : $label;
                    })
                    ->badge()
                    ->color(fn (InformationRequest $record): string => match (true) {
                        $record->isOverdue() => 'danger',
                        in_array($record->status, ['Selesai', 'Ditolak'], true) => 'success',
                        default => 'warning',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(array_combine(InformationRequest::STATUSES, InformationRequest::STATUSES)),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('whatsapp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->url(function ($record): string {
                        $waNumber = preg_replace('/[^0-9]/', '', $record->applicant_phone ?? '');
                        if (str_starts_with($waNumber, '0')) {
                            $waNumber = '62'.substr($waNumber, 1);
                        }
                        $response = $record->response_note ? "\n\nTanggapan: {$record->response_note}" : '';
                        $statusLabel = match ($record->status) {
                            'Diproses' => 'sedang DIPROSES',
                            'Selesai' => 'telah SELESAI ditindaklanjuti',
                            'Ditolak' => 'tidak dapat dipenuhi',
                            default => 'masih MENUNGGU verifikasi',
                        };
                        $message = "Halo {$record->applicant_name}, permohonan informasi PPID Anda dengan Nomor Tiket {$record->ticket_number} {$statusLabel}.{$response}\n\nTerima kasih.";

                        return "https://wa.me/{$waNumber}?text=".urlencode($message);
                    })
                    ->openUrlInNewTab()
                    ->visible(fn ($record): bool => ! empty($record->applicant_phone)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
