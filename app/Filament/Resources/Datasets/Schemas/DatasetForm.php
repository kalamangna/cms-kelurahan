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
            ->columns(1)
            ->components([
                Section::make('Informasi Utama & Sumber Data')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('source_table')
                            ->label('Sumber Data Utama')
                            ->placeholder('Pilih Sumber Data')
                            ->options([
                                'citizens' => 'Data Penduduk',
                                'families' => 'Data Keluarga',
                                'manual' => 'Unggah Berkas Manual',
                            ])
                            ->default('citizens')
                            ->live()
                            ->columnSpanFull()
                            ->required(),

                        TextInput::make('title')->label('Judul Dataset')
                            ->placeholder('Data Sebaran Pendidikan Warga Kelurahan')
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('year')->label('Tahun Data')
                            ->placeholder('2026')
                            ->default(2026)
                            ->readOnly()
                            ->dehydrated()
                            ->length(4)
                            ->required(),

                        TextInput::make('source')->label('Instansi Sumber Data')
                            ->placeholder('Pemerintah Kelurahan')
                            ->default('Pemerintah Kelurahan'),

                        Textarea::make('description')->label('Deskripsi Ringkas Dataset')
                            ->placeholder('Jelaskan cakupan dan peruntukan dataset ini...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Pilih Kolom Data yang Ingin Dipublikasikan')
                    ->description('NIK dan nomor KK tidak dipublikasikan.')
                    ->columnSpanFull()
                    ->columns(1)
                    ->visible(fn ($get) => in_array($get('source_table'), ['citizens', 'families'], true))
                    ->schema([
                        CheckboxList::make('selected_columns')
                            ->label('Pilihan Kolom Publik')
                            ->columnSpanFull()
                            ->columns(['default' => 1, 'sm' => 2, 'md' => 3])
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
                    ->description('Khusus sumber Unggah Berkas Manual.')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 3])
                    ->visible(fn ($get) => $get('source_table') === 'manual')
                    ->schema([
                        FileUpload::make('file_csv')->label('Berkas CSV')
                            ->disk('public')
                            ->directory('datasets/csv')
                            ->acceptedFileTypes(['text/csv', 'text/plain']),
                        FileUpload::make('file_xlsx')->label('Berkas XLSX')
                            ->disk('public')
                            ->directory('datasets/xlsx')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
                        FileUpload::make('file_pdf')->label('Berkas PDF')
                            ->disk('public')
                            ->directory('datasets/pdf')
                            ->acceptedFileTypes(['application/pdf']),
                    ]),
            ]);
    }
}
