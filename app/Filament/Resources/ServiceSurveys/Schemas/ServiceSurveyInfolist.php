<?php

namespace App\Filament\Resources\ServiceSurveys\Schemas;

use App\Models\ServiceSurvey;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class ServiceSurveyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $scoreEntries = [];
        foreach (ServiceSurvey::ELEMENTS as $key => $meta) {
            $scoreEntries[] = TextEntry::make($key)
                ->label($meta['label'])
                ->badge()
                ->color(fn (?int $state): string => match ($state) {
                    4 => 'success',
                    3 => 'info',
                    2 => 'warning',
                    1 => 'danger',
                    default => 'gray',
                })
                ->formatStateUsing(fn (?int $state): string => $state ? $state.' - '.(ServiceSurvey::SCALE_LABELS[$state] ?? '') : '-');
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make('Identitas Responden')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema([
                        TextEntry::make('respondent_name')
                            ->label('Nama Responden')
                            ->placeholder('-'),
                        TextEntry::make('age')
                            ->label('Usia')
                            ->formatStateUsing(fn (?int $state): string => $state ? "{$state} tahun" : '-'),
                        TextEntry::make('gender')
                            ->label('Jenis Kelamin')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('education')
                            ->label('Pendidikan Terakhir')
                            ->placeholder('-'),
                        TextEntry::make('occupation')
                            ->label('Pekerjaan')
                            ->placeholder('-'),
                        TextEntry::make('service.title')
                            ->label('Layanan yang Dinilai')
                            ->placeholder('Layanan Umum Kantor Kelurahan'),
                        TextEntry::make('ikm_score')
                            ->label('Nilai IKM')
                            ->badge()
                            ->color('primary')
                            ->state(fn (ServiceSurvey $record): string => number_format($record->ikmScore(), 2, ',', '.')),
                        TextEntry::make('created_at')
                            ->label('Waktu Pengisian')
                            ->formatStateUsing(fn ($state): string => $state ? Carbon::parse($state)->locale('id')->translatedFormat('d F Y, H:i') : '-'),
                    ]),
                Section::make('Penilaian 9 Unsur Pelayanan')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->schema($scoreEntries),
                Section::make('Saran dan Masukan')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('feedback')
                            ->hiddenLabel()
                            ->placeholder('Tidak ada saran atau masukan.'),
                    ]),
            ]);
    }
}
