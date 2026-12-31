@extends('layouts.app')

@section('title', 'Pengumuman Resmi | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Informasi resmi, surat edaran, jadwal pelayanan, serta pemberitahuan penting Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . ' untuk seluruh warga.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
@if(!$announcements->isEmpty())
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@graph": [
        @foreach($announcements as $idx => $ann)
        {
            "@type": "SpecialAnnouncement",
            "@id": "{{ url('/pengumuman') }}#announcement-{{ $ann->id }}",
            "name": {!! json_encode($ann->title) !!},
            "text": {!! json_encode(Str::limit(strip_tags($ann->content), 200)) !!},
            "datePosted": "{{ $ann->published_at?->toIso8601String() }}",
            "category": "Government",
            "publisher": {
                "@type": "GovernmentOrganization",
                "name": "Pemerintah Kelurahan {{ $site_settings['village_name'] ?? 'Website Kelurahan' }}",
                "url": "{{ url('/') }}"
            }
        }{{ $idx < count($announcements) - 1 ? ',' : '' }}
        @endforeach
    ]
}
</script>
@endif
@endpush

@section('content')

{{-- =========================================================
     HERO SECTION
     ========================================================= --}}
<x-page-header
    breadcrumb="Pengumuman"
    title="Pengumuman"
    highlight="Resmi"
    :description="'Informasi dan edaran resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- =========================================================
     STATS BAR
     ========================================================= --}}
<div class="bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <div class="flex flex-wrap items-center gap-6 text-sm text-slate-600 dark:text-slate-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block animate-pulse"></span>
                <span class="font-semibold text-slate-700 dark:text-slate-200">Diperbarui berkala</span>
            </div>
            <div class="flex items-center gap-2 font-medium">
                <i class="fa-solid fa-bullhorn text-amber-500" aria-hidden="true"></i>
                Total <span class="font-bold text-slate-900 dark:text-slate-100">{{ $announcements->total() }}</span> pengumuman
            </div>
        </div>
    </div>
</div>

{{-- =========================================================
     TIMELINE CONTENT
     ========================================================= --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">

        @forelse($announcements as $index => $announcement)

        {{-- Year / Month divider --}}
        @if($index === 0 || $announcement->published_at->format('Ym') !== $announcements[$index - 1]->published_at->format('Ym'))
        <div class="flex items-center gap-4 mb-8 {{ $index > 0 ? 'mt-14 md:mt-16' : '' }}">
            <div class="bg-slate-900 text-white text-xs font-black uppercase tracking-widest px-4 py-2 rounded-full shadow-sm">
                {{ $announcement->published_at->locale('id')->translatedFormat('F Y') }}
            </div>
            <div class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></div>
        </div>
        @endif

        {{-- ─── Timeline Item ─────────────────────────────────────── --}}
        <div class="relative flex gap-3 sm:gap-5 md:gap-8 mb-6 sm:mb-8 group">

            {{-- Timeline stem --}}
            @if(!$loop->last)
            <div class="absolute left-5 sm:left-6 md:left-7 top-12 sm:top-14 bottom-0 w-px bg-slate-200 dark:bg-slate-800 group-last:hidden -z-0"></div>
            @endif

            {{-- Icon dot --}}
            <div class="flex-shrink-0 w-10 h-10 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-2xl bg-primary-50 dark:bg-primary-950/40 border border-primary-100 dark:border-primary-900/50 flex items-center justify-center shadow-xs group-hover:bg-primary-600 group-hover:border-primary-600 transition-all duration-300 z-10">
                <i class="fa-solid fa-bullhorn text-primary-600 dark:text-primary-400 group-hover:text-white transition-colors duration-300 text-sm sm:text-base md:text-lg" aria-hidden="true"></i>
            </div>

            {{-- Card --}}
            <div class="flex-1 min-w-0 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 hover:shadow-xl hover:shadow-slate-200 dark:hover:shadow-slate-950 transition-all duration-300 overflow-hidden p-4 sm:p-6 md:p-7">
                
                {{-- Meta Info: Date Badge --}}
                <div class="mb-4">
                    <span class="inline-flex items-center gap-1.5 bg-primary-600 text-white text-xs font-bold px-3 py-1 rounded-xl shadow-xs">
                        {{ $announcement->published_at->locale('id')->translatedFormat('d F Y') }}
                    </span>
                </div>

                {{-- Title --}}
                <h2 class="text-xl md:text-2xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3 leading-snug group-hover:text-primary-700 dark:group-hover:text-primary-400 transition-colors duration-200">
                    {{ $announcement->title }}
                </h2>

                @if($announcement->photo)
                <div class="mb-4 rounded-xl overflow-hidden max-h-96">
                    <img src="{{ asset('storage/' . $announcement->photo) }}" alt="{{ $announcement->title }}" class="w-full h-auto object-cover rounded-xl" loading="lazy" decoding="async">
                </div>
                @endif

                {{-- Accordion Konten Pengumuman (Alpine.js) --}}
                <div x-data="{ open: false }" class="mt-2">
                    {{-- Toggle Button --}}
                    <div>
                        <button type="button" @click="open = !open"
                                :aria-expanded="open"
                                aria-controls="ann-content-{{ $announcement->id }}"
                                class="inline-flex items-center justify-center gap-1.5 text-xs font-bold px-4 py-2.5 min-h-11 rounded-lg transition-all duration-200 bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300 hover:bg-primary-100 dark:hover:bg-primary-900/50 active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900">
                            <span x-text="open ? 'Tutup' : 'Baca Selengkapnya'"></span>
                            <i class="fa-solid transition-transform duration-200 text-[10px]"
                               :class="open ? 'fa-chevron-up' : 'fa-chevron-down'" aria-hidden="true"></i>
                        </button>
                    </div>

                    {{-- Full Content --}}
                    <div id="ann-content-{{ $announcement->id }}"
                         x-show="open"
                         x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 transform -translate-y-1"
                         x-transition:enter-end="opacity-100 transform translate-y-0"
                         class="prose prose-sm sm:prose-base prose-emerald dark:prose-invert max-w-prose text-slate-700 dark:text-slate-300 mt-5 pt-5 border-t border-slate-100 dark:border-slate-800 leading-relaxed">
                        {!! \App\Support\HtmlSanitizer::sanitize($announcement->content) !!}
                    </div>
                </div>

            </div>
        </div>

        @empty
        {{-- Empty state --}}
        <div class="py-8">
            <x-empty-state
                icon="fa-solid fa-bullhorn"
                title="Belum Ada Pengumuman Resmi"
            />
        </div>
        @endforelse

        {{-- ─── Pagination ──────────────────────────────────────────── --}}
        @if($announcements->hasPages())
        <div class="mt-12 md:mt-16 flex justify-center">
            {{ $announcements->links() }}
        </div>
        @endif

    </div>
</div>

@endsection
