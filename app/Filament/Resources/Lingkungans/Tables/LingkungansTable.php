<?php

namespace App\Filament\Resources\Lingkungans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LingkungansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Lingkungan')->searchable()->sortable(),
                TextColumn::make('head_name')->label('Kepala Lingkungan')->searchable()->sortable(),
                TextColumn::make('head_phone')->label('Kontak Dinas')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_rt')->label('RT')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_rw')->label('RW')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('citizens_count')->label('Jumlah Penduduk')
                    ->counts('citizens')
                    ->sortable(),
                IconColumn::make('show_public_contacts')->label('Kontak Publik')->boolean()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('geojson')
                    ->label('Status Spasial')
                    ->state(fn ($record) => $record->geojson ? 'Terpetakan' : 'Belum')
                    ->badge()
                    ->color(fn ($state) => $state === 'Terpetakan' ? 'success' : 'gray'),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d/m/Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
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
