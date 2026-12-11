<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;

class SitemapController extends Controller
{
    public function index()
    {
        $cacheKey = app(TenantContext::class)->cacheKey('sitemap_xml_content');

        $content = Cache::remember($cacheKey, 86400, function () {
            $posts = Post::latest()
                ->where('published_at', '<=', now())
                ->select(['slug', 'updated_at'])
                ->get();
            $announcements = collect();
            $publications = collect();

            return view('sitemap', compact('posts', 'announcements', 'publications'))->render();
        });

        return response($content, 200)
            ->header('Content-Type', 'text/xml');
    }

    public function robots()
    {
        $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /admin/*\n\nSitemap: ".url('/sitemap.xml');

        return response($content, 200)
            ->header('Content-Type', 'text/plain');
    }

    public function feed()
    {
        $tenant = app(TenantContext::class);
        $siteSettings = View::shared('site_settings', []);
        $kelurahanName = trim((string) ($siteSettings['village_name'] ?? ''));
        $channelTitle = $kelurahanName !== '' ? "Berita Kelurahan {$kelurahanName}" : 'Berita Portal Resmi Kelurahan';
        $channelDescription = $kelurahanName !== ''
            ? "Feed berita terbaru dari Pemerintah Kelurahan {$kelurahanName}."
            : 'Feed berita terbaru dari Pemerintah Kelurahan.';

        $content = Cache::remember($tenant->cacheKey('rss_feed_xml'), 1800, function () use ($channelTitle, $channelDescription) {
            $posts = Post::with('category:id,name')
                ->where('published_at', '<=', now())
                ->latest('published_at')
                ->select(['id', 'category_id', 'title', 'slug', 'content', 'published_at', 'created_at'])
                ->take(20)
                ->get();

            return view('feed', compact('posts', 'channelTitle', 'channelDescription'))->render();
        });

        return response($content, 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
