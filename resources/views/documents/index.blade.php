@extends('layouts.app')

@section('title', 'Arsip Dokumen | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Produk hukum, peraturan, keputusan, dan informasi publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
@php
    $hasActiveFilter = $search !== '' || $selectedCategory !== null || $selectedClassification !== null || $selectedYear !== null;
@endphp

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- HERO SECTION --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<x-page-header
    breadcrumb="Dokumen"
    title="Arsip"
    highlight="Dokumen"
    :description="'Produk hukum, peraturan, keputusan, dan informasi publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- KONTEN UTAMA --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">

        {{-- ─── Header & Ringkasan ─── --}}
        <div class="flex flex-col md:flex-row items-start md:items-end justify-between gap-4 mb-6 md:mb-8">
            <div>
                <h2 class="text-2xl md:text-3xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-1">Daftar Dokumen Publik</h2>
                <p class="text-slate-600 dark:text-slate-300 text-sm">
                    @if($search !== '')
                        Ditemukan <span class="text-primary-700 dark:text-primary-400 font-bold">{{ $documents->total() }}</span> dokumen untuk "<span class="font-bold text-slate-900 dark:text-slate-100">{{ $search }}</span>".
                    @else
                        <span class="text-primary-700 dark:text-primary-400 font-bold">{{ $documents->total() }}</span> dokumen tersedia.
                    @endif
                </p>
            </div>
        </div>

        {{-- ─── Form Filter & Pencarian ─── --}}
        <form action="{{ route('documents.index') }}" method="GET" class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-4 sm:p-6 mb-8 md:mb-10 shadow-sm border border-slate-200/80 dark:border-slate-800">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="lg:col-span-4">
                    <label for="doc-search" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Kata Kunci</label>
                    <input id="doc-search"
                           type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Keputusan Lurah Tahun 2026"
                           class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-base sm:text-sm transition">
                </div>

                <div class="lg:col-span-3">
                    <label for="doc-category" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Jenis Dokumen</label>
                    <div class="relative">
                        <select id="doc-category"
                                name="category"
                                class="w-full h-11 appearance-none pl-4 pr-10 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 text-base sm:text-sm transition">
                            <option value="">Semua Jenis</option>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" @selected($selectedCategory === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="doc-classification" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Klasifikasi Informasi</label>
                    <div class="relative">
                        <select id="doc-classification"
                                name="classification"
                                class="w-full h-11 appearance-none pl-4 pr-10 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 text-base sm:text-sm transition">
                            <option value="">Semua Klasifikasi</option>
                            @foreach($classifications as $key => $label)
                                <option value="{{ $key }}" @selected($selectedClassification === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <label for="doc-year" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Tahun</label>
                    <div class="relative">
                        <select id="doc-year"
                                name="year"
                                class="w-full h-11 appearance-none pl-4 pr-10 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 text-base sm:text-sm transition">
                            <option value="">Semua Tahun</option>
                            @foreach($availableYears as $yearOption)
                                <option value="{{ $yearOption }}" @selected($selectedYear === (int) $yearOption)>{{ $yearOption }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 mt-4 pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 cursor-pointer">
                    <i class="fa-solid fa-filter text-xs"></i>
                    <span>Filter</span>
                </button>
                @if($hasActiveFilter)
                    <a href="{{ route('documents.index') }}"
                       class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>

        {{-- ─── List Card ─── --}}
        @forelse($documents as $doc)
        @php
            $ext = $doc->file ? strtolower(pathinfo($doc->file, PATHINFO_EXTENSION)) : 'file';
            $iconMap = [
                'pdf'  => ['icon' => 'fa-file-pdf',  'bg' => 'bg-red-50 dark:bg-red-500/10',    'text' => 'text-red-600 dark:text-red-400',    'badge' => 'bg-red-100/80 dark:bg-red-500/10 text-red-800 dark:text-red-300 border-red-200/60 dark:border-red-500/20'],
                'doc'  => ['icon' => 'fa-file-word',  'bg' => 'bg-blue-50 dark:bg-blue-500/10',   'text' => 'text-blue-600 dark:text-blue-400',   'badge' => 'bg-blue-100/80 dark:bg-blue-500/10 text-blue-800 dark:text-blue-300 border-blue-200/60 dark:border-blue-500/20'],
                'docx' => ['icon' => 'fa-file-word',  'bg' => 'bg-blue-50 dark:bg-blue-500/10',   'text' => 'text-blue-600 dark:text-blue-400',   'badge' => 'bg-blue-100/80 dark:bg-blue-500/10 text-blue-800 dark:text-blue-300 border-blue-200/60 dark:border-blue-500/20'],
                'xls'  => ['icon' => 'fa-file-excel', 'bg' => 'bg-emerald-50 dark:bg-emerald-500/10','text' => 'text-emerald-600 dark:text-emerald-400','badge' => 'bg-emerald-100/80 dark:bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 border-emerald-200/60 dark:border-emerald-500/20'],
                'xlsx' => ['icon' => 'fa-file-excel', 'bg' => 'bg-emerald-50 dark:bg-emerald-500/10','text' => 'text-emerald-600 dark:text-emerald-400','badge' => 'bg-emerald-100/80 dark:bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 border-emerald-200/60 dark:border-emerald-500/20'],
                'ppt'  => ['icon' => 'fa-file-powerpoint', 'bg' => 'bg-orange-50 dark:bg-orange-500/10', 'text' => 'text-orange-600 dark:text-orange-400', 'badge' => 'bg-orange-100/80 dark:bg-orange-500/10 text-orange-800 dark:text-orange-300 border-orange-200/60 dark:border-orange-500/20'],
                'pptx' => ['icon' => 'fa-file-powerpoint', 'bg' => 'bg-orange-50 dark:bg-orange-500/10', 'text' => 'text-orange-600 dark:text-orange-400', 'badge' => 'bg-orange-100/80 dark:bg-orange-500/10 text-orange-800 dark:text-orange-300 border-orange-200/60 dark:border-orange-500/20'],
                'zip'  => ['icon' => 'fa-file-zipper','bg' => 'bg-amber-50 dark:bg-amber-500/10', 'text' => 'text-amber-600 dark:text-amber-400', 'badge' => 'bg-amber-100/80 dark:bg-amber-500/10 text-amber-800 dark:text-amber-300 border-amber-200/60 dark:border-amber-500/20'],
            ];
            $fileStyle = $iconMap[$ext] ?? ['icon' => 'fa-file-lines', 'bg' => 'bg-slate-100 dark:bg-slate-800', 'text' => 'text-slate-600 dark:text-slate-400', 'badge' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'];

            $classificationBadgeMap = [
                'berkala' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-500/20',
                'serta_merta' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-500/20',
                'setiap_saat' => 'bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-200/80 dark:border-sky-500/20',
            ];
            $classificationBadge = $classificationBadgeMap[$doc->information_classification] ?? null;
        @endphp
        <div class="group flex flex-col sm:flex-row items-start sm:items-center gap-6 bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-6 md:p-7 mb-4 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 hover:border-primary-300 dark:hover:border-primary-700 hover:shadow-xl hover:shadow-slate-300/60 dark:hover:shadow-slate-950 hover:-translate-y-1 transition-all duration-300">

            {{-- Ikon file --}}
            <div class="flex-shrink-0 w-14 h-14 md:w-16 md:h-16 rounded-2xl {{ $fileStyle['bg'] }} {{ $fileStyle['text'] }} flex items-center justify-center text-2xl shadow-xs border border-black/5 dark:border-white/10">
                <i class="fa-solid {{ $fileStyle['icon'] }}"></i>
            </div>

            {{-- Konten tengah --}}
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 {{ $fileStyle['badge'] }} border text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                        <i class="fa-solid fa-file text-xs"></i>
                        {{ strtoupper($ext) }}
                    </span>
                    @if($doc->category_label)
                        <span class="inline-flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                            {{ $doc->category_label }}
                        </span>
                    @endif
                    @if($doc->information_classification_label && $classificationBadge)
                        <span class="inline-flex items-center gap-1.5 {{ $classificationBadge }} border text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                            {{ $doc->information_classification_label }}
                        </span>
                    @endif
                    @if($doc->year)
                        <span class="inline-flex items-center gap-1.5 bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300 border border-primary-200/70 dark:border-primary-800/60 text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                            {{ $doc->year }}
                        </span>
                    @endif
                </div>
                <h3 class="text-xl md:text-2xl font-heading font-extrabold tracking-tight text-slate-900 dark:text-slate-100 group-hover:text-primary-700 dark:group-hover:text-primary-400 transition-colors duration-200 leading-snug break-words mb-2">
                    {{ $doc->title }}
                </h3>
                @if($doc->document_number)
                    <p class="text-xs font-bold text-slate-600 dark:text-slate-400 mb-2">Nomor {{ $doc->document_number }}</p>
                @endif
                @if($doc->description)
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-2 max-w-2xl mb-3">{{ $doc->description }}</p>
                @endif
                <div class="flex items-center gap-2 text-slate-500 dark:text-slate-400 text-xs font-medium">
                    <i class="fa-regular fa-calendar text-slate-400 dark:text-slate-500 text-xs"></i>
                    @if($doc->published_date)
                        <span>Ditetapkan {{ $doc->published_date->locale('id')->translatedFormat('d F Y') }}</span>
                    @else
                        <span>Diunggah {{ $doc->created_at->locale('id')->translatedFormat('d F Y') }}</span>
                    @endif
                </div>
            </div>

            {{-- Tombol download --}}
            @if($doc->file)
            <div class="flex-shrink-0 w-full sm:w-auto pt-2 sm:pt-0">
                <a
                    href="{{ asset('storage/' . $doc->file) }}"
                    class="inline-flex items-center justify-center gap-2.5 bg-slate-900 dark:bg-slate-700 hover:bg-primary-600 dark:hover:bg-primary-500 text-white px-6 py-3 min-h-11 rounded-xl text-sm font-bold transition-all duration-200 shadow-sm active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900 w-full sm:w-auto whitespace-nowrap"
                    target="_blank"
                    rel="noopener noreferrer"
                    download
                >
                    <i class="fa-solid fa-download text-xs"></i>
                    <span>Unduh Dokumen</span>
                </a>
            </div>
            @endif
        </div>
        @empty
        <div class="py-8">
            <x-empty-state
                icon="fa-solid fa-folder-open"
                :title="$hasActiveFilter ? 'Dokumen tidak ditemukan' : 'Belum ada dokumen tersedia'"
                :actionLabel="$hasActiveFilter ? 'Reset' : 'Ajukan Informasi'"
                :actionHref="$hasActiveFilter ? route('documents.index') : route('ppid.index')"
            />
        </div>
        @endforelse

        {{-- ─── Paginasi ─── --}}
        @if($documents->hasPages())
        <div class="mt-12 md:mt-16 flex justify-center">
            {{ $documents->links() }}
        </div>
        @endif

        @if($documents->isNotEmpty())
        <div class="mt-10 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm">
            <p class="text-sm text-slate-600 dark:text-slate-300 font-medium">
                Dokumen yang dicari belum tersedia?
            </p>
            <a href="{{ route('ppid.index') }}"
               class="inline-flex items-center justify-center gap-2 min-h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 shrink-0">
                <i class="fa-solid fa-file-signature text-xs"></i>
                <span>Ajukan Informasi</span>
            </a>
        </div>
        @endif
    </div>
</div>
@endsection
