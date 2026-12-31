<?php

namespace App\Notifications\Backup;

use App\Helpers\TelegramHelper;
use App\Services\Backup\CustomCleanupStrategy;
use NotificationChannels\Telegram\TelegramChannel;
use NotificationChannels\Telegram\TelegramMessage;
use Spatie\Backup\BackupDestination\BackupDestination;
use Spatie\Backup\Helpers\Format;

trait HasTelegramNotification
{
    public function via(): array
    {
        if (app()->runningUnitTests() || app()->environment('testing') || empty(config('services.telegram-bot-api.token')) || empty(config('services.telegram-bot-api.chat_id'))) {
            return array_filter(
                parent::via(),
                fn ($channel) => $channel !== 'telegram' && $channel !== TelegramChannel::class
            );
        }

        return parent::via();
    }

    public function toTelegram($notifiable): TelegramMessage
    {
        $className = class_basename($this);
        $isSuccess = str_contains($className, 'Successful') || str_contains($className, 'Healthy');

        // Determine title & emoji based on notification class
        if (str_contains($className, 'Cleanup')) {
            $type = 'Pembersihan Backup';
            $emoji = $isSuccess ? '🧹' : '❌';
            $title = $isSuccess ? 'PEMBERSIHAN BERHASIL' : 'PEMBERSIHAN GAGAL';
        } elseif (str_contains($className, 'Healthy') || str_contains($className, 'Unhealthy')) {
            $type = 'Pemeriksaan Backup';
            $emoji = $isSuccess ? '🩺' : '⚠️';
            $title = $isSuccess ? 'BACKUP SEHAT' : 'BACKUP KRITIS';
        } else {
            $type = null;
            $emoji = $isSuccess ? '✅' : '❌';
            $title = $isSuccess ? 'BACKUP BERHASIL' : 'BACKUP GAGAL';
        }

        // ── Header ────────────────────────────────────────────
        $content = "{$emoji} <b>{$title}</b>\n\n";

        // ── Konten ────────────────────────────────────────────
        if ($type !== null) {
            $content .= "📌 {$type}\n";
        }

        $diskName = $this->event->diskName ?? null;
        $backupName = $this->event->backupName ?? null;

        if ($diskName) {
            $diskIcon = $diskName === 'google' ? '☁️' : '🗄';
            $diskLabel = $diskName === 'google' ? 'Google Drive' : 'Lokal';
            $content .= "{$diskIcon} <b>{$diskLabel}</b>\n";
        }

        if ($diskName && $backupName) {
            try {
                $dest = BackupDestination::create($diskName, $backupName);

                if (str_contains($className, 'Cleanup')) {
                    $freedBytes = CustomCleanupStrategy::$freedStorage[$diskName] ?? 0;
                    $freedCount = CustomCleanupStrategy::$deletedCounts[$diskName] ?? 0;
                    $freedFormatted = Format::humanReadableSize($freedBytes);
                    $usedStorage = Format::humanReadableSize($dest->fresh()->usedStorage());

                    if ($freedCount > 0) {
                        $content .= "Dihapus: {$freedFormatted} ({$freedCount} berkas)\n";
                    } else {
                        $content .= "Dihapus: 0 B (tidak ada berkas lama)\n";
                    }
                    $content .= "Tersimpan: {$usedStorage}\n";
                }

                $newest = $dest->newestBackup();
                if ($newest && ! str_contains($className, 'Cleanup')) {
                    $size = Format::humanReadableSize($newest->sizeInBytes());
                    $content .= 'Berkas: <code>'.e(basename($newest->path()))."</code>\n";
                    $content .= "Ukuran: {$size}\n";
                }
            } catch (\Exception $e) {
                // ignore if backup info unavailable
            }
        }

        if (! $isSuccess && isset($this->event->exception)) {
            $content .= "\n⚠️ <code>".htmlspecialchars(mb_substr($this->event->exception->getMessage(), 0, 200), ENT_QUOTES, 'UTF-8').'</code>';
        }

        // ── Footer ────────────────────────────────────────────
        $content = rtrim($content).TelegramHelper::footer();

        return TelegramMessage::create()
            ->to(config('services.telegram-bot-api.chat_id'))
            ->options(['parse_mode' => 'HTML'])
            ->content($content);
    }
}
