<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminIdleTimeout
{
    public const SESSION_KEY = 'admin_last_activity_at';

    /**
     * Keluarkan sesi admin secara otomatis jika tidak ada aktivitas melebihi batas waktu idle.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $timeoutMinutes = (int) config('session.admin_idle_timeout', 30);

        if ($timeoutMinutes <= 0 || ! Filament::auth()->check()) {
            return $next($request);
        }

        $now = now()->timestamp;
        $lastActivity = $request->session()->get(self::SESSION_KEY);

        if (is_int($lastActivity) && ($now - $lastActivity) >= ($timeoutMinutes * 60)) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            Notification::make()
                ->warning()
                ->title('Sesi admin berakhir')
                ->body('Tidak ada aktivitas selama '.$timeoutMinutes.' menit. Silakan login kembali.')
                ->send();

            return redirect()->guest(Filament::getLoginUrl());
        }

        $request->session()->put(self::SESSION_KEY, $now);

        return $next($request);
    }
}
