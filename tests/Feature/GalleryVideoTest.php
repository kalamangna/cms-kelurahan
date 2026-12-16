<?php

namespace Tests\Feature;

use App\Models\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_supports_youtube_standard_shorts_and_facebook_video_urls(): void
    {
        $youtubeWatch = new Gallery([
            'type' => 'video',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        $youtubeShorts = new Gallery([
            'type' => 'video',
            'youtube_url' => 'https://www.youtube.com/shorts/abcdefghijk',
        ]);
        $facebookVideo = new Gallery([
            'type' => 'video',
            'youtube_url' => 'https://www.facebook.com/kelurahan/videos/1234567890/',
        ]);
        $fbWatch = new Gallery([
            'type' => 'video',
            'youtube_url' => 'https://fb.watch/abc123XYZ/',
        ]);

        $this->assertSame('youtube', $youtubeWatch->video_platform);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $youtubeWatch->video_embed_url);
        $this->assertSame('https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $youtubeWatch->image_url);

        $this->assertSame('youtube', $youtubeShorts->video_platform);
        $this->assertSame('https://www.youtube-nocookie.com/embed/abcdefghijk', $youtubeShorts->video_embed_url);
        $this->assertSame('https://img.youtube.com/vi/abcdefghijk/hqdefault.jpg', $youtubeShorts->image_url);

        $this->assertSame('facebook', $facebookVideo->video_platform);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/video.php?href=', (string) $facebookVideo->video_embed_url);

        $this->assertTrue(Gallery::isSupportedVideoUrl($fbWatch->youtube_url));
        $this->assertFalse(Gallery::isSupportedVideoUrl('https://example.com/random-video'));
    }

    public function test_gallery_page_filters_photos_and_videos_server_side(): void
    {
        Gallery::create([
            'title' => 'Foto Kerja Bakti',
            'type' => 'foto',
            'image' => 'galleries/kerja-bakti.webp',
        ]);

        Gallery::create([
            'title' => 'Video YouTube Shorts Kelurahan',
            'type' => 'video',
            'youtube_url' => 'https://www.youtube.com/shorts/abcdefghijk',
        ]);

        Gallery::create([
            'title' => 'Video Facebook Kelurahan',
            'type' => 'video',
            'youtube_url' => 'https://www.facebook.com/kelurahan/videos/987654321/',
        ]);

        $this->get('/galeri')
            ->assertOk()
            ->assertSee('Foto Kerja Bakti')
            ->assertSee('Video YouTube Shorts Kelurahan')
            ->assertSee('Video Facebook Kelurahan');

        $this->get('/galeri?type=foto')
            ->assertOk()
            ->assertSee('Foto Kerja Bakti')
            ->assertDontSee('Video YouTube Shorts Kelurahan')
            ->assertDontSee('Video Facebook Kelurahan');

        $this->get('/galeri?type=video')
            ->assertOk()
            ->assertDontSee('Foto Kerja Bakti')
            ->assertSee('Video YouTube Shorts Kelurahan')
            ->assertSee('Video Facebook Kelurahan')
            ->assertSee('youtube-nocookie.com')
            ->assertSee('abcdefghijk')
            ->assertSee('facebook.com');
    }
}
