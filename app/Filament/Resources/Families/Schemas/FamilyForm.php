<?php

namespace App\Filament\Resources\Families\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\HtmlString;

class FamilyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([

                        // ─── Tab 1: Identitas Keluarga ────────────────────────────────────
                        Tab::make('Identitas Keluarga')
                            ->schema([
                                Section::make('Data Kartu Keluarga')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                TextInput::make('kk_number')->label('Nomor Kartu Keluarga')
                                                    ->placeholder('16 digit nomor KK')
                                                    ->extraInputAttributes(['inputmode' => 'numeric'])
                                                    ->required()
                                                    ->unique(ignoreRecord: true),
                                                TextInput::make('head_name')->label('Nama Kepala Keluarga')
                                                    ->placeholder('Andi Muhammad')
                                                    ->required(),
                                                TextInput::make('head_nik')->label('NIK Kepala Keluarga')
                                                    ->placeholder('16 digit NIK')
                                                    ->extraInputAttributes(['inputmode' => 'numeric']),
                                                TextInput::make('family_member_count')->label('Jumlah Anggota Keluarga')
                                                    ->placeholder('4')
                                                    ->numeric()
                                                    ->default(1),
                                            ]),
                                    ]),

                                Section::make('Lokasi Keluarga')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])
                                            ->schema([
                                                Select::make('lingkungan_id')->label('Lingkungan')
                                                    ->placeholder('Pilih Lingkungan')
                                                    ->relationship('lingkungan', 'name')
                                                    ->searchable()
                                                    ->preload(),
                                                TextInput::make('rt')->label('RT')
                                                    ->placeholder('001'),
                                                TextInput::make('rw')->label('RW')
                                                    ->placeholder('002'),
                                                Select::make('address_matches_kk')->label('Alamat Sesuai KK?')
                                                    ->placeholder('Pilih Kesesuaian')
                                                    ->options([
                                                        1 => 'Ya Sesuai KK',
                                                        0 => 'Tidak Sesuai KK',
                                                    ])
                                                    ->formatStateUsing(fn ($state) => $state ? 1 : 0),
                                            ]),
                                        Textarea::make('address')->label('Alamat Lengkap')
                                            ->placeholder('Jl. Poros Kelurahan No. 12, Lingkungan Selatan')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ─── Tab 2: Karakteristik Rumah ───────────────────────────────────
                        Tab::make('Karakteristik Rumah')
                            ->schema([
                                Section::make('Info & Kepemilikan Bangunan')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                Select::make('building_type')->label('Jenis Bangunan Tempat Tinggal')
                                                    ->placeholder('Pilih Jenis Bangunan')
                                                    ->options([
                                                        'Rumah Tinggal Tunggal' => 'Rumah Tinggal Tunggal',
                                                        'Lainnya' => 'Lainnya',
                                                    ])
                                                    ->searchable(),
                                                Select::make('ownership_status')->label('Status Kepemilikan Bangunan')
                                                    ->placeholder('Pilih Status Kepemilikan')
                                                    ->options([
                                                        'Milik Sendiri' => 'Milik Sendiri',
                                                        'Bebas Sewa' => 'Bebas Sewa',
                                                        'Sewa / Kontrak' => 'Sewa / Kontrak',
                                                    ])
                                                    ->searchable(),
                                                Select::make('ownership_proof')->label('Bukti Kepemilikan')
                                                    ->placeholder('Pilih Bukti Kepemilikan')
                                                    ->options([
                                                        'SHM' => 'SHM',
                                                        'Tidak Punya' => 'Tidak Punya',
                                                    ])
                                                    ->searchable(),
                                                TextInput::make('floor_area')->label('Luas Lantai Bangunan')
                                                    ->placeholder('72')
                                                    ->helperText('Estimasi luas lantai dalam meter persegi.')
                                                    ->numeric(),
                                            ]),
                                    ]),

                                Section::make('Biaya Sewa dan Kontrak')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                TextInput::make('rental_estimate')->label('Perkiraan Sewa Sebulan')
                                                    ->placeholder('500000')
                                                    ->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp'),
                                                TextInput::make('rental_free_estimate')->label('Estimasi Bebas Sewa')
                                                    ->placeholder('0')
                                                    ->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp'),
                                                TextInput::make('rental_contract_value')->label('Nilai Kontrak Total')
                                                    ->placeholder('6000000')
                                                    ->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp'),
                                            ]),
                                    ]),

                                Section::make('Material Bangunan Utama')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                Select::make('floor_material')->label('Bahan Lantai Utama')
                                                    ->placeholder('Pilih Bahan Lantai')
                                                    ->options([
                                                        'Semen / Bata Merah' => 'Semen / Bata Merah',
                                                        'Keramik' => 'Keramik',
                                                        'Kayu / Papan' => 'Kayu / Papan',
                                                        'Ubin / Tegel / Teraso' => 'Ubin / Tegel / Teraso',
                                                        'Parket / Vinil / Karpet' => 'Parket / Vinil / Karpet',
                                                        'Tanah' => 'Tanah',
                                                    ])
                                                    ->searchable(),
                                                Select::make('wall_material')->label('Bahan Dinding Utama')
                                                    ->placeholder('Pilih Bahan Dinding')
                                                    ->options([
                                                        'Tembok' => 'Tembok',
                                                        'Kayu / Papan / Gipsum / GRC / Calciboard' => 'Kayu / Papan / Gipsum / GRC / Calciboard',
                                                        'Seng' => 'Seng',
                                                    ])
                                                    ->searchable(),
                                                Select::make('roof_material')->label('Bahan Atap Utama')
                                                    ->placeholder('Pilih Bahan Atap')
                                                    ->options([
                                                        'Seng' => 'Seng',
                                                        'Genteng' => 'Genteng',
                                                        'Asbes' => 'Asbes',
                                                    ])
                                                    ->searchable(),
                                            ]),
                                    ]),

                                Section::make('Kondisi Fisik Bangunan')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                Select::make('floor_condition')->label('Kondisi Lantai')
                                                    ->placeholder('Pilih Kondisi')
                                                    ->options(['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Sedang' => 'Rusak Sedang', 'Rusak Berat' => 'Rusak Berat']),
                                                Select::make('wall_condition')->label('Kondisi Dinding')
                                                    ->placeholder('Pilih Kondisi')
                                                    ->options(['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Sedang' => 'Rusak Sedang', 'Rusak Berat' => 'Rusak Berat']),
                                                Select::make('roof_condition')->label('Kondisi Atap')
                                                    ->placeholder('Pilih Kondisi')
                                                    ->options(['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Sedang' => 'Rusak Sedang', 'Rusak Berat' => 'Rusak Berat']),
                                            ]),
                                    ]),
                            ]),

                        // ─── Tab 3: Sanitasi & Utilitas ───────────────────────────────────
                        Tab::make('Sanitasi & Utilitas')
                            ->schema([
                                Section::make('Sanitasi & Air Bersih')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                Select::make('toilet_facility')->label('Fasilitas Buang Air Besar')
                                                    ->placeholder('Pilih Fasilitas BAB')
                                                    ->options([
                                                        'Ada, digunakan oleh anggota keluarga dalam satu rumah' => 'Ada, digunakan sendiri',
                                                        'Ada, digunakan bersama oleh anggota keluarga dari beberapa rumah' => 'Ada, digunakan bersama',
                                                        'Tidak Ada' => 'Tidak Ada',
                                                    ])->searchable(),
                                                Select::make('closet_type')->label('Jenis Kloset')
                                                    ->placeholder('Pilih Jenis Kloset')
                                                    ->options([
                                                        'Leher Angsa' => 'Leher Angsa',
                                                        'Plengsengan dengan Tutup' => 'Plengsengan dengan Tutup',
                                                        'Cemplung / Cubluk' => 'Cemplung / Cubluk',
                                                        'Tidak Ada' => 'Tidak Ada',
                                                    ])->searchable(),
                                                Select::make('feces_disposal')->label('Tempat Pembuangan Akhir Tinja')
                                                    ->placeholder('Pilih Tempat Pembuangan')
                                                    ->options([
                                                        'Tangki Septik' => 'Tangki Septik',
                                                        'Kolam / Sawah / Sungai / Danau' => 'Kolam / Sawah / Sungai / Danau',
                                                        'Lubang Tanah' => 'Lubang Tanah',
                                                        'Pantai / Tanah Lapang' => 'Pantai / Tanah Lapang',
                                                        'Lainnya' => 'Lainnya',
                                                    ])->searchable(),
                                                Select::make('water_source')->label('Sumber Air Minum Utama')
                                                    ->placeholder('Pilih Sumber Air')
                                                    ->options([
                                                        'Sumur Terlindung' => 'Sumur Terlindung',
                                                        'Sumur Bor / Pompa' => 'Sumur Bor / Pompa',
                                                        'Leding' => 'Leding',
                                                        'Mata Air' => 'Mata Air',
                                                        'Air kemasan bermerek' => 'Air Kemasan Bermerek',
                                                        'Lainnya' => 'Lainnya',
                                                    ])->searchable(),
                                            ]),
                                    ]),

                                Section::make('Listrik')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                Select::make('lighting_source')->label('Sumber Penerangan Utama')
                                                    ->placeholder('Pilih Sumber Penerangan')
                                                    ->options([
                                                        'Listrik PLN Dengan Meteran' => 'Listrik PLN Dengan Meteran',
                                                        'Listrik PLN Tanpa Meteran' => 'Listrik PLN Tanpa Meteran',
                                                        'Listrik Non-PLN' => 'Listrik Non-PLN',
                                                        'Bukan Listrik' => 'Bukan Listrik',
                                                    ])->searchable(),
                                                TextInput::make('electricity_id')->label('ID Pelanggan PLN')
                                                    ->placeholder('53123456789'),
                                                Select::make('electricity_power_meter_1')->label('Daya Listrik Meteran 1')
                                                    ->placeholder('Pilih Daya Listrik')
                                                    ->options([
                                                        '450 Watt' => '450 Watt',
                                                        '900 Watt' => '900 Watt',
                                                        '1.300 Watt' => '1.300 Watt',
                                                        '2.200 Watt' => '2.200 Watt',
                                                        '3.500 Watt' => '3.500 Watt',
                                                        '4.400 Watt' => '4.400 Watt',
                                                        '5.500 Watt' => '5.500 Watt',
                                                        '6.600 Watt' => '6.600 Watt',
                                                        '> 6.600 Watt' => '> 6.600 Watt',
                                                        'Lainnya' => 'Lainnya',
                                                    ])->searchable(),
                                                Select::make('electricity_power_meter_2')->label('Daya Listrik Meteran 2')
                                                    ->placeholder('Pilih Daya Listrik')
                                                    ->options([
                                                        '450 Watt' => '450 Watt',
                                                        '900 Watt' => '900 Watt',
                                                        '1.300 Watt' => '1.300 Watt',
                                                        '2.200 Watt' => '2.200 Watt',
                                                        '3.500 Watt' => '3.500 Watt',
                                                        '4.400 Watt' => '4.400 Watt',
                                                        '5.500 Watt' => '5.500 Watt',
                                                        '6.600 Watt' => '6.600 Watt',
                                                        '> 6.600 Watt' => '> 6.600 Watt',
                                                        'Lainnya' => 'Lainnya',
                                                    ])->searchable(),
                                                Select::make('electricity_power_meter_3')->label('Daya Listrik Meteran 3')
                                                    ->placeholder('Pilih Daya Listrik')
                                                    ->options([
                                                        '450 Watt' => '450 Watt',
                                                        '900 Watt' => '900 Watt',
                                                        '1.300 Watt' => '1.300 Watt',
                                                        '2.200 Watt' => '2.200 Watt',
                                                        '3.500 Watt' => '3.500 Watt',
                                                        '4.400 Watt' => '4.400 Watt',
                                                        '5.500 Watt' => '5.500 Watt',
                                                        '6.600 Watt' => '6.600 Watt',
                                                        '> 6.600 Watt' => '> 6.600 Watt',
                                                        'Lainnya' => 'Lainnya',
                                                    ])->searchable(),
                                            ]),
                                    ]),

                                Section::make('Pengeluaran Utilitas')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                TextInput::make('electricity_cost')->label('Pengeluaran Listrik Sebulan')
                                                    ->placeholder('150000')
                                                    ->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp'),
                                                TextInput::make('internet_cost')->label('Pengeluaran Pulsa dan Internet Sebulan')
                                                    ->placeholder('100000')
                                                    ->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp'),
                                            ]),
                                    ]),
                            ]),

                        // ─── Tab 4: Aset & Bantuan ────────────────────────────────────────
                        Tab::make('Aset & Bantuan')
                            ->schema([
                                Section::make('Aset Rumah Tangga')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                TextInput::make('gas_3kg_count')->label('Tabung Gas 3 kg')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('gas_5kg_count')->label('Tabung Gas lebih dari 5.5 kg')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('refrigerator_count')->label('Lemari Es')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('ac_count')->label('AC')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('jewelry_count')->label('Emas dan Perhiasan')->placeholder('0')->helperText('Jumlah gram atau unit perhiasan emas.')->numeric()->default(0),
                                                TextInput::make('computer_count')->label('Laptop dan Tablet')->placeholder('0')->numeric()->default(0),
                                            ]),
                                    ]),

                                Section::make('Kendaraan')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                TextInput::make('motorcycle_count')->label('Sepeda Motor')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('motorcycle_value')->label('Total Nilai Aset Motor')->placeholder('15000000')->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp')->default(0),
                                                TextInput::make('car_count')->label('Mobil')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('car_value')->label('Total Nilai Aset Mobil')->placeholder('100000000')->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp')->default(0),
                                            ]),
                                    ]),

                                Section::make('Properti')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                TextInput::make('other_land_count')->label('Tanah Lain Dimiliki')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('other_land_value')->label('Total Nilai Jual Tanah')->placeholder('50000000')->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp')->default(0),
                                                TextInput::make('other_building_count')->label('Bangunan Lain Dimiliki')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('other_building_value')->label('Total Nilai Jual Bangunan')->placeholder('75000000')->numeric()->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))->stripCharacters('.')->prefix('Rp')->default(0),
                                            ]),
                                    ]),

                                Section::make('Hewan Ternak')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                                            ->schema([
                                                TextInput::make('cow_count')->label('Jumlah Sapi')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('goat_count')->label('Jumlah Kambing dan Domba')->placeholder('0')->numeric()->default(0),
                                                TextInput::make('buffalo_count')->label('Jumlah Kerbau')->placeholder('0')->numeric()->default(0),
                                            ]),
                                    ]),

                                Section::make('Bantuan Sosial')
                                    ->contained(false)
                                    ->schema([
                                        CheckboxList::make('assistance_type')->label('Jenis Bantuan Sosial Diterima')
                                            ->columns(['default' => 1, 'sm' => 2])
                                            ->options([
                                                'PKH' => 'PKH (Program Keluarga Harapan)',
                                                'BPNT / Sembako' => 'BPNT / Sembako',
                                                'BLT Desa' => 'BLT Desa',
                                                'Subsidi Listrik' => 'Subsidi Listrik',
                                                'Bedah Rumah' => 'Bedah Rumah',
                                                'Bantuan Lainnya' => 'Bantuan Lainnya',
                                            ])
                                            ->formatStateUsing(function ($state) {
                                                if (is_array($state)) {
                                                    return $state;
                                                }
                                                if (empty($state) || $state === 'Tidak Ada') {
                                                    return [];
                                                }

                                                return array_map('trim', explode(',', $state));
                                            })
                                            ->dehydrateStateUsing(function ($state) {
                                                if (empty($state) || ! is_array($state)) {
                                                    return 'Tidak Ada';
                                                }

                                                return implode(', ', $state);
                                            })
                                            ->columns(['default' => 1, 'sm' => 2, 'md' => 3])
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ─── Tab 5: Foto & Berkas ─────────────────────────────────────────
                        Tab::make('Foto & Berkas')
                            ->schema([
                                Section::make('Lihat Foto')
                                    ->contained(false)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                Placeholder::make('photo_front_drive')
                                                    ->label('Foto Rumah Tampak Depan')
                                                    ->content(fn ($record): HtmlString => self::renderPhotoLink($record?->photo_front, 'Foto Rumah Tampak Depan')),

                                                Placeholder::make('photo_living_room_drive')
                                                    ->label('Foto Ruang Tamu')
                                                    ->content(fn ($record): HtmlString => self::renderPhotoLink($record?->photo_living_room, 'Foto Ruang Tamu')),

                                                Placeholder::make('photo_bathroom_drive')
                                                    ->label('Foto Kamar Mandi')
                                                    ->content(fn ($record): HtmlString => self::renderPhotoLink($record?->photo_bathroom, 'Foto Kamar Mandi')),

                                                Placeholder::make('photo_kk_drive')
                                                    ->label('Foto Kartu Keluarga')
                                                    ->content(fn ($record): HtmlString => self::renderPhotoLink($record?->photo_kk, 'Foto Kartu Keluarga')),
                                            ]),
                                    ]),

                                Section::make('Unggah atau Ganti Foto')
                                    ->contained(false)
                                    ->description('Upload foto baru pengganti.')
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                FileUpload::make('photo_front')->label('Foto Rumah Tampak Depan')
                                                    ->directory('families/photos')
                                                    ->image()
                                                    ->imageResizeTargetWidth(1200),
                                                FileUpload::make('photo_living_room')->label('Foto Ruang Tamu')
                                                    ->directory('families/photos')
                                                    ->image()
                                                    ->imageResizeTargetWidth(1200),
                                                FileUpload::make('photo_bathroom')->label('Foto Kamar Mandi')
                                                    ->directory('families/photos')
                                                    ->image()
                                                    ->imageResizeTargetWidth(1200),
                                                FileUpload::make('photo_kk')->label('Foto Kartu Keluarga')
                                                    ->directory('families/photos')
                                                    ->image()
                                                    ->imageResizeTargetWidth(1200),
                                            ]),
                                    ]),

                                Section::make('Catatan')
                                    ->contained(false)
                                    ->schema([
                                        Textarea::make('notes')->label('Catatan Lainnya')
                                            ->placeholder('Catatan khusus kondisi sosial atau ekonomi keluarga...')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                    ])
                    ->columnSpanFull(),
            ]);
    }

    private static function renderPhotoLink(?string $url, string $label): HtmlString
    {
        if (empty($url)) {
            return new HtmlString('<span style="font-size: 13px; opacity: 0.7;">Belum ada foto tersimpan</span>');
        }

        $isExternal = str_starts_with($url, 'http');
        $href = e($isExternal ? $url : asset('storage/'.$url));
        $text = $isExternal ? 'Buka di Google Drive' : 'Lihat Foto Lokal';
        $accent = $isExternal ? '--primary' : '--success';

        return new HtmlString(
            '<a href="'.$href.'" target="_blank" rel="noopener noreferrer" aria-label="'.e($text.' - '.$label).' (buka di tab baru)" style="display: inline-flex; align-items: center; min-height: 40px; padding: 6px 14px; border-radius: 8px; border: 1px solid color-mix(in srgb, var('.$accent.'-500) 40%, transparent); background-color: color-mix(in srgb, var('.$accent.'-500) 12%, transparent); color: light-dark(var('.$accent.'-700), var('.$accent.'-300)); font-size: 13px; font-weight: 600; text-decoration: none;">'.$text.'</a>'
        );
    }
}
