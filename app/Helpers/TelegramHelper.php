<?php

namespace App\Helpers;

use App\Models\Kelurahan;
use App\Services\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Str;

class TelegramHelper
{
    /**
     * Mengambil nama kelurahan aktif atau nama aplikasi untuk footer notifikasi Telegram.
     */
    public static function getAppName(): string
    {
        try {
            $tenant = Filament::getTenant() ?? app(TenantContext::class)->get();
            if ($tenant instanceof Kelurahan && filled($tenant->name)) {
                return 'Kelurahan '.Str::title($tenant->name);
            }
        } catch (\Throwable $e) {
        }

        return 'CMS Kelurahan';
    }

    /**
     * Build the standard footer line.
     */
    public static function footer(): string
    {
        $appName = self::getAppName();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $tzLabel = match ($timezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $timezone,
        };
        $date = now()->setTimezone($timezone)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzLabel;

        return "\n\n🏢 {$appName}\n<i>🕒 {$date}</i>";
    }
}
