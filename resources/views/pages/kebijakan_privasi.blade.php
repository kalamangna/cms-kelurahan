@extends('layouts.app')

@section('title', 'Kebijakan Privasi | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Penjelasan pengumpulan, pemanfaatan, penyimpanan, dan perlindungan data pribadi warga pada portal layanan digital Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Kebijakan Privasi"
    title="Kebijakan"
    highlight="Privasi"
    :description="'Standar perlindungan data pribadi warga Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== KONTEN UTAMA ===================== --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20 space-y-6">

        <section class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800">
            <h2 class="text-xl md:text-2xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3">
                1. Komitmen Perlindungan Data Pribadi
            </h2>
            <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                Pemerintah Kelurahan {{ $site_settings['village_name'] ?? '' }} mengelola portal ini sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi dan Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik.
            </p>
        </section>

        <section class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800">
            <h2 class="text-xl md:text-2xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3">
                2. Jenis Data yang Dikelola
            </h2>
            <ul class="space-y-2.5 text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed list-disc pl-5">
                <li>Data identitas dan berkas persyaratan pada formulir Layanan Mandiri.</li>
                <li>Data pelapor dan rincian laporan pada Pengaduan serta isian Buku Tamu.</li>
                <li>Statistik kunjungan gabungan tanpa identitas pribadi pengunjung.</li>
            </ul>
        </section>

        <section class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800">
            <h2 class="text-xl md:text-2xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3">
                3. Larangan Publikasi Data Sensitif
            </h2>
            <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                Portal kelurahan tidak mempublikasikan NIK, nomor Kartu Keluarga, nomor telepon pribadi, alamat detail rumah, maupun pindaian dokumen identitas warga pada berita, pengumuman, galeri, atau <a href="{{ route('documents.index') }}" class="text-primary-600 dark:text-primary-400 font-semibold hover:underline">Arsip Dokumen</a>.
            </p>
        </section>

        <section class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800">
            <h2 class="text-xl md:text-2xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3">
                4. Keamanan dan Penyimpanan Data
            </h2>
            <ul class="space-y-2.5 text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed list-disc pl-5">
                <li>Pertukaran data dilindungi enkripsi HTTPS dan header keamanan.</li>
                <li>Akses data permohonan surat dan pengaduan dibatasi hanya untuk petugas berwenang.</li>
                <li>Perubahan data dan aktivitas administratif dicatat dalam log audit sistem.</li>
            </ul>
        </section>

        <section class="bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800">
            <h2 class="text-xl md:text-2xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-3">
                5. Hak Warga dan Kanal Permintaan
            </h2>
            <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed mb-4">
                Warga berhak meminta klarifikasi, perbaikan, atau penghapusan data pribadi yang keliru tercantum pada konten publik melalui saluran resmi berikut:
            </p>
            <div class="space-y-2 text-sm text-slate-700 dark:text-slate-200 font-medium mb-6">
                @if(!empty($site_settings['village_email']))
                    <p>Email Resmi: <span class="font-bold">{{ $site_settings['village_email'] }}</span></p>
                @endif
                @if(!empty($site_settings['village_phone']))
                    <p>Telepon Resmi: <span class="font-bold">{{ $site_settings['village_phone'] }}</span></p>
                @endif
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('kontak') }}"
                   class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <i class="fa-solid fa-envelope text-xs" aria-hidden="true"></i>
                    <span>Hubungi Pemerintah Kelurahan</span>
                </a>
                <a href="{{ route('complaints.index') }}"
                   class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                    <i class="fa-solid fa-bullhorn text-xs" aria-hidden="true"></i>
                    <span>Sampaikan Pengaduan</span>
                </a>
            </div>
        </section>

    </div>
</div>
@endsection
