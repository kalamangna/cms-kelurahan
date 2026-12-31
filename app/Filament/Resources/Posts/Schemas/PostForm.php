<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konten Berita')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')->label('Judul')
                            ->placeholder('Pelaksanaan Musrenbangdes Tahun 2026')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('category_id')->label('Kategori')
                            ->placeholder('Pilih Kategori Artikel')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                        FileUpload::make('featured_image')->label('Gambar Utama')
                            ->helperText('Foto sampul artikel format JPG, PNG, atau WebP (maksimal 2 MB). Foto portrait otomatis disesuaikan ke rasio 16:9 dengan latar buram.')
                            ->disk('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageResizeTargetWidth(1200)
                            ->maxSize(2048)
                            ->nullable()
                            ->directory('posts')
                            ->columnSpanFull(),
                        RichEditor::make('content')->label('Isi Berita')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Pengaturan Publikasi')
                    ->columnSpanFull()
                    ->schema([
                        DateTimePicker::make('published_at')->label('Tanggal Publikasi')
                            ->placeholder('Kosongkan untuk terbit sekarang')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
