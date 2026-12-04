<?php

namespace App\Filament\Resources\Officials\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class OfficialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        TextInput::make('name')->label('Nama Lengkap')
                            ->placeholder('Andi Muhammad, S.STP')
                            ->helperText('Nama lengkap aparatur beserta gelar resmi.')
                            ->required(),
                        TextInput::make('position')->label('Jabatan')
                            ->placeholder('Lurah')
                            ->helperText('Nama jabatan resmi dalam struktur kelurahan.')
                            ->required(),
                        TextInput::make('nip')->label('NIP')
                            ->placeholder('198001012005011001')
                            ->helperText('18 digit NIP untuk ASN kelurahan.')
                            ->maxLength(30)
                            ->extraInputAttributes(['inputmode' => 'numeric']),
                        TextInput::make('rank')->label('Pangkat dan Golongan')
                            ->placeholder('Penata, III/c')
                            ->helperText('Pangkat dan golongan ASN untuk tampilan profil dan surat.')
                            ->maxLength(120),
                        TextInput::make('eselon')->label('Eselon')
                            ->placeholder('IV.a')
                            ->maxLength(20),
                        TextInput::make('nik')->label('NIK Penanda Tangan TTE')
                            ->placeholder('16 digit NIK')
                            ->helperText('Tersimpan terenkripsi untuk TTE BSrE dan tidak ditampilkan di halaman publik.')
                            ->maxLength(16)
                            ->rule('digits:16')
                            ->nullable()
                            ->extraInputAttributes(['inputmode' => 'numeric']),
                        Toggle::make('is_plt')->label('Pelaksana Tugas atau Plh')
                            ->default(false)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Select::make('parent_id')
                    ->label('Atasan Langsung')
                    ->placeholder('Pilih Atasan Langsung')
                    ->helperText('Atasan langsung dalam bagan struktur organisasi.')
                    ->relationship('parent', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} ({$record->position})")
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->columnSpanFull(),
                Grid::make(2)
                    ->schema([
                        Select::make('level')
                            ->label('Tingkat Jabatan')
                            ->placeholder('Pilih Tingkat Jabatan')
                            ->helperText('Tingkat hierarki jabatan dalam struktur organisasi.')
                            ->options([
                                1 => 'Tingkat 1 - Lurah',
                                2 => 'Tingkat 2 - Sekretaris Kelurahan',
                                3 => 'Tingkat 3 - Kepala Seksi',
                                4 => 'Tingkat 4 - Kepala Lingkungan',
                                5 => 'Tingkat 5 - Staf Kelurahan',
                            ])
                            ->default(4)
                            ->required(),
                        TextInput::make('order')
                            ->label('Urutan Tampilan')
                            ->placeholder('1')
                            ->helperText('Nomor urut pada bagan struktur.')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ])
                    ->columnSpanFull(),
                FileUpload::make('photo')->label('Foto')
                    ->helperText('Unggah pasfoto resmi aparatur. Maksimal 2 MB.')
                    ->disk('public')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->imageResizeTargetWidth(500)
                    ->maxSize(2048)
                    ->nullable()
                    ->directory('officials')
                    ->columnSpanFull(),
            ]);
    }
}
