<?php

namespace App\Filament\Resources\Datasets\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DatasetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(12)
            ->components([
                Section::make('Informasi Utama & Sumber Data')
                    ->description('Judul dan sumber data dataset.')
                    ->columnSpanFull()
                    ->columns(12)
                    ->schema([
                        Select::make('source_table')
                            ->label('Sumber Data Utama')
                            ->placeholder('Pilih Sumber Data')
                            ->helperText('Pilih asal basis data.')
                            ->options([
                                'citizens' => 'Data Penduduk',
                                'families' => 'Data Keluarga',
                                'manual' => 'Upload Berkas Manual',
                            ])
                            ->default('citizens')
                            ->live()
                            ->columnSpanFull()
                            ->required(),

                        TextInput::make('title')->label('Judul Dataset')
                            ->placeholder('Data Sebaran Pendidikan Warga Kelurahan')
                            ->helperText('Nama resmi kelompok data terbuka.')
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('year')->label('Tahun Data')
                            ->placeholder('2026')
                            ->helperText('Tahun data ini diterbitkan.')
                            ->default(2026)
                            ->readOnly()
                            ->dehydrated()
                            ->length(4)
                            ->required()
                            ->columnSpan(6),

                        TextInput::make('source')->label('Instansi Sumber Data')
                            ->placeholder('Pemerintah Kelurahan')
                            ->helperText('Nama instansi penyedia atau pemilik data.')
                            ->default('Pemerintah Kelurahan')
                            ->columnSpan(6),

                        Textarea::make('description')->label('Deskripsi Ringkas Dataset')
                            ->placeholder('Jelaskan cakupan dan peruntukan dataset ini...')
                            ->helperText('Tujuan dan cakupan publikasi data.')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Pilih Kolom Data yang Ingin Dipublikasikan')
                    ->description('Pilih kolom yang dipublikasikan. Data rahasia seperti NIK dan nomor KK otomatis terlindungi.')
                    ->columnSpanFull()
                    ->columns(12)
                    ->visible(fn ($get) => in_array($get('source_table'), ['citizens', 'families'], true))
                    ->schema([
                        CheckboxList::make('selected_columns')
                            ->label('Pilihan Kolom Publik')
                            ->helperText('Centang atribut aman untuk publik.')
                            ->columnSpanFull()
                            ->columns(3)
                            ->options(function ($get) {
                                $source = $get('source_table');
                                if ($source === 'citizens') {
                                    return [
                                        'gender' => 'Jenis Kelamin',
                                        'age' => 'Umur Penduduk',
                                        'marital_status' => 'Status Perkawinan',
                                        'family_relation' => 'Hubungan Dalam Keluarga',
                                        'education_level' => 'Tingkat Pendidikan Terakhir',
                                        'school_participation' => 'Partisipasi Sekolah Anak',
                                        'job' => 'Pekerjaan Utama',
                                        'job_status' => 'Status Pekerjaan',
                                        'lingkungan' => 'Nama Wilayah Lingkungan',
                                        'rt_rw' => 'Nomor RT dan RW',
                                        'bpjs_status' => 'Status Kepesertaan BPJS',
                                        'pip_status' => 'Status Penerima Bantuan PIP',
                                        'has_digital_wallet' => 'Kepemilikan Dompet Digital',
                                        'disability_type' => 'Ragam Penyandang Disabilitas',
                                    ];
                                }

                                if ($source === 'families') {
                                    return [
                                        'lingkungan' => 'Nama Wilayah Lingkungan',
                                        'rt_rw' => 'Nomor RT dan RW',
                                        'assistance_type' => 'Jenis Bantuan Sosial',
                                        'ownership_status' => 'Status Kepemilikan Rumah',
                                        'house_condition' => 'Karakteristik Fisik Hunian',
                                        'water_source' => 'Sumber Air Bersih Utama',
                                        'sanitation_type' => 'Fasilitas Sanitasi Keluarga',
                                        'electricity_power' => 'Penggunaan Daya Listrik PLN',
                                        'livestock' => 'Kepemilikan Aset Ternak',
                                    ];
                                }

                                return [];
                            })
                            ->default([]),
                    ]),

                Section::make('Berkas Unduhan Manual')
                    ->description('Isi hanya untuk tipe Upload Manual.')
                    ->columnSpanFull()
                    ->columns(12)
                    ->visible(fn ($get) => $get('source_table') === 'manual')
                    ->schema([
                        FileUpload::make('file_csv')->label('Berkas CSV')
                            ->helperText('Unggah berkas data CSV.')
                            ->disk('public')
                            ->directory('datasets/csv')
                            ->acceptedFileTypes(['text/csv', 'text/plain'])
                            ->columnSpan(4),
                        FileUpload::make('file_xlsx')->label('Berkas XLSX')
                            ->helperText('Unggah berkas spreadsheet Excel.')
                            ->disk('public')
                            ->directory('datasets/xlsx')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->columnSpan(4),
                        FileUpload::make('file_pdf')->label('Berkas PDF')
                            ->helperText('Unggah dokumen cetak PDF.')
                            ->disk('public')
                            ->directory('datasets/pdf')
                            ->acceptedFileTypes(['application/pdf'])
                            ->columnSpan(4),
                    ]),
            ]);
    }
}
