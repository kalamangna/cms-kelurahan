<?php

namespace App\Filament\Resources\ServiceSurveys\Tables;

use App\Models\ServiceSurvey;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ServiceSurveysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('respondent_name')
                    ->label('Responden')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label('Jenis Kelamin')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('age')
                    ->label('Usia')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} thn" : '-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('education')
                    ->label('Pendidikan')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('occupation')
                    ->label('Pekerjaan')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('service.title')
                    ->label('Layanan')
                    ->default('Layanan Umum Kantor Kelurahan')
                    ->searchable(),
                TextColumn::make('ikm_score')
                    ->label('Nilai IKM')
                    ->state(fn (ServiceSurvey $record): string => number_format($record->ikmScore(), 2, ',', '.')),
                TextColumn::make('feedback')
                    ->label('Saran dan Masukan')
                    ->limit(50)
                    ->placeholder('Tidak ada'),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->formatStateUsing(fn ($state): string => $state?->locale('id')->translatedFormat('d M Y, H:i') ?? '-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        'Laki-laki' => 'Laki-laki',
                        'Perempuan' => 'Perempuan',
                    ]),
                SelectFilter::make('education')
                    ->label('Pendidikan')
                    ->options(array_combine(ServiceSurvey::EDUCATIONS, ServiceSurvey::EDUCATIONS)),
                SelectFilter::make('occupation')
                    ->label('Pekerjaan')
                    ->options(array_combine(ServiceSurvey::OCCUPATIONS, ServiceSurvey::OCCUPATIONS)),
                SelectFilter::make('service_id')
                    ->label('Layanan')
                    ->relationship('service', 'title'),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
