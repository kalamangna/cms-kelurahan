<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Cadangan;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\ResolveKelurahan;
use App\Http\Middleware\SyncFilamentTenantContext;
use App\Models\Kelurahan;
use App\Models\Setting;
use App\Services\TenantContext;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use ShuvroRoy\FilamentSpatieLaravelBackup\FilamentSpatieLaravelBackupPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => Blade::render('
                    <div class="text-center mt-6">
                        <x-filament::link
                            href="/"
                            icon="heroicon-m-arrow-left"
                            color="gray"
                            class="text-sm font-medium"
                        >
                            Kembali ke Halaman Utama
                        </x-filament::link>
                    </div>
                '),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                function (): string {
                    $tenant = Filament::getTenant() ?? app(TenantContext::class)->get();
                    $url = ($tenant instanceof Kelurahan && filled($tenant->domain))
                        ? request()->getScheme().'://'.$tenant->domain.'/'
                        : '/';

                    return Blade::render(
                        '<x-filament::button
                            :href="$url"
                            tag="a"
                            target="_blank"
                            rel="noopener noreferrer"
                            icon="heroicon-m-arrow-top-right-on-square"
                            color="gray"
                            size="sm"
                            outlined
                            labeled-from="sm"
                            aria-label="Lihat Website (buka di tab baru)"
                            title="Lihat Website"
                        >
                            Lihat Website
                        </x-filament::button>',
                        ['url' => $url],
                    );
                },
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                function (): string {
                    $timeoutMinutes = (int) config('session.admin_idle_timeout', 30);

                    if ($timeoutMinutes <= 0 || ! Filament::auth()->check()) {
                        return '';
                    }

                    $timeoutMs = $timeoutMinutes * 60 * 1000;
                    $logoutUrl = Filament::getLogoutUrl();
                    $loginUrl = Filament::getLoginUrl();

                    return Blade::render(<<<'BLADE'
                        <script>
                            (() => {
                                const timeoutMs = @json($timeoutMs);
                                const logoutUrl = @json($logoutUrl);
                                const loginUrl = @json($loginUrl);
                                const storageKey = 'cms_admin_last_activity';
                                let lastRecorded = 0;
                                let loggingOut = false;

                                const touch = () => {
                                    if (loggingOut) return;
                                    const now = Date.now();
                                    if (now - lastRecorded < 5000) return;
                                    lastRecorded = now;
                                    try {
                                        localStorage.setItem(storageKey, String(now));
                                    } catch (e) {}
                                };

                                const getLastActivity = () => {
                                    try {
                                        const stored = parseInt(localStorage.getItem(storageKey) || '0', 10);
                                        return Number.isFinite(stored) && stored > 0 ? stored : lastRecorded;
                                    } catch (e) {
                                        return lastRecorded;
                                    }
                                };

                                lastRecorded = Date.now();
                                try {
                                    localStorage.setItem(storageKey, String(lastRecorded));
                                } catch (e) {}

                                ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((evt) => {
                                    window.addEventListener(evt, touch, { passive: true });
                                });

                                setInterval(() => {
                                    if (loggingOut) return;
                                    const idleFor = Date.now() - getLastActivity();
                                    if (idleFor < timeoutMs) return;

                                    loggingOut = true;
                                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                                    fetch(logoutUrl, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': csrf,
                                            'Accept': 'application/json',
                                        },
                                        credentials: 'same-origin',
                                    }).finally(() => {
                                        const sep = loginUrl.includes('?') ? '&' : '?';
                                        window.location.assign(loginUrl + sep + 'timeout=1');
                                    });
                                }, 15000);
                            })();
                        </script>
                    BLADE, compact('timeoutMs', 'logoutUrl', 'loginUrl'));
                },
            )

            ->tenant(Kelurahan::class, slugAttribute: 'slug')
            ->tenantMenu(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false)
            ->tenantMiddleware([
                SyncFilamentTenantContext::class,
            ], isPersistent: true)
            ->brandName(function () {
                try {
                    $tenant = Filament::getTenant() ?? app(TenantContext::class)->get();
                    if ($tenant instanceof Kelurahan) {
                        return 'Kelurahan '.Str::title(preg_replace('/^kelurahan\s+/i', '', trim((string) $tenant->name)));
                    }

                    if (Schema::hasTable('settings')) {
                        $name = Setting::where('key', 'village_name')->value('value');
                        if (! empty($name)) {
                            return 'Kelurahan '.Str::title(preg_replace('/^kelurahan\s+/i', '', trim((string) $name)));
                        }
                    }
                } catch (\Throwable $e) {
                }

                return 'Website Kelurahan';
            })
            ->brandLogo('/img/sinjai.png')
            ->brandLogoHeight('2.5rem')
            ->favicon('/img/sinjai.png')
            ->font('Poppins') // Menyelaraskan dengan font-heading Frontend
            ->colors([
                'primary' => Color::Blue,
                'danger' => Color::Rose,
                'info' => Color::Blue,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Kependudukan'),
                NavigationGroup::make()
                    ->label('Profil'),
                NavigationGroup::make()
                    ->label('Informasi'),
                NavigationGroup::make()
                    ->label('Transparansi'),
                NavigationGroup::make()
                    ->label('Layanan'),
                NavigationGroup::make()
                    ->label('Master'),
                NavigationGroup::make()
                    ->label('Sistem'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                ResolveKelurahan::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Sistem')
                    ->navigationLabel('Peran')
                    ->navigationSort(4),
                FilamentSpatieLaravelBackupPlugin::make()
                    ->authorize(fn () => auth()->user()?->hasRole('super_admin') ?? false)
                    ->navigationGroup('Sistem')
                    ->navigationLabel('Cadangan')
                    ->navigationSort(5)
                    ->usingPage(Cadangan::class),
            ])
            ->authMiddleware([
                Authenticate::class,
                AdminIdleTimeout::class,
            ])
            ->registerErrorNotification(
                title: 'Permintaan gagal diproses',
                body: 'Terjadi kendala saat mengirim data ke server. Muat ulang halaman lalu coba kembali.',
            )
            ->registerErrorNotification(
                title: 'Akses permintaan ditolak',
                body: 'Permintaan diblokir oleh pengaturan keamanan server atau izin akun Anda tidak mencukupi.',
                statusCode: 403,
            )
            ->registerErrorNotification(
                title: 'Data atau halaman tidak ditemukan',
                body: 'Halaman atau data yang diminta sudah dihapus, dipindahkan, atau tidak dapat diakses.',
                statusCode: 404,
            )
            ->registerErrorNotification(
                title: 'Ukuran data terlalu besar',
                body: 'Berkas atau isi formulir melebihi batas unggahan server. Perkecil ukuran berkas lalu coba lagi.',
                statusCode: 413,
            )
            ->registerErrorNotification(
                title: 'Sesi halaman telah berakhir',
                body: 'Sesi keamanan kedaluwarsa karena halaman terlalu lama terbuka. Muat ulang halaman lalu masuk atau simpan kembali.',
                statusCode: 419,
            )
            ->registerErrorNotification(
                title: 'Terjadi gangguan pada server',
                body: 'Server gagal memproses permintaan ini. Coba beberapa saat lagi atau hubungi administrator.',
                statusCode: 500,
            )
            ->registerErrorNotification(
                title: 'Layanan sedang tidak tersedia',
                body: 'Server sedang sibuk atau dalam pemeliharaan. Tunggu beberapa saat lalu coba kembali.',
                statusCode: 503,
            );
    }
}
