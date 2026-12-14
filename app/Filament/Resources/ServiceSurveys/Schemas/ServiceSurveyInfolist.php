<?php

namespace App\Filament\Resources\ServiceSurveys\Schemas;

use App\Models\ServiceSurvey;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceSurveyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $scoreEntries = [];
        foreach (ServiceSurvey::ELEMENTS as $key => $meta) {
            $scoreEntries[] = TextEntry::make($key)
                ->label($meta['label'])
                ->formatStateUsing(fn (?int $state): string => $state ? $state.' - '.(ServiceSurvey::SCALE_LABELS[$state] ?? '') : '-');
        }

        return $schema
            ->components([
                Section::make('Identitas Responden')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('respondent_name')->label('Nama Responden'),
                        TextEntry::make('age')
                            ->label('Usia')
                            ->formatStateUsing(fn (?int $state): string => $state ? "{$state} tahun" : '-'),
                        TextEntry::make('gender')->label('Jenis Kelamin'),
                        TextEntry::make('education')
                            ->label('Pendidikan Terakhir')
                            ->default('-'),
                        TextEntry::make('occupation')
                            ->label('Pekerjaan')
                            ->default('-'),
                        TextEntry::make('service.title')
                            ->label('Layanan yang Dinilai')
                            ->default('Layanan Umum Kantor Kelurahan'),
                        TextEntry::make('created_at')
                            ->label('Waktu Pengisian')
                            ->formatStateUsing(fn ($state): string => $state?->locale('id')->translatedFormat('d F Y, H:i') ?? '-'),
                    ]),
                Section::make('Penilaian 9 Unsur Pelayanan')
                    ->columns(3)
                    ->schema($scoreEntries),
                Section::make('Saran dan Masukan')
                    ->schema([
                        TextEntry::make('feedback')
                            ->hiddenLabel()
                            ->default('Tidak ada saran atau masukan.'),
                    ]),
            ]);
    }
}
