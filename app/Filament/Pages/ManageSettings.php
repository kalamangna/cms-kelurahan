<?php

namespace App\Filament\Pages;

use App\Exceptions\BsreException;
use App\Exceptions\SimpegException;
use App\Models\Kelurahan;
use App\Models\Official;
use App\Models\Setting;
use App\Services\BsreService;
use App\Services\LetterNumberService;
use App\Services\SimpegService;
use App\Services\TenantContext;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $title = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        foreach ($settings as $key => $value) {
            if (is_string($value) && str_starts_with($value, '[') && str_ends_with($value, ']')) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $settings[$key] = $decoded;
                }
            }
        }
        if (isset($settings['enable_a11y_widget'])) {
            $settings['enable_a11y_widget'] = filter_var($settings['enable_a11y_widget'], FILTER_VALIDATE_BOOLEAN);
        } else {
            $settings['enable_a11y_widget'] = true;
        }

        $tenant = Filament::getTenant() ?? app(TenantContext::class)->get();
        if ($tenant instanceof Kelurahan) {
            $settings['simpeg_unit_id'] = $tenant->simpeg_unit_id;
            $settings['simpeg_keyword'] = $tenant->simpeg_keyword ?: $tenant->name;
        }

        $this->form->fill($settings);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Pengaturan')
                    ->tabs([
                        Tabs\Tab::make('Identitas Kelurahan')
                            ->icon('heroicon-o-building-library')
                            ->columns(2)
                            ->components([
                                TextInput::make('village_name')
                                    ->label('Nama Kelurahan')
                                    ->placeholder('Samaenre')
                                    ->helperText('Nama resmi kelurahan, tanpa kata "Kelurahan".')
                                    ->columnSpanFull(),
                                Grid::make(3)
                                    ->schema([
                                        Select::make('province_name')
                                            ->label('Provinsi')
                                            ->placeholder('Pilih Provinsi')
                                            ->helperText('Pilih lokasi provinsi kelurahan.')
                                            ->options(function (Get $get) {
                                                $opts = self::getProvinces();
                                                if ($val = $get('province_name')) {
                                                    $opts[$val] = $val;
                                                }

                                                return $opts;
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->live(),
                                        Select::make('regency_name')
                                            ->label('Kabupaten atau Kota')
                                            ->placeholder('Pilih Kabupaten atau Kota')
                                            ->helperText('Pilih kabupaten atau kota desa.')
                                            ->options(function (Get $get) {
                                                $opts = $get('province_name') ? self::getRegencies($get('province_name')) : [];
                                                if ($val = $get('regency_name')) {
                                                    $opts[$val] = $val;
                                                }

                                                return $opts;
                                            })
                                            ->disabled(fn (Get $get) => ! $get('province_name'))
                                            ->searchable()
                                            ->preload()
                                            ->live(),
                                        Select::make('district_name')
                                            ->label('Kecamatan')
                                            ->placeholder('Pilih Kecamatan')
                                            ->helperText('Pilih kecamatan desa.')
                                            ->options(function (Get $get) {
                                                $opts = $get('regency_name') && $get('province_name') ? self::getDistricts($get('province_name'), $get('regency_name')) : [];
                                                if ($val = $get('district_name')) {
                                                    $opts[$val] = $val;
                                                }

                                                return $opts;
                                            })
                                            ->disabled(fn (Get $get) => ! $get('regency_name'))
                                            ->searchable()
                                            ->preload(),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                        Tabs\Tab::make('Pemerintahan')
                            ->icon('heroicon-o-users')
                            ->columns(2)
                            ->components([
                                TextInput::make('village_period_start')
                                    ->label('Tahun Mulai Jabatan')
                                    ->placeholder('2022')
                                    ->helperText('Tahun awal masa bhakti pemerintahan.')
                                    ->numeric(),
                                TextInput::make('village_period_end')
                                    ->label('Tahun Akhir Jabatan')
                                    ->placeholder('2028')
                                    ->helperText('Tahun akhir masa bhakti pemerintahan.')
                                    ->numeric(),
                                RichEditor::make('village_head_greeting')->label('Isi Sambutan Lurah')
                                    ->helperText('Pesan Lurah kepada warga.')
                                    ->columnSpanFull(),
                            ]),
                        Tabs\Tab::make('Kontak & Lokasi')
                            ->icon('heroicon-o-map-pin')
                            ->columns(2)
                            ->components([
                                TextInput::make('village_email')
                                    ->label('Email Kelurahan')
                                    ->placeholder('kontak@samaenre.sinjaikab.go.id')
                                    ->helperText('Email resmi kantor kelurahan.')
                                    ->email(),
                                TextInput::make('village_phone')
                                    ->label('Nomor Telepon')
                                    ->placeholder('081234567890')
                                    ->helperText('Nomor kontak resmi atau WhatsApp kantor kelurahan.'),
                                TextInput::make('village_address')
                                    ->label('Alamat Kantor')
                                    ->placeholder('Jl. Persatuan Raya No. 1, Kelurahan Samaenre')
                                    ->helperText('Alamat lengkap lokasi Kantor Kelurahan.')
                                    ->columnSpanFull(),
                            ]),
                        Tabs\Tab::make('Media Sosial')
                            ->icon('heroicon-o-share')
                            ->columns(3)
                            ->components([
                                TextInput::make('social_facebook')
                                    ->label('Facebook URL')
                                    ->placeholder('https://facebook.com/pemdes.tompobulu')
                                    ->helperText('Tautan halaman Facebook resmi desa.'),
                                TextInput::make('social_instagram')
                                    ->label('Instagram URL')
                                    ->placeholder('https://instagram.com/pemdes.tompobulu')
                                    ->helperText('Tautan akun Instagram resmi desa.'),
                                TextInput::make('social_youtube')
                                    ->label('YouTube URL')
                                    ->placeholder('https://youtube.com/@pemdes.tompobulu')
                                    ->helperText('Tautan channel YouTube resmi desa.'),
                            ]),
                        Tabs\Tab::make('Tampilan & Tema')
                            ->icon('heroicon-o-paint-brush')
                            ->columns(1)
                            ->components([
                                Radio::make('primary_color')
                                    ->label('Warna Primer Website')
                                    ->options([
                                        '#10b981' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #10b981;"></span> Emerald Bawaan</span>'),
                                        '#14b8a6' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #14b8a6;"></span> Teal</span>'),
                                        '#0ea5e9' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #0ea5e9;"></span> Sky Blue</span>'),
                                        '#3b82f6' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #3b82f6;"></span> Royal Blue</span>'),
                                        '#6366f1' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #6366f1;"></span> Indigo</span>'),
                                        '#8b5cf6' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #8b5cf6;"></span> Violet</span>'),
                                        '#f43f5e' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #f43f5e;"></span> Rose</span>'),
                                        '#f97316' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #f97316;"></span> Orange</span>'),
                                        '#f59e0b' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #f59e0b;"></span> Amber</span>'),
                                        '#475569' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; border: 1px solid rgba(0,0,0,0.15); background-color: #475569;"></span> Slate</span>'),
                                    ])
                                    ->default('#10b981')
                                    ->required(),
                                Toggle::make('enable_a11y_widget')
                                    ->label('Widget Aksesibilitas Sinjai')
                                    ->default(true)
                                    ->helperText('Menampilkan widget aksesibilitas mandiri Pemerintah Kabupaten Sinjai untuk mempermudah penyandang disabilitas.'),
                                Select::make('a11y_widget_position')
                                    ->label('Posisi Tombol Aksesibilitas')
                                    ->options([
                                        'bottom-left' => 'Kiri Bawah',
                                        'bottom-right' => 'Kanan Bawah',
                                        'top-left' => 'Kiri Atas',
                                        'top-right' => 'Kanan Atas',
                                    ])
                                    ->default('bottom-left')
                                    ->visible(fn (Get $get) => (bool) $get('enable_a11y_widget')),
                            ]),
                        Tabs\Tab::make('Surat dan TTE')
                            ->icon('heroicon-o-document-check')
                            ->columns(2)
                            ->components([
                                Placeholder::make('bsre_mock_warning')
                                    ->hiddenLabel()
                                    ->visible(fn (): bool => (bool) config('bsre.mock'))
                                    ->content(new HtmlString('<div style="padding: 10px 14px; border-radius: 8px; background-color: #fef3c7; border: 1px solid #fcd34d; color: #92400e; font-size: 12px; font-weight: 500;">Mode simulasi BSrE sedang aktif. Nonaktifkan BSRE_MOCK pada berkas lingkungan sebelum menerbitkan surat resmi.</div>'))
                                    ->columnSpanFull(),
                                TextInput::make('tte_village_code')
                                    ->label('Kode Kelurahan pada Nomor Surat')
                                    ->placeholder('SMR')
                                    ->helperText('Kode singkat kelurahan yang muncul di format nomor surat.')
                                    ->maxLength(30),
                                TextInput::make('tte_letter_number_format')
                                    ->label('Format Nomor Surat')
                                    ->placeholder(LetterNumberService::DEFAULT_FORMAT)
                                    ->default(LetterNumberService::DEFAULT_FORMAT)
                                    ->helperText('Token tersedia: {kode_klasifikasi}, {nomor_urut}, {kode_kelurahan}, {bulan_romawi}, {tahun}.'),
                                Select::make('tte_default_signer_official_id')
                                    ->label('Pejabat Penanda Tangan')
                                    ->placeholder('Pilih Pejabat Kelurahan')
                                    ->options(fn () => Official::query()->orderBy('order')->get()->mapWithKeys(fn (Official $official) => [
                                        $official->id => $official->name.' - '.$official->position,
                                    ])->all())
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        if (blank($state)) {
                                            return;
                                        }

                                        $official = Official::find($state);
                                        $nik = preg_replace('/\D/', '', (string) ($official?->nik ?? ''));
                                        if (strlen($nik) === 16) {
                                            $set('tte_default_signer_nik', $nik);
                                        }
                                    }),
                                TextInput::make('tte_default_signer_nik')
                                    ->label('NIK Penanda Tangan')
                                    ->placeholder('16 digit NIK')
                                    ->helperText('NIK pejabat yang terdaftar pada layanan BSrE BSSN.')
                                    ->maxLength(16)
                                    ->rule('digits:16')
                                    ->extraInputAttributes(['inputmode' => 'numeric'])
                                    ->suffixAction(
                                        Action::make('checkBsreStatus')
                                            ->label('Cek Sertifikat BSrE')
                                            ->icon('heroicon-o-shield-check')
                                            ->color('info')
                                            ->action(function (?string $state, BsreService $bsreService): void {
                                                $nik = preg_replace('/\D/', '', (string) $state);
                                                if (strlen($nik) !== 16) {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('NIK penanda tangan tidak valid')
                                                        ->body('Masukkan 16 digit NIK terlebih dahulu sebelum memeriksa status sertifikat.')
                                                        ->send();

                                                    return;
                                                }

                                                try {
                                                    $result = $bsreService->checkUserStatus($nik);
                                                    Notification::make()
                                                        ->status($result['registered'] ? 'success' : 'warning')
                                                        ->title('Status Sertifikat BSrE: '.$result['status'])
                                                        ->body($result['message'])
                                                        ->send();
                                                } catch (BsreException $e) {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('Pemeriksaan sertifikat BSrE gagal')
                                                        ->body($e->getMessage())
                                                        ->send();
                                                }
                                            })
                                    ),
                            ]),
                        Tabs\Tab::make('Integrasi SIMPEG')
                            ->icon('heroicon-o-users')
                            ->columns(2)
                            ->components([
                                TextInput::make('simpeg_unit_id')
                                    ->label('Kode Unit Kerja SIMPEG')
                                    ->placeholder('730735')
                                    ->helperText('Kode unit_id kecamatan induk pada API SIMPEG Pemkab Sinjai.')
                                    ->maxLength(20),
                                TextInput::make('simpeg_keyword')
                                    ->label('Kata Kunci Filter Kelurahan')
                                    ->placeholder('Samaenre')
                                    ->helperText('Kata kunci nama kelurahan pada kolom jabatan atau jabatan_grup di SIMPEG.')
                                    ->maxLength(100)
                                    ->suffixAction(
                                        Action::make('checkSimpegConnection')
                                            ->label('Cek Koneksi SIMPEG')
                                            ->icon('heroicon-o-signal')
                                            ->color('info')
                                            ->action(function (Get $get, SimpegService $simpegService): void {
                                                $unitId = trim((string) $get('simpeg_unit_id'));
                                                $keyword = trim((string) $get('simpeg_keyword'));

                                                if ($unitId === '' || $keyword === '') {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('Konfigurasi SIMPEG belum lengkap')
                                                        ->body('Isi kode unit kerja SIMPEG dan kata kunci filter kelurahan terlebih dahulu.')
                                                        ->send();

                                                    return;
                                                }

                                                try {
                                                    $rows = $simpegService->fetchByUnit($unitId);
                                                    $matched = $simpegService->filterForKelurahan($rows, $keyword);
                                                    Notification::make()
                                                        ->success()
                                                        ->title('Koneksi SIMPEG berhasil')
                                                        ->body('Terdeteksi '.count($matched).' pegawai untuk kelurahan ini dari '.count($rows).' pegawai unit kecamatan.')
                                                        ->send();
                                                } catch (SimpegException $e) {
                                                    Notification::make()
                                                        ->danger()
                                                        ->title('Koneksi SIMPEG gagal')
                                                        ->body($e->getMessage())
                                                        ->send();
                                                }
                                            })
                                    ),
                            ]),
                    ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    EmbeddedSchema::make('form'),
                ])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions()),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Pengaturan')
                ->submit('save')
                ->color('primary'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $tenant = Filament::getTenant() ?? app(TenantContext::class)->get();
        if ($tenant instanceof Kelurahan) {
            $tenant->update([
                'simpeg_unit_id' => trim((string) ($data['simpeg_unit_id'] ?? '')) ?: null,
                'simpeg_keyword' => trim((string) ($data['simpeg_keyword'] ?? '')) ?: null,
            ]);
        }

        unset($data['simpeg_unit_id'], $data['simpeg_keyword']);

        foreach ($data as $key => $value) {
            $valueToStore = is_array($value) ? json_encode($value) : $value;
            Setting::updateOrCreate(['key' => $key], ['value' => $valueToStore]);
        }

        Setting::where('key', 'userway_widget_id')->delete();

        // Clear home page cache
        Cache::forget(app(TenantContext::class)->cacheKey('home_village_head'));

        Notification::make()
            ->success()
            ->title('Berhasil')
            ->body('Pengaturan kelurahan berhasil disimpan.')
            ->send();
    }

    public static function getProvinces(): array
    {
        return Cache::remember('provinces_list', 86400, function () {
            try {
                $response = Http::get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
                if ($response->successful()) {
                    $options = [];
                    foreach ($response->json() as $item) {
                        $name = Str::title($item['name']);
                        $options[$name] = $name;
                    }
                    asort($options);

                    return $options;
                }
            } catch (\Exception $e) {
            }

            return ['Sulawesi Selatan' => 'Sulawesi Selatan'];
        });
    }

    public static function getRegencies(?string $provinceName): array
    {
        if (empty($provinceName)) {
            $provinceName = 'Sulawesi Selatan';
        }

        return Cache::remember('regencies_list_'.md5($provinceName), 86400, function () use ($provinceName) {
            try {
                $provResponse = Http::get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
                $provId = '73'; // Default Sulsel
                if ($provResponse->successful()) {
                    foreach ($provResponse->json() as $p) {
                        if (strcasecmp($p['name'], $provinceName) === 0) {
                            $provId = $p['id'];
                            break;
                        }
                    }
                }

                $response = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$provId}.json");
                if ($response->successful()) {
                    $options = [];
                    foreach ($response->json() as $item) {
                        $name = Str::title($item['name']);
                        $options[$name] = $name;
                    }
                    asort($options);

                    return $options;
                }
            } catch (\Exception $e) {
            }

            return ['Sinjai' => 'Sinjai'];
        });
    }

    public static function getDistricts(?string $provinceName, ?string $regencyName): array
    {
        if (empty($regencyName) || empty($provinceName)) {
            return [];
        }

        return Cache::remember('districts_list_'.md5($provinceName.'_'.$regencyName), 86400, function () use ($provinceName, $regencyName) {
            try {
                $provResponse = Http::get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
                $provId = '73';
                if ($provResponse->successful()) {
                    foreach ($provResponse->json() as $p) {
                        if (strcasecmp($p['name'], $provinceName) === 0) {
                            $provId = $p['id'];
                            break;
                        }
                    }
                }

                $regResponse = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$provId}.json");
                $regId = '7307';
                if ($regResponse->successful()) {
                    foreach ($regResponse->json() as $r) {
                        $cleanedRegName = preg_replace('/^(kabupaten|kota)\s+/i', '', $regencyName);
                        $cleanedRName = preg_replace('/^(kabupaten|kota)\s+/i', '', $r['name']);
                        if (strcasecmp($cleanedRName, $cleanedRegName) === 0) {
                            $regId = $r['id'];
                            break;
                        }
                    }
                }

                $response = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$regId}.json");
                if ($response->successful()) {
                    $options = [];
                    foreach ($response->json() as $item) {
                        $name = Str::title($item['name']);
                        $options[$name] = $name;
                    }
                    asort($options);

                    return $options;
                }
            } catch (\Exception $e) {
            }

            return [];
        });
    }
}
