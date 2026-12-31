<?php

namespace App\Filament\Resources\Officials\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')->label('Foto')
                    ->circular()
                    ->defaultImageUrl(asset('img/meta.webp')),
                TextColumn::make('name')->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nip')->label('NIP')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('position')->label('Jabatan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rank')->label('Pangkat')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('parent.name')->label('Atasan')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('level')->label('Tingkat')
                    ->formatStateUsing(fn ($state) => match ((int) $state) {
                        1 => 'Lurah',
                        2 => 'Sekretaris Kelurahan',
                        3 => 'Kepala Seksi',
                        4 => 'Kepala Lingkungan',
                        5 => 'Staf Kelurahan',
                        default => 'Lainnya',
                    })
                    ->sortable(),
                TextColumn::make('source')->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'simpeg' => 'SIMPEG',
                        'lingkungan' => 'Lingkungan',
                        'kecamatan' => 'Kecamatan',
                        default => 'Manual',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'simpeg' => 'info',
                        'lingkungan' => 'success',
                        'kecamatan' => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('order')->label('Urutan')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
