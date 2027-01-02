<?php

namespace App\Filament\Resources\Lingkungans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LingkungansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->select([
                'id',
                'kelurahan_id',
                'name',
                'head_name',
                'head_phone',
                'total_rt',
                'total_rw',
                'show_public_contacts',
                'created_at',
            ])->selectRaw("(geojson IS NOT NULL AND geojson != '') AS has_geojson")->withCount('citizens'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama Lingkungan')->searchable()->sortable(),
                TextColumn::make('head_name')->label('Kepala Lingkungan')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('head_phone')->label('Kontak Dinas')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_rt')->label('RT')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_rw')->label('RW')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('citizens_count')->label('Jumlah Penduduk')
                    ->counts('citizens')
                    ->sortable(),
                IconColumn::make('show_public_contacts')->label('Kontak Publik')->boolean()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('has_geojson')
                    ->label('Status Spasial')
                    ->state(fn ($record): string => (bool) $record->has_geojson ? 'Terpetakan' : 'Belum')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Terpetakan' ? 'success' : 'gray'),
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
