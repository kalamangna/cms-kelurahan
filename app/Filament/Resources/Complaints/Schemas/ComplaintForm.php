<?php

namespace App\Filament\Resources\Complaints\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ComplaintForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengaduan')
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('ticket_badge')
                            ->label('Nomor Tiket')
                            ->visible(fn ($record): bool => $record !== null)
                            ->content(fn ($record) => $record?->ticket_number ? new HtmlString(
                                "<div style='display: inline-flex; align-items: center; background-color: color-mix(in srgb, var(--primary-500) 14%, transparent); border: 1px solid color-mix(in srgb, var(--primary-500) 35%, transparent); padding: 8px 16px; border-radius: 10px; font-family: monospace; font-size: 16px; font-weight: 800; color: light-dark(var(--primary-700), var(--primary-300)); letter-spacing: 1px;'>"
                                .e($record->ticket_number)
                                .'</div>'
                            ) : '-')
                            ->columnSpanFull(),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Pelapor')
                                    ->placeholder('Andi Muhammad')
                                    ->required()
                                    ->columnSpan(1),
                                TextInput::make('phone')
                                    ->label('WhatsApp')
                                    ->placeholder('081234567890')
                                    ->tel()
                                    ->required()
                                    ->columnSpan(1),
                            ]),

                        TextInput::make('title')
                            ->label('Judul Pengaduan')
                            ->placeholder('Lampu jalan padam di Lingkungan Selatan')
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('content')
                            ->label('Rincian Pengaduan')
                            ->placeholder('Lokasi, waktu kejadian, dan rincian kendala')
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Tindak Lanjut')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->placeholder('Pilih status')
                            ->options([
                                'Menunggu' => 'Menunggu',
                                'Diproses' => 'Diproses',
                                'Selesai' => 'Selesai',
                            ])
                            ->default('Menunggu')
                            ->required(),

                        Textarea::make('response')
                            ->label('Tanggapan')
                            ->placeholder('Petugas menjadwalkan perbaikan pekan ini')
                            ->rows(4),
                    ]),
            ]);
    }
}
