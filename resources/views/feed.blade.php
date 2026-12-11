<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $channelTitle }}</title>
        <link>{{ url('/') }}</link>
        <description>{{ $channelDescription }}</description>
        <language>id</language>
        <lastBuildDate>{{ now()->toRssString() }}</lastBuildDate>
        <atom:link href="{{ url('/feed') }}" rel="self" type="application/rss+xml" />
        @foreach($posts as $post)
            <item>
                <title>{{ $post->title }}</title>
                <link>{{ route('posts.show', $post->slug) }}</link>
                <guid isPermaLink="true">{{ route('posts.show', $post->slug) }}</guid>
                <pubDate>{{ ($post->published_at ?? $post->created_at)?->toRssString() }}</pubDate>
                @if($post->category)
                    <category>{{ $post->category->name }}</category>
                @endif
                <description>{{ \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->content))), 240) }}</description>
            </item>
        @endforeach
    </channel>
</rss>
