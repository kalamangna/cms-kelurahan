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

        return (string) config('app.name', 'CMS Kelurahan Kabupaten Sinjai');
    }

    /**
     * Build the standard footer line.
     */
    public static function footer(): string
    {
        $appName = self::getAppName();
        $date = now()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA';

        return "\n\n🏢 {$appName}\n<i>🕒 {$date}</i>";
    }
}
