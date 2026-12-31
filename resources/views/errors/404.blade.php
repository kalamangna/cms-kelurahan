@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Halaman yang Anda buka tidak ditemukan atau telah dipindahkan pada portal resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '. Cek beranda.')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="bg-slate-50 dark:bg-slate-950 min-h-[65dvh] flex items-center py-16 md:py-24">
    <div class="max-w-xl mx-auto px-4 sm:px-6 text-center">
        <p class="text-5xl sm:text-6xl font-heading font-black text-primary-600 dark:text-primary-400 tracking-tight mb-3">404</p>
        <h1 class="text-2xl sm:text-3xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3">
            Halaman Tidak Ditemukan
        </h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 mb-8">
            Alamat yang dibuka tidak tersedia atau sudah dipindahkan.
        </p>

        <div class="flex flex-col sm:flex-row justify-center items-center gap-3">
            <a href="/"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                <i class="fa-solid fa-house text-sm" aria-hidden="true"></i>
                Kembali ke Beranda
            </a>
            <a href="/cari"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-800 text-sm font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                Cari Halaman
            </a>
        </div>
    </div>
</div>
@endsection
