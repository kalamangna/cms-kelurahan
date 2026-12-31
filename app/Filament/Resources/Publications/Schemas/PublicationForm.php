<?php

namespace App\Filament\Resources\Publications\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PublicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Publikasi')
                    ->schema([
                        TextInput::make('title')->label('Judul Publikasi')
                            ->placeholder('Kelurahan Dalam Angka 2026')
                            ->required()
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('type')->label('Tipe Publikasi')
                                    ->placeholder('Pilih Tipe')
                                    ->options([
                                        'Kelurahan Dalam Angka' => 'Kelurahan Dalam Angka',
                                        'Profil Statistik Kelurahan' => 'Profil Statistik Kelurahan',
                                        'Infografis' => 'Infografis',
                                    ])
                                    ->required(),
                                TextInput::make('year')->label('Tahun Diterbitkan')
                                    ->placeholder('2026')
                                    ->numeric()
                                    ->default(date('Y'))
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                        FileUpload::make('cover')
                            ->label('Sampul')
                            ->helperText('Unggah gambar sampul format JPG, PNG, atau WebP. Maksimal 2 MB.')
                            ->disk('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageResizeTargetWidth(600)
                            ->maxSize(2048)
                            ->nullable()
                            ->directory('publications/covers')
                            ->columnSpanFull(),
                        FileUpload::make('pdf_file')->label('File Buku PDF')
                            ->disk('public')
                            ->directory('publications/pdfs')
                            ->acceptedFileTypes(['application/pdf'])
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
