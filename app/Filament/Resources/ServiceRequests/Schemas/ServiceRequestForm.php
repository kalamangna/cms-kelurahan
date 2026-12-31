<?php

namespace App\Filament\Resources\ServiceRequests\Schemas;

use App\Models\Citizen;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Services\LetterDocumentService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ServiceRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Permohonan Layanan')
                    ->columnSpanFull()
                    ->tabs([
                        Tabs\Tab::make('Permohonan')
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                Placeholder::make('ticket_badge')
                                    ->label('Nomor Tiket')
                                    ->visible(fn ($record): bool => $record !== null)
                                    ->content(fn ($record) => $record?->ticket_number ? new HtmlString(
                                        "<div style='display: inline-flex; align-items: center; background-color: color-mix(in srgb, var(--primary-500) 14%, transparent); border: 1px solid color-mix(in srgb, var(--primary-500) 35%, transparent); padding: 8px 16px; border-radius: 10px; font-family: monospace; font-size: 16px; font-weight: 800; color: light-dark(var(--primary-700), var(--primary-300)); letter-spacing: 1px;'>"
                                        .e($record->ticket_number)
                                        .'</div>'
                                    ) : '-')
                                    ->columnSpanFull(),

                                Grid::make(['default' => 1, 'md' => 3])
                                    ->schema([
                                        TextInput::make('nik')
                                            ->label('NIK')
                                            ->placeholder('16 digit NIK')
                                            ->required()
                                            ->maxLength(16)
                                            ->rule('digits:16')
                                            ->live(onBlur: true)
                                            ->extraInputAttributes(['inputmode' => 'numeric'])
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false)
                                            ->helperText(function (Get $get, $record): ?HtmlString {
                                                $rawNik = (string) ($get('nik') ?? $record?->nik ?? '');
                                                $cleanNik = preg_replace('/\D/', '', $rawNik);
                                                if (strlen($cleanNik) !== 16) {
                                                    return null;
                                                }

                                                $citizen = self::findCitizenByNik($cleanNik);
                                                if ($citizen) {
                                                    $extraStatus = filled($citizen->status) && $citizen->status !== 'Aktif'
                                                        ? ' &bull; Status: '.e($citizen->status)
                                                        : '';

                                                    return new HtmlString(
                                                        "<span style='display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; background-color: color-mix(in srgb, var(--success-500) 14%, transparent); color: light-dark(var(--success-700), var(--success-300)); border: 1px solid color-mix(in srgb, var(--success-500) 35%, transparent);'>"
                                                        ."Terdaftar di Data Penduduk{$extraStatus}</span>"
                                                    );
                                                }

                                                return new HtmlString(
                                                    "<span style='display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; background-color: color-mix(in srgb, var(--warning-500) 14%, transparent); color: light-dark(var(--warning-700), var(--warning-300)); border: 1px solid color-mix(in srgb, var(--warning-500) 35%, transparent);'>"
                                                    .'Belum Terdaftar di Data Penduduk</span>'
                                                );
                                            })
                                            ->columnSpan(1),
                                        TextInput::make('name')
                                            ->label('Nama Lengkap')
                                            ->placeholder('Budi Santoso')
                                            ->required()
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false)
                                            ->columnSpan(1),
                                        TextInput::make('phone')
                                            ->label('WhatsApp')
                                            ->placeholder('081234567890')
                                            ->tel()
                                            ->required()
                                            ->columnSpan(1),
                                    ]),

                                Section::make('Data Kependudukan')
                                    ->contained(false)
                                    ->collapsible()
                                    ->collapsed(function ($record): bool {
                                        if (self::findCitizenByNik($record?->nik) !== null) {
                                            return true;
                                        }

                                        $payload = is_array($record?->letter_payload) ? $record->letter_payload : [];
                                        foreach (['place_of_birth', 'date_of_birth', 'gender', 'religion', 'marital_status', 'job', 'address'] as $field) {
                                            if (filled($payload[$field] ?? null)) {
                                                return true;
                                            }
                                        }

                                        return false;
                                    })
                                    ->compact()
                                    ->visible(fn ($record): bool => $record !== null)
                                    ->schema([
                                        Grid::make(['default' => 1, 'md' => 2])
                                            ->schema([
                                                TextInput::make('letter_payload.place_of_birth')
                                                    ->label('Tempat Lahir')
                                                    ->placeholder('Sinjai')
                                                    ->maxLength(100)
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                DatePicker::make('letter_payload.date_of_birth')
                                                    ->label('Tanggal Lahir')
                                                    ->placeholder('Pilih tanggal lahir')
                                                    ->format('Y-m-d')
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                Select::make('letter_payload.gender')
                                                    ->label('Jenis Kelamin')
                                                    ->placeholder('Pilih jenis kelamin')
                                                    ->options([
                                                        'Laki-laki' => 'Laki-laki',
                                                        'Perempuan' => 'Perempuan',
                                                    ])
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                Select::make('letter_payload.religion')
                                                    ->label('Agama')
                                                    ->placeholder('Pilih agama')
                                                    ->options([
                                                        'Islam' => 'Islam',
                                                        'Kristen' => 'Kristen',
                                                        'Katolik' => 'Katolik',
                                                        'Hindu' => 'Hindu',
                                                        'Buddha' => 'Buddha',
                                                        'Konghucu' => 'Konghucu',
                                                    ])
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                Select::make('letter_payload.marital_status')
                                                    ->label('Status Perkawinan')
                                                    ->placeholder('Pilih status perkawinan')
                                                    ->options([
                                                        'Belum Kawin' => 'Belum Kawin',
                                                        'Kawin' => 'Kawin',
                                                        'Cerai Hidup' => 'Cerai Hidup',
                                                        'Cerai Mati' => 'Cerai Mati',
                                                    ])
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                TextInput::make('letter_payload.job')
                                                    ->label('Pekerjaan')
                                                    ->placeholder('Wiraswasta')
                                                    ->maxLength(100)
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                            ]),
                                        TextInput::make('letter_payload.address')
                                            ->label('Alamat')
                                            ->placeholder(fn (Get $get, $record): string => self::findCitizenByNik($get('nik') ?? $record?->nik) !== null
                                                ? 'Jl. Poros Kelurahan No. 12'
                                                : 'Jl. Persatuan Raya No. 5, Kel. Biringere, Kec. Sinjai Utara')
                                            ->maxLength(255)
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false)
                                            ->columnSpanFull(),
                                        Grid::make(['default' => 1, 'md' => 3])
                                            ->visible(fn (Get $get, $record): bool => self::findCitizenByNik($get('nik') ?? $record?->nik) !== null)
                                            ->schema([
                                                TextInput::make('letter_payload.rt')
                                                    ->label('RT')
                                                    ->placeholder('001')
                                                    ->maxLength(10)
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                TextInput::make('letter_payload.rw')
                                                    ->label('RW')
                                                    ->placeholder('002')
                                                    ->maxLength(10)
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                                TextInput::make('letter_payload.lingkungan')
                                                    ->label('Lingkungan')
                                                    ->placeholder('Mattirowalie')
                                                    ->maxLength(100)
                                                    ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                            ]),
                                    ])
                                    ->columnSpanFull(),

                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        Select::make('service_id')
                                            ->label('Layanan')
                                            ->placeholder('Pilih layanan')
                                            ->relationship('service', 'title')
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->required()
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                        Select::make('status')
                                            ->label('Status')
                                            ->placeholder('Pilih status')
                                            ->options([
                                                'Menunggu' => 'Menunggu',
                                                'Diproses' => 'Diproses',
                                                'Selesai' => 'Selesai',
                                                'Ditolak' => 'Ditolak',
                                            ])
                                            ->default('Menunggu')
                                            ->live()
                                            ->required()
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false)
                                            ->helperText(function ($record, Get $get) {
                                                $wa = $record?->buildWhatsAppNotification($get('status'), $get('admin_response'));
                                                if (! $wa) {
                                                    return null;
                                                }

                                                return new HtmlString(
                                                    "<a href='".e($wa['url'])."' target='_blank' rel='noopener noreferrer' style='display: inline-flex; align-items: center; min-height: 36px; background-color: ".e($wa['color'])."; color: white; font-weight: 600; padding: 6px 14px; border-radius: 8px; font-size: 12px; margin-top: 4px; text-decoration: none;'>"
                                                    .'Kirim Pesan WhatsApp</a>'
                                                );
                                            }),
                                    ]),

                                Textarea::make('admin_response')
                                    ->label('Catatan Petugas')
                                    ->placeholder('Foto KTP buram, silakan ajukan ulang dengan foto yang jelas')
                                    ->rows(2)
                                    ->maxLength(1000)
                                    ->live(onBlur: true)
                                    ->helperText('Ditampilkan kepada warga pada halaman pelacakan tiket.')
                                    ->columnSpanFull(),
                            ]),

                        Tabs\Tab::make('Berkas')
                            ->icon('heroicon-o-paper-clip')
                            ->badge(function ($record): ?string {
                                if (! $record) {
                                    return null;
                                }

                                $count = $record->relationLoaded('attachments')
                                    ? $record->attachments->count()
                                    : $record->attachments()->count();

                                return $count > 0 ? (string) $count : null;
                            })
                            ->badgeColor('info')
                            ->visible(fn ($record): bool => $record !== null)
                            ->schema([
                                View::make('filament.service-requests.attachments-list')
                                    ->viewData(fn ($record): array => [
                                        'record' => $record?->loadMissing('attachments'),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tabs\Tab::make('Surat TTE')
                            ->icon('heroicon-o-document-check')
                            ->badge(fn ($record): ?string => match ($record?->tte_status) {
                                ServiceRequest::TTE_DRAFT => 'Draf',
                                ServiceRequest::TTE_SIGNED => 'Sudah TTE',
                                ServiceRequest::TTE_REVOKED => 'Dicabut',
                                default => null,
                            })
                            ->badgeColor(fn ($record): string => match ($record?->tte_status) {
                                ServiceRequest::TTE_DRAFT => 'warning',
                                ServiceRequest::TTE_SIGNED => 'success',
                                ServiceRequest::TTE_REVOKED => 'danger',
                                default => 'gray',
                            })
                            ->visible(fn ($record): bool => $record !== null)
                            ->schema([
                                View::make('filament.service-requests.tte-status')
                                    ->viewData(fn ($record): array => [
                                        'record' => $record,
                                        'isGlobalTteEnabled' => app(LetterDocumentService::class)->isGlobalTteEnabled(),
                                    ])
                                    ->columnSpanFull(),

                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        TextInput::make('letter_number')
                                            ->label('Nomor Surat')
                                            ->placeholder('400.12.2/001/KODE/2026')
                                            ->helperText('Kosongkan untuk penomoran otomatis.')
                                            ->unique(table: 'service_requests', column: 'letter_number', ignoreRecord: true)
                                            ->validationMessages([
                                                'unique' => 'Nomor surat sudah digunakan pada permohonan lain.',
                                            ])
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false)
                                            ->maxLength(120),
                                        DatePicker::make('letter_date')
                                            ->label('Tanggal Surat')
                                            ->default(now()->toDateString())
                                            ->format('Y-m-d')
                                            ->helperText('Kosongkan untuk tanggal hari ini otomatis.')
                                            ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false),
                                    ]),

                                Section::make('Isian Tambahan')
                                    ->contained(false)
                                    ->compact()
                                    ->columns(['default' => 1, 'md' => 2])
                                    ->visible(function ($record, Get $get): bool {
                                        $serviceId = $get('service_id') ?? $record?->service_id;
                                        $service = $serviceId
                                            ? ($record?->service_id === (int) $serviceId ? $record->service : Service::find($serviceId))
                                            : null;

                                        return ! empty($service?->form_fields) || ! empty($record?->form_data);
                                    })
                                    ->schema(function ($record, Get $get): array {
                                        $serviceId = $get('service_id') ?? $record?->service_id;
                                        $service = $serviceId
                                            ? ($record?->service_id === (int) $serviceId ? $record->service : Service::find($serviceId))
                                            : null;

                                        $formFields = is_array($service?->form_fields) ? $service->form_fields : [];
                                        $components = [];

                                        foreach ($formFields as $field) {
                                            $key = $field['key'] ?? null;
                                            if (! is_string($key) || $key === '') {
                                                continue;
                                            }

                                            $label = (string) ($field['label'] ?? $key);
                                            $placeholder = (string) ($field['placeholder'] ?? '');
                                            $isRequired = (bool) ($field['is_required'] ?? false);
                                            $type = (string) ($field['type'] ?? 'text');
                                            $fieldPath = "form_data.{$key}";

                                            $component = match ($type) {
                                                'textarea' => Textarea::make($fieldPath)
                                                    ->rows(2)
                                                    ->maxLength(1000)
                                                    ->columnSpanFull(),
                                                'date' => DatePicker::make($fieldPath)
                                                    ->format('Y-m-d'),
                                                'number' => TextInput::make($fieldPath)
                                                    ->numeric(),
                                                default => TextInput::make($fieldPath)
                                                    ->maxLength(1000),
                                            };

                                            $components[] = $component
                                                ->label($label)
                                                ->placeholder($placeholder)
                                                ->required($isRequired)
                                                ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false);
                                        }

                                        if ($components !== []) {
                                            return $components;
                                        }

                                        return [
                                            KeyValue::make('form_data')
                                                ->hiddenLabel()
                                                ->keyLabel('Kolom')
                                                ->valueLabel('Nilai')
                                                ->addButtonLabel('Tambah Isian')
                                                ->addable(fn ($record): bool => ! ($record?->isTteSigned() ?? false))
                                                ->deletable(fn ($record): bool => ! ($record?->isTteSigned() ?? false))
                                                ->disabled(fn ($record): bool => $record?->isTteSigned() ?? false)
                                                ->columnSpanFull(),
                                        ];
                                    })
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    private static function findCitizenByNik(mixed $rawNik): ?Citizen
    {
        $nik = preg_replace('/\D/', '', (string) ($rawNik ?? ''));
        if (strlen($nik) !== 16) {
            return null;
        }

        return Citizen::select(['id', 'status'])->where('nik', $nik)->first();
    }
}
