<?php

namespace App\Filament\Resources\Agendas\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AgendaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Agenda')
                    ->description('Judul, jadwal pelaksanaan, dan lokasi kegiatan.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul')
                            ->placeholder('Musyawarah Kelurahan Perencanaan Pembangunan')
                            ->helperText('Judul ringkas kegiatan yang akan ditampilkan di kalender dan beranda.')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->helperText('Kosongkan jika kegiatan berlangsung 1 hari.')
                            ->afterOrEqual('start_date'),
                        TimePicker::make('start_time')
                            ->label('Jam Mulai')
                            ->seconds(false),
                        TimePicker::make('end_time')
                            ->label('Jam Selesai')
                            ->seconds(false),
                        TextInput::make('location')
                            ->label('Lokasi')
                            ->placeholder('Aula Kantor Kelurahan / Lingkungan I')
                            ->helperText('Tempat pelaksanaan kegiatan.')
                            ->maxLength(255),
                        TextInput::make('organizer')
                            ->label('Penyelenggara')
                            ->placeholder('Pemerintah Kelurahan / LPMK / PKK')
                            ->helperText('Pihak atau lembaga pelaksana kegiatan.')
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(4)
                            ->placeholder('Ringkasan agenda, peserta yang diundang, atau catatan penting lainnya.')
                            ->helperText('Uraian singkat kegiatan untuk warga.')
                            ->columnSpanFull(),
                        Toggle::make('is_annual')
                            ->label('Agenda Tahunan')
                            ->helperText('Aktifkan untuk kegiatan rutin tahunan (Musrenbangkel, HUT RI, dll).')
                            ->default(false),
                        Toggle::make('is_published')
                            ->label('Tayang')
                            ->helperText('Tampilkan agenda ini di halaman publik dan beranda.')
                            ->default(true),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
