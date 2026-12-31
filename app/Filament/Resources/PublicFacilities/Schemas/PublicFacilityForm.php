<?php

namespace App\Filament\Resources\PublicFacilities\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PublicFacilityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Fasilitas Umum')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('name')->label('Nama Fasilitas')
                                    ->placeholder('Puskesmas Pembantu Lingkungan Selatan')
                                    ->required(),
                                Select::make('type')->label('Kategori Fasilitas')
                                    ->placeholder('Pilih Kategori')
                                    ->options([
                                        'Pendidikan' => 'Pendidikan',
                                        'Ibadah' => 'Ibadah',
                                        'Kesehatan' => 'Kesehatan',
                                        'Pemerintahan' => 'Pemerintahan',
                                        'Umum' => 'Umum',
                                    ])
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('latitude')
                                    ->label('Latitude')
                                    ->placeholder('-5.1010335')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, $set) {
                                        if (empty($state)) {
                                            return;
                                        }
                                        if (str_contains($state, ',')) {
                                            $parts = explode(',', $state);
                                            $lat = trim($parts[0]);
                                            $lng = trim($parts[1]);
                                            if (is_numeric($lat) && is_numeric($lng)) {
                                                $set('latitude', $lat);
                                                $set('longitude', $lng);
                                            }
                                        } elseif (str_contains($state, 'google.com/maps') || str_contains($state, 'goo.gl/maps')) {
                                            if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $state, $matches)) {
                                                $set('latitude', $matches[1]);
                                                $set('longitude', $matches[2]);
                                            }
                                        }
                                    })
                                    ->minValue(-90.0)
                                    ->maxValue(90.0)
                                    ->required()
                                    ->rules(['numeric', 'regex:/^-?\d+(\.\d+)?$/'])
                                    ->validationMessages([
                                        'numeric' => 'Latitude harus berupa angka.',
                                        'regex' => 'Format Latitude harus menggunakan tanda titik (.) desimal (contoh: -5.1010335).',
                                        'min_value' => 'Latitude tidak boleh kurang dari -90.',
                                        'max_value' => 'Latitude tidak boleh lebih dari 90.',
                                    ])
                                    ->helperText('Contoh: -5.1010335. Bisa tempel koordinat (lat, lng) atau tautan Google Maps.'),
                                TextInput::make('longitude')
                                    ->label('Longitude')
                                    ->placeholder('120.2567890')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, $set) {
                                        if (empty($state)) {
                                            return;
                                        }
                                        if (str_contains($state, ',')) {
                                            $parts = explode(',', $state);
                                            $lat = trim($parts[0]);
                                            $lng = trim($parts[1]);
                                            if (is_numeric($lat) && is_numeric($lng)) {
                                                $set('latitude', $lat);
                                                $set('longitude', $lng);
                                            }
                                        }
                                    })
                                    ->minValue(-180.0)
                                    ->maxValue(180.0)
                                    ->required()
                                    ->rules(['numeric', 'regex:/^-?\d+(\.\d+)?$/'])
                                    ->validationMessages([
                                        'numeric' => 'Longitude harus berupa angka.',
                                        'regex' => 'Format Longitude harus menggunakan tanda titik (.) desimal (contoh: 120.2567890).',
                                        'min_value' => 'Longitude tidak boleh kurang dari -180.',
                                        'max_value' => 'Longitude tidak boleh lebih dari 180.',
                                    ])
                                    ->helperText('Contoh: 120.2567890. Gunakan titik (.) sebagai desimal.'),
                            ])
                            ->columnSpanFull(),
                        TextInput::make('address')->label('Alamat')
                            ->placeholder('Lingkungan Selatan, RT 003 RW 001')
                            ->columnSpanFull(),
                        Textarea::make('description')->label('Catatan Fasilitas')
                            ->placeholder('Gedung dua lantai, beroperasi setiap hari kerja')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
