@extends('layouts.app')

@section('title', (request('search') ? 'Hasil Pencarian: "' . request('search') . '"' : ($selectedCategory ? 'Kategori: ' . $selectedCategory->name : 'Berita Kelurahan')) . ' | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', request('search') ? 'Hasil pencarian berita pada portal resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '. Gunakan kata kunci spesifik untuk menemukan artikel.' : ($selectedCategory ? 'Kumpulan berita resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . ' kategori ' . $selectedCategory->name . '. Simak info terbaru.' : 'Kabar kegiatan pemerintahan, pembangunan, pemberdayaan warga, serta informasi resmi terbaru di Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'))
@section('meta_image', asset('img/meta.webp'))
@if(request()->filled('search'))
    @section('meta_robots', 'noindex, follow')
@endif

@section('content')

{{-- =========================================================
     HERO SECTION
     ========================================================= --}}
<x-page-header
    breadcrumb="Berita"
    title="Berita"
    highlight="Kelurahan"
    :description="'Kabar kegiatan, pembangunan, dan informasi terkini Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- =========================================================
     MAIN CONTENT
     ========================================================= --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">

        {{-- ─── Search Bar (Mobile) ──────────────────────────────── --}}
        <div class="mb-10 lg:hidden">
            <form action="/berita" method="GET">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 text-sm" aria-hidden="true"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cari judul atau isi berita"
                           aria-label="Cari judul atau isi berita"
                           class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-700 dark:text-slate-200 placeholder-slate-500 dark:placeholder-slate-400 shadow-sm text-base sm:text-sm">
                </div>
            </form>
        </div>

        <div class="flex flex-col lg:flex-row gap-8 lg:gap-10 xl:gap-14">

            {{-- =========================================================
                 LEFT: Posts Grid
                 ========================================================= --}}
            <div class="lg:w-2/3">

                @forelse($posts as $index => $post)

                    {{-- ─── Featured Card (first post) ──────────────────── --}}
                    @if($index === 0)
                    <a href="/berita/{{ $post->slug }}" class="group block mb-10 md:mb-14 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 rounded-3xl transition-transform duration-300">
                        <div class="relative rounded-3xl overflow-hidden shadow-2xl shadow-slate-200/60 dark:shadow-slate-950/60 border border-slate-200/80 dark:border-slate-800">
                            {{-- Image --}}
                            <div class="aspect-[4/3] sm:aspect-video min-h-[260px] w-full overflow-hidden bg-slate-200 dark:bg-slate-800">
                                <img src="{{ $post->featured_image ? asset('storage/' . $post->featured_image) : asset('img/meta.webp') }}"
                                     class="w-full h-full object-cover"
                                     alt="{{ $post->title }}"
                                     loading="eager"
                                     fetchpriority="high"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">

                            </div>

                            {{-- Overlay --}}
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-transparent"></div>

                            {{-- Category badge --}}
                            <div class="absolute top-4 left-4 sm:top-5 sm:left-5 flex gap-2">
                                @if($post->category)
                                <span class="bg-primary-500 text-white text-[11px] font-black uppercase tracking-widest px-3.5 py-1.5 rounded-full shadow-md">
                                    {{ $post->category->name }}
                                </span>
                                @endif
                            </div>

                            {{-- Content overlay --}}
                            <div class="absolute bottom-0 left-0 right-0 p-4 sm:p-6 md:p-8">
                                <time class="text-slate-300 text-[11px] font-black uppercase tracking-widest mb-2 sm:mb-3 block">
                                    {{ $post->published_at->locale('id')->translatedFormat('d F Y') }}
                                </time>
                                <h2 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-heading font-extrabold text-white leading-tight group-hover:text-primary-300 transition-colors duration-300 line-clamp-2 mb-2 sm:mb-3">
                                    {{ $post->title }}
                                </h2>
                                <p class="text-slate-300 text-sm leading-relaxed line-clamp-2 hidden md:block">
                                    {{ Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $post->content), ENT_QUOTES, 'UTF-8'))), 160) }}
                                </p>
                                <div class="mt-3 sm:mt-5 inline-flex items-center gap-2 text-primary-400 font-bold text-sm group-hover:gap-3 transition-all">
                                    Baca selengkapnya <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </a>

                    @else

                    {{-- ─── First non-featured: open grid wrapper ─────────── --}}
                    @if($index === 1)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 md:gap-8">
                    @endif

                    {{-- ─── Regular Post Card ────────────────────────────── --}}
                    <a href="/berita/{{ $post->slug }}" class="group bg-white dark:bg-slate-900 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 hover:shadow-2xl hover:shadow-slate-300/60 dark:hover:shadow-slate-950 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 transition-all duration-300 flex flex-col">
                        {{-- Thumbnail --}}
                        <div class="block relative overflow-hidden aspect-video bg-slate-100 dark:bg-slate-800 flex-shrink-0">
                            <img src="{{ $post->featured_image ? asset('storage/' . $post->featured_image) : asset('img/meta.webp') }}"
                                 class="w-full h-full object-cover"
                                 alt="{{ $post->title }}"
                                 loading="lazy"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">

                            @if($post->category)
                            <span class="absolute top-4 left-4 bg-primary-500 text-white text-[11px] font-black uppercase tracking-widest px-3 py-1.5 rounded-full shadow-md">
                                {{ $post->category->name }}
                            </span>
                            @endif
                        </div>

                        {{-- Body --}}
                        <div class="p-5 flex flex-col flex-grow">
                            <time class="text-primary-600 dark:text-primary-400 font-bold text-[11px] uppercase tracking-widest mb-2.5 block">
                                {{ $post->published_at->locale('id')->translatedFormat('d M Y') }}
                            </time>
                            <h2 class="text-base font-heading font-bold text-slate-900 dark:text-slate-100 leading-snug mb-3 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors line-clamp-2 flex-grow">
                                {{ $post->title }}
                            </h2>
                            <p class="text-slate-500 dark:text-slate-400 text-xs leading-relaxed line-clamp-2 mb-4">
                                {{ Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $post->content), ENT_QUOTES, 'UTF-8'))), 100) }}
                            </p>
                            <div class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors group/link mt-auto">
                                Baca berita <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                            </div>
                        </div>
                    </a>

                    {{-- ─── Close grid wrapper after last post ──────────── --}}
                    @if($loop->last)
                    </div>
                    @endif

                    @endif

                @empty
                {{-- Empty state --}}
                <x-empty-state
                    icon="fa-solid fa-newspaper"
                    :title="request()->filled('search') || request()->filled('category') ? 'Berita Tidak Ditemukan' : 'Belum Ada Berita'"
                    :description="request()->filled('search') || request()->filled('category') ? 'Coba kata kunci atau kategori lain.' : 'Berita resmi kelurahan akan tampil di sini setelah diterbitkan.'"
                    :actionLabel="request()->filled('search') || request()->filled('category') ? 'Lihat Semua Berita' : null"
                    :actionHref="request()->filled('search') || request()->filled('category') ? url('/berita') : null"
                />
                @endforelse

                {{-- ─── Pagination ──────────────────────────────────────── --}}
                @if($posts->hasPages())
                <div class="mt-12 md:mt-16">
                    {{ $posts->links() }}
                </div>
                @endif
            </div>

            {{-- =========================================================
                 RIGHT: Sidebar
                 ========================================================= --}}
            <aside class="lg:w-1/3 space-y-8">

                {{-- Search (desktop) --}}
                <div class="hidden lg:block bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 transition-all duration-300">
                    <h3 class="text-base font-heading font-bold text-slate-900 dark:text-slate-100 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-magnifying-glass text-primary-500 text-sm" aria-hidden="true"></i> Cari Berita
                    </h3>
                    <form action="/berita" method="GET">
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}"
                                   placeholder="Cari judul atau isi berita"
                                   aria-label="Cari judul atau isi berita"
                                   class="w-full pl-10 pr-4 py-3 min-h-11 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-700 dark:text-slate-300 placeholder-slate-500 dark:placeholder-slate-400 text-base sm:text-sm">
                            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 text-xs" aria-hidden="true"></i>
                        </div>
                    </form>
                </div>

                {{-- Categories --}}
                <div class="bg-slate-900 rounded-3xl p-6 shadow-xl shadow-slate-900/15">
                    <h3 class="text-base font-heading font-bold text-primary-400 mb-5 flex items-center gap-2 pb-4 border-b border-white/10">
                        <i class="fa-solid fa-tags text-sm" aria-hidden="true"></i> Kategori
                    </h3>
                    <ul class="space-y-2">
                        <li>
                            <a href="/berita"
                               @if(!request('category')) aria-current="page" @endif
                               class="flex justify-between items-center py-2.5 min-h-11 px-3 rounded-xl {{ !request('category') ? 'bg-primary-500/20 text-primary-400' : 'text-slate-400 hover:text-white hover:bg-white/5' }} transition-all duration-200 group active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900">
                                <span class="font-medium text-sm flex items-center gap-2">
                                    <i class="fa-solid fa-layer-group text-xs" aria-hidden="true"></i> Semua Berita
                                </span>
                                <span class="bg-white/10 text-[11px] font-black tabular-nums px-2 py-0.5 rounded-md group-hover:bg-primary-500 transition-colors">
                                    {{ $categories->sum('posts_count') }}
                                </span>
                            </a>
                        </li>
                        @foreach($categories as $category)
                        <li>
                            <a href="/berita?category={{ $category->slug }}"
                               @if(request('category') === $category->slug) aria-current="page" @endif
                               class="flex justify-between items-center py-2.5 min-h-11 px-3 rounded-xl {{ request('category') === $category->slug ? 'bg-primary-500/20 text-primary-400' : 'text-slate-400 hover:text-white hover:bg-white/5' }} transition-all duration-200 group active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900">
                                <span class="font-medium text-sm flex items-center gap-2">
                                    <i class="fa-solid fa-circle text-[6px]" aria-hidden="true"></i>
                                    {{ $category->name }}
                                </span>
                                <span class="bg-white/10 text-[11px] font-black tabular-nums px-2 py-0.5 rounded-md group-hover:bg-primary-500 transition-colors">
                                    {{ $category->posts_count ?? '0' }}
                                </span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Info Box --}}
                <div class="bg-gradient-to-br from-primary-500 to-primary-600 dark:from-slate-900 dark:to-slate-800 dark:border dark:border-slate-800 rounded-3xl p-6 text-white shadow-xl shadow-primary-500/20 dark:shadow-slate-950/50 transition-colors duration-300">
                    <div class="w-12 h-12 rounded-xl bg-white/20 dark:bg-primary-500/20 flex items-center justify-center mb-4 text-white dark:text-primary-400">
                        <i class="fa-solid fa-bullhorn text-xl" aria-hidden="true"></i>
                    </div>
                    <h3 class="font-heading font-extrabold text-lg mb-2 text-white dark:text-slate-100">Pengumuman Resmi</h3>
                    <p class="text-white dark:text-slate-400 text-sm leading-relaxed mb-4">
                        Lihat edaran dan informasi penting dari pemerintah kelurahan.
                    </p>
                    <a href="/pengumuman"
                       class="inline-flex items-center gap-2 min-h-11 bg-white dark:bg-primary-600 text-primary-700 dark:text-white font-bold text-sm px-4 py-2.5 rounded-xl hover:bg-primary-50 dark:hover:bg-primary-500 transition-all duration-200 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white dark:focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-primary-500 dark:focus-visible:ring-offset-slate-900">
                        Lihat Pengumuman <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

            </aside>
        </div>
    </div>
</div>

@endsection
