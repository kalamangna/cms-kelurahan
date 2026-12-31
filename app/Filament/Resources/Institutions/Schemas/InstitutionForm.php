<?php

namespace App\Filament\Resources\Institutions\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Lembaga')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Lembaga')
                                    ->placeholder('Lembaga Pemberdayaan Masyarakat Kelurahan')
                                    ->required(),
                                FileUpload::make('logo')
                                    ->label('Logo Lembaga')
                                    ->helperText('Unggah logo format JPG, PNG, atau WebP. Maksimal 2 MB.')
                                    ->disk('public')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->imageResizeTargetWidth(400)
                                    ->maxSize(2048)
                                    ->nullable()
                                    ->directory('institutions'),
                            ])
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->label('Profil Lembaga')
                            ->nullable()
                            ->columnSpanFull(),
                        Repeater::make('management')
                            ->label('Struktur Pengurus')
                            ->schema([
                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        TextInput::make('position')
                                            ->label('Jabatan')
                                            ->placeholder('Ketua')
                                            ->required(),
                                        TextInput::make('name')
                                            ->label('Nama Lengkap')
                                            ->placeholder('Nama pengurus')
                                            ->required(),
                                    ]),
                            ])
                            ->collapsible()
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
