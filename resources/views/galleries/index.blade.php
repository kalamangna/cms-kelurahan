@extends('layouts.app')

@section('title', 'Galeri Kegiatan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Dokumentasi foto dan video kegiatan pemerintahan, pembangunan fisik, serta acara kemasyarakatan di wilayah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- HERO SECTION --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<x-page-header
    breadcrumb="Galeri"
    title="Galeri"
    highlight="Kegiatan"
    :description="'Dokumentasi kegiatan, pembangunan, dan agenda Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
@php
    $galleryItems = $galleries->map(function ($g) {
        return [
            'id' => $g->id,
            'type' => $g->type === 'video' ? 'video' : 'photo',
            'image_url' => $g->image_url ?: asset('img/meta.webp'),
            'title' => $g->title,
            'description' => $g->description ?? '',
            'youtube_url' => $g->type === 'video' ? $g->youtube_url : '',
            'youtube_embed' => $g->video_embed_url ?? '',
            'created_at' => $g->created_at->locale('id')->translatedFormat('d M Y'),
        ];
    })->values()->toArray();
@endphp

<div
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20"
    x-data="{
        galleryItems: @js($galleryItems),
        currentIndex: 0,
        lightboxOpen: false,
        touchStartX: 0,
        touchEndX: 0,
        get filteredItems() {
            return this.galleryItems;
        },
        get currentItem() {
            return this.filteredItems[this.currentIndex] || {};
        },
        previouslyFocused: null,
        openLightboxByIndex(index, trigger = null) {
            this.previouslyFocused = trigger || document.activeElement;
            this.currentIndex = index;
            this.lightboxOpen = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.$refs.lightboxCloseBtn?.focus());
        },
        closeLightbox() {
            if (!this.lightboxOpen) return;
            this.lightboxOpen = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => this.previouslyFocused?.focus?.());
        },
        nextSlide() {
            if (this.filteredItems.length === 0) return;
            this.currentIndex = (this.currentIndex + 1) % this.filteredItems.length;
        },
        prevSlide() {
            if (this.filteredItems.length === 0) return;
            this.currentIndex = (this.currentIndex - 1 + this.filteredItems.length) % this.filteredItems.length;
        },
        handleTouchStart(e) {
            this.touchStartX = e.changedTouches[0].screenX;
        },
        handleTouchEnd(e) {
            this.touchEndX = e.changedTouches[0].screenX;
            const diff = this.touchStartX - this.touchEndX;
            if (Math.abs(diff) > 40) {
                if (diff > 0) {
                    this.nextSlide();
                } else {
                    this.prevSlide();
                }
            }
        }
    }"
>
    {{-- ─── Filter Bar ─── --}}
    <div class="flex items-center justify-center gap-3 mb-12 flex-wrap">
        <a
            href="{{ route('galleries.index') }}"
            class="inline-flex items-center justify-center gap-2 px-6 min-h-11 rounded-xl text-sm font-bold border transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 {{ $activeType === '' ? 'bg-primary-600 text-white shadow-md shadow-primary-600/20 border-transparent' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border-slate-200 dark:border-slate-700 shadow-xs' }}"
        >
            <i class="fa-solid fa-border-all text-xs" aria-hidden="true"></i>
            <span>Semua</span>
        </a>
        <a
            href="{{ route('galleries.index', ['type' => 'foto']) }}"
            class="inline-flex items-center justify-center gap-2 px-6 min-h-11 rounded-xl text-sm font-bold border transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 {{ $activeType === 'foto' ? 'bg-primary-600 text-white shadow-md shadow-primary-600/20 border-transparent' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border-slate-200 dark:border-slate-700 shadow-xs' }}"
        >
            <i class="fa-solid fa-camera text-xs" aria-hidden="true"></i>
            <span>Foto</span>
        </a>
        <a
            href="{{ route('galleries.index', ['type' => 'video']) }}"
            class="inline-flex items-center justify-center gap-2 px-6 min-h-11 rounded-xl text-sm font-bold border transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 {{ $activeType === 'video' ? 'bg-primary-600 text-white shadow-md shadow-primary-600/20 border-transparent' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border-slate-200 dark:border-slate-700 shadow-xs' }}"
        >
            <i class="fa-solid fa-circle-play text-xs" aria-hidden="true"></i>
            <span>Video</span>
        </a>
    </div>

    {{-- ─── Grid Galeri Rapi (Aspect Ratio 16:10) ─── --}}
    @if($galleries->isEmpty())
        <x-empty-state
            icon="fa-solid fa-images"
            :title="$activeType !== '' ? 'Belum ada galeri pada kategori ini' : 'Galeri foto dan video belum tersedia'"
            :actionLabel="$activeType !== '' ? 'Tampilkan Semua' : null"
            :actionHref="$activeType !== '' ? route('galleries.index') : null"
        />
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            @foreach($galleries as $index => $item)
            <div class="group relative bg-slate-900 rounded-2xl md:rounded-3xl overflow-hidden shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 aspect-video cursor-pointer transition-all duration-300 hover:shadow-2xl hover:shadow-slate-300/60 dark:hover:shadow-slate-950/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                role="button"
                tabindex="0"
                aria-label="Buka {{ $item->title }}"
                @click="openLightboxByIndex({{ $index }})"
                @keydown.enter="openLightboxByIndex({{ $index }})"
                @keydown.space.prevent="openLightboxByIndex({{ $index }})"
            >
                {{-- Foto Full Background --}}
                <img
                    src="{{ $item->image_url ? $item->image_url : asset('img/meta.webp') }}"
                    class="w-full h-full object-cover object-center"
                    alt="{{ $item->title }}"
                    loading="lazy"
                    decoding="async"
                    onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'"
                >

                {{-- Tombol Play Video --}}
                @if($item->type === 'video')
                    <div class="absolute inset-0 bg-slate-950/30 flex items-center justify-center group-hover:opacity-0 transition-opacity duration-300 pointer-events-none">
                        <div class="w-14 h-14 rounded-full {{ $item->video_platform === 'facebook' ? 'bg-blue-600 shadow-blue-950/40' : 'bg-red-600 shadow-red-950/40' }} flex items-center justify-center shadow-xl text-white text-lg">
                            <i class="fa-solid fa-play ml-1" aria-hidden="true"></i>
                        </div>
                    </div>
                @endif

                {{-- Hover Overlay Gradient & Info --}}
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 md:via-slate-950/60 to-transparent opacity-100 md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100 transition-all duration-300 flex flex-col justify-end p-4 sm:p-6 md:p-7 text-white">
                    <span class="text-xs font-bold uppercase tracking-wider text-primary-400 mb-1">
                        {{ $item->created_at->locale('id')->translatedFormat('d M Y') }}
                    </span>
                    <h3 class="text-base md:text-lg font-heading font-extrabold text-white leading-snug line-clamp-2">
                        {{ $item->title }}
                    </h3>
                </div>
            </div>
            @endforeach
        </div>
    @endif

    {{-- ─── Paginasi ─── --}}
    @if($galleries->hasPages())
        <div class="mt-14 md:mt-16 flex justify-center">
            {{ $galleries->links() }}
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════ --}}
    {{-- LIGHTBOX MODAL WITH SLIDER --}}
    {{-- ═══════════════════════════════════════════════════════════════════ --}}
    <div
        x-show="lightboxOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @keydown.escape.window="closeLightbox()"
        @keydown.arrow-left.window="if(lightboxOpen) prevSlide()"
        @keydown.arrow-right.window="if(lightboxOpen) nextSlide()"
        @touchstart.passive="handleTouchStart($event)"
        @touchend.passive="handleTouchEnd($event)"
        @click.self="closeLightbox()"
        x-effect="document.body.classList.toggle('overflow-hidden', lightboxOpen)"
        class="fixed inset-0 z-60 bg-slate-950/95 backdrop-blur-md flex flex-col justify-between pt-16 pb-4 px-3 sm:px-6 md:px-8 cursor-pointer select-none"
        role="dialog" aria-modal="true" aria-labelledby="gallery-lightbox-title"
    >
        {{-- Counter Slide (Di Luar Modal, Kiri Atas Layar) --}}
        <template x-if="filteredItems.length > 1">
            <div class="fixed top-4 left-4 sm:top-6 sm:left-6 md:top-8 md:left-8 z-60 bg-slate-900/80 backdrop-blur-md border border-white/20 text-white text-[11px] sm:text-xs font-black uppercase tracking-wider px-3 py-1.5 sm:px-4 sm:py-2 rounded-full shadow-2xl pointer-events-none">
                <span x-text="(currentIndex + 1) + ' / ' + filteredItems.length"></span>
            </div>
        </template>

        {{-- Tombol Tutup (Di Luar Modal, Kanan Atas Layar) --}}
        <button
            type="button"
            x-ref="lightboxCloseBtn"
            @click.stop="closeLightbox()"
            aria-label="Tutup galeri"
            class="fixed top-4 right-4 sm:top-6 sm:right-6 md:top-8 md:right-8 text-white/80 hover:text-white bg-slate-900/80 hover:bg-slate-900 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            title="Tutup"
        >
            <i class="fa-solid fa-xmark text-base sm:text-lg md:text-xl" aria-hidden="true"></i>
        </button>

        {{-- Tombol Navigasi Panah Kiri (Di Luar Modal, Kiri Layar) --}}
        <template x-if="filteredItems.length > 1">
            <button type="button" @click.stop="prevSlide()" 
                    aria-label="Foto sebelumnya"
                    class="fixed left-2 sm:left-4 md:left-6 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    title="Sebelumnya">
                <i class="fa-solid fa-chevron-left text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
            </button>
        </template>

        {{-- Tombol Navigasi Panah Kanan (Di Luar Modal, Kanan Layar) --}}
        <template x-if="filteredItems.length > 1">
            <button type="button" @click.stop="nextSlide()" 
                    aria-label="Foto berikutnya"
                    class="fixed right-2 sm:right-4 md:right-6 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    title="Selanjutnya">
                <i class="fa-solid fa-chevron-right text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
            </button>
        </template>

        {{-- Container Modal Konten --}}
        <div class="relative w-full flex-1 min-h-0 overflow-hidden flex items-center justify-center cursor-default" @click.stop>
            <div class="relative flex transition-transform duration-500 ease-out h-full w-full"
                 :style="'transform: translateX(-' + (currentIndex * 100) + '%)'">
                <template x-for="(item, index) in filteredItems" :key="item.id">
                    <div class="w-full h-full flex-shrink-0 min-w-full flex items-center justify-center px-10 sm:px-16 md:px-20 py-2 relative">
                        <template x-if="item.type === 'video'">
                            <div class="w-full max-w-5xl aspect-video max-h-full bg-black relative overflow-hidden rounded-2xl shadow-2xl flex items-center justify-center"
                                 style="width: min(100%, calc((100dvh - 11rem) * 16 / 9));">
                                <template x-if="lightboxOpen && currentIndex === index">
                                    <iframe
                                        class="w-full h-full"
                                        :src="item.youtube_embed"
                                        :title="item.title || 'Video galeri'"
                                        frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        allowfullscreen
                                    ></iframe>
                                </template>
                            </div>
                        </template>
                        <template x-if="item.type !== 'video'">
                            <img :src="item.image_url" 
                                 class="max-w-full max-h-full w-auto h-auto object-contain rounded-2xl shadow-2xl-all duration-300 select-none"
                                 :alt="item.title || 'Galeri Kelurahan'"
                                 loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- Footer Info (Terletak di bawah konten media tanpa tumpang tindih) --}}
        <div class="w-full shrink-0 pt-3 pb-1 px-4 flex flex-col items-center text-center z-20 pointer-events-auto max-w-4xl mx-auto" @click.stop>
            <span class="text-xs font-bold uppercase tracking-wider text-primary-400 drop-shadow-md" x-text="currentItem.created_at || ''"></span>
            <h3 id="gallery-lightbox-title" class="text-sm md:text-xl font-heading font-black tracking-tight text-white leading-snug line-clamp-2 mt-1 drop-shadow-xl" x-text="currentItem.title || ''"></h3>
            <p x-show="currentItem.description" class="text-xs md:text-sm text-slate-300 leading-relaxed max-w-2xl mt-1.5 line-clamp-2 md:line-clamp-3 drop-shadow-md" x-text="currentItem.description || ''"></p>
        </div>
    </div>
</div>
@endsection
