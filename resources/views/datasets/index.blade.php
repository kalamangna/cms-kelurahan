@extends('layouts.app')

@section('title', 'Open Data | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Katalog dataset terbuka dalam format tabel, CSV, dan Excel untuk mendukung transparansi dan analisis publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
{{-- ═══════════════════════════════════════════════════════
     DARK HERO
═══════════════════════════════════════════════════════ --}}
<x-page-header
    breadcrumb="Open Data"
    title="Open"
    highlight="Data"
    :description="'Katalog dataset terbuka untuk transparansi dan analisis publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ═══════════════════════════════════════════════════════
     MAIN CONTENT
═══════════════════════════════════════════════════════ --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">
        <div class="bg-white dark:bg-slate-900 rounded-3xl md:rounded-3xl shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 overflow-hidden">
            {{-- Header Toolbar --}}
            <div class="p-5 sm:p-6 md:p-8 lg:p-10 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center gap-6 bg-slate-50/50 dark:bg-slate-800/30 text-center md:text-left">
                <div>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">Katalog Dataset</h2>
                    <p class="text-slate-500 dark:text-slate-400 font-medium text-sm mt-1">Total {{ $datasets->total() }} dataset.</p>
                </div>
                <form action="/dataset" method="GET" class="relative w-full md:w-72 lg:w-96 shrink-0">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari dataset" aria-label="Cari dataset" class="w-full pl-12 pr-4 py-3.5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-slate-700 dark:text-slate-100 placeholder-slate-500 dark:placeholder-slate-400 shadow-xs text-base sm:text-sm">
                    <button type="submit" class="absolute left-1 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-primary-600 transition cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-xl" aria-label="Cari Dataset">
                        <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[600px] lg:min-w-0">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                            <th scope="col" class="px-4 sm:px-6 lg:px-8 py-4 sm:py-5 font-black text-slate-500 dark:text-slate-400 text-[11px] uppercase tracking-widest">Dataset & Deskripsi</th>
                            <th scope="col" class="px-4 sm:px-6 lg:px-8 py-4 sm:py-5 font-black text-slate-500 dark:text-slate-400 text-[11px] uppercase tracking-widest">Tahun</th>
                            <th scope="col" class="px-4 sm:px-6 lg:px-8 py-4 sm:py-5 font-black text-slate-500 dark:text-slate-400 text-[11px] uppercase tracking-widest text-right">Unduh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($datasets as $dataset)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition duration-200">
                            <td class="px-4 sm:px-6 lg:px-8 py-5 sm:py-6 lg:py-7">
                                <div class="font-heading font-black tracking-tight text-lg sm:text-xl lg:text-2xl text-slate-900 dark:text-slate-100 mb-1.5">{{ $dataset->title }}</div>
                                <div class="text-sm text-slate-600 dark:text-slate-300 max-w-xl leading-relaxed font-medium">{{ $dataset->description }}</div>
                            </td>
                            <td class="px-4 sm:px-6 lg:px-8 py-5 sm:py-6 lg:py-7">
                                <span class="px-3.5 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-extrabold text-[11px] tracking-widest uppercase border border-slate-200 dark:border-slate-700">{{ $dataset->year }}</span>
                            </td>
                            <td class="px-4 sm:px-6 lg:px-8 py-5 sm:py-6 lg:py-7 text-right">
                                <div class="flex justify-end gap-2.5">
                                    @php
                                        $key = $dataset->id ?: ($dataset->slug ?: 'penduduk');

                                        $csvUrl = ($dataset->file_csv && $dataset->file_csv !== 'dynamic') 
                                            ? asset('storage/' . $dataset->file_csv)
                                            : route('datasets.download', ['type' => $key]);

                                        $xlsxUrl = ($dataset->file_xlsx && $dataset->file_xlsx !== 'dynamic') 
                                            ? asset('storage/' . $dataset->file_xlsx)
                                            : route('datasets.download', ['type' => $key . '-xlsx']);
                                    @endphp

                                    <a href="{{ $csvUrl }}" class="inline-flex items-center gap-2 bg-emerald-600 text-white px-4 py-2.5 min-h-11 rounded-xl text-xs font-bold hover:bg-emerald-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 transition-all duration-200 shadow-xs cursor-pointer" title="Unduh CSV">
                                        <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                                        CSV<span class="sr-only"> {{ $dataset->title }}</span>
                                    </a>
                                    <a href="{{ $xlsxUrl }}" class="inline-flex items-center gap-2 bg-sky-600 text-white px-4 py-2.5 min-h-11 rounded-xl text-xs font-bold hover:bg-sky-700 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 transition-all duration-200 shadow-xs cursor-pointer" title="Unduh XLSX">
                                        <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                                        XLSX<span class="sr-only"> {{ $dataset->title }}</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="py-6">
                                <x-empty-state
                                    icon="fa-solid fa-database"
                                    :title="request()->filled('search') ? 'Dataset Tidak Ditemukan' : 'Belum Ada Dataset Publik'"
                                    :actionLabel="request()->filled('search') ? 'Lihat Semua Dataset' : null"
                                    :actionHref="request()->filled('search') ? url('/dataset') : null"
                                />
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($datasets->hasPages())
            <div class="p-5 sm:p-8 md:p-12 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                {{ $datasets->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
