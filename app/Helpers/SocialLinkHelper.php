<?php

namespace App\Helpers;

class SocialLinkHelper
{
    /**
     * Kembalikan daftar akun media sosial aktif dengan URL http/https yang valid.
     *
     * @param  array<string, mixed>  $settings
     * @return array<int, array{label: string, url: string, icon: string, classes: string, hover_classes: string}>
     */
    public static function active(array $settings): array
    {
        $platforms = [
            [
                'key' => 'social_facebook',
                'label' => 'Facebook',
                'icon' => 'fa-facebook-f',
                'classes' => 'bg-[#1877F2] hover:bg-[#0c59c2] border-[#1877F2]',
                'hover_classes' => 'hover:bg-[#1877F2] hover:border-[#1877F2]',
            ],
            [
                'key' => 'social_instagram',
                'label' => 'Instagram',
                'icon' => 'fa-instagram',
                'classes' => 'bg-[#E1306C] hover:bg-[#ba2255] border-[#E1306C]',
                'hover_classes' => 'hover:bg-[#E1306C] hover:border-[#E1306C]',
            ],
            [
                'key' => 'social_youtube',
                'label' => 'YouTube',
                'icon' => 'fa-youtube',
                'classes' => 'bg-[#FF0000] hover:bg-[#cc0000] border-[#FF0000]',
                'hover_classes' => 'hover:bg-[#FF0000] hover:border-[#FF0000]',
            ],
            [
                'key' => 'social_tiktok',
                'label' => 'TikTok',
                'icon' => 'fa-tiktok',
                'classes' => 'bg-black hover:bg-slate-800 border-white/15',
                'hover_classes' => 'hover:bg-black hover:border-white/25',
            ],
        ];

        $active = [];

        foreach ($platforms as $platform) {
            $url = trim((string) ($settings[$platform['key']] ?? ''));

            if (! self::isValidHttpUrl($url)) {
                continue;
            }

            $active[] = [
                'label' => $platform['label'],
                'url' => $url,
                'icon' => $platform['icon'],
                'classes' => $platform['classes'],
                'hover_classes' => $platform['hover_classes'],
            ];
        }

        return $active;
    }

    private static function isValidHttpUrl(string $url): bool
    {
        if ($url === '' || preg_match('/^https?:\/\//i', $url) !== 1) {
            return false;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
