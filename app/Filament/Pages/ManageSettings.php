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
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
use Filament\Schemas\Components\Utilities\Set;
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
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                TextInput::make('village_name')
                                    ->label('Nama Kelurahan')
                                    ->helperText('Nama resmi kelurahan, tanpa kata "Kelurahan".')
                                    ->columnSpanFull(),
                                Grid::make(['default' => 1, 'md' => 3])
                                    ->schema([
                                        Select::make('province_name')
                                            ->label('Provinsi')
                                            ->placeholder('Pilih Provinsi')
                                            ->options(function (Get $get) {
                                                $opts = self::getProvinces();
                                                if ($val = $get('province_name')) {
                                                    $opts[$val] = $val;
                                                }

                                                return $opts;
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set): void {
                                                $set('regency_name', null);
                                                $set('district_name', null);
                                            }),
                                        Select::make('regency_name')
                                            ->label('Kabupaten atau Kota')
                                            ->placeholder('Pilih Kabupaten atau Kota')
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
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set) => $set('district_name', null)),
                                        Select::make('district_name')
                                            ->label('Kecamatan')
                                            ->placeholder('Pilih Kecamatan')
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
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                RichEditor::make('village_head_greeting')->label('Sambutan Lurah')
                                    ->columnSpanFull(),
                            ]),
                        Tabs\Tab::make('Kontak & Lokasi')
                            ->icon('heroicon-o-map-pin')
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                TextInput::make('village_email')
                                    ->label('Email Kelurahan')
                                    ->placeholder('kontak@kelurahan.go.id')
                                    ->email(),
                                TextInput::make('village_phone')
                                    ->label('Nomor Telepon')
                                    ->placeholder('081234567890')
                                    ->tel(),
                                Grid::make(['default' => 1, 'md' => 3])
                                    ->schema([
                                        TextInput::make('village_address')
                                            ->label('Alamat Kantor')
                                            ->placeholder('Jalan Merdeka No. 1, Lingkungan Tengah')
                                            ->helperText('Cukup jalan dan lingkungan. Nama kelurahan, kecamatan, dan kabupaten sudah diatur di tab Identitas Kelurahan.')
                                            ->columnSpan(['default' => 1, 'md' => 2]),
                                        TextInput::make('village_postal_code')
                                            ->label('Kode Pos')
                                            ->placeholder('92611')
                                            ->maxLength(5)
                                            ->rule('digits:5')
                                            ->extraInputAttributes(['inputmode' => 'numeric']),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                        Tabs\Tab::make('Media Sosial')
                            ->icon('heroicon-o-share')
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                TextInput::make('social_facebook')
                                    ->label('Tautan Facebook')
                                    ->placeholder('https://facebook.com/namakelurahan')
                                    ->url()
                                    ->rule('url:http,https')
                                    ->maxLength(255)
                                    ->extraInputAttributes(['inputmode' => 'url']),
                                TextInput::make('social_instagram')
                                    ->label('Tautan Instagram')
                                    ->placeholder('https://instagram.com/namakelurahan')
                                    ->url()
                                    ->rule('url:http,https')
                                    ->maxLength(255)
                                    ->extraInputAttributes(['inputmode' => 'url']),
                                TextInput::make('social_youtube')
                                    ->label('Tautan YouTube')
                                    ->placeholder('https://youtube.com/@namakelurahan')
                                    ->url()
                                    ->rule('url:http,https')
                                    ->maxLength(255)
                                    ->extraInputAttributes(['inputmode' => 'url']),
                                TextInput::make('social_tiktok')
                                    ->label('Tautan TikTok')
                                    ->placeholder('https://tiktok.com/@namakelurahan')
                                    ->url()
                                    ->rule('url:http,https')
                                    ->maxLength(255)
                                    ->extraInputAttributes(['inputmode' => 'url']),
                            ]),
                        Tabs\Tab::make('Tema')
                            ->icon('heroicon-o-paint-brush')
                            ->columns(1)
                            ->components([
                                Radio::make('primary_color')
                                    ->label('Warna Primer Website')
                                    ->columns(['default' => 2, 'sm' => 3, 'md' => 5])
                                    ->options([
                                        '#3b82f6' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #3b82f6;"></span> Royal Blue</span>'),
                                        '#10b981' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #10b981;"></span> Emerald</span>'),
                                        '#14b8a6' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #14b8a6;"></span> Teal</span>'),
                                        '#0ea5e9' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #0ea5e9;"></span> Sky Blue</span>'),
                                        '#6366f1' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #6366f1;"></span> Indigo</span>'),
                                        '#8b5cf6' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #8b5cf6;"></span> Violet</span>'),
                                        '#f43f5e' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #f43f5e;"></span> Rose</span>'),
                                        '#f97316' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #f97316;"></span> Orange</span>'),
                                        '#f59e0b' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #f59e0b;"></span> Amber</span>'),
                                        '#475569' => new HtmlString('<span style="display: inline-flex; align-items: center; gap: 8px;"><span style="width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex-shrink: 0; border: 1px solid color-mix(in srgb, currentColor 25%, transparent); background-color: #475569;"></span> Slate</span>'),
                                    ])
                                    ->default('#3b82f6')
                                    ->required(),
                            ]),
                        Tabs\Tab::make('Surat dan TTE')
                            ->icon('heroicon-o-document-check')
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                Placeholder::make('bsre_mock_warning')
                                    ->hiddenLabel()
                                    ->visible(fn (): bool => (bool) config('bsre.mock'))
                                    ->content(new HtmlString('<div style="padding: 10px 14px; border-radius: 8px; background-color: color-mix(in srgb, var(--warning-500) 14%, transparent); border: 1px solid color-mix(in srgb, var(--warning-500) 40%, transparent); color: light-dark(var(--warning-800), var(--warning-300)); font-size: 13px; font-weight: 500; line-height: 1.5;">Mode simulasi BSrE aktif. Surat terbit tanpa sertifikat resmi.</div>'))
                                    ->columnSpanFull(),
                                TextInput::make('tte_village_code')
                                    ->label('Kode Kelurahan pada Nomor Surat')
                                    ->maxLength(30),
                                TextInput::make('tte_letter_number_format')
                                    ->label('Format Nomor Surat')
                                    ->placeholder(LetterNumberService::DEFAULT_FORMAT)
                                    ->default(LetterNumberService::DEFAULT_FORMAT)
                                    ->helperText('Token tersedia: {kode_klasifikasi}, {nomor_urut}, {kode_kelurahan}, {bulan_romawi}, {tahun}.'),
                                Placeholder::make('tte_default_signer_info')
                                    ->label('Pejabat Penanda Tangan')
                                    ->content(function (): string {
                                        $lurah = Official::where('level', 1)->orderBy('order')->first()
                                            ?? Official::whereNull('parent_id')->orderBy('order')->first()
                                            ?? Official::orderBy('order')->first();

                                        return $lurah
                                            ? $lurah->name.' - '.$lurah->position
                                            : 'Belum ada data Lurah. Lengkapi di menu Aparatur Kelurahan atau Sinkronkan SIMPEG.';
                                    }),
                                TextInput::make('tte_default_signer_nik')
                                    ->label('NIK Lurah Penanda Tangan')
                                    ->placeholder('16 digit angka')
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
                                                        ->body('Masukkan 16 digit NIK sebelum cek status sertifikat.')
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
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                TextInput::make('simpeg_unit_id')
                                    ->label('Kode Unit Kerja SIMPEG')
                                    ->maxLength(20),
                                TextInput::make('simpeg_keyword')
                                    ->label('Kata Kunci Filter Kelurahan')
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
                        Tabs\Tab::make('PPID')
                            ->icon('heroicon-o-document-magnifying-glass')
                            ->columns(['default' => 1, 'md' => 2])
                            ->components([
                                TextInput::make('ppid_sk_number')
                                    ->label('Nomor SK Tim PPID Kelurahan')
                                    ->placeholder('140/01/SK/KLR/2026')
                                    ->maxLength(120),
                                FileUpload::make('ppid_sk_file')
                                    ->label('Berkas SK PPID / Pengelola Website')
                                    ->disk('public')
                                    ->directory('ppid-docs')
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->maxSize(5120)
                                    ->downloadable()
                                    ->openable()
                                    ->helperText('Format PDF maksimal 5 MB.'),
                                TextInput::make('ppid_parent_portal_label')
                                    ->label('Label Portal PPID Induk')
                                    ->maxLength(100),
                                TextInput::make('ppid_parent_portal_url')
                                    ->label('URL Portal PPID Induk')
                                    ->placeholder('https://ppid.contohkab.go.id')
                                    ->url()
                                    ->maxLength(255),
                                RichEditor::make('ppid_structure')
                                    ->label('Profil, Tugas, dan Struktur PPID Pelaksana')
                                    ->columnSpanFull(),
                                RichEditor::make('ppid_maklumat')
                                    ->label('Maklumat Pelayanan Informasi Publik')
                                    ->columnSpanFull(),
                                RichEditor::make('ppid_sop')
                                    ->label('SOP Permohonan, Keberatan, dan Sengketa Informasi')
                                    ->columnSpanFull(),
                                RichEditor::make('ppid_exempt_info')
                                    ->label('Daftar Informasi Dikecualikan dan Ringkasan Uji Konsekuensi')
                                    ->helperText('Cantumkan jenis informasi, dasar hukum, konsekuensi bahaya, dan jangka waktu pengecualian.')
                                    ->columnSpanFull(),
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

        unset($data['simpeg_unit_id'], $data['simpeg_keyword'], $data['tte_default_signer_official_id']);

        foreach ($data as $key => $value) {
            $valueToStore = is_array($value) ? json_encode($value) : $value;
            Setting::updateOrCreate(['key' => $key], ['value' => $valueToStore]);
        }

        Setting::where('key', 'userway_widget_id')->delete();

        // Clear home page cache
        Cache::forget(app(TenantContext::class)->cacheKey('home_village_head'));

        Notification::make()
            ->success()
            ->title('Pengaturan tersimpan')
            ->body('Pengaturan kelurahan berhasil disimpan.')
            ->send();
    }

    /**
     * Ambil data wilayah JSON dari API dan cache hanya jika respons berhasil.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private static function fetchWilayahJson(string $cacheKey, string $url): ?array
    {
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout(5)->get($url);
            $data = $response->successful() ? $response->json() : null;

            if (is_array($data) && $data !== []) {
                Cache::put($cacheKey, $data, 86400);

                return $data;
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    public static function getProvinces(): array
    {
        $provinces = self::fetchWilayahJson(
            'wilayah_raw_provinces',
            'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json'
        );

        if ($provinces === null) {
            return ['Sulawesi Selatan' => 'Sulawesi Selatan'];
        }

        $options = [];
        foreach ($provinces as $item) {
            $name = Str::title($item['name']);
            $options[$name] = $name;
        }
        asort($options);

        return $options;
    }

    public static function getRegencies(?string $provinceName): array
    {
        if (empty($provinceName)) {
            $provinceName = 'Sulawesi Selatan';
        }

        $provId = '73'; // Default Sulsel
        $provinces = self::fetchWilayahJson(
            'wilayah_raw_provinces',
            'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json'
        );
        if ($provinces !== null) {
            foreach ($provinces as $p) {
                if (strcasecmp($p['name'], $provinceName) === 0) {
                    $provId = $p['id'];
                    break;
                }
            }
        }

        $regencies = self::fetchWilayahJson(
            "wilayah_raw_regencies_{$provId}",
            "https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$provId}.json"
        );

        if ($regencies === null) {
            return ['Sinjai' => 'Sinjai'];
        }

        $options = [];
        foreach ($regencies as $item) {
            $name = Str::title($item['name']);
            $options[$name] = $name;
        }
        asort($options);

        return $options;
    }

    public static function getDistricts(?string $provinceName, ?string $regencyName): array
    {
        if (empty($regencyName) || empty($provinceName)) {
            return [];
        }

        $provId = '73';
        $provinces = self::fetchWilayahJson(
            'wilayah_raw_provinces',
            'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json'
        );
        if ($provinces !== null) {
            foreach ($provinces as $p) {
                if (strcasecmp($p['name'], $provinceName) === 0) {
                    $provId = $p['id'];
                    break;
                }
            }
        }

        $regId = '7307';
        $regencies = self::fetchWilayahJson(
            "wilayah_raw_regencies_{$provId}",
            "https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$provId}.json"
        );
        if ($regencies !== null) {
            $cleanedRegName = preg_replace('/^(kabupaten|kota)\s+/i', '', $regencyName);
            foreach ($regencies as $r) {
                $cleanedRName = preg_replace('/^(kabupaten|kota)\s+/i', '', $r['name']);
                if (strcasecmp($cleanedRName, $cleanedRegName) === 0) {
                    $regId = $r['id'];
                    break;
                }
            }
        }

        $districts = self::fetchWilayahJson(
            "wilayah_raw_districts_{$regId}",
            "https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$regId}.json"
        );

        if ($districts === null) {
            return [];
        }

        $options = [];
        foreach ($districts as $item) {
            $name = Str::title($item['name']);
            $options[$name] = $name;
        }
        asort($options);

        return $options;
    }
}
