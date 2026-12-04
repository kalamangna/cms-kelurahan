<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nama Kategori')
                    ->placeholder('Berita Utama atau Program Kelurahan')
                    ->helperText('Nama kelompok kategori artikel berita.')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
