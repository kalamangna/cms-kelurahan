<?php

namespace App\Filament\Resources\Families\Tables;

use App\Models\Family;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FamiliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('citizens'))
            ->columns([
                // ── Kolom utama (selalu tampil) ──────────────────────────────────
                TextColumn::make('kk_number')
                    ->label('No. KK')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->formatStateUsing(fn ($state) => $state && strlen($state) >= 16 ? substr($state, 0, 6).'******'.substr($state, -4) : ($state ? substr($state, 0, 4).'***' : null)),

                TextColumn::make('head_name')
                    ->label('Kepala Keluarga')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('lingkungan.name')
                    ->label('Lingkungan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('rt')
                    ->label('RT/RW')
                    ->formatStateUsing(fn ($state, Family $record) => "RT {$record->rt} RW {$record->rw}")
                    ->sortable(),

                TextColumn::make('family_member_count')
                    ->label('Anggota')
                    ->formatStateUsing(function ($state, Family $record): string {
                        $realCount = (int) ($record->citizens_count ?? 0);

                        return $realCount > 0 ? "{$realCount} Jiwa" : "{$state} Jiwa";
                    })
                    ->badge()
                    ->color(fn (Family $record): string => (int) ($record->citizens_count ?? 0) > 0 ? 'success' : 'gray')
                    ->sortable(),

                // ── Kolom tambahan (tersembunyi, bisa diaktifkan) ────────────────
                TextColumn::make('head_nik')
                    ->label('NIK KK')
                    ->searchable()
                    ->placeholder('-')
                    ->copyable()
                    ->fontFamily('mono')
                    ->formatStateUsing(fn ($state) => $state && strlen($state) >= 16 ? substr($state, 0, 6).'******'.substr($state, -4) : ($state ? substr($state, 0, 4).'***' : null))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('photo_front')
                    ->label('Foto Rumah')
                    ->formatStateUsing(fn ($state) => empty($state) ? '-' : (str_starts_with($state, 'http') ? 'Google Drive' : 'Foto Lokal'))
                    ->icon(fn ($state) => empty($state) ? null : (str_starts_with($state, 'http') ? 'heroicon-m-link' : 'heroicon-m-photo'))
                    ->url(fn ($state) => empty($state) ? null : (str_starts_with($state, 'http') ? $state : asset('storage/'.$state)), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('photo_kk')
                    ->label('Foto KK')
                    ->formatStateUsing(fn ($state) => empty($state) ? '-' : (str_starts_with($state, 'http') ? 'Google Drive' : 'Foto Lokal'))
                    ->icon(fn ($state) => empty($state) ? null : (str_starts_with($state, 'http') ? 'heroicon-m-link' : 'heroicon-m-photo'))
                    ->url(fn ($state) => empty($state) ? null : (str_starts_with($state, 'http') ? $state : asset('storage/'.$state)), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('lingkungan_id')
                    ->relationship('lingkungan', 'name')
                    ->label('Lingkungan')
                    ->searchable()
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
