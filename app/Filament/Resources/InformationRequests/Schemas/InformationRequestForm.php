<?php

namespace App\Filament\Resources\InformationRequests\Schemas;

use App\Models\InformationRequest;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class InformationRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pemohon dan Informasi')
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
                                TextInput::make('applicant_name')
                                    ->label('Nama Pemohon')
                                    ->placeholder('Budi Santoso')
                                    ->required(),
                                TextInput::make('applicant_phone')
                                    ->label('Nomor WhatsApp')
                                    ->placeholder('081234567890')
                                    ->tel()
                                    ->required(),
                                TextInput::make('applicant_email')
                                    ->label('Email')
                                    ->email()
                                    ->placeholder('nama@gmail.com'),
                                TextInput::make('applicant_address')
                                    ->label('Alamat Domisili')
                                    ->placeholder('Lingkungan Selatan')
                                    ->required(),
                            ]),

                        Textarea::make('information_requested')
                            ->label('Rincian Informasi yang Dibutuhkan')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('purpose')
                            ->label('Tujuan Penggunaan Informasi')
                            ->rows(2)
                            ->required()
                            ->columnSpanFull(),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('delivery_format')
                                    ->label('Bentuk Salinan')
                                    ->options(array_combine(InformationRequest::DELIVERY_FORMATS, InformationRequest::DELIVERY_FORMATS))
                                    ->default('Digital')
                                    ->required(),
                                Select::make('delivery_method')
                                    ->label('Cara Pengiriman')
                                    ->options(array_combine(InformationRequest::DELIVERY_METHODS, InformationRequest::DELIVERY_METHODS))
                                    ->default('Email')
                                    ->required(),
                            ]),
                    ]),

                Section::make('Tindak Lanjut PPID')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(array_combine(InformationRequest::STATUSES, InformationRequest::STATUSES))
                            ->default('Menunggu')
                            ->required(),

                        Textarea::make('response_note')
                            ->label('Tanggapan Petugas')
                            ->placeholder('Informasi tersedia dan dapat diunduh melalui lampiran.')
                            ->rows(4),

                        FileUpload::make('response_file')
                            ->label('Berkas Jawaban Informasi')
                            ->disk('local')
                            ->visibility('private')
                            ->directory('ppid-responses')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable()
                            ->helperText('Maksimal 5 MB. Mendukung PDF, gambar, Word, dan Excel.'),
                    ]),
            ]);
    }
}
