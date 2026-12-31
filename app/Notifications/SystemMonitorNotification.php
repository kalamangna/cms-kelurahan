<?php

namespace App\Notifications;

use App\Helpers\TelegramHelper;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;
use Throwable;

class SystemMonitorNotification extends Notification
{
    /**
     * Membatasi frekuensi notifikasi error identik berbasis berkas lokal agar tidak bergantung pada database.
     */
    public static function shouldNotifyForException(Throwable $e, int $cooldownSeconds = 300, ?string $directory = null): bool
    {
        $dir = $directory ?? storage_path('framework/cache');
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return true;
        }

        $signature = sha1(get_class($e).'|'.$e->getFile().'|'.$e->getLine());
        $lockFile = $dir.DIRECTORY_SEPARATOR.'notify_cooldown_'.$signature.'.lock';

        $handle = @fopen($lockFile, 'c+');
        if ($handle === false) {
            return true;
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                return true;
            }

            $lastSent = (int) trim((string) stream_get_contents($handle));
            $now = time();

            if ($lastSent > 0 && ($now - $lastSent) < $cooldownSeconds) {
                return false;
            }

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) $now);
            fflush($handle);

            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function __construct(
        public string $title,
        public string $message,
        public string $type = 'info' // info, warning, danger, success
    ) {}

    public function via($notifiable): array
    {
        if (app()->runningUnitTests() || app()->environment('testing') || empty(config('services.telegram-bot-api.token')) || empty(config('services.telegram-bot-api.chat_id'))) {
            return [];
        }

        return ['telegram'];
    }

    public function toTelegram($notifiable): TelegramMessage
    {
        $emoji = match ($this->type) {
            'danger' => '🚨',
            'warning' => '⚠️',
            'success' => '✅',
            default => 'ℹ️',
        };

        // ── Header ────────────────────────────────────────────
        $content = "{$emoji} <b>".e($this->title)."</b>\n\n";

        // ── Konten ────────────────────────────────────────────
        $content .= $this->message;

        // ── Footer ────────────────────────────────────────────
        $content = rtrim($content).TelegramHelper::footer();

        return TelegramMessage::create()
            ->to(config('services.telegram-bot-api.chat_id'))
            ->options(['parse_mode' => 'HTML'])
            ->content($content);
    }
}
