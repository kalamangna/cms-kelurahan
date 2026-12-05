<?php

namespace App\Filament\Resources\PopupInfographics\Schemas;

use App\Models\PopupInfographic;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PopupInfographicForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Infografis')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Poster')
                            ->placeholder('Poster Lomba HUT RI')
                            ->helperText('Judul singkat poster atau infografis.')
                            ->nullable()
                            ->columnSpanFull(),
                        FileUpload::make('image')
                            ->label('Gambar Poster atau Infografis')
                            ->helperText('Unggah gambar poster atau infografis. Maksimal 2 MB.')
                            ->disk('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageResizeTargetWidth(700)
                            ->maxSize(2048)
                            ->required()
                            ->directory('settings')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Urutan Muncul')
                            ->placeholder('1')
                            ->helperText('Urutan tampil dari angka terkecil.')
                            ->numeric()
                            ->default(fn () => (PopupInfographic::max('sort_order') ?? 0) + 1)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
