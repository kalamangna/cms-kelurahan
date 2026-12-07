<?php

namespace App\Filament\Resources\Lingkungans\Schemas;

use App\Services\TenantContext;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class LingkunganForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Lingkungan')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lingkungan')
                            ->placeholder('Lingkungan Selatan')
                            ->helperText('Tulis nama tanpa kata "Lingkungan".')
                            ->required()
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule) => $rule->where('kelurahan_id', app(TenantContext::class)->id())
                            ),
                        TextInput::make('head_name')
                            ->label('Nama Kepala Lingkungan')
                            ->placeholder('Andi Amran')
                            ->helperText('Nama pejabat Kepala Lingkungan. Otomatis tampil pada daftar dan bagan Aparatur Kelurahan.'),
                        TextInput::make('head_phone')
                            ->label('Kontak Dinas Kepala Lingkungan')
                            ->placeholder('081234567890')
                            ->helperText('Nomor telepon atau WhatsApp dinas Kepala Lingkungan.')
                            ->maxLength(30),
                        Toggle::make('show_public_contacts')
                            ->label('Tampilkan Kontak di Halaman Publik')
                            ->helperText('Aktifkan agar kontak Kepala Lingkungan dan pengurus RW/RT tampil di halaman profil.')
                            ->default(true),
                        TextInput::make('total_rt')
                            ->label('Jumlah RT')
                            ->placeholder('4')
                            ->helperText('Jumlah RT di lingkungan ini.')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        TextInput::make('total_rw')
                            ->label('Jumlah RW')
                            ->placeholder('2')
                            ->helperText('Jumlah RW di lingkungan ini.')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Pengurus RW dan RT')
                    ->description('Daftar ketua RW dan RT di lingkungan ini untuk direktori pelayanan warga.')
                    ->schema([
                        Repeater::make('rt_rw_directory')
                            ->label('Daftar Pengurus RW dan RT')
                            ->schema([
                                TextInput::make('role')
                                    ->label('Jabatan Wilayah')
                                    ->placeholder('Ketua RW 01 atau Ketua RT 001 RW 01')
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('name')
                                    ->label('Nama Pengurus')
                                    ->placeholder('Muh. Yusuf')
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('phone')
                                    ->label('Kontak Dinas')
                                    ->placeholder('081234567890')
                                    ->maxLength(30),
                            ])
                            ->columns(3)
                            ->addActionLabel('Tambah Pengurus')
                            ->defaultItems(0)
                            ->collapsible(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),

                Section::make('Peta Spasial Batas Wilayah')
                    ->description('Masukkan koordinat GeoJSON; warna area akan diacak otomatis.')
                    ->schema([
                        Textarea::make('geojson')
                            ->label('Data GeoJSON Poligon')
                            ->placeholder('{"type": "Feature", "geometry": {"type": "Polygon", "coordinates": [...]}}')
                            ->helperText('Tempel data GeoJSON polygon batas lingkungan.')
                            ->rows(6)
                            ->nullable(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ])
            ->columns(1);
    }
}
