<?php

namespace App\Filament\Resources\KelurahanPotentials\Schemas;

use App\Models\KelurahanPotential;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KelurahanPotentialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Potensi Kelurahan')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')->label('Judul Potensi')
                                    ->placeholder('Sentra Kuliner Pesisir Lappa')
                                    ->helperText('Nama potensi keunggulan kelurahan.')
                                    ->required()
                                    ->maxLength(255),
                                Select::make('category')->label('Kategori')
                                    ->placeholder('Pilih Kategori')
                                    ->helperText('Kelompok sektor potensi kelurahan.')
                                    ->options(KelurahanPotential::CATEGORIES)
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                        RichEditor::make('description')->label('Deskripsi')
                            ->placeholder('Uraikan keunggulan dan daya tarik potensi kelurahan ini...')
                            ->helperText('Penjelasan rinci mengenai potensi kelurahan.')
                            ->required()
                            ->columnSpanFull(),
                        FileUpload::make('image')->label('Foto Pendukung')
                            ->helperText('Unggah foto format JPG, PNG, atau WebP. Maksimal 2 MB.')
                            ->disk('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->validationMessages([
                                'mimetypes' => 'Foto pendukung harus berformat JPG, PNG, atau WebP.',
                            ])
                            ->imageResizeTargetWidth(1000)
                            ->maxSize(2048)
                            ->nullable()
                            ->directory('potentials')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
