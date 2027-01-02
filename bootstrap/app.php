<?php

use App\Http\Middleware\MinifyHtml;
use App\Http\Middleware\ProtectPublicForm;
use App\Http\Middleware\ResolveKelurahan;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackVisitor;
use App\Http\Middleware\VerifyMonitoringToken;
use App\Http\Middleware\VerifyOfficialTransferToken;
use App\Notifications\SystemMonitorNotification;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $rawProxies = trim((string) env('TRUSTED_PROXIES', '*'));
        $trustedProxies = $rawProxies === '*' || $rawProxies === ''
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $rawProxies))));
        $middleware->trustProxies(at: $trustedProxies);

        // Jalankan resolusi tenant secara global agar halaman error (mis. 404) tetap memakai konteks kelurahan aktif
        $middleware->append(ResolveKelurahan::class);

        $middleware->web(append: [
            SecurityHeaders::class,
            TrackVisitor::class,
            MinifyHtml::class,
        ]);

        $middleware->alias([
            'public.form.protect' => ProtectPublicForm::class,
            'monitoring.auth' => VerifyMonitoringToken::class,
            'official_transfer.auth' => VerifyOfficialTransferToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->reportable(function (Throwable $e) {
            // Jangan kirim notifikasi jika di lingkungan lokal, testing, atau mode debug aktif
            if (app()->environment('local', 'testing') || app()->runningUnitTests() || config('app.debug')) {
                return;
            }

            // Abaikan error dari sesi CLI interaktif (php -r / tinker) agar tidak memicu alert palsu
            if (app()->runningInConsole()) {
                $argv = $_SERVER['argv'] ?? [];
                $script = (string) ($argv[0] ?? '');
                $subcommand = (string) ($argv[1] ?? '');

                if (
                    $subcommand === 'tinker' ||
                    ! str_ends_with($script, 'artisan') ||
                    str_contains($e->getFile(), 'Command line code')
                ) {
                    return;
                }
            }

            // Jangan kirim notifikasi untuk error biasa (4xx, validasi, auth, CSRF expired, dan probe bot pada Livewire)
            if ($e instanceof NotFoundHttpException ||
                $e instanceof ValidationException ||
                $e instanceof AuthenticationException ||
                $e instanceof TokenMismatchException ||
                str_starts_with(get_class($e), 'Livewire\\') ||
                ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500)) {
                return;
            }

            if (! SystemMonitorNotification::shouldNotifyForException($e)) {
                return;
            }

            try {
                $contextLine = app()->runningInConsole()
                    ? 'CLI '.implode(' ', array_slice($_SERVER['argv'] ?? ['artisan'], 0, 3))
                    : request()->method().' '.request()->url();
                $errorMessage = trim($e->getMessage());
                $msg = 'Jenis: <b>'.e(class_basename($e))."</b>\n"
                        .'Lokasi: <code>'.e(basename($e->getFile())).":{$e->getLine()}</code>\n"
                        .'Pesan: <code>'.e($errorMessage !== '' ? mb_substr($errorMessage, 0, 300) : '(tanpa pesan)')."</code>\n"
                        .'Alamat: '.e(mb_substr($contextLine, 0, 180));

                Notification::route('telegram', 'system')
                    ->notify(new SystemMonitorNotification('GANGGUAN SISTEM', $msg, 'danger'));
            } catch (Throwable $err) {
                // Abaikan jika Telegram juga error agar tidak terjadi infinite loop
            }
        });
    })->create();
