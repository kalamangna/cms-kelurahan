<?php

namespace App\Filament\Resources\Galleries\Schemas;

use App\Models\Gallery;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Galeri')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')->label('Judul')
                                    ->placeholder('Pelaksanaan Kerja Bakti Lingkungan')
                                    ->helperText('Judul atau nama kegiatan galeri.')
                                    ->required(),
                                Select::make('type')->label('Tipe Galeri')
                                    ->placeholder('Pilih Tipe Galeri')
                                    ->helperText('Tipe media galeri kegiatan.')
                                    ->options([
                                        'foto' => 'Foto',
                                        'video' => 'Video',
                                    ])
                                    ->default('foto')
                                    ->required()
                                    ->live(),
                            ])
                            ->columnSpanFull(),
                        TextInput::make('youtube_url')->label('Tautan Video')
                            ->placeholder('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
                            ->helperText('Mendukung tautan YouTube, YouTube Shorts, dan video Facebook.')
                            ->url()
                            ->rules([
                                fn ($get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    if ($get('type') === 'video' && ! Gallery::isSupportedVideoUrl(is_string($value) ? $value : null)) {
                                        $fail('Tautan video harus berasal dari YouTube atau Facebook.');
                                    }
                                },
                            ])
                            ->visible(fn ($get) => $get('type') === 'video')
                            ->required(fn ($get) => $get('type') === 'video')
                            ->columnSpanFull(),
                        FileUpload::make('image')
                            ->label(fn ($get): string => $get('type') === 'video' ? 'Thumbnail Video Opsional' : 'Foto')
                            ->helperText(fn ($get): string => $get('type') === 'video'
                                ? 'Opsional untuk video Facebook agar tampilan sampul tetap rapi. Maksimal 2 MB.'
                                : 'Unggah foto dokumentasi kegiatan. Maksimal 2 MB.')
                            ->disk('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageResizeTargetWidth(1200)
                            ->maxSize(2048)
                            ->directory('galleries')
                            ->visible(fn ($get) => in_array($get('type'), ['foto', 'video'], true))
                            ->required(fn ($get) => $get('type') === 'foto')
                            ->columnSpanFull(),
                        Textarea::make('description')->label('Deskripsi')
                            ->placeholder('Dokumentasi kegiatan warga kelurahan')
                            ->helperText('Keterangan singkat mengenai dokumentasi ini.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
