<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Traits\BelongsToKelurahan;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Gallery extends Model
{
    use BelongsToKelurahan, HasSlug, SoftDeletes;

    protected $fillable = ['kelurahan_id', 'title', 'slug', 'type', 'image', 'youtube_url', 'description'];

    public static function extractYoutubeId(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:shorts\/|embed\/|v\/|u\/\w\/|watch\?v=|watch\?.*?&v=))([A-Za-z0-9_-]{11})/', trim($url), $matches)) {
            return $matches[1];
        }

        return null;
    }

    public static function isFacebookVideoUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));

        return in_array($host, [
            'facebook.com',
            'www.facebook.com',
            'm.facebook.com',
            'web.facebook.com',
            'fb.watch',
            'www.fb.watch',
        ], true);
    }

    public static function isSupportedVideoUrl(?string $url): bool
    {
        return self::extractYoutubeId($url) !== null || self::isFacebookVideoUrl($url);
    }

    public function getVideoPlatformAttribute(): ?string
    {
        if ($this->type !== 'video' || empty($this->youtube_url)) {
            return null;
        }

        if (self::extractYoutubeId($this->youtube_url) !== null) {
            return 'youtube';
        }

        if (self::isFacebookVideoUrl($this->youtube_url)) {
            return 'facebook';
        }

        return null;
    }

    public function getVideoEmbedUrlAttribute(): ?string
    {
        if ($this->type !== 'video' || empty($this->youtube_url)) {
            return null;
        }

        $youtubeId = self::extractYoutubeId($this->youtube_url);
        if ($youtubeId !== null) {
            return 'https://www.youtube-nocookie.com/embed/'.$youtubeId;
        }

        if (self::isFacebookVideoUrl($this->youtube_url)) {
            return 'https://www.facebook.com/plugins/video.php?href='.urlencode(trim($this->youtube_url)).'&show_text=false&t=0';
        }

        return null;
    }

    public function getImageUrlAttribute()
    {
        if ($this->image) {
            return asset('storage/'.$this->image);
        }

        if ($this->type === 'video' && $this->youtube_url) {
            $youtubeId = self::extractYoutubeId($this->youtube_url);
            if ($youtubeId !== null) {
                return "https://img.youtube.com/vi/{$youtubeId}/hqdefault.jpg";
            }
        }

        return asset('img/meta.webp');
    }

    protected static function booted()
    {
        static::saving(function ($gallery) {
            if ($gallery->isDirty('image') && $gallery->image) {
                $gallery->image = ImageHelper::convertToWebp($gallery->image, 'galleries');
            }
        });

        static::saved(fn () => Cache::forget('home_galleries'));
        static::deleted(fn () => Cache::forget('home_galleries'));
    }
}
