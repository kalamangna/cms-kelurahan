@extends('layouts.app')

@section('title', ($query !== '' ? 'Pencarian: ' . $query : 'Pencarian') . ' | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Pencarian berita, pengumuman, layanan surat, dokumen PPID, agenda, dan potensi unggulan pada portal resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_robots', 'noindex, follow')

@section('content')
    <x-page-header
        breadcrumb="Pencarian"
        title="Cari"
        highlight="Informasi"
        :description="'Cari berita, layanan, dan dokumen Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
    />

    <div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <form action="{{ route('search.index') }}" method="GET" class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 shadow-sm mb-8">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <label for="global-search-input" class="sr-only">Kata kunci pencarian</label>
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm" aria-hidden="true"></i>
                        <input
                            id="global-search-input"
                            type="search"
                            name="q"
                            value="{{ $query }}"
                            placeholder="Cari berita, dokumen, atau layanan"
                            class="w-full h-11 pl-11 pr-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 dark:placeholder-slate-400 text-base sm:text-sm font-medium focus:outline-none focus:ring-2 focus:ring-primary-500"
                        >
                    </div>
                    <button
                        type="submit"
                        class="h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition cursor-pointer shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                    >
                        Cari Informasi
                    </button>
                </div>
            </form>

            @if($query === '')
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-8 text-center">
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-300">
                        Ketik kata kunci di kolom pencarian untuk menemukan berita, layanan, dokumen, pengumuman, atau potensi kelurahan.
                    </p>
                </div>
            @elseif($totalResults === 0)
                <x-empty-state
                    icon="fa-solid fa-magnifying-glass"
                    title="Informasi tidak ditemukan"
                    :description="'Tidak ada hasil yang cocok dengan kata kunci ' . $query . '.'"
                />
            @else
                <p class="text-sm font-semibold text-slate-600 dark:text-slate-300 mb-6">
                    Ditemukan {{ $totalResults }} hasil untuk <span class="font-bold text-slate-900 dark:text-white">{{ $query }}</span>.
                </p>

                <div class="space-y-8">
                    @if($results['services']->isNotEmpty())
                        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6">
                            <h2 class="text-lg font-heading font-black text-slate-900 dark:text-white mb-4">Layanan Kelurahan</h2>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($results['services'] as $service)
                                    <a href="{{ route('layanan') }}" class="block py-3 hover:text-primary-700 dark:hover:text-primary-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg">
                                        <p class="font-bold text-slate-900 dark:text-slate-100">{{ $service->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">{{ Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $service->description), ENT_QUOTES, 'UTF-8'))), 140) }}</p>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($results['posts']->isNotEmpty())
                        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6">
                            <h2 class="text-lg font-heading font-black text-slate-900 dark:text-white mb-4">Berita Kelurahan</h2>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($results['posts'] as $post)
                                    <a href="{{ route('posts.show', $post->slug) }}" class="block py-3 hover:text-primary-700 dark:hover:text-primary-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg">
                                        <p class="font-bold text-slate-900 dark:text-slate-100">{{ $post->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                            {{ $post->published_at?->locale('id')->translatedFormat('d M Y') }}
                                            @if($post->category)
                                                • {{ $post->category->name }}
                                            @endif
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($results['documents']->isNotEmpty())
                        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6">
                            <h2 class="text-lg font-heading font-black text-slate-900 dark:text-white mb-4">Dokumen Publik dan PPID</h2>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($results['documents'] as $doc)
                                    <a href="{{ route('documents.index', ['search' => $doc->title]) }}" class="block py-3 hover:text-primary-700 dark:hover:text-primary-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg">
                                        <p class="font-bold text-slate-900 dark:text-slate-100">{{ $doc->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                            {{ $doc->category ?? 'Dokumen' }}
                                            @if($doc->year)
                                                • Tahun {{ $doc->year }}
                                            @endif
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($results['announcements']->isNotEmpty())
                        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6">
                            <h2 class="text-lg font-heading font-black text-slate-900 dark:text-white mb-4">Pengumuman</h2>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($results['announcements'] as $announcement)
                                    <a href="{{ route('announcements.index') }}" class="block py-3 hover:text-primary-700 dark:hover:text-primary-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg">
                                        <p class="font-bold text-slate-900 dark:text-slate-100">{{ $announcement->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                            {{ $announcement->published_at?->locale('id')->translatedFormat('d M Y') }}
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($results['potentials']->isNotEmpty())
                        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6">
                            <h2 class="text-lg font-heading font-black text-slate-900 dark:text-white mb-4">Potensi Kelurahan</h2>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($results['potentials'] as $potential)
                                    <a href="{{ route('potensi') }}" class="block py-3 hover:text-primary-700 dark:hover:text-primary-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg">
                                        <p class="font-bold text-slate-900 dark:text-slate-100">{{ $potential->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $potential->category ?? 'Potensi Kelurahan' }}</p>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($results['faqs']->isNotEmpty())
                        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6">
                            <h2 class="text-lg font-heading font-black text-slate-900 dark:text-white mb-4">Tanya Jawab</h2>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($results['faqs'] as $faq)
                                    <a href="{{ route('faq.index') }}" class="block py-3 hover:text-primary-700 dark:hover:text-primary-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg">
                                        <p class="font-bold text-slate-900 dark:text-slate-100">{{ $faq['question'] }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $faq['category'] }}</p>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection
