<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pengguna')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('name')->label('Nama Lengkap')
                                    ->required(),
                                TextInput::make('username')->label('Username')
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('roles')->label('Peran')
                                    ->placeholder('Pilih Peran')
                                    ->relationship('roles', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->required(),
                                TextInput::make('password')->label('Kata Sandi')
                                    ->helperText('Kosongkan jika sandi tidak diubah.')
                                    ->password()
                                    ->dehydrated(fn (?string $state) => filled($state))
                                    ->required(fn (string $context): bool => $context === 'create'),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
