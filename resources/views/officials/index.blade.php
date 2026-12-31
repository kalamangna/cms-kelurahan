@extends('layouts.app')

@section('title', 'Aparatur Kelurahan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Susunan struktur organisasi, lurah, perangkat pemerintahan, serta kepala lingkungan yang melayani warga Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
<script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@graph": [{
            "@@type": "GovernmentOrganization",
            "@@id": "{{ url('/aparatur') }}#organization",
            "name": "Pemerintah Kelurahan {{ $site_settings['village_name'] ?? '' }}",
            "url": "{{ url('/') }}",
            "logo": "{{ asset('img/sinjai.webp') }}",
            "employee": [
                @foreach($officials as $idx => $official) {
                    "@@type": "Person",
                    "name": "{{ $official->name }}",
                    "jobTitle": "{{ $official->position }}",
                    "image": "{{ $official->photo ? asset('storage/' . $official->photo) : asset('img/meta.webp') }}"
                }{{ $idx < count($officials) - 1 ? ',' : '' }}
                @endforeach
            ]
        }]
    }
</script>

<style id="sotk-custom-css">
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap');

    /* ─── SOTK Modal ─── */
    .sotk-modal-backdrop { position: fixed; inset: 0; z-index: 9999; background: rgba(2,6,23,0.9); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); display: flex; align-items: center; justify-content: center; padding: 16px; }
    .sotk-modal { background: #fff; border-radius: 28px; box-shadow: 0 40px 100px rgba(15,23,42,0.3); width: 100%; max-width: min(92vw, 1440px); height: 90dvh; max-height: 90dvh; display: flex; flex-direction: column; overflow: hidden; }
    .sotk-modal:fullscreen, .sotk-modal:-webkit-full-screen { border-radius: 0; max-width: none; max-height: 100dvh; height: 100dvh; }
    .sotk-modal-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 20px; border-bottom: 1px solid #e2e8f0; flex-shrink: 0; background: #fff; border-radius: 28px 28px 0 0; }
    .sotk-modal:fullscreen .sotk-modal-header, .sotk-modal:-webkit-full-screen .sotk-modal-header { border-radius: 0; }
    .sotk-modal-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .sotk-modal-btn { width: 44px; height: 44px; border-radius: 10px; border: 1px solid #e2e8f0; background: #f8fafc; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #64748b; font-size: 13px; flex-shrink: 0; transition: background 0.2s, color 0.2s, box-shadow 0.2s, border-color 0.2s, transform 0.1s; }
    .sotk-modal-btn:hover { background: color-mix(in srgb, var(--color-primary-50) 100%, transparent); color: var(--color-primary-600); border-color: var(--color-primary-300); box-shadow: 0 4px 12px color-mix(in srgb, var(--color-primary-600) 15%, transparent); }
    .sotk-modal-btn:active { transform: scale(0.92); }
    .sotk-modal-btn.btn-close:hover { background: #fef2f2; color: #dc2626; border-color: #fca5a5; }
    .sotk-modal-body { flex: 1; min-height: 0; padding: 16px 20px 20px; display: flex; flex-direction: column; gap: 10px; }
    @media (max-width: 639px) {
        .sotk-modal-backdrop { padding: 8px; }
        .sotk-modal { border-radius: 20px; height: 94dvh; max-height: 94dvh; }
        .sotk-modal-header { padding: 12px 14px; gap: 10px; border-radius: 20px 20px 0 0; }
        .sotk-modal-actions { width: 100%; justify-content: flex-end; }
        .sotk-modal-body { padding: 12px 14px 14px; }
        .sotk-zoom-wrapper { padding: 12px; border-radius: 12px; }
    }
    .sotk-hint { font-size: 11px; color: #64748b; font-weight: 500; display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .sotk-zoom-wrapper { flex: 1; min-height: 0; overflow: auto; border: 1px solid #e2e8f0; border-radius: 16px; background: #f8fafc; display: flex; padding: 20px 16px; cursor: grab; -webkit-overflow-scrolling: touch; }

    .sotk-zoom-wrapper:active { cursor: grabbing; }
    .sotk-zoom-content { width: max-content; margin: auto; transform-origin: top center; transition: transform 0.15s ease; }
    .sotk-trigger-btn { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; background: #fff; color: var(--color-primary-600); font-weight: 700; font-size: 13px; padding: 10px 22px; border-radius: 999px; border: 1.5px solid var(--color-primary-600); cursor: pointer; transition: background 0.2s, color 0.2s, box-shadow 0.2s; }
    .sotk-trigger-btn:hover { background: var(--color-primary-600); color: #fff; box-shadow: 0 4px 16px color-mix(in srgb, var(--color-primary-600) 25%, transparent); }
    .sotk-trigger-btn:active { transform: scale(0.97); }
    body.sotk-modal-open { overflow: hidden; }

    /* ─── Padanan mode gelap untuk kerangka modal ───
       Bagan (.oc-*) sengaja dibiarkan terang: elemen tersebut dikloning apa adanya
       saat ekspor PDF, sehingga warna gelap akan ikut terbawa ke dokumen hasil. */
    .dark .sotk-modal { background: #0f172a; box-shadow: 0 40px 100px rgba(2,6,23,0.6); }
    .dark .sotk-modal-header { background: #0f172a; border-bottom-color: #1e293b; }
    .dark .sotk-modal-btn { background: #1e293b; border-color: #334155; color: #94a3b8; }
    .dark .sotk-modal-btn:hover { background: color-mix(in srgb, var(--color-primary-500) 18%, #1e293b); color: var(--color-primary-300); border-color: var(--color-primary-500); box-shadow: none; }
    .dark .sotk-modal-btn.btn-close:hover { background: #4c0519; color: #fda4af; border-color: #9f1239; }
    .dark .sotk-hint { color: #94a3b8; }
    .dark .sotk-zoom-wrapper { background: #1e293b; border-color: #334155; }
    .dark .sotk-trigger-btn { background: #0f172a; }


    /* ─── Org Chart Tree ─── */
    /* ─── Tree layout ─── */
    .oc-tree { display: flex; min-width: max-content; justify-content: center; margin: 0 auto; }
    .oc-tree ul { display: flex; align-items: flex-start; position: relative; padding: 0; margin: 0; list-style: none; }

    /* ─── Connector Lines ─── */

    /*
     * Diagram vertikal (bukan skala):
     *
     *   ┌──────────┐
     *   │  parent  │  ← .oc-card
     *   └──────────┘
     *        │  ← height:32px (.oc-item.has-children > .oc-card::after)
     *  ──────┼──────  ← .oc-children > .oc-item::before (top:0 of .oc-item)
     *        │  ← height:32px (.oc-children > .oc-item > .oc-card::before)
     *   ┌──────────┐
     *   │  child   │  ← .oc-card, top:32px dalam .oc-item (karena padding-top)
     *   └──────────┘
     */

    /* Jarak parent card → bar = 32px */
    /* Margin negatif menetralkan padding horizontal .oc-item parent agar lebar kolom simetris */
    .oc-tree ul.oc-children { padding-top: 32px; margin-left: -20px; margin-right: -20px; }

    /* Jarak bar → child card = 32px (padding-top pada .oc-item) */
    .oc-item { display: flex; flex-direction: column; align-items: center; position: relative; padding: 32px 20px 0; }

    /* Garis vertikal TURUN dari parent card ke bar (dengan overlap 2px) */
    .oc-item.has-children > .oc-card::after {
        content: "" !important;
        display: block !important;
        position: absolute !important;
        left: 50% !important;
        top: 100% !important;
        width: 2px !important;
        height: 34px !important;
        background-color: #cbd5e1 !important;
        transform: translateX(-50%) !important;
        z-index: 2 !important;
    }

    /* Garis HORIZONTAL — bar di top:0 tiap .oc-item dalam .oc-children (overlap 1px kiri-kanan) */
    .oc-children > .oc-item::before {
        content: "" !important;
        display: block !important;
        position: absolute !important;
        top: 0 !important;
        left: -1px !important;
        right: -1px !important;
        height: 2px !important;
        background-color: #cbd5e1 !important;
        z-index: 1 !important;
    }
    .oc-children > .oc-item:first-child::before { left: 50% !important; }
    .oc-children > .oc-item:last-child::before  { right: 50% !important; }
    .oc-children > .oc-item:only-child::before  { display: none !important; }

    /* Garis vertikal NAIK dari child card ke bar (dengan overlap 2px) */
    .oc-children > .oc-item > .oc-card::before {
        content: "" !important;
        display: block !important;
        position: absolute !important;
        left: 50% !important;
        bottom: 100% !important;
        width: 2px !important;
        height: 34px !important;
        background-color: #cbd5e1 !important;
        transform: translateX(-50%) !important;
        z-index: 0 !important;
    }



    .oc-card { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; background: #fff; border: 2px solid #e2e8f0; border-radius: 18px; padding: 0 0 12px 0; width: 160px; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.05); cursor: default; }
    .oc-photo { width: 100%; height: 170px; border-radius: 16px 16px 0 0; overflow: hidden; border: none; border-bottom: 2px solid #e2e8f0; flex-shrink: 0; background-size: cover; background-position: top center !important; background-repeat: no-repeat; }

    .oc-name { font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.15; font-family: 'Poppins', sans-serif; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; word-break: break-word; }
    .oc-pos { font-size: 11px; font-weight: 600; color: #475569; line-height: 1.15; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; word-break: break-word; }





    /* Level colors */
    .oc-lv1 { border-color: #059669; background: linear-gradient(160deg, #ecfdf5 0%, #fff 55%); }
    .oc-lv1 .oc-name { color: #059669; }
    .oc-lv1 .oc-photo { border-color: #6ee7b7; }
    .oc-lv2 { border-color: #0ea5e9; background: linear-gradient(160deg, #f0f9ff 0%, #fff 55%); }
    .oc-lv2 .oc-name { color: #0369a1; }
    .oc-lv2 .oc-photo { border-color: #bae6fd; }
    .oc-lv3 { border-color: #8b5cf6; background: linear-gradient(160deg, #f5f3ff 0%, #fff 55%); }
    .oc-lv3 .oc-name { color: #6d28d9; }
    .oc-lv3 .oc-photo { border-color: #ddd6fe; }
    .oc-lv4 { border-color: #f59e0b; background: linear-gradient(160deg, #fffbeb 0%, #fff 55%); }
    .oc-lv4 .oc-name { color: #b45309; }
    .oc-lv4 .oc-photo { border-color: #fde68a; }
    .oc-lv5 { border-color: #94a3b8; }
</style>
@endpush

@section('content')
<div x-data="sotkModal()">

<x-page-header
    breadcrumb="Aparatur Kelurahan"
    title="Aparatur"
    highlight="Kelurahan"
    :description="'Susunan Lurah dan perangkat Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
>
    @if($officials->isNotEmpty())
        <button type="button" @click="open()" class="sotk-trigger-btn focus:outline-none focus:ring-2 focus:ring-primary-400 focus:ring-offset-2 focus:ring-offset-slate-900" aria-haspopup="dialog">
            Struktur Organisasi
        </button>
    @endif
</x-page-header>


<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-20 lg:py-28">

    @if($officials->isEmpty())
    <x-empty-state
        icon="fa-solid fa-users"
        title="Data Aparatur Belum Diisi"
    />
    @else

    @php
        $officialItems = $officials->map(fn($o) => [
            'id' => $o->id,
            'name' => $o->name,
            'position' => $o->position,
            'photo' => $o->photo ? asset('storage/' . $o->photo) : asset('img/meta.webp')
        ])->values()->toArray();
    @endphp

    <div x-data="{
        officialItems: @js($officialItems),
        currentIndex: 0,
        previewOpen: false,
        touchStartX: 0,
        touchEndX: 0,
        get currentOfficial() {
            return this.officialItems[this.currentIndex] || {};
        },
        previouslyFocused: null,
        openPreviewByIndex(index, trigger = null) {
            this.previouslyFocused = trigger || document.activeElement;
            this.currentIndex = index;
            this.previewOpen = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.$refs.lightboxCloseBtn?.focus());
        },
        closePreview() {
            if (!this.previewOpen) return;
            this.previewOpen = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => this.previouslyFocused?.focus?.());
        },
        nextSlide() {
            if (this.officialItems.length === 0) return;
            this.currentIndex = (this.currentIndex + 1) % this.officialItems.length;
        },
        prevSlide() {
            if (this.officialItems.length === 0) return;
            this.currentIndex = (this.currentIndex - 1 + this.officialItems.length) % this.officialItems.length;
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
    }">

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6 md:gap-8">
        @foreach($officials as $idx => $official)
        @php
            $photoUrl = $official->photo ? asset('storage/' . $official->photo) : asset('img/meta.webp');
        @endphp
        <button type="button" @click="openPreviewByIndex({{ $idx }}, $el)" class="group cursor-pointer flex flex-col w-full text-left bg-white dark:bg-slate-900 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 hover:shadow-2xl hover:shadow-slate-300/60 dark:hover:shadow-slate-950/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 transition-shadow duration-200">
            <div class="relative w-full aspect-[4/5] overflow-hidden bg-slate-100 dark:bg-slate-800">
                <div class="w-full h-full block relative group/btn">
                    <img src="{{ $photoUrl }}" class="w-full h-full object-cover object-top" alt="{{ $official->name }}" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/60 via-transparent to-transparent opacity-0 group-hover/btn:opacity-100 transition-opacity duration-300 flex items-end justify-center p-3 sm:p-4 text-white">
                        <span class="inline-flex items-center gap-1.5 bg-slate-900/80 backdrop-blur-md px-2.5 sm:px-3.5 py-1.5 rounded-full text-[11px] sm:text-xs font-bold shadow-lg">
                            <i class="fa-solid fa-expand text-[10px]" aria-hidden="true"></i> <span class="hidden sm:inline">Perbesar Foto</span><span class="sm:hidden">Perbesar</span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="p-3.5 sm:p-5 md:p-6 text-center flex-1 flex flex-col items-center justify-between bg-white dark:bg-slate-900">
                <div>
                    <h3 class="text-sm sm:text-base md:text-lg font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-1.5 leading-snug group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">{{ $official->name }}</h3>
                    @if(filled($official->rank) || filled($official->nip))
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-2.5 leading-tight">
                            @if(filled($official->rank))
                                <span>{{ $official->rank }}</span>
                            @endif
                            @if(filled($official->rank) && filled($official->nip))
                                <span class="block">NIP {{ $official->formatted_nip }}</span>
                            @elseif(filled($official->nip))
                                <span>NIP {{ $official->formatted_nip }}</span>
                            @endif
                        </p>
                    @endif
                </div>
                <span class="inline-flex items-center justify-center text-center bg-primary-50 dark:bg-primary-950/50 text-primary-700 dark:text-primary-300 border border-primary-200/80 dark:border-primary-900 rounded-xl px-2.5 sm:px-3.5 py-1.5 text-[11px] sm:text-xs font-extrabold uppercase tracking-normal sm:tracking-wide leading-snug max-w-full break-words">
                    {{ $official->position }}
                </span>
            </div>
        </button>
        @endforeach
    </div>

    {{-- Modal Preview Foto Fullscreen With Slider --}}
    <div x-show="previewOpen" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="closePreview()"
         @keydown.arrow-left.window="if(previewOpen) prevSlide()"
         @keydown.arrow-right.window="if(previewOpen) nextSlide()"
         @touchstart.passive="handleTouchStart($event)"
         @touchend.passive="handleTouchEnd($event)"
         @click="closePreview()"
         x-effect="document.body.classList.toggle('overflow-hidden', previewOpen)"
         class="fixed inset-0 z-60 bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4 cursor-pointer select-none"
         role="dialog" aria-modal="true" aria-labelledby="official-lightbox-title">
        
        {{-- Counter Slide (Di Luar Modal, Kiri Atas Layar) --}}
        <template x-if="officialItems.length > 1">
            <div class="fixed top-4 left-4 sm:top-6 sm:left-6 md:top-8 md:left-8 z-60 bg-slate-900/80 backdrop-blur-md border border-white/20 text-white text-[11px] sm:text-xs font-black uppercase tracking-wider px-3 py-1.5 sm:px-4 sm:py-2 rounded-full shadow-2xl pointer-events-none">
                <span x-text="(currentIndex + 1) + ' / ' + officialItems.length"></span>
            </div>
        </template>

        {{-- Tombol Tutup (Di Luar Modal, Kanan Atas Layar) --}}
        <button
            type="button"
            x-ref="lightboxCloseBtn"
            @click.stop="closePreview()"
            aria-label="Tutup foto aparatur"
            class="fixed top-4 right-4 sm:top-6 sm:right-6 md:top-8 md:right-8 text-white/80 hover:text-white bg-slate-900/80 hover:bg-slate-900 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            title="Tutup"
        >
            <i class="fa-solid fa-xmark text-base sm:text-lg md:text-xl" aria-hidden="true"></i>
        </button>

        {{-- Tombol Navigasi Panah Kiri (Di Luar Modal, Kiri Layar) --}}
        <template x-if="officialItems.length > 1">
            <button type="button" @click.stop="prevSlide()" 
                    aria-label="Foto sebelumnya"
                    class="fixed left-3 sm:left-6 md:left-8 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    title="Sebelumnya">
                <i class="fa-solid fa-chevron-left text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
            </button>
        </template>

        {{-- Tombol Navigasi Panah Kanan (Di Luar Modal, Kanan Layar) --}}
        <template x-if="officialItems.length > 1">
            <button type="button" @click.stop="nextSlide()" 
                    aria-label="Foto berikutnya"
                    class="fixed right-3 sm:right-6 md:right-8 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-full bg-slate-900/60 sm:bg-slate-900/80 hover:bg-primary-600 text-white flex items-center justify-center transition-all duration-200 z-60 backdrop-blur-md border border-white/20 shadow-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    title="Selanjutnya">
                <i class="fa-solid fa-chevron-right text-xs sm:text-sm md:text-base" aria-hidden="true"></i>
            </button>
        </template>

        {{-- Container Modal Konten --}}
        <div class="relative w-full h-full overflow-hidden flex items-center justify-center cursor-default" @click.stop>
            <div class="relative flex transition-transform duration-500 ease-out h-full w-full"
                 :style="'transform: translateX(-' + (currentIndex * 100) + '%)'">
                @foreach($officialItems as $index => $item)
                <div class="w-full h-full flex-shrink-0 flex items-center justify-center px-12 pt-16 pb-20 sm:px-20 sm:pt-20 sm:pb-28 md:px-24 md:pt-20 md:pb-32 relative">
                    <img src="{{ $item['photo'] }}" 
                         class="max-w-full max-h-full w-auto h-auto object-contain rounded-2xl shadow-2xl select-none"
                         alt="{{ $item['name'] ?? 'Aparatur Kelurahan' }}"
                         loading="lazy"
                         decoding="async"
                         onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                </div>
                @endforeach
            </div>
        </div>

        {{-- Footer Info (Floating at viewport bottom) --}}
        <div class="fixed bottom-0 inset-x-0 p-6 sm:p-8 md:p-12 bg-gradient-to-t from-slate-950 via-slate-950/60 to-transparent flex flex-col items-center text-center pointer-events-none z-10">
            <span class="text-[11px] md:text-xs font-black uppercase tracking-widest text-primary-400 drop-shadow-md" x-text="currentOfficial.position || ''"></span>
            <h2 id="official-lightbox-title" class="text-base md:text-2xl font-heading font-black tracking-tight text-white leading-snug line-clamp-2 mt-2 drop-shadow-xl max-w-3xl" x-text="currentOfficial.name || ''"></h2>
        </div>
    </div>

    <div class="mt-12 text-center">

        <div x-show="isOpen" x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="close()"
             @click="close()"
             class="sotk-modal-backdrop cursor-pointer"
             role="dialog" aria-modal="true" aria-labelledby="sotk-modal-title">
            <div x-ref="modal" class="sotk-modal text-left cursor-default" @click.stop
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-4">

                {{-- Header --}}

                <div class="sotk-modal-header" @mousedown="isDragging = false">
                    <h2 id="sotk-modal-title" class="font-heading font-bold text-base sm:text-lg text-slate-800 dark:text-slate-100 leading-snug">
                        Struktur Organisasi
                    </h2>
                    <div class="sotk-modal-actions">
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400 tabular-nums mr-1" x-text="Math.round(scale * 100) + '%'"></span>
                        <button type="button" class="sotk-modal-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50" @click="zoomOut()" aria-label="Perkecil bagan" title="Perkecil"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                        <button type="button" class="sotk-modal-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50" @click="zoomIn()" aria-label="Perbesar bagan" title="Perbesar"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                        <button type="button" class="sotk-modal-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50" @click="resetZoom()" aria-label="Reset ukuran bagan" title="Reset ukuran"><i class="fa-solid fa-arrows-to-circle" aria-hidden="true"></i></button>
                        <button type="button" class="sotk-modal-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50" @click="toggleFullscreen()" aria-label="Layar penuh" title="Layar penuh">
                            <i :class="isFullscreen ? 'fa-solid fa-compress' : 'fa-solid fa-expand'" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="sotk-modal-btn text-rose-600 hover:text-rose-700 hover:bg-rose-50 hover:border-rose-300 focus:outline-none focus:ring-2 focus:ring-rose-500 active:scale-95 disabled:opacity-50" :disabled="isExporting" @click="downloadChart()" aria-label="Unduh PDF struktur organisasi" title="Unduh PDF Struktur Organisasi">
                            <i :class="isExporting ? 'fa-solid fa-spinner fa-spin text-sm' : 'fa-solid fa-file-pdf text-sm'" aria-hidden="true"></i>
                        </button>
                        <button type="button" x-ref="sotkCloseBtn" class="sotk-modal-btn btn-close focus:outline-none focus:ring-2 focus:ring-rose-500 active:scale-95 disabled:opacity-50" @click="close()" aria-label="Tutup struktur organisasi" title="Tutup">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>



                    </div>
                </div>

                {{-- Body --}}
                <div class="sotk-modal-body">
                    <p class="sotk-hint">
                        <i class="fa-solid fa-hand-pointer" aria-hidden="true"></i>
                        <span>Geser atau gulir untuk melihat &bull; tombol +/&minus; untuk zoom</span>
                    </p>
                    <div x-ref="zoomWrapper" class="sotk-zoom-wrapper" @wheel.prevent="onWheel($event)" @mousedown="startDrag($event)" @mousemove.window="onDrag($event)" @mouseup.window="stopDrag()" @mouseleave="stopDrag()">
                        <div class="sotk-zoom-content" :style="'transform: scale(' + scale + ')'">
                            <div class="oc-tree">
                                <ul id="oc-container"></ul>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>


    @endif


</div>
</div>

@endsection

@push('scripts')
<script>
// Muat pustaka ekspor PDF SOTK hanya saat tombol unduh diklik
window._sotkExportScripts = window._sotkExportScripts || {};
function loadSotkScript(src) {
    if (window._sotkExportScripts[src]) return window._sotkExportScripts[src];
    window._sotkExportScripts[src] = new Promise(function (resolve, reject) {
        var s = document.createElement('script');
        s.src = src;
        s.onload = resolve;
        s.onerror = function () {
            delete window._sotkExportScripts[src];
            reject(new Error('Gagal memuat pustaka ekspor PDF.'));
        };
        document.head.appendChild(s);
    });
    return window._sotkExportScripts[src];
}

document.addEventListener('alpine:init', function () {

    Alpine.data('sotkModal', function () {
        return {
            isOpen: false,
            searchQuery: '',
            isFullscreen: false,
            isExporting: false,
            scale: 1,
            isDragging: false,
            startX: 0,
            startY: 0,
            scrollLeft: 0,
            scrollTop: 0,
            villageName: '{{ $site_settings["village_name"] ?? "" }}',
            districtName: '{{ $site_settings["district_name"] ?? "" }}',
            regencyName: '{{ $site_settings["regency_name"] ?? "" }}',
            villageAddress: '{{ $site_settings["village_address"] ?? "" }}',
            villagePhone: '{{ $site_settings["village_phone"] ?? "" }}',
            villageEmail: '{{ $site_settings["village_email"] ?? "" }}',
            villageWebsite: '{{ url("/") }}',

            open: function () {
                this._previouslyFocused = document.activeElement;
                this.isOpen = true;
                document.body.classList.add('sotk-modal-open');
                var self = this;
                this.$nextTick(function () {
                    if (self.$refs.sotkCloseBtn) self.$refs.sotkCloseBtn.focus();
                    if (!window._ocRendered) {
                        window.renderOcTree();
                        window._ocRendered = true;
                    }
                    self.$nextTick(function () {
                        self.recalcFitScale();
                    });
                });
            },
            close: function () {
                if (!this.isOpen) return;
                this.isOpen = false;
                document.body.classList.remove('sotk-modal-open');
                if (this.isFullscreen) this.exitFullscreen();
                var prev = this._previouslyFocused;
                this.$nextTick(function () {
                    if (prev && typeof prev.focus === 'function') prev.focus();
                });
            },
            zoomIn: function () { this.scale = Math.min(+(this.scale + 0.15).toFixed(2), 3); },
            zoomOut: function () { this.scale = Math.max(+(this.scale - 0.15).toFixed(2), 0.2); },
            resetZoom: function () { this.scale = window._ocFitScale || 1; },
            onWheel: function (e) {
                var delta = e.deltaY > 0 ? -0.1 : 0.1;
                this.scale = Math.min(Math.max(+(this.scale + delta).toFixed(2), 0.2), 3);
            },
            startDrag: function (e) {
                var wrapper = this.$refs.zoomWrapper;
                if (!wrapper) return;
                this.isDragging = true;
                this.startX = e.pageX - wrapper.offsetLeft;
                this.startY = e.pageY - wrapper.offsetTop;
                this.scrollLeft = wrapper.scrollLeft;
                this.scrollTop = wrapper.scrollTop;
            },
            onDrag: function (e) {
                if (!this.isDragging) return;
                var wrapper = this.$refs.zoomWrapper;
                if (!wrapper) return;
                e.preventDefault();
                var x = e.pageX - wrapper.offsetLeft;
                var y = e.pageY - wrapper.offsetTop;
                wrapper.scrollLeft = this.scrollLeft - (x - this.startX);
                wrapper.scrollTop = this.scrollTop - (y - this.startY);
            },
            stopDrag: function () {
                this.isDragging = false;
            },
            recalcFitScale: function () {
                var wrapper = document.querySelector('.sotk-zoom-wrapper');
                var content = document.querySelector('.sotk-zoom-content');
                if (!wrapper || !content) return;
                var wW = wrapper.clientWidth - 32;
                var wH = wrapper.clientHeight - 40;
                var cW = content.scrollWidth;
                var cH = content.scrollHeight;
                if (cW <= 0 || cH <= 0) return;
                var fit = Math.min(wW / cW, wH / cH, 1);
                window._ocFitScale = Math.max(+(fit.toFixed(2)), 0.2);
                this.scale = window._ocFitScale;
                this.$nextTick(function () {
                    wrapper.scrollLeft = Math.max(0, (wrapper.scrollWidth - wrapper.clientWidth) / 2);
                });
            },
            downloadChart: function () {
                if (this.isExporting) return;
                var content = document.querySelector('.sotk-zoom-content');
                if (!content) return;
                this.isExporting = true;

                var pdfWindow = window.open('', '_blank');
                if (pdfWindow) {
                    pdfWindow.document.write('<title>Membuat Dokumen PDF...</title><body style="margin:0;display:flex;align-items:center;justify-content:center;height:100vh;background:#f8fafc;font-family:sans-serif;color:#64748b;"><div style="text-align:center;"><div style="border: 4px solid #e2e8f0; border-top: 4px solid #f43f5e; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 0 auto 16px;"></div><p style="font-size:14px;font-weight:600;">Membuat dokumen PDF...</p></div><style>@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style></body>');
                }

                // Kita menggunakan dom-to-image-more, yang sangat stabil dan tidak crash pada oklch.
                // Tidak perlu lagi mencabut stylesheet!

                // Cabut semua stylesheet eksternal untuk mencegah html2canvas crash karena fungsi warna 'oklch' bawaan Tailwind v4
                var detachedSheets = [];
                var head = document.head;
                var sheets = Array.from(head.querySelectorAll('link[rel="stylesheet"], style'));
                sheets.forEach(function (sheet) {
                    var href = sheet.href || '';
                    var isFont = href.indexOf('fonts.googleapis.com') > -1 || href.indexOf('cdnjs.cloudflare.com') > -1;
                    if (sheet.id !== 'sotk-custom-css' && !isFont) {
                        detachedSheets.push({ element: sheet, nextSibling: sheet.nextSibling });
                        sheet.remove();
                    }
                });

                // Buat offscreen container yang aman
                var offscreenContainer = document.createElement('div');
                offscreenContainer.style.position = 'fixed';
                offscreenContainer.style.left = '0px';
                offscreenContainer.style.top = '0px';
                offscreenContainer.style.zIndex = '-9999';
                offscreenContainer.style.opacity = '0';
                offscreenContainer.style.width = content.scrollWidth + 'px';
                offscreenContainer.style.height = content.scrollHeight + 'px';
                offscreenContainer.style.background = '#ffffff';
                document.body.appendChild(offscreenContainer);

                // Kloning elemen secara rahasia untuk diproses
                var clone = content.cloneNode(true);
                
                // Bersihkan atribut Alpine.js (:style, x-data, dll) dari klon
                // agar MutationObserver Alpine tidak error saat klon dimasukkan ke DOM
                var allEls = [clone].concat(Array.from(clone.querySelectorAll('*')));
                allEls.forEach(function(el) {
                    Array.from(el.attributes).forEach(function(attr) {
                        if (attr.name.startsWith('x-') || attr.name.startsWith(':') || attr.name.startsWith('@')) {
                            el.removeAttribute(attr.name);
                        }
                    });
                });

                clone.style.transition = 'none';
                clone.style.transform = 'scale(1)';
                clone.style.transformOrigin = 'top center';
                
                // Injeksi Kop Surat Resmi ke dalam DOM clone
                var kopSurat = document.createElement('div');
                kopSurat.style.display = 'flex';
                kopSurat.style.alignItems = 'center';
                kopSurat.style.justifyContent = 'space-between';
                kopSurat.style.borderBottom = '3px solid #000';
                kopSurat.style.paddingBottom = '15px';
                kopSurat.style.marginBottom = '25px';
                
                var logoLeftWrap = document.createElement('div');
                logoLeftWrap.style.width = '100px';
                logoLeftWrap.style.flexShrink = '0';
                
                var logoLeft = document.createElement('div');
                logoLeft.className = 'kop-logo';
                logoLeft.style.width = '100px';
                logoLeft.style.height = '110px';
                logoLeft.style.backgroundImage = 'url("/img/sinjai.webp")';
                logoLeft.style.backgroundSize = 'contain';
                logoLeft.style.backgroundPosition = 'center';
                logoLeft.style.backgroundRepeat = 'no-repeat';
                logoLeftWrap.appendChild(logoLeft);
                
                var textWrap = document.createElement('div');
                textWrap.style.flexGrow = '1';
                textWrap.style.textAlign = 'center';
                textWrap.style.padding = '0 20px';
                
                var t1 = document.createElement('div');
                t1.textContent = 'PEMERINTAH KABUPATEN ' + (this.regencyName || 'SINJAI').toUpperCase();
                t1.style.fontSize = '26px';
                t1.style.fontWeight = 'bold';
                t1.style.color = '#000';
                
                var t2 = document.createElement('div');
                t2.textContent = 'KECAMATAN ' + (this.districtName || '...').toUpperCase();
                t2.style.fontSize = '26px';
                t2.style.fontWeight = 'bold';
                t2.style.color = '#000';
                
                var t3 = document.createElement('div');
                t3.textContent = 'KELURAHAN ' + (this.villageName || '...').toUpperCase();
                t3.style.fontSize = '34px';
                t3.style.fontWeight = 'bold';
                t3.style.color = '#000';
                
                var t4 = document.createElement('div');
                t4.textContent = (this.villageAddress || '') + ' - Telp: ' + (this.villagePhone || '-') + ' - Email: ' + (this.villageEmail || '-');
                t4.style.fontSize = '14px';
                t4.style.fontStyle = 'italic';
                t4.style.color = '#000';
                t4.style.marginTop = '8px';
                
                textWrap.appendChild(t1);
                textWrap.appendChild(t2);
                textWrap.appendChild(t3);
                textWrap.appendChild(t4);
                
                var logoRightWrap = document.createElement('div');
                logoRightWrap.style.width = '100px';
                logoRightWrap.style.flexShrink = '0';
                // Biarkan kosong untuk keseimbangan simetris
                
                kopSurat.appendChild(logoLeftWrap);
                kopSurat.appendChild(textWrap);
                kopSurat.appendChild(logoRightWrap);
                
                // Tambahkan judul SOTK di bawah Kop
                var titleContent = document.createElement('div');
                titleContent.style.textAlign = 'center';
                titleContent.style.marginBottom = '60px';
                
                var st1 = document.createElement('div');
                st1.textContent = 'STRUKTUR ORGANISASI';
                st1.style.fontSize = '24px';
                st1.style.fontWeight = 'bold';
                st1.style.textDecoration = 'underline';
                st1.style.color = '#000';
                st1.style.marginBottom = '8px';
                
                var st2 = document.createElement('div');
                st2.textContent = 'PEMERINTAH KELURAHAN ' + (this.villageName || '').toUpperCase();
                st2.style.fontSize = '20px';
                st2.style.fontWeight = 'bold';
                st2.style.color = '#000';
                
                titleContent.appendChild(st1);
                titleContent.appendChild(st2);
                
                var headerContainer = document.createElement('div');
                headerContainer.appendChild(kopSurat);
                headerContainer.appendChild(titleContent);
                
                clone.insertBefore(headerContainer, clone.firstChild);
                
                // Paksa penggunaan web-safe font standar (Arial/Helvetica) pada seluruh elemen klon
                // Hal ini menjamin html2canvas bisa merender font dengan sempurna tanpa tergantung koneksi atau CORS Google Fonts
                var allNodes = [clone].concat(Array.from(clone.querySelectorAll('*')));
                allNodes.forEach(function(el) {
                    el.style.fontFamily = "Arial, Helvetica, sans-serif";
                });
                
                offscreenContainer.appendChild(clone);
                
                // Konversi semua background-image (termasuk foto aparatur & logo kop surat) di dalam klon menjadi Base64 menggunakan Fetch API
                var photoNodes = clone.querySelectorAll('.oc-photo, .kop-logo');
                var convertPromises = Array.from(photoNodes).map(function(node) {
                    var bgImage = node.style.backgroundImage;
                    if (!bgImage || bgImage === 'none') return Promise.resolve();
                    
                    var match = bgImage.match(/url\(["']?(.*?)["']?\)/);
                    if (!match || !match[1]) return Promise.resolve();
                    
                    var url = match[1];
                    if (url.startsWith('data:')) return Promise.resolve();
                    
                    return fetch(url)
                        .then(res => res.blob())
                        .then(blob => new Promise((resolve) => {
                            var reader = new FileReader();
                            reader.onloadend = function() {
                                node.style.backgroundImage = 'url("' + reader.result + '")';
                                if (node.classList.contains('kop-logo')) {
                                    node.style.backgroundSize = 'contain';
                                    node.style.backgroundPosition = 'center';
                                } else {
                                    node.style.backgroundSize = 'cover';
                                    node.style.backgroundPosition = 'top center';
                                }
                                resolve();
                            };
                            reader.onerror = resolve; // Abaikan jika error
                            reader.readAsDataURL(blob);
                        }))
                        .catch(() => Promise.resolve()); // Abaikan error fetch
                });

                var libPromises = [
                    typeof html2canvas === 'undefined'
                        ? loadSotkScript('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js')
                        : Promise.resolve(),
                    typeof window.jspdf === 'undefined'
                        ? loadSotkScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js')
                        : Promise.resolve()
                ];

                Promise.all(convertPromises.concat(libPromises)).then(function() {
                    html2canvas(clone, {
                        backgroundColor: '#ffffff',
                        scale: 1.5,
                        logging: false,
                        useCORS: true
                    }).then(function (canvas) {
                        // Kembalikan semua stylesheet
                        detachedSheets.forEach(function (item) {
                            if (item.nextSibling && item.nextSibling.parentNode === head) {
                                head.insertBefore(item.element, item.nextSibling);
                            } else {
                                head.appendChild(item.element);
                            }
                        });
                        offscreenContainer.remove();

                        var imgData = canvas.toDataURL('image/jpeg', 0.95);
                        var scale = 1.5;
                        var imgWidth = canvas.width;
                        var imgHeight = canvas.height;
                    
                    var padding = 40;
                    var pdfWidth = (imgWidth / scale) + (padding * 2);
                    var pdfHeight = (imgHeight / scale) + (padding * 2);

                    var { jsPDF } = window.jspdf;
                    var doc = new jsPDF('l', 'px', [pdfWidth, pdfHeight]);
                    
                    doc.addImage(imgData, 'JPEG', padding, padding, imgWidth / scale, imgHeight / scale, undefined, 'FAST');
                    
                    var fileName = 'Struktur_Organisasi_' + (this.villageName ? this.villageName.replace(/\s+/g, '_') : 'Kelurahan');
                    
                    doc.save(fileName + '.pdf');
                    
                    if (pdfWindow) pdfWindow.close();
                    this.isExporting = false;
                }.bind(this)).catch(function(err) {
                    detachedSheets.forEach(function (item) {
                            if (item.nextSibling && item.nextSibling.parentNode === head) {
                                head.insertBefore(item.element, item.nextSibling);
                            } else {
                                head.appendChild(item.element);
                            }
                    });
                    if (offscreenContainer.parentNode) offscreenContainer.remove();
                    if (pdfWindow) pdfWindow.close();
                    this.isExporting = false;
                    
                    console.error('Gagal membuat PDF:', err);
                    alert('Gagal mengunduh PDF struktur organisasi. ' + (err.message || err));
                }.bind(this));
                }.bind(this)).catch(function(err) {
                    detachedSheets.forEach(function (item) {
                        if (item.nextSibling && item.nextSibling.parentNode === head) {
                            head.insertBefore(item.element, item.nextSibling);
                        } else {
                            head.appendChild(item.element);
                        }
                    });
                    if (offscreenContainer.parentNode) offscreenContainer.remove();
                    if (pdfWindow) pdfWindow.close();
                    this.isExporting = false;
                    console.error('Gagal memuat pustaka ekspor PDF:', err);
                    alert('Pustaka ekspor PDF gagal dimuat. Periksa koneksi internet lalu coba lagi.');
                }.bind(this));
            },





            toggleFullscreen: function () {

                var el = this.$refs.modal;
                if (this.isFullscreen) {
                    this.exitFullscreen();
                } else {
                    if (el.requestFullscreen) el.requestFullscreen();
                    else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
                }
            },
            exitFullscreen: function () {
                if (document.exitFullscreen) document.exitFullscreen();
                else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
            },
            init: function () {
                var self = this;
                var onFsChange = function () {
                    self.isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement);
                    self.$nextTick(function () {
                        // Beri jeda kecil agar browser menyelesaikan animasi/transisi resize ke fullscreen
                        setTimeout(function () {
                            self.recalcFitScale();
                        }, 150);
                    });
                };
                document.addEventListener('fullscreenchange', onFsChange);
                document.addEventListener('webkitfullscreenchange', onFsChange);
            }

        };
    });
});
</script>

<script>
(function () {
    var treeData    = {!! json_encode($tree) !!};
    var storageBase = '/storage';
    var defaultPhoto = '/img/meta.webp';


    function buildNode(node) {
        var li = document.createElement('li');
        var hasChildren = Array.isArray(node.children) && node.children.length > 0;
        li.className = 'oc-item' + (hasChildren ? ' has-children' : '');

        var lv = parseInt(node.level) || 5;
        var lvClass = lv >= 1 && lv <= 4 ? 'oc-lv' + lv : 'oc-lv5';
        var photo = node.photo ? storageBase + '/' + node.photo : defaultPhoto;

        var card = document.createElement('div');
        card.className = 'oc-card ' + lvClass;

        var imgWrap = document.createElement('div');
        imgWrap.className = 'oc-photo';
        imgWrap.style.backgroundImage = 'url("' + photo + '")';
        imgWrap.style.backgroundSize = 'cover';
        imgWrap.style.backgroundPosition = 'top center';
        imgWrap.style.backgroundColor = '#f1f5f9';

        // Preload image to trigger fallback if file is missing/broken on server (HTTP 404)
        if (node.photo) {
            var imgCheck = new Image();
            imgCheck.onerror = function() {
                imgWrap.style.backgroundImage = 'url("' + defaultPhoto + '")';
            };
            imgCheck.src = photo;
        }
        var nameEl = document.createElement('div');
        nameEl.className = 'oc-name';
        nameEl.title = node.name;
        nameEl.textContent = node.name;

        var posEl = document.createElement('div');
        posEl.className = 'oc-pos';
        posEl.title = node.position || '';
        posEl.textContent = node.position || '';

        card.appendChild(imgWrap);
        card.appendChild(nameEl);
        card.appendChild(posEl);
        li.appendChild(card);

        if (hasChildren) {
            var ul = document.createElement('ul');
            ul.className = 'oc-children';
            node.children.forEach(function (child) {
                ul.appendChild(buildNode(child));
            });
            li.appendChild(ul);
        }

        return li;
    }

    window._ocRendered = false;
    window.renderOcTree = function () {
        var container = document.getElementById('oc-container');
        if (!container || !treeData || treeData.length === 0) return;
        container.innerHTML = '';
        treeData.forEach(function (rootNode) {
            container.appendChild(buildNode(rootNode));
        });
    };
}());
</script>
@endpush

