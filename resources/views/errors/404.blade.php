@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan | Kelurahan ' . ($site_settings['village_name'] ?? ''))

@section('content')
<div class="bg-slate-50 dark:bg-slate-950 min-h-[70vh] flex items-center py-16 md:py-24">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        {{-- Visual Illustration --}}
        <div class="relative inline-flex items-center justify-center mb-8">
            <div class="absolute inset-0 bg-primary-500/10 rounded-full blur-2xl w-48 h-48 -translate-x-1/2 -translate-y-1/2 left-1/2 top-1/2"></div>
            <span class="text-8xl md:text-9xl font-heading font-black text-primary-600/20 dark:text-primary-400/20 tracking-tighter">404</span>
            <div class="absolute inset-0 flex items-center justify-center">
                <i class="fa-solid fa-compass-slash text-primary-600 dark:text-primary-400 text-5xl md:text-6xl animate-bounce"></i>
            </div>
        </div>

        {{-- Heading & Message --}}
        <h1 class="text-3xl md:text-4xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-4">
            Halaman Tidak Ditemukan
        </h1>
        <p class="text-slate-500 dark:text-slate-400 text-base md:text-lg max-w-xl mx-auto leading-relaxed mb-10 font-medium">
            Halaman yang Anda tuju tidak tersedia atau telah dipindahkan. Kembali ke beranda atau pilih menu utama Kelurahan {{ $site_settings['village_name'] ?? '' }}.
        </p>

        {{-- Action Buttons --}}
        <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mb-16">
            <a href="/" 
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold px-8 py-4 rounded-2xl transition duration-300 shadow-lg shadow-primary-600/20 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                <i class="fa-solid fa-house text-sm"></i>
                Kembali ke Beranda
            </a>
            <a href="/berita" 
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-800 font-bold px-8 py-4 rounded-2xl transition duration-300 shadow-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                <i class="fa-solid fa-newspaper text-sm text-primary-600 dark:text-primary-400"></i>
                Baca Berita Kelurahan
            </a>
            <a href="/kontak"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-800 font-bold px-8 py-4 rounded-2xl transition duration-300 shadow-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                <i class="fa-solid fa-envelope text-sm text-primary-600 dark:text-primary-400"></i>
                Hubungi Kami
            </a>
        </div>

        {{-- Helpful Links --}}
        <div class="border-t border-slate-200 dark:border-slate-800 pt-8 max-w-lg mx-auto">
            <p class="text-xs font-black uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-4">Mungkin Anda Mencari:</p>
            <div class="grid grid-cols-2 gap-3 text-sm text-slate-600 dark:text-slate-300 font-semibold">
                <a href="/layanan" class="hover:text-primary-600 dark:hover:text-primary-400 transition flex items-center justify-center gap-1.5 rounded-lg py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <i class="fa-solid fa-hand-holding-hand text-xs text-primary-500 dark:text-primary-400"></i> Layanan Publik
                </a>
                <a href="/statistik" class="hover:text-primary-600 dark:hover:text-primary-400 transition flex items-center justify-center gap-1.5 rounded-lg py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <i class="fa-solid fa-chart-simple text-xs text-primary-500 dark:text-primary-400"></i> Statistik Wilayah
                </a>
                <a href="/publikasi" class="hover:text-primary-600 dark:hover:text-primary-400 transition flex items-center justify-center gap-1.5 rounded-lg py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <i class="fa-solid fa-book-open text-xs text-primary-500 dark:text-primary-400"></i> Publikasi Data
                </a>
                <a href="/dataset" class="hover:text-primary-600 dark:hover:text-primary-400 transition flex items-center justify-center gap-1.5 rounded-lg py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <i class="fa-solid fa-database text-xs text-primary-500 dark:text-primary-400"></i> Open Data
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
