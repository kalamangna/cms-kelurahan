@extends('layouts.app')

@section('title', 'Arsip Dokumen | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Arsip produk hukum, peraturan, keputusan lurah, serta dokumen informasi publik resmi yang dapat diunduh dari Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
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
                        <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-500 dark:text-slate-400">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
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
                        <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-500 dark:text-slate-400">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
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
                        <div class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-slate-500 dark:text-slate-400">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 mt-4 pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 cursor-pointer">
                    <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
                @if($hasActiveFilter)
                    <a href="{{ route('documents.index') }}"
                       class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                        <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>

        {{-- ─── List Card ─── --}}
        @forelse($documents as $doc)
        @php
            $ext = $doc->file_extension;
            $fileStyle = $doc->file_style;
            $fileUrl = $doc->file ? asset('storage/' . $doc->file) : null;
        @endphp
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-6 bg-white dark:bg-slate-900 rounded-2xl p-5 sm:p-6 mb-4 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 hover:border-primary-300 dark:hover:border-primary-700 transition-colors duration-200">

            {{-- Ikon file --}}
            <div class="flex-shrink-0 w-12 h-12 sm:w-14 sm:h-14 rounded-2xl {{ $fileStyle['bg'] }} {{ $fileStyle['text'] }} flex items-center justify-center text-xl sm:text-2xl shadow-xs border border-black/5 dark:border-white/10">
                <i class="fa-solid {{ $fileStyle['icon'] }}" aria-hidden="true"></i>
            </div>

            {{-- Konten tengah --}}
            <div class="flex-1 min-w-0">
                @if($doc->category_label || ($doc->information_classification_label && $doc->classification_badge_class))
                <div class="flex flex-wrap items-center gap-1.5 mb-2">
                    @if($doc->category_label)
                        <span class="inline-flex items-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-[11px] font-bold px-2.5 py-0.5 rounded-lg">
                            {{ $doc->category_label }}
                        </span>
                    @endif
                    @if($doc->information_classification_label && $doc->classification_badge_class)
                        <span class="inline-flex items-center {{ $doc->classification_badge_class }} border text-[11px] font-bold px-2.5 py-0.5 rounded-lg">
                            {{ $doc->information_classification_label }}
                        </span>
                    @endif
                </div>
                @endif

                <h3 class="text-lg sm:text-xl font-heading font-extrabold tracking-tight text-slate-900 dark:text-slate-100 leading-snug break-words mb-1.5">
                    {{ $doc->title }}
                </h3>

                @if($doc->document_number)
                    <p class="text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">Nomor {{ $doc->document_number }}</p>
                @endif

                @if($doc->description)
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-2 max-w-2xl mb-2.5">{{ $doc->description }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-slate-500 dark:text-slate-400 text-xs font-medium">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-regular fa-calendar text-slate-500 dark:text-slate-400" aria-hidden="true"></i>
                        @if($doc->published_date)
                            Ditetapkan {{ $doc->published_date->locale('id')->translatedFormat('d M Y') }}
                        @else
                            Diunggah {{ $doc->created_at->locale('id')->translatedFormat('d M Y') }}
                        @endif
                    </span>
                    @if($doc->year)
                        <span>&bull; Tahun {{ $doc->year }}</span>
                    @endif
                    @if($doc->file)
                        <span>&bull; {{ strtoupper($ext) }}@if($doc->formatted_file_size) ({{ $doc->formatted_file_size }})@endif</span>
                    @endif
                </div>
            </div>

            {{-- Tombol aksi --}}
            @if($fileUrl)
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-shrink-0 w-full sm:w-auto pt-1 sm:pt-0">
                @if($ext === 'pdf')
                <a
                    href="{{ $fileUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 px-4 py-2.5 min-h-11 rounded-xl text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 whitespace-nowrap"
                >
                    <i class="fa-regular fa-eye text-xs" aria-hidden="true"></i>
                    <span>Lihat</span><span class="sr-only"> {{ $doc->title }}</span>
                </a>
                @endif
                <a
                    href="{{ $fileUrl }}"
                    class="inline-flex items-center justify-center gap-2 bg-slate-900 dark:bg-slate-700 hover:bg-primary-600 dark:hover:bg-primary-600 text-white px-5 py-2.5 min-h-11 rounded-xl text-xs font-bold transition active:scale-95 shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 whitespace-nowrap"
                    target="_blank"
                    rel="noopener noreferrer"
                    download
                >
                    <i class="fa-solid fa-download text-xs" aria-hidden="true"></i>
                    <span>Unduh</span><span class="sr-only"> {{ $doc->title }}</span>
                </a>
            </div>
            @endif
        </div>
        @empty
        <div class="py-8">
            <x-empty-state
                icon="fa-solid fa-folder-open"
                :title="$hasActiveFilter ? 'Dokumen tidak ditemukan' : 'Belum ada dokumen tersedia'"
                :actionLabel="$hasActiveFilter ? 'Hapus Filter' : 'Ajukan Informasi'"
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
                <i class="fa-solid fa-file-signature text-xs" aria-hidden="true"></i>
                <span>Ajukan Informasi</span>
            </a>
        </div>
        @endif
    </div>
</div>
@endsection
