<?php

namespace App\Filament\Resources\GuestBooks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuestBooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('institution_address')->label('Instansi dan Alamat')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')->label('Nomor Kontak')
                    ->searchable(),
                TextColumn::make('purpose')->label('Keperluan')
                    ->limit(50),
                TextColumn::make('created_at')->label('Tanggal Kunjungan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
