<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Models\Document;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dokumen')
                    ->schema([
                        TextInput::make('title')->label('Judul')
                            ->placeholder('Keputusan Lurah Nomor 3 Tahun 2026 tentang Standar Pelayanan')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('category')->label('Jenis Dokumen')
                            ->options(Document::CATEGORY_OPTIONS)
                            ->placeholder('Pilih jenis dokumen')
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $set(
                                    'information_classification',
                                    in_array($state, ['perencanaan', 'laporan'], true) ? 'berkala' : 'setiap_saat'
                                );
                            }),
                        Select::make('information_classification')->label('Klasifikasi Informasi Publik')
                            ->options(Document::INFORMATION_CLASSIFICATION_OPTIONS)
                            ->placeholder('Pilih klasifikasi informasi')
                            ->default('setiap_saat')
                            ->live()
                            ->helperText(fn (Get $get): string => match ($get('information_classification')) {
                                'berkala' => 'Rutin diumumkan tanpa permohonan (perencanaan, laporan tahunan, ringkasan anggaran).',
                                'serta_merta' => 'Diumumkan segera karena menyangkut keselamatan warga (bencana, wabah, gangguan layanan).',
                                'setiap_saat' => 'Informasi arsip yang tersedia kapan saja saat diminta warga, seperti keputusan lurah, surat edaran, dan standar pelayanan.',
                                default => 'Pilih sesuai sifat pengumuman dokumen.',
                            }),
                        TextInput::make('document_number')->label('Nomor Dokumen')
                            ->placeholder('03 Tahun 2026')
                            ->maxLength(100),
                        TextInput::make('year')->label('Tahun Penetapan')
                            ->numeric()
                            ->minValue(1990)
                            ->maxValue((int) date('Y') + 1)
                            ->placeholder((string) date('Y')),
                        DatePicker::make('published_date')->label('Tanggal Penetapan')
                            ->columnSpanFull(),
                        FileUpload::make('file')->label('Berkas')
                            ->helperText('PDF, Word, atau Excel maks. 10 MB. Jangan unggah berkas berisi NIK atau data pribadi warga.')
                            ->disk('public')
                            ->directory('documents')
                            ->maxSize(10240)
                            ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('description')->label('Deskripsi')
                            ->placeholder('Ringkasan pokok aturan atau isi dokumen resmi kelurahan')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
