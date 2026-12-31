<?php

namespace App\Providers;

use App\Filament\Components\CustomBackupDestinationListRecords;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Citizen;
use App\Models\Dataset;
use App\Models\Family;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\KelurahanPotential;
use App\Models\Lingkungan;
use App\Models\Official;
use App\Models\PopupInfographic;
use App\Models\Post;
use App\Models\Publication;
use App\Models\PublicFacility;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\Setting;
use App\Models\StatisticCategory;
use App\Models\StatisticData;
use App\Models\StatisticIndicator;
use App\Models\User;
use App\Models\VisitorLog;
use App\Notifications\SystemMonitorNotification;
use App\Services\Backup\PdoMySqlDumper;
use App\Services\Backup\PdoSqliteDumper;
use App\Services\GoogleDriveAdapterWrapper;
use App\Services\StatisticService;
use App\Services\TenantContext;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Google\Client;
use Google\Service\Drive;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Livewire\Livewire;
use Masbug\Flysystem\GoogleDriveAdapter;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production' || str_starts_with(config('app.url', ''), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::useTailwind();

        // Register Google Drive Storage Driver
        try {
            Storage::extend('google', function ($app, $config) {
                try {
                    $options = [];
                    if (! empty($config['teamDriveId'] ?? null)) {
                        $options['teamDriveId'] = $config['teamDriveId'];
                    }

                    $folderId = $config['folder'] ?? null;
                    if (! empty($folderId)) {
                        $options['sharedFolderId'] = $folderId;
                    }

                    $client = new Client;
                    $client->setClientId($config['clientId'] ?? '');
                    $client->setClientSecret($config['clientSecret'] ?? '');
                    if (! empty($config['refreshToken'] ?? null)) {
                        $client->refreshToken($config['refreshToken']);
                    }

                    $service = new Drive($client);
                    $rawAdapter = new GoogleDriveAdapter($service, null, $options);
                    $adapter = new GoogleDriveAdapterWrapper($rawAdapter);
                    $driver = new Filesystem($adapter);

                    return new FilesystemAdapter($driver, $adapter);
                } catch (\Throwable $e) {
                    $rawAdapter = new LocalFilesystemAdapter(storage_path('app/backup-temp'));
                    $adapter = new GoogleDriveAdapterWrapper($rawAdapter);
                    $driver = new Filesystem($adapter);

                    return new FilesystemAdapter($driver, $adapter);
                }
            });
        } catch (\Throwable $e) {
        }

        // Register custom Livewire backup list records component to prevent polling expiration
        Livewire::component('custom-backup-destination-list-records', CustomBackupDestinationListRecords::class);

        // Gunakan dumper PDO murni PHP saat proc_open dinonaktifkan di shared hosting
        if (! function_exists('proc_open')) {
            DbDumperFactory::extend('mysql', fn () => new PdoMySqlDumper);
            DbDumperFactory::extend('mariadb', fn () => new PdoMySqlDumper);
            DbDumperFactory::extend('sqlite', fn () => new PdoSqliteDumper);
        }

        // Audit Log Listeners for Auth
        Event::listen(Login::class, function ($event) {
            try {
                AuditLog::create([
                    'user_id' => $event->user?->id,
                    'user_name' => $event->user?->name ?? 'Sistem',
                    'event' => 'login',
                    'description' => 'Masuk ke sistem',
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal menulis audit log login.', ['message' => $e->getMessage()]);
            }
        });

        Event::listen(Logout::class, function ($event) {
            try {
                if ($event->user) {
                    AuditLog::create([
                        'user_id' => $event->user->id,
                        'user_name' => $event->user->name,
                        'event' => 'logout',
                        'description' => 'Keluar dari sistem',
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal menulis audit log logout.', ['message' => $e->getMessage()]);
            }
        });

        Event::listen(Failed::class, function ($event) {
            try {
                $rawUsername = (string) ($event->credentials['username'] ?? $event->credentials['email'] ?? 'tidak diketahui');
                $username = Str::limit(trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $rawUsername)), 80);
                AuditLog::create([
                    'user_id' => $event->user?->id,
                    'user_name' => $username !== '' ? $username : 'tidak diketahui',
                    'event' => 'login_failed',
                    'description' => 'Gagal masuk: '.($username !== '' ? $username : 'tidak diketahui'),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal menulis audit log login gagal.', ['message' => $e->getMessage()]);
            }
        });

        // 1. Radar Keamanan Autentikasi (Logins) - Telegram Notification
        Event::listen(Login::class, function ($event) {
            try {
                if (app()->runningUnitTests() || app()->environment('testing') || app()->runningInConsole()) {
                    return;
                }

                // Lewati notifikasi jika yang login adalah super admin agar tidak berisik
                if ($event->user->hasRole('super_admin')) {
                    return;
                }

                $ip = e((string) request()->ip());
                $ua = request()->userAgent() ?? '-';
                $browser = e(AuditLogResource::parseUserAgent($ua));
                $roles = e($event->user->getRoleNames()->map(fn (string $role): string => Str::headline($role))->implode(', ') ?: 'Tanpa peran');
                $name = e((string) $event->user->name);
                $username = e((string) $event->user->username);
                $msg = "Pengguna: <b>{$name}</b> ({$username})\n"
                         ."Peran: {$roles}\n"
                         ."IP: <code>{$ip}</code>\n"
                         ."Perangkat: {$browser}";
                Notification::route('telegram', 'system')->notify(new SystemMonitorNotification('BERHASIL MASUK', $msg, 'success'));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi Telegram login.', ['message' => $e->getMessage()]);
            }
        });

        Event::listen(Failed::class, function ($event) {
            try {
                if (app()->runningUnitTests() || app()->environment('testing') || app()->runningInConsole()) {
                    return;
                }

                $rawIp = (string) request()->ip();
                // Batasi notifikasi per IP selama 3 menit agar brute-force tidak membanjiri Telegram
                if (! Cache::add('tg_login_failed_'.sha1($rawIp), 1, 180)) {
                    return;
                }

                $ip = e($rawIp);
                $ua = request()->userAgent() ?? '-';
                $browser = e(AuditLogResource::parseUserAgent($ua));
                $rawUsername = (string) ($event->credentials['username'] ?? $event->credentials['email'] ?? 'tidak diketahui');
                $username = e(Str::limit(trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $rawUsername)), 80) ?: 'tidak diketahui');
                $msg = "Akun: <b>{$username}</b>\n"
                         ."IP: <code>{$ip}</code>\n"
                         ."Perangkat: {$browser}";
                Notification::route('telegram', 'system')->notify(new SystemMonitorNotification('GAGAL MASUK', $msg, 'danger'));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi Telegram login gagal.', ['message' => $e->getMessage()]);
            }
        });

        // 2. Pengawasan Hak Akses (User Management)
        User::created(function (User $user) {
            try {
                if (app()->runningUnitTests() || app()->environment('testing') || app()->runningInConsole()) {
                    return;
                }

                if (auth()->check() && auth()->user()->hasRole('super_admin')) {
                    return;
                }

                $roles = e($user->getRoleNames()->map(fn (string $role): string => Str::headline($role))->implode(', ') ?: 'Tanpa peran');
                $actor = auth()->check() ? "\nOleh: ".e((string) auth()->user()->name) : '';
                $msg = 'Pengguna: <b>'.e((string) $user->name).'</b> ('.e((string) $user->username).")\n"
                       ."Peran: {$roles}{$actor}";
                Notification::route('telegram', 'system')->notify(new SystemMonitorNotification('AKUN BARU', $msg, 'warning'));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi Telegram pembuatan akun.', ['message' => $e->getMessage()]);
            }
        });

        User::deleted(function (User $user) {
            try {
                if (app()->runningUnitTests() || app()->environment('testing') || app()->runningInConsole()) {
                    return;
                }

                if (auth()->check() && auth()->user()->hasRole('super_admin')) {
                    return;
                }

                $roles = e($user->getRoleNames()->map(fn (string $role): string => Str::headline($role))->implode(', ') ?: 'Tanpa peran');
                $actor = auth()->check() ? "\nOleh: ".e((string) auth()->user()->name) : '';
                $msg = 'Pengguna: <b>'.e((string) $user->name).'</b> ('.e((string) $user->username).")\n"
                       ."Peran: {$roles}{$actor}";
                Notification::route('telegram', 'system')->notify(new SystemMonitorNotification('AKUN DIHAPUS', $msg, 'danger'));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi Telegram penghapusan akun.', ['message' => $e->getMessage()]);
            }
        });

        // Cache Invalidation Observers (dibatasi per domain dan kelurahan aktif)
        $cacheKey = fn (string $key): string => app(TenantContext::class)->cacheKey($key);

        $clearHomeData = function () use ($cacheKey): void {
            Cache::forget($cacheKey('home_page_data_'.date('Y')));
        };

        $clearPostCache = function () use ($clearHomeData, $cacheKey): void {
            $clearHomeData();
            Cache::forget($cacheKey('posts_categories_with_count'));
            Cache::forget($cacheKey('sitemap_posts'));
            Cache::forget($cacheKey('sitemap_xml_content'));
            Cache::forget($cacheKey('rss_feed_xml'));
        };
        Post::saved($clearPostCache);
        Post::deleted($clearPostCache);
        Category::saved($clearPostCache);
        Category::deleted($clearPostCache);

        $clearAnnouncementCache = function () use ($clearHomeData, $cacheKey): void {
            $clearHomeData();
            Cache::forget($cacheKey('sitemap_xml_content'));
            Cache::forget($cacheKey('rss_feed_xml'));
        };
        Announcement::saved($clearAnnouncementCache);
        Announcement::deleted($clearAnnouncementCache);
        Agenda::saved($clearAnnouncementCache);
        Agenda::deleted($clearAnnouncementCache);

        $clearOfficialCache = function () use ($clearHomeData, $cacheKey): void {
            $clearHomeData();
            Cache::forget($cacheKey('officials_tree_and_list'));
        };
        Official::saved($clearOfficialCache);
        Official::deleted($clearOfficialCache);

        $clearInstitutionCache = function () use ($cacheKey): void {
            Cache::forget($cacheKey('institutions_list'));
        };
        Institution::saved($clearInstitutionCache);
        Institution::deleted($clearInstitutionCache);

        $clearStatisticCache = function (): void {
            StatisticService::clearCache();
        };
        StatisticData::saved($clearStatisticCache);
        StatisticData::deleted($clearStatisticCache);
        StatisticCategory::saved($clearStatisticCache);
        StatisticCategory::deleted($clearStatisticCache);
        StatisticIndicator::saved($clearStatisticCache);
        StatisticIndicator::deleted($clearStatisticCache);

        $clearSitemapCache = function () use ($cacheKey): void {
            Cache::forget($cacheKey('sitemap_xml_content'));
            Cache::forget($cacheKey('rss_feed_xml'));
        };
        Publication::saved($clearSitemapCache);
        Publication::deleted($clearSitemapCache);
        Dataset::saved($clearSitemapCache);
        Dataset::deleted($clearSitemapCache);

        Gallery::saved($clearHomeData);
        Gallery::deleted($clearHomeData);

        $clearLingkunganCache = function () use ($clearHomeData, $cacheKey): void {
            $clearHomeData();
            Cache::forget($cacheKey('profil_total_lingkungan'));
            Cache::forget($cacheKey('profil_total_rt'));
            Cache::forget($cacheKey('profil_total_rw'));
            Cache::forget($cacheKey('profil_lingkungans_directory'));
            Cache::forget($cacheKey('map_lingkungans'));
            StatisticService::clearCache();
        };
        Lingkungan::saved($clearLingkunganCache);
        Lingkungan::deleted($clearLingkunganCache);

        $clearPopulationCache = function () use ($clearHomeData, $cacheKey): void {
            $clearHomeData();
            Cache::forget($cacheKey('profil_total_penduduk'));
            StatisticService::clearCache();
        };
        Citizen::saved($clearPopulationCache);
        Citizen::deleted($clearPopulationCache);
        Family::saved($clearPopulationCache);
        Family::deleted($clearPopulationCache);

        PopupInfographic::saved($clearHomeData);
        PopupInfographic::deleted($clearHomeData);

        PublicFacility::saved(function () use ($cacheKey) {
            Cache::forget($cacheKey('office_facility_coords'));
            Cache::forget($cacheKey('map_facilities'));
        });
        PublicFacility::deleted(function () use ($cacheKey) {
            Cache::forget($cacheKey('office_facility_coords'));
            Cache::forget($cacheKey('map_facilities'));
        });

        Setting::saved(function () use ($cacheKey) {
            Cache::forget($cacheKey('site_settings_all'));
        });
        Setting::deleted(function () use ($cacheKey) {
            Cache::forget($cacheKey('site_settings_all'));
        });

        Service::saved(function () use ($cacheKey) {
            Cache::forget($cacheKey('services_list'));
        });
        Service::deleted(function () use ($cacheKey) {
            Cache::forget($cacheKey('services_list'));
        });
        ServiceRequirement::saved(function () use ($cacheKey) {
            Cache::forget($cacheKey('services_list'));
        });
        ServiceRequirement::deleted(function () use ($cacheKey) {
            Cache::forget($cacheKey('services_list'));
        });

        KelurahanPotential::saved(function () use ($cacheKey) {
            Cache::forget($cacheKey('potentials_list'));
        });
        KelurahanPotential::deleted(function () use ($cacheKey) {
            Cache::forget($cacheKey('potentials_list'));
        });

        // Muat pengaturan per kelurahan aktif pada setiap view yang dirender setelah middleware tenant berjalan
        View::composer('*', function ($view) use ($cacheKey): void {
            $settings = Cache::rememberForever($cacheKey('site_settings_all'), function () {
                try {
                    $raw = Setting::pluck('value', 'key')->all();
                    foreach ($raw as $key => $value) {
                        if (is_string($value) && str_starts_with($value, '[') && str_ends_with($value, ']')) {
                            $decoded = json_decode($value, true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $raw[$key] = $decoded;
                            }
                        }
                    }

                    return $raw;
                } catch (\Throwable $e) {
                    return [];
                }
            });

            $view->with('site_settings', Arr::except($settings, ['tte_default_signer_nik']));
            $view->with('current_kelurahan', app(TenantContext::class)->get());
        });

        // Muat statistik pengunjung dan koordinat kantor kelurahan hanya saat layout publik dirender
        View::composer(['layouts.app', 'pages.kontak'], function ($view) use ($cacheKey): void {
            $visitorStats = Cache::remember($cacheKey('visitor_stats_summary'), 300, function () {
                try {
                    $todayStr = now()->toDateString();
                    $yesterdayStr = now()->subDay()->toDateString();

                    $today = VisitorLog::where('visit_date', $todayStr)
                        ->distinct('ip_hash')
                        ->count('ip_hash');

                    $yesterday = VisitorLog::where('visit_date', $yesterdayStr)
                        ->distinct('ip_hash')
                        ->count('ip_hash');

                    $total = VisitorLog::distinct('ip_hash')
                        ->count('ip_hash');

                    return [
                        'today' => $today,
                        'yesterday' => $yesterday,
                        'total' => $total,
                    ];
                } catch (\Throwable $e) {
                    return ['today' => 0, 'yesterday' => 0, 'total' => 0];
                }
            });

            $officeFacility = Cache::remember($cacheKey('office_facility_coords'), 86400, function () {
                try {
                    return PublicFacility::select(['latitude', 'longitude'])
                        ->where(function ($q) {
                            $q->where('type', 'like', '%kantor%')
                                ->orWhere('name', 'like', '%kantor%');
                        })
                        ->whereNotNull('latitude')
                        ->whereNotNull('longitude')
                        ->orderByRaw("CASE WHEN LOWER(name) LIKE '%kantor kelurahan%' THEN 0 WHEN LOWER(name) LIKE '%kantor%' THEN 1 ELSE 2 END")
                        ->orderBy('id')
                        ->first();
                } catch (\Throwable $e) {
                    return null;
                }
            });

            $view->with([
                'visitor_stats' => $visitorStats,
                'office_facility' => $officeFacility,
            ]);
        });

        // Globally configure all Select components to use custom/searchable dropdown (Choices.js) instead of native
        Select::configureUsing(function (Select $select): void {
            $select->native(false);
        });

        // Gunakan datetime-local bawaan browser tanpa input detik agar ringkas
        DateTimePicker::configureUsing(function (DateTimePicker $picker): void {
            $picker->seconds(false);
        });
    }
}
