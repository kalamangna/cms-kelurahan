@extends('layouts.app')

@php
    $homeVillage = trim((string) preg_replace('/^(?:Desa|Kelurahan)\s+/iu', '', trim((string) ($site_settings['village_name'] ?? ''))));
    $homeDistrict = \Illuminate\Support\Str::title(trim((string) preg_replace('/^(?:Kecamatan|Kec\.)\s+/iu', '', trim((string) ($site_settings['district_name'] ?? '')))));
    $homeRegency = \Illuminate\Support\Str::title(trim((string) preg_replace('/^(?:Kabupaten|Kab\.|Kota)\s+/iu', '', trim((string) ($site_settings['regency_name'] ?? '')))));

    $homeTitle = match (true) {
        $homeVillage !== '' && $homeRegency !== '' => "Kelurahan {$homeVillage} | Kabupaten {$homeRegency}",
        $homeVillage !== '' => "Kelurahan {$homeVillage}",
        default => 'Pemerintah Kelurahan',
    };

    $locationParts = array_values(array_filter([
        $homeVillage !== '' ? "Kelurahan {$homeVillage}" : null,
        $homeDistrict !== '' ? "Kecamatan {$homeDistrict}" : null,
        $homeRegency !== '' ? "Kabupaten {$homeRegency}" : null,
    ]));
    $homeLocation = $locationParts !== [] ? implode(', ', $locationParts) : 'Pemerintah Kelurahan';
    $homeDescription = "Portal resmi {$homeLocation}. Akses layanan surat, statistik warga, berita, dan dokumen publik.";
@endphp

@section('title', $homeTitle)
@section('meta_description', $homeDescription)
@section('meta_image', asset('img/meta.webp'))

@push('head')
    <link rel="preload" as="image" href="{{ ($villageHead && $villageHead->photo) ? asset('storage/' . $villageHead->photo) : asset('img/meta.webp') }}" fetchpriority="high">
@endpush

@section('content')

@php
    $popups = $popups ?? [];
@endphp

@if(!empty($popups))
<div x-data="{ 
        isOpen: false,
        activeSlide: 0,
        direction: 1,
        popups: @js($popups),
        get activeSlideTitle() {
            return this.popups[this.activeSlide]?.title || '';
        },
        totalSlides: {{ count($popups) }},
        touchStartX: 0,
        touchEndX: 0,
        previouslyFocused: null,
        init() {
            const hasShown = sessionStorage.getItem('home_popup_shown_session');
            if (!hasShown) {
                this.previouslyFocused = document.activeElement;
                this.isOpen = true;
                document.body.classList.add('overflow-hidden');
                this.$nextTick(() => this.$refs.popupCloseBtn?.focus());
            }
        },
        closePopup() {
            if (!this.isOpen) return;
            this.isOpen = false;
            document.body.classList.remove('overflow-hidden');
            sessionStorage.setItem('home_popup_shown_session', 'true');
            this.$nextTick(() => this.previouslyFocused?.focus?.());
        },
        nextSlide() {
            this.direction = 1;
            this.activeSlide = (this.activeSlide + 1) % this.totalSlides;
        },
        prevSlide() {
            this.direction = -1;
            this.activeSlide = (this.activeSlide - 1 + this.totalSlides) % this.totalSlides;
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
     x-show="isOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @keydown.escape.window="closePopup()"
     @keydown.arrow-left.window="if(isOpen) prevSlide()"
     @keydown.arrow-right.window="if(isOpen) nextSlide()"
     @touchstart.passive="handleTouchStart($event)"
     @touchend.passive="handleTouchEnd($event)"
     @click.self="closePopup()"
     x-effect="document.body.classList.toggle('overflow-hidden', isOpen)"
     class="fixed inset-0 z-60 bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4 cursor-pointer select-none"
     role="dialog" aria-modal="true" aria-labelledby="popup-infographic-title">
    
    {{-- Counter Slide (Di Luar Modal, Kiri Atas Layar) --}}
    @if(count($popups) > 1)
        <div class="fixed top-4 left-4 sm:top-6 sm:left-6 md:top-8 md:left-8 z-60 bg-slate-900/80 backdrop-blur-md border border-white/20 text-white text-[11px] sm:text-xs font-black uppercase tracking-wider px-3 py-1.5 sm:px-4 sm:py-2 rounded-full shadow-2xl pointer-events-none">
            <span x-text="(activeSlide + 1) + ' / {{ count($popups) }}'"></span>
        </div>
    @endif

    {{-- Tombol Tutup (Di Luar Modal, Kanan Atas Layar) --}}
    <button
        type="button"
        x-ref="popupCloseBtn"
        @click.stop="closePopup()"
        aria-label="Tutup infografis"
        class="fixed top-4 right-4 sm:top-6 sm:right-6 md:top-8 md:right-8 text-white/80 hover:text-white bg-slate-900/80 hover:bg-slate-900 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
        title="Tutup"
    >
        <i class="fa-solid fa-xmark text-base sm:text-lg md:text-xl" aria-hidden="true"></i>
    </button>

    {{-- Tombol Navigasi Panah Kiri (Di Luar Modal, Kiri Layar) --}}
    @if(count($popups) > 1)
        <button type="button" @click.stop="prevSlide()" 
                aria-label="Slide sebelumnya"
                class="fixed left-3 sm:left-6 md:left-8 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                title="Sebelumnya">
            <i class="fa-solid fa-chevron-left text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
        </button>

        {{-- Tombol Navigasi Panah Kanan (Di Luar Modal, Kanan Layar) --}}
        <button type="button" @click.stop="nextSlide()" 
                aria-label="Slide berikutnya"
                class="fixed right-3 sm:right-6 md:right-8 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                title="Selanjutnya">
            <i class="fa-solid fa-chevron-right text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
        </button>
    @endif

    {{-- Container Modal Konten --}}
    <div class="relative w-full h-full overflow-hidden flex items-center justify-center cursor-default" @click.stop>
        <div class="relative flex transition-transform duration-500 ease-out h-full w-full"
             :style="'transform: translateX(-' + (activeSlide * 100) + '%)'">
            @foreach($popups as $index => $popup)
            <div class="w-full h-full flex-shrink-0 flex items-center justify-center px-12 pt-16 pb-20 sm:px-20 sm:pt-20 sm:pb-28 md:px-24 md:pt-20 md:pb-32 relative">
                <img src="{{ asset('storage/' . $popup['image']) }}" 
                     class="max-w-full max-h-full w-auto h-auto object-contain rounded-2xl shadow-2xl-all duration-300 select-none"
                     alt="{{ $popup['title'] ?? 'Infografis Beranda' }}"
                     onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'"
                     @if($loop->first) fetchpriority="high" decoding="async" @else loading="lazy" @endif>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Footer Info (Floating at viewport bottom) --}}
    <div class="fixed bottom-0 inset-x-0 p-6 sm:p-8 md:p-12 bg-gradient-to-t from-slate-950 via-slate-950/60 to-transparent flex flex-col items-center text-center pointer-events-none z-10">
        <span class="text-[11px] md:text-xs font-black uppercase tracking-widest text-primary-400 drop-shadow-md">Infografis Kelurahan {{ $site_settings['village_name'] ?? '' }}</span>
        <h2 id="popup-infographic-title" class="text-base md:text-2xl font-heading font-black tracking-tight text-white leading-snug line-clamp-2 mt-2 drop-shadow-xl max-w-3xl" x-show="activeSlideTitle" x-text="activeSlideTitle"></h2>
    </div>
</div>
@endif

{{-- 1. HERO --}}
<div class="relative bg-slate-900 dark:bg-slate-950 lg:min-h-[min(85vh,720px)] flex items-center overflow-hidden transition-colors duration-500">
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-primary-600/20 via-slate-900 to-slate-900 dark:via-slate-950 dark:to-slate-950 transition-colors duration-500"></div>
        <div class="absolute top-0 left-0 w-full h-full opacity-5 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:20px_20px]"></div>
    </div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 pb-24 md:pt-24 md:pb-28 lg:pt-24 lg:pb-28 w-full">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center justify-between">

            {{-- Kolom Kiri: Teks --}}
            <div>
                <div class="flex items-center gap-3 mb-6">
                    <div class="h-px w-12 bg-primary-500"></div>
                    <span class="text-primary-400 text-xs font-black uppercase tracking-widest">Portal Informasi & Layanan Digital</span>
                </div>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-heading font-black text-white leading-[1.1] tracking-tight mb-6 drop-shadow-2xl">
                    <span class="block">Kelurahan</span><span class="block text-transparent bg-clip-text bg-gradient-to-r from-primary-400 to-primary-600">{{ $site_settings['village_name'] ?? '' }}</span>
                </h1>
                <div class="flex flex-wrap items-center gap-2 text-slate-400 text-sm md:text-base font-medium tracking-wide mb-10">
                    Kec. {{ \Illuminate\Support\Str::title(preg_replace('/^Kecamatan\s+/i', '', $site_settings['district_name'] ?? '...')) }} 
                    <span class="text-slate-600 px-1.5">•</span> 
                    Kab. {{ \Illuminate\Support\Str::title(preg_replace('/^(Kabupaten|Kota)\s+/i', '', $site_settings['regency_name'] ?? '...')) }}
                    <span class="text-slate-600 px-1.5">•</span> 
                    Prov. {{ \Illuminate\Support\Str::title(preg_replace('/^Provinsi\s+/i', '', $site_settings['province_name'] ?? '...')) }}
                </div>
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="/statistik" class="group inline-flex items-center justify-center gap-3 bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-500 hover:to-primary-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 text-white font-bold text-base px-8 py-4 rounded-2xl shadow-xl shadow-primary-600/30 hover:shadow-2xl hover:shadow-primary-600/40 transition-all duration-300" >
                        <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                        Statistik Kelurahan
                    </a>
                    <a href="/layanan" class="group inline-flex items-center justify-center gap-3 bg-white/5 backdrop-blur-xl hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 text-white font-bold text-base px-8 py-4 rounded-2xl border border-white/10 hover:border-white/20 hover:shadow-2xl hover:shadow-white/10 transition-all duration-300">
                        <i class="fa-solid fa-file-signature" aria-hidden="true"></i>
                        Layanan Mandiri
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan: Foto Lurah --}}
            <div class="flex items-center justify-center mt-16 lg:mt-0">
                <div class="relative">
                    {{-- Glow background --}}
                    <div class="absolute inset-0 bg-primary-500/20 rounded-3xl blur-3xl scale-110"></div>

                    {{-- Frame foto --}}
                    <div class="relative w-64 h-72 sm:w-72 sm:h-80 xl:w-80 xl:h-[400px] rounded-3xl overflow-hidden border-2 border-white/10 shadow-2xl">
                        <img src="{{ ($villageHead && $villageHead->photo) ? asset('storage/' . $villageHead->photo) : asset('img/meta.webp') }}"
                             class="w-full h-full object-cover object-top"
                             alt="Foto {{ $villageHead?->name ?? 'Lurah' }}"
                             width="384"
                             height="480"
                             loading="eager"
                             fetchpriority="high"
                             decoding="async"
                             onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                        {{-- Overlay gradient bawah --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-transparent to-transparent"></div>
                    </div>

                    {{-- Badge nama kepala kelurahan --}}
                    @php
                        $headPosition = trim((string) ($villageHead?->position ?: 'Lurah'));
                        $villageName = trim((string) ($site_settings['village_name'] ?? ''));
                        $headTitle = ($villageName !== '' && ! str_contains(mb_strtolower($headPosition), mb_strtolower($villageName)))
                            ? "{$headPosition} {$villageName}"
                            : $headPosition;
                    @endphp
                    <div class="absolute -bottom-5 left-1/2 -translate-x-1/2 w-[calc(100%-2rem)] bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl px-5 py-4 text-center shadow-xl">
                        <p class="text-white font-heading font-bold text-base leading-tight">
                            {{ $villageHead?->name ?? 'Lurah' }}
                        </p>
                        <p class="text-primary-400 text-xs font-bold uppercase tracking-widest mt-1">
                            {{ $headTitle }}
                        </p>
                    </div>

                    {{-- Dekorasi sudut --}}
                    <div class="absolute -top-4 -right-4 w-20 h-20 border-2 border-primary-500/30 rounded-3xl"></div>
                    <div class="absolute -bottom-4 -left-4 w-14 h-14 bg-primary-500/10 rounded-2xl"></div>
                </div>
            </div>

        </div>
    </div>


</div>

{{-- 2. STAT CARDS --}}
<div class="relative z-20 mt-10 lg:-mt-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 xl:gap-6">

        {{-- Penduduk --}}
        <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-5 xl:p-7 rounded-3xl shadow-xl shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center text-center sm:text-left lg:text-center xl:text-left gap-3 xl:gap-4 group cursor-default">
            <div class="w-12 h-12 xl:w-14 xl:h-14 rounded-2xl bg-primary-50 dark:bg-primary-950/40 flex items-center justify-center text-primary-700 dark:text-primary-400 flex-shrink-0 shadow-lg shadow-primary-500/20">
                <i class="fa-solid fa-users text-lg xl:text-xl" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 w-full">
                <p class="text-slate-500 dark:text-slate-400 text-[11px] sm:text-xs font-bold uppercase tracking-wider mb-0.5">Penduduk</p>
                <p class="text-2xl xl:text-3xl font-heading font-black text-slate-900 dark:text-slate-100 leading-none tracking-tight">{{ number_format($totalPenduduk, 0, ',', '.') }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">Jiwa</p>
            </div>
        </div>

        {{-- Keluarga --}}
        <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-5 xl:p-7 rounded-3xl shadow-xl shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center text-center sm:text-left lg:text-center xl:text-left gap-3 xl:gap-4 group cursor-default">
            <div class="w-12 h-12 xl:w-14 xl:h-14 rounded-2xl bg-primary-50 dark:bg-primary-950/40 flex items-center justify-center text-primary-700 dark:text-primary-400 flex-shrink-0 shadow-lg shadow-primary-500/20">
                <i class="fa-solid fa-house-chimney text-lg xl:text-xl" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 w-full">
                <p class="text-slate-500 dark:text-slate-400 text-[11px] sm:text-xs font-bold uppercase tracking-wider mb-0.5">Keluarga</p>
                <p class="text-2xl xl:text-3xl font-heading font-black text-slate-900 dark:text-slate-100 leading-none tracking-tight">{{ number_format($totalKeluarga, 0, ',', '.') }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">Kepala Keluarga</p>
            </div>
        </div>

        {{-- Lingkungan --}}
        <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-5 xl:p-7 rounded-3xl shadow-xl shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center text-center sm:text-left lg:text-center xl:text-left gap-3 xl:gap-4 group cursor-default">
            <div class="w-12 h-12 xl:w-14 xl:h-14 rounded-2xl bg-primary-50 dark:bg-primary-950/40 flex items-center justify-center text-primary-700 dark:text-primary-400 flex-shrink-0 shadow-lg shadow-primary-500/20">
                <i class="fa-solid fa-map-location-dot text-lg xl:text-xl" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 w-full">
                <p class="text-slate-500 dark:text-slate-400 text-[11px] sm:text-xs font-bold uppercase tracking-wider mb-0.5">Lingkungan</p>
                <p class="text-2xl xl:text-3xl font-heading font-black text-slate-900 dark:text-slate-100 leading-none tracking-tight">{{ number_format($totalLingkungan, 0, ',', '.') }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">{{ $totalRT }} RT / {{ $totalRW }} RW</p>
            </div>
        </div>

        {{-- Luas Wilayah --}}
        <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-5 xl:p-7 rounded-3xl shadow-xl shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center text-center sm:text-left lg:text-center xl:text-left gap-3 xl:gap-4 group cursor-default">
            <div class="w-12 h-12 xl:w-14 xl:h-14 rounded-2xl bg-primary-50 dark:bg-primary-950/40 flex items-center justify-center text-primary-700 dark:text-primary-400 flex-shrink-0 shadow-lg shadow-primary-500/20">
                <i class="fa-solid fa-ruler-combined text-lg xl:text-xl" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 w-full">
                <p class="text-slate-500 dark:text-slate-400 text-[11px] sm:text-xs font-bold uppercase tracking-wider mb-0.5">Luas Wilayah</p>
                <p class="text-2xl xl:text-3xl font-heading font-black text-slate-900 dark:text-slate-100 leading-none tracking-tight">{{ $site_settings['village_area'] ?? '—' }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">{{ $site_settings['village_area_unit'] ?? 'km²' }}</p>
            </div>
        </div>

    </div>
</div>

{{-- 2.5 MENU LAYANAN CEPAT --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-12 lg:mb-16 gap-6">
        <div>
            <div class="flex items-center gap-3 mb-4">
                <div class="h-px w-8 bg-primary-600"></div>
                <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Layanan Publik</span>
            </div>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">Akses <span class="text-primary-700 dark:text-primary-400">Layanan Cepat</span></h2>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
        <a href="/layanan" class="group bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-6 md:p-8 rounded-3xl shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 hover:shadow-2xl hover:shadow-primary-500/10 hover:border-primary-300 dark:hover:border-primary-900/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 flex flex-col items-center text-center relative overflow-hidden cursor-pointer">
            <div class="relative z-10 w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-primary-50 dark:bg-primary-950/40 border border-primary-100/80 dark:border-primary-900/50 flex items-center justify-center mb-5 group-hover:bg-primary-600 group-hover:shadow-lg group-hover:shadow-primary-600/30 transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-file-signature text-2xl md:text-3xl text-primary-700 dark:text-primary-400 group-hover:text-white transition-colors" aria-hidden="true"></i>
            </div>
            <h3 class="relative z-10 font-heading font-black text-slate-900 dark:text-slate-100 text-base md:text-lg tracking-tight mb-2 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">Layanan Mandiri</h3>
            <p class="relative z-10 text-xs md:text-sm text-slate-500 dark:text-slate-400 leading-relaxed font-medium">Panduan dan pengajuan administrasi kependudukan</p>
        </a>
        
        <a href="/pengaduan" class="group bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-6 md:p-8 rounded-3xl shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 hover:shadow-2xl hover:shadow-primary-500/10 hover:border-primary-300 dark:hover:border-primary-900/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 flex flex-col items-center text-center relative overflow-hidden cursor-pointer">
            <div class="relative z-10 w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-primary-50 dark:bg-primary-950/40 border border-primary-100/80 dark:border-primary-900/50 flex items-center justify-center mb-5 group-hover:bg-primary-600 group-hover:shadow-lg group-hover:shadow-primary-600/30 transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-bullhorn text-2xl md:text-3xl text-primary-700 dark:text-primary-400 group-hover:text-white transition-colors" aria-hidden="true"></i>
            </div>
            <h3 class="relative z-10 font-heading font-black text-slate-900 dark:text-slate-100 text-base md:text-lg tracking-tight mb-2 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">Lapor & Pengaduan</h3>
            <p class="relative z-10 text-xs md:text-sm text-slate-500 dark:text-slate-400 leading-relaxed font-medium">Laporkan masalah atau sampaikan aspirasi</p>
        </a>
        
        <a href="/buku-tamu" class="group bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-6 md:p-8 rounded-3xl shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 hover:shadow-2xl hover:shadow-primary-500/10 hover:border-primary-300 dark:hover:border-primary-900/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 flex flex-col items-center text-center relative overflow-hidden cursor-pointer">
            <div class="relative z-10 w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-primary-50 dark:bg-primary-950/40 border border-primary-100/80 dark:border-primary-900/50 flex items-center justify-center mb-5 group-hover:bg-primary-600 group-hover:shadow-lg group-hover:shadow-primary-600/30 transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-address-book text-2xl md:text-3xl text-primary-700 dark:text-primary-400 group-hover:text-white transition-colors" aria-hidden="true"></i>
            </div>
            <h3 class="relative z-10 font-heading font-black text-slate-900 dark:text-slate-100 text-base md:text-lg tracking-tight mb-2 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">Buku Tamu</h3>
            <p class="relative z-10 text-xs md:text-sm text-slate-500 dark:text-slate-400 leading-relaxed font-medium">Kirim pesan atau saran untuk kelurahan</p>
        </a>
        
        <a href="/potensi" class="group bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl p-6 md:p-8 rounded-3xl shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 hover:shadow-2xl hover:shadow-primary-500/10 hover:border-primary-300 dark:hover:border-primary-900/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 flex flex-col items-center text-center relative overflow-hidden cursor-pointer">
            <div class="relative z-10 w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-primary-50 dark:bg-primary-950/40 border border-primary-100/80 dark:border-primary-900/50 flex items-center justify-center mb-5 group-hover:bg-primary-600 group-hover:shadow-lg group-hover:shadow-primary-600/30 transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-map-marked-alt text-2xl md:text-3xl text-primary-700 dark:text-primary-400 group-hover:text-white transition-colors" aria-hidden="true"></i>
            </div>
            <h3 class="relative z-10 font-heading font-black text-slate-900 dark:text-slate-100 text-base md:text-lg tracking-tight mb-2 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">Potensi Kelurahan</h3>
            <p class="relative z-10 text-xs md:text-sm text-slate-500 dark:text-slate-400 leading-relaxed font-medium">Jelajahi pariwisata, budaya, dan komoditas lokal</p>
        </a>
    </div>
</div>

{{-- 2.8 PIMPINAN DAERAH KABUPATEN SINJAI --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
    <div class="bg-gradient-to-b from-primary-50/80 via-white to-white dark:from-slate-800/80 dark:via-slate-900 dark:to-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xl shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden">
        <div class="px-4 sm:px-6 pt-8 sm:pt-10 text-center">
            <div class="flex items-center gap-3 justify-center mb-2">
                <div class="h-px w-6 sm:w-8 bg-primary-600 shrink-0"></div>
                <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Pemerintah Kabupaten Sinjai</span>
                <div class="h-px w-6 sm:w-8 bg-primary-600 shrink-0"></div>
            </div>
            <h2 class="text-2xl md:text-3xl font-heading font-extrabold text-slate-900 dark:text-slate-100">
                Bupati & <span class="text-primary-700 dark:text-primary-400">Wakil Bupati</span>
            </h2>
        </div>

        <div class="px-4 sm:px-8 lg:px-12 pt-6 sm:pt-8">
            <div class="max-w-4xl mx-auto grid grid-cols-1 sm:grid-cols-2 gap-8 sm:gap-10">
                <div class="flex flex-col items-center text-center">
                    <div class="w-full max-w-xs mx-auto">
                        <img src="{{ asset('img/bupati_sinjai.webp') }}"
                             alt="Bupati Sinjai Dra. Hj. Ratnawati Arif, M.Si."
                             width="600"
                             height="777"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-auto block mx-auto select-none">
                    </div>
                    <div class="w-full border-t border-slate-200/80 dark:border-slate-800 pt-4 pb-6 sm:pb-8">
                        <p class="font-heading font-extrabold text-sm md:text-base text-slate-900 dark:text-slate-100 leading-snug">
                            Dra. Hj. Ratnawati Arif, M.Si.
                        </p>
                        <p class="text-xs font-bold uppercase tracking-wider sm:tracking-widest text-primary-700 dark:text-primary-400 mt-1">
                            Bupati Sinjai
                        </p>
                    </div>
                </div>

                <div class="flex flex-col items-center text-center">
                    <div class="w-full max-w-xs mx-auto">
                        <img src="{{ asset('img/wakil_bupati_sinjai.webp') }}"
                             alt="Wakil Bupati Sinjai Andi Mahyanto Mazda, S.H., M.H."
                             width="600"
                             height="777"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-auto block mx-auto select-none">
                    </div>
                    <div class="w-full border-t border-slate-200/80 dark:border-slate-800 pt-4 pb-6 sm:pb-8">
                        <p class="font-heading font-extrabold text-sm md:text-base text-slate-900 dark:text-slate-100 leading-snug">
                            Andi Mahyanto Mazda, S.H., M.H.
                        </p>
                        <p class="text-xs font-bold uppercase tracking-wider sm:tracking-widest text-primary-700 dark:text-primary-400 mt-1">
                            Wakil Bupati Sinjai
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 3. SAMBUTAN LURAH --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-20 lg:py-24">
    <div class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl rounded-[2rem] shadow-2xl shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden border border-white/40 dark:border-slate-800 relative">
        {{-- Decorative Quote Mark in Background --}}
        <div class="absolute -top-12 -right-12 text-primary-500/10 pointer-events-none z-0">
            <i class="fa-solid fa-quote-right text-9xl md:text-[12rem]" aria-hidden="true"></i>
        </div>

        <div class="p-6 sm:p-8 md:p-10 lg:p-16 xl:p-20 relative z-10 max-w-4xl mx-auto text-center flex flex-col items-center">
            <div class="flex items-center gap-3 mb-10 justify-center">
                <div class="h-px w-8 bg-primary-600"></div>
                <h2 class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Sambutan {{ $headPosition }}</h2>
                <div class="h-px w-8 bg-primary-600"></div>
            </div>
            <div class="prose prose-slate prose-p:mb-6 prose-p:last:mb-0 text-slate-600 dark:text-slate-300 text-base md:text-lg leading-relaxed italic mb-12 max-w-3xl text-center mx-auto font-medium">
                {!! filled(trim(strip_tags((string) ($site_settings['village_head_greeting'] ?? ''))))
                    ? \App\Support\HtmlSanitizer::sanitize($site_settings['village_head_greeting'])
                    : 'Selamat datang di portal resmi Kelurahan.' !!}
            </div>
            <div class="flex flex-col items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-primary-50 dark:bg-primary-950/40 flex items-center justify-center text-primary-700 dark:text-primary-400 shadow-xs">
                    <i class="fa-solid fa-signature text-lg" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="font-heading font-extrabold text-lg text-slate-900 dark:text-slate-100">{{ $villageHead?->name ?? 'Nama Lurah' }}</p>
                    <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">{{ $headTitle }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 4. DATA DEMOGRAFI --}}
<div class="bg-slate-50 dark:bg-slate-950 py-16 md:py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-12 lg:mb-16 gap-6">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="h-px w-8 bg-primary-600"></div>
                    <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Transparansi Data</span>
                </div>
                <h2 class="text-3xl sm:text-4xl md:text-5xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">Statistik <span class="text-primary-700 dark:text-primary-400">Wilayah</span></h2>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- Grafik Demografi Penduduk --}}
            <div class="lg:col-span-12 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xl shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden">
                <div class="p-5 sm:p-8 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h3 class="font-heading font-black tracking-tight text-xl sm:text-2xl text-slate-900 dark:text-slate-100" id="chartCardTitle">Demografi Penduduk</h3>
                        <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 font-medium" id="chartCardSubtitle">Perbandingan jumlah laki-laki dan perempuan aktif</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <label for="homeChartType" class="sr-only">Tipe Grafik Demografi</label>
                            <select id="homeChartType" aria-label="Tipe Grafik Demografi" class="appearance-none bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 min-h-10 pr-8 text-base sm:text-xs font-bold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-primary-500 transition-all cursor-pointer">
                                <option value="gender">Jenis Kelamin</option>
                                <option value="job">Status Pekerjaan</option>
                                <option value="education">Pendidikan</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-slate-500 dark:text-slate-400">
                                <i class="fa-solid fa-chevron-down text-[8px]" aria-hidden="true"></i>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-primary-700 dark:text-primary-300 bg-primary-50 dark:bg-primary-950/40 px-3 py-1.5 rounded-full border border-primary-100 dark:border-primary-900/50 shadow-xs">{{ date('Y') }}</span>
                    </div>
                </div>
                <div class="p-5 sm:p-8">
                    <div class="h-80 sm:h-72 relative flex items-center justify-center">
                        <div id="populationChart" role="img" aria-label="Grafik demografi penduduk kelurahan" class="w-full h-full {{ ($lakiLakiCount == 0 && $perempuanCount == 0) ? 'hidden' : '' }}"></div>
                        <div id="populationEmptyState" class="{{ ($lakiLakiCount == 0 && $perempuanCount == 0) ? '' : 'hidden' }} w-full">
                            <x-empty-state
                                icon="fa-solid fa-chart-pie"
                                title="Data Demografi Belum Tersedia"
                                :compact="true"
                            />
                        </div>
                    </div>
                    <a href="/statistik" class="mt-8 flex items-center justify-center gap-2 w-full py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-primary-600 hover:text-white hover:border-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 cursor-pointer">
                        <i class="fa-solid fa-chart-line text-xs" aria-hidden="true"></i> Lihat Statistik Lengkap
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 5. BERITA & PENGUMUMAN --}}
<div class="bg-white dark:bg-slate-950 py-16 md:py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-12 lg:mb-16 gap-6">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="h-px w-8 bg-primary-600"></div>
                    <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Informasi Terbaru</span>
                </div>
                <h2 class="text-3xl sm:text-4xl md:text-5xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">Berita & <span class="text-primary-700 dark:text-primary-400">Pengumuman</span></h2>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-8">
                @if($featuredPost)
                <a href="/berita/{{ $featuredPost->slug }}" class="block group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 rounded-3xl cursor-pointer">
                    <div class="relative rounded-3xl overflow-hidden aspect-[4/3] sm:aspect-video mb-6 shadow-xl shadow-slate-200/60 dark:shadow-slate-950/60 border border-slate-200/80 dark:border-slate-800 group-hover:shadow-2xl group-hover:shadow-slate-300/50 dark:group-hover:shadow-slate-950 transition-all duration-300">
                        <img src="{{ $featuredPost->featured_image ? asset('storage/' . $featuredPost->featured_image) : asset('img/meta.webp') }}"
                             class="w-full h-full object-cover"
                             alt="{{ $featuredPost->title }}"
                             width="800"
                             height="450"
                             loading="lazy"
                             decoding="async"
                             onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                        <div class="absolute top-4 left-4 sm:top-6 sm:left-6">
                            <span class="bg-primary-600/90 backdrop-blur-md text-white text-[11px] font-black uppercase tracking-widest px-4 py-1.5 rounded-full shadow-md border border-primary-500">Berita Utama</span>
                        </div>
                        <div class="absolute bottom-4 left-4 right-4 sm:bottom-8 sm:left-8 sm:right-8">
                            <p class="text-slate-300 text-xs font-bold uppercase tracking-widest mb-2 sm:mb-3 drop-shadow-md">{{ $featuredPost->published_at->locale('id')->translatedFormat('d M Y') }}</p>
                            <h3 class="text-white font-heading font-black tracking-tight text-lg sm:text-2xl md:text-4xl leading-tight line-clamp-2 group-hover:text-primary-300 transition-colors mb-2 sm:mb-3 drop-shadow-lg">{{ $featuredPost->title }}</h3>
                            <p class="text-white/80 text-sm md:text-base line-clamp-2 hidden md:block font-medium drop-shadow-md">{{ Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $featuredPost->content), ENT_QUOTES, 'UTF-8'))), 120) }}</p>
                        </div>
                    </div>
                </a>
                @endif

                <div class="space-y-4">
                    @forelse($recentPosts as $post)
                    <a href="/berita/{{ $post->slug }}" class="flex gap-5 group items-center p-4 rounded-2xl hover:bg-white dark:hover:bg-slate-900 hover:shadow-xl hover:shadow-slate-200/40 dark:hover:shadow-slate-950/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 -mx-4 cursor-pointer">
                        <div class="w-20 h-20 md:w-24 md:h-24 flex-shrink-0 rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 shadow-inner">
                            <img src="{{ $post->featured_image ? asset('storage/' . $post->featured_image) : asset('img/meta.webp') }}"
                                 class="w-full h-full object-cover"
                                 alt="{{ $post->title }}"
                                 width="96"
                                 height="96"
                                 loading="lazy"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-primary-700 dark:text-primary-400 text-[11px] font-bold uppercase tracking-widest mb-1.5">{{ $post->published_at->locale('id')->translatedFormat('d M Y') }}</p>
                            <h4 class="font-heading font-black tracking-tight text-slate-900 dark:text-slate-100 text-base md:text-lg leading-snug group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors line-clamp-2 mb-1.5">{{ $post->title }}</h4>
                            <p class="text-slate-500 dark:text-slate-400 text-xs md:text-sm line-clamp-2 font-medium">{{ Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $post->content), ENT_QUOTES, 'UTF-8'))), 100) }}</p>
                        </div>
                        <i class="fa-solid fa-arrow-right text-slate-300 dark:text-slate-600 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-all flex-shrink-0 hidden md:block" aria-hidden="true"></i>
                    </a>
                    @empty
                        @if(!$featuredPost)
                        <x-empty-state
                            icon="fa-solid fa-newspaper"
                            title="Belum Ada Berita"
                            :compact="true"
                        />
                        @endif
                    @endforelse
                </div>

                <a href="/berita" class="mt-8 flex items-center justify-center gap-2 w-full py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-primary-600 hover:text-white hover:border-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 cursor-pointer">
                    Lihat Semua Berita <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>

            <div class="lg:col-span-4">
                <div class="sticky top-24 lg:max-h-[calc(100dvh-7.5rem)] bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800 rounded-[2rem] p-5 xl:p-7 flex flex-col shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40">
                    <div class="flex items-center justify-between mb-6 xl:mb-8 shrink-0">
                        <h3 class="font-heading font-black tracking-tight text-2xl text-slate-900 dark:text-slate-100">Pengumuman</h3>
                    </div>
                    <div class="space-y-4 md:space-y-0 md:grid md:grid-cols-2 md:gap-4 lg:block lg:space-y-4 flex-1 min-h-0 lg:overflow-y-auto lg:pr-1">
                        @forelse($announcements as $ann)
                        <a href="/pengumuman" class="block bg-white dark:bg-slate-800/60 rounded-2xl p-4 xl:p-5 border border-slate-100 dark:border-slate-700 shadow-sm hover:shadow-lg hover:shadow-slate-200/50 dark:hover:shadow-slate-950/50 hover:border-primary-200 dark:hover:border-primary-900/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 cursor-pointer">
                            <div class="flex items-start gap-3 xl:gap-4">
                                <div class="w-9 h-9 rounded-xl bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-400 flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                                    <i class="fa-solid fa-bullhorn text-xs" aria-hidden="true"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">{{ $ann->published_at->locale('id')->translatedFormat('d M Y') }}</p>
                                    <h4 class="font-extrabold text-slate-900 dark:text-slate-100 text-sm leading-snug line-clamp-2">{{ $ann->title }}</h4>
                                </div>
                            </div>
                        </a>
                        @empty
                        <x-empty-state
                            icon="fa-solid fa-bullhorn"
                            title="Belum Ada Pengumuman"
                            :compact="true"
                        />
                        @endforelse
                    </div>

                    <a href="/pengumuman" class="mt-6 xl:mt-8 shrink-0 flex items-center justify-center gap-2 w-full py-3.5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-primary-600 hover:text-white hover:border-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 cursor-pointer">
                        Lihat Semua Pengumuman <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Agenda Terdekat --}}
        <div class="mt-8 sm:mt-10 bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800 rounded-[2rem] p-5 xl:p-7 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                <h3 class="font-heading font-black tracking-tight text-2xl text-slate-900 dark:text-slate-100">Agenda Terdekat</h3>
                <a href="/agenda" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-primary-600 hover:text-white hover:border-primary-600 active:scale-95 transition-all duration-200">
                    Lihat Semua Agenda <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse($upcomingAgendas ?? [] as $agenda)
                <a href="/agenda" class="block min-w-0 bg-white dark:bg-slate-800/60 rounded-2xl p-4 xl:p-5 border border-slate-100 dark:border-slate-700 shadow-sm hover:shadow-lg hover:shadow-slate-200/50 dark:hover:shadow-slate-950/50 hover:border-primary-200 dark:hover:border-primary-900/50 active:scale-95 transition-all duration-300">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-400 flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                            <i class="fa-regular fa-calendar text-xs" aria-hidden="true"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                                {{ $agenda->start_date->locale('id')->translatedFormat('d M Y') }}@if($agenda->start_time) &bull; {{ substr((string) $agenda->start_time, 0, 5) }} WITA @endif
                            </p>
                            <h4 class="font-extrabold text-slate-900 dark:text-slate-100 text-sm leading-snug line-clamp-2 mb-1">{{ $agenda->title }}</h4>
                            @if($agenda->location)
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate"><i class="fa-solid fa-location-dot mr-1 text-primary-600 dark:text-primary-400" aria-hidden="true"></i>{{ $agenda->location }}</p>
                            @endif
                        </div>
                    </div>
                </a>
                @empty
                <div class="md:col-span-2 lg:col-span-4">
                    <x-empty-state
                        icon="fa-regular fa-calendar"
                        title="Belum Ada Agenda"
                        :compact="true"
                    />
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@php
    $homeGalleryItems = $galleries->map(function ($g) {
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

{{-- 6. GALERI & PUBLIKASI --}}
<div 
    class="bg-slate-50 dark:bg-slate-950 py-16 md:py-20 lg:py-28"
    x-data="{
        galleryItems: @js($homeGalleryItems),
        currentIndex: 0,
        lightboxOpen: false,
        get currentItem() {
            return this.galleryItems[this.currentIndex] || {};
        },
        previouslyFocused: null,
        openLightboxByIndex(index, trigger = null) {
            this.previouslyFocused = trigger || document.activeElement;
            this.currentIndex = index;
            this.lightboxOpen = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.$refs.homeLightboxCloseBtn?.focus());
        },
        closeLightbox() {
            if (!this.lightboxOpen) return;
            this.lightboxOpen = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => this.previouslyFocused?.focus?.());
        },
        nextSlide() {
            if (this.galleryItems.length === 0) return;
            this.currentIndex = (this.currentIndex + 1) % this.galleryItems.length;
        },
        prevSlide() {
            if (this.galleryItems.length === 0) return;
            this.currentIndex = (this.currentIndex - 1 + this.galleryItems.length) % this.galleryItems.length;
        },
        touchStartX: 0,
        touchEndX: 0,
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
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-12 gap-6">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="h-px w-8 bg-primary-600"></div>
                    <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Dokumentasi Kelurahan</span>
                </div>
                <h2 class="text-3xl sm:text-4xl md:text-5xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">Galeri <span class="text-primary-700 dark:text-primary-400">Foto & Video</span></h2>
            </div>
        </div>

        {{-- Galeri Full Width Grid (4 Kolom Layout Rapi) --}}
        @if($galleries->isEmpty())
        <x-empty-state
            icon="fa-solid fa-images"
            title="Belum Ada Dokumentasi"
            :compact="true"
        />
        @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($galleries as $idx => $gallery)
            <div class="group relative bg-slate-900 rounded-3xl overflow-hidden shadow-md aspect-video cursor-pointer transition-all duration-300 hover:shadow-2xl hover:shadow-slate-400/40 dark:hover:shadow-slate-950/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" tabindex="0"
                 role="button"
                 aria-label="Buka {{ $gallery->title }}"
                 @click="openLightboxByIndex({{ $idx }})"
                 @keydown.enter="openLightboxByIndex({{ $idx }})"
                 @keydown.space.prevent="openLightboxByIndex({{ $idx }})">
                <img src="{{ $gallery->image_url }}"
                     class="w-full h-full object-cover object-center"
                     alt="{{ $gallery->title }}"
                     width="640"
                     height="360"
                     loading="lazy"
                     decoding="async"
                     onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                
                @if($gallery->type === 'video')

                    <div class="absolute inset-0 bg-slate-950/30 flex items-center justify-center group-hover:opacity-0 transition-opacity duration-300 pointer-events-none">
                        <div class="w-10 h-10 rounded-full bg-red-600 flex items-center justify-center shadow-xl shadow-red-950/40 text-white text-sm">
                            <i class="fa-solid fa-play ml-0.5" aria-hidden="true"></i>
                        </div>
                    </div>
                @endif

                {{-- Hover Overlay Gradient & Info --}}
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 md:via-slate-950/60 to-transparent opacity-100 md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100 transition-all duration-300 flex flex-col justify-end p-3.5 sm:p-5 text-white">
                    <span class="text-[11px] font-black uppercase tracking-widest text-primary-400 mb-0.5">
                        {{ $gallery->created_at->locale('id')->translatedFormat('d M Y') }}
                    </span>
                    <h3 class="text-xs sm:text-sm font-heading font-extrabold text-white leading-snug line-clamp-2">
                        {{ $gallery->title }}
                    </h3>
                </div>
            </div>
            @endforeach
        </div>

        <a href="/galeri" class="mt-10 flex items-center justify-center gap-2 w-full py-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-primary-600 hover:text-white hover:border-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-300 shadow-sm hover:shadow-lg hover:shadow-primary-600/30 cursor-pointer">
            Lihat Semua Galeri <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </a>
        @endif
    </div>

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
        role="dialog" aria-modal="true" aria-labelledby="home-gallery-lightbox-title"
    >
        {{-- Counter Slide (Di Luar Modal, Kiri Atas Layar) --}}
        <template x-if="galleryItems.length > 1">
            <div class="fixed top-4 left-4 sm:top-6 sm:left-6 md:top-8 md:left-8 z-60 bg-slate-900/80 backdrop-blur-md border border-white/20 text-white text-[11px] sm:text-xs font-black uppercase tracking-wider px-3 py-1.5 sm:px-4 sm:py-2 rounded-full shadow-2xl pointer-events-none">
                <span x-text="(currentIndex + 1) + ' / ' + galleryItems.length"></span>
            </div>
        </template>

        {{-- Tombol Tutup (Di Luar Modal, Kanan Atas Layar) --}}
        <button
            type="button"
            x-ref="homeLightboxCloseBtn"
            @click.stop="closeLightbox()"
            aria-label="Tutup galeri"
            class="fixed top-4 right-4 sm:top-6 sm:right-6 md:top-8 md:right-8 text-white/80 hover:text-white bg-slate-900/80 hover:bg-slate-900 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            title="Tutup"
        >
            <i class="fa-solid fa-xmark text-base sm:text-lg md:text-xl" aria-hidden="true"></i>
        </button>

        {{-- Tombol Navigasi Panah Kiri (Di Luar Modal, Kiri Layar) --}}
        <template x-if="galleryItems.length > 1">
            <button type="button" @click.stop="prevSlide()" 
                    aria-label="Foto sebelumnya"
                    class="fixed left-2 sm:left-4 md:left-6 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    title="Sebelumnya">
                <i class="fa-solid fa-chevron-left text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
            </button>
        </template>

        {{-- Tombol Navigasi Panah Kanan (Di Luar Modal, Kanan Layar) --}}
        <template x-if="galleryItems.length > 1">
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
                @foreach($homeGalleryItems as $index => $item)
                <div class="w-full h-full flex-shrink-0 min-w-full flex items-center justify-center px-10 sm:px-16 md:px-20 py-2 relative">
                    @if($item['type'] === 'video')
                        <div class="w-full max-w-5xl aspect-video max-h-full bg-black relative overflow-hidden rounded-2xl shadow-2xl flex items-center justify-center"
                             style="width: min(100%, calc((100dvh - 11rem) * 16 / 9));">
                            <template x-if="lightboxOpen && currentIndex === {{ $index }}">
                                <iframe
                                    class="w-full h-full"
                                    src="{{ $item['youtube_embed'] }}"
                                    title="{{ $item['title'] ?? 'Video galeri' }}"
                                    frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                ></iframe>
                            </template>
                        </div>
                    @else
                        <img src="{{ $item['image_url'] }}" 
                             class="max-w-full max-h-full w-auto h-auto object-contain rounded-2xl shadow-2xl-all duration-300 select-none"
                             alt="{{ $item['title'] ?? 'Galeri Kelurahan' }}"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        {{-- Footer Info (Terletak di bawah konten media tanpa tumpang tindih) --}}
        <div class="w-full shrink-0 pt-3 pb-1 px-4 flex flex-col items-center text-center z-20 pointer-events-auto max-w-4xl mx-auto" @click.stop>
            <span class="text-[11px] md:text-xs font-black uppercase tracking-widest text-primary-400 drop-shadow-md" x-text="currentItem.created_at || ''"></span>
            <h2 id="home-gallery-lightbox-title" class="text-sm md:text-xl font-heading font-black tracking-tight text-white leading-snug line-clamp-2 mt-1 drop-shadow-xl" x-text="currentItem.title || ''"></h2>
            <p x-show="currentItem.description" class="text-xs md:text-sm text-slate-300 leading-relaxed max-w-2xl mt-1.5 line-clamp-2 md:line-clamp-3 drop-shadow-md" x-text="currentItem.description || ''"></p>
        </div>
    </div>
</div>

{{-- 6.5 INFORMASI HARIAN (CUACA, GEMPA BMKG, JADWAL SHALAT) --}}
<x-public-info-widget />

{{-- 7. SINERGI PROGRAM LAYANAN PEMERINTAH --}}
@php
    $govServices = [
        ['name' => 'Pemkab Sinjai', 'desc' => 'Portal Pemkab Sinjai', 'url' => 'https://sinjaikab.go.id'],
        ['name' => 'Kemendagri', 'desc' => 'Kementerian Dalam Negeri', 'url' => 'https://kemendagri.go.id'],
        ['name' => 'Kemensos', 'desc' => 'Cek Bantuan Sosial', 'url' => 'https://cekbansos.kemensos.go.id'],
        ['name' => 'BPS Kabupaten Sinjai', 'desc' => 'Data Statistik Sinjai', 'url' => 'https://sinjaikab.bps.go.id'],
        ['name' => 'Komdigi', 'desc' => 'Kementerian Komdigi', 'url' => 'https://komdigi.go.id'],
        ['name' => 'BSSN', 'desc' => 'Keamanan Siber Nasional', 'url' => 'https://bssn.go.id'],
        ['name' => 'BPJS Kesehatan', 'desc' => 'Jaminan Kesehatan Nasional', 'url' => 'https://bpjs-kesehatan.go.id'],
        ['name' => 'Cek DPT Online', 'desc' => 'Daftar Pemilih Tetap KPU', 'url' => 'https://cekdptonline.kpu.go.id'],
        ['name' => 'Cek PBB Sinjai', 'desc' => 'Pajak Bumi dan Bangunan', 'url' => 'https://bapenda.sinjaikab.go.id'],
    ];
@endphp
<div class="bg-slate-50 dark:bg-slate-950 py-16 md:py-20 lg:py-24 border-t border-slate-200/70 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-10 lg:mb-12">
            <div class="flex items-center gap-3 mb-4">
                <div class="h-px w-8 bg-primary-600"></div>
                <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Integrasi Layanan</span>
            </div>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">
                Sinergi <span class="text-primary-700 dark:text-primary-400">Program</span>
            </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 xl:gap-6">
            @foreach($govServices as $gov)
                <a href="{{ $gov['url'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="group flex items-center justify-between gap-4 rounded-3xl bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-sm hover:shadow-lg hover:border-primary-300 dark:hover:border-primary-700 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <div class="min-w-0">
                        <p class="font-heading font-extrabold text-sm sm:text-base text-slate-900 dark:text-slate-100 group-hover:text-primary-700 dark:group-hover:text-primary-400 transition">
                            {{ $gov['name'] }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-1">
                            {{ $gov['desc'] }}
                        </p>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-400 group-hover:text-primary-600 dark:group-hover:text-primary-400 shrink-0 transition" aria-hidden="true"></i>
                    <span class="sr-only"> (buka di tab baru)</span>
                </a>
            @endforeach
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let apexChartsLoaded = false;
    let apexChartsCallbacks = [];
    let currentPopChart = null;


    // Data demografi terenkripsi dari server
    const genderData = [
        { label: 'Laki-laki', value: {{ (int)($lakiLakiCount ?? 0) }} },
        { label: 'Perempuan', value: {{ (int)($perempuanCount ?? 0) }} }
    ];

    const jobData = {!! json_encode($jobData->map(fn($item) => ['label' => $item->name ?: 'Tidak Diketahui', 'value' => (int)$item->total])->toArray()) !!};
    const eduData = {!! json_encode($eduData->map(fn($item) => ['label' => $item->name ?: 'Tidak Diketahui', 'value' => (int)$item->total])->toArray()) !!};

    function loadApexCharts(callback) {
        if (window.ApexCharts) {
            callback();
            return;
        }
        apexChartsCallbacks.push(callback);
        if (apexChartsLoaded) return;
        apexChartsLoaded = true;

        const script = document.createElement('script');
        script.src = "https://cdn.jsdelivr.net/npm/apexcharts";
        script.async = true;
        script.onload = function() {
            const pending = apexChartsCallbacks.splice(0);
            pending.forEach(cb => cb());
        };
        script.onerror = function() {
            apexChartsLoaded = false;
            apexChartsCallbacks = [];
        };
        document.head.appendChild(script);
    }

    function initCharts() {
        loadApexCharts(function() {
            renderDemografiChart('gender');

        });
    }

    // Lazy load charts using IntersectionObserver
    const chartTarget = document.getElementById('populationChart') || document.getElementById('budgetChart');
    if (chartTarget) {
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        initCharts();
                        obs.disconnect();
                    }
                });
            }, { rootMargin: '200px 0px' });
            observer.observe(chartTarget);
        } else {
            initCharts();
        }
    }

    // Urutkan data descending
    jobData.sort((a, b) => b.value - a.value);
    eduData.sort((a, b) => b.value - a.value);

    function renderDemografiChart(type) {
        const elPop = document.getElementById('populationChart');
        if (!elPop) return;

        if (currentPopChart) {
            currentPopChart.destroy();
            currentPopChart = null;
        }

        const titleEl = document.getElementById('chartCardTitle');
        const subtitleEl = document.getElementById('chartCardSubtitle');

        let series, labels, colors;

        if (type === 'gender') {
            if (titleEl) titleEl.innerText = 'Demografi Penduduk';
            if (subtitleEl) subtitleEl.innerText = 'Perbandingan jumlah laki-laki dan perempuan aktif';

            series = genderData.map(d => d.value);
            labels = genderData.map(d => d.label);
            colors = ['#0ea5e9', '#ec4899'];
        } else {
            const isJob = type === 'job';
            if (titleEl) titleEl.innerText = isJob ? 'Status Pekerjaan' : 'Pendidikan Penduduk';
            if (subtitleEl) subtitleEl.innerText = isJob ? 'Distribusi warga aktif berdasarkan kedudukan pekerjaan' : 'Distribusi warga aktif berdasarkan tingkat pendidikan';

            let rawData = isJob ? jobData : eduData;
            // Limit data untuk efisiensi visual (top 7 + Lainnya)
            let displayData = [...rawData];
            if (displayData.length > 8) {
                const top = displayData.slice(0, 7);
                const rest = displayData.slice(7);
                const othersVal = rest.reduce((sum, item) => sum + item.value, 0);
                if (othersVal > 0) {
                    top.push({ label: 'Lainnya', value: othersVal });
                }
                displayData = top;
            }

            series = displayData.map(d => d.value);
            labels = displayData.map(d => d.label);
            colors = ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899', '#f43f5e', '#06b6d4', '#14b8a6', '#f97316', '#3b82f6'];
        }

        const elEmpty = document.getElementById('populationEmptyState');
        const totalValue = series.reduce((sum, v) => sum + v, 0);
        if (totalValue === 0) {
            elPop.classList.add('hidden');
            if (elEmpty) {
                elEmpty.classList.remove('hidden');
            }
            return;
        }

        if (elEmpty) elEmpty.classList.add('hidden');
        elPop.classList.remove('hidden');

        const isDark = document.documentElement.classList.contains('dark');

        let optionsPop = {
            chart: {
                type: 'donut',
                height: '100%',
                fontFamily: 'Inter, sans-serif'
            },
            noData: {
                text: 'Belum ada data tersedia',
                align: 'center',
                verticalAlign: 'middle',
                style: {
                    color: isDark ? '#94a3b8' : '#64748b',
                    fontSize: '13px',
                    fontFamily: 'Inter, sans-serif'
                }
            },
            dataLabels: { enabled: false },
            series: series,
            labels: labels,
            colors: colors,
            stroke: { show: false },
            plotOptions: {
                pie: {
                    donut: {
                        size: '72%',
                        labels: {
                            show: series.length > 0,
                            name: { show: true, fontFamily: 'Poppins, sans-serif', fontWeight: 700, fontSize: '13px', color: isDark ? '#94a3b8' : '#64748b' },
                            value: {
                                show: true,
                                fontFamily: 'Inter, sans-serif',
                                fontWeight: 800,
                                fontSize: '20px',
                                color: isDark ? '#f8fafc' : '#0f172a',
                                formatter: function(val) { return Number(val).toLocaleString('id-ID'); }
                            },
                            total: {
                                show: series.length > 0,
                                label: 'Total Warga',
                                fontFamily: 'Poppins, sans-serif',
                                fontWeight: 700,
                                fontSize: '11px',
                                color: isDark ? '#94a3b8' : '#64748b',
                                formatter: function(w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            },
            legend: {
                position: 'bottom',
                fontFamily: 'Inter, sans-serif',
                fontWeight: 600,
                fontSize: '12px',
                labels: { colors: isDark ? '#cbd5e1' : '#64748b' },
                markers: { width: 9, height: 9, radius: 9, offsetY: -1 }
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                y: {
                    formatter: function(val) {
                        return val.toLocaleString('id-ID') + ' Jiwa';
                    }
                }
            }
        };

        currentPopChart = new ApexCharts(elPop, optionsPop);
        currentPopChart.render();
    }



    // Listener switch dropdown
    const selectHomeChart = document.getElementById('homeChartType');
    if (selectHomeChart) {
        selectHomeChart.addEventListener('change', function(e) {
            if (window.ApexCharts) {
                renderDemografiChart(e.target.value);
            } else {
                loadApexCharts(function() {
                    renderDemografiChart(e.target.value);
                });
            }
        });
    }

    // Observer untuk update chart jika mode gelap ditoggle
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.attributeName === 'class' && currentPopChart) {
                const type = selectHomeChart ? selectHomeChart.value : 'gender';
                renderDemografiChart(type);
            }
        });
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
});
</script>
@endpush