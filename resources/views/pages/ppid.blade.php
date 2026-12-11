@extends('layouts.app')

@section('title', 'PPID Pelaksana | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Informasi layanan PPID Pelaksana dan klasifikasi informasi publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
<x-page-header
    breadcrumb="PPID"
    title="PPID"
    highlight="Pelaksana"
    :description="'Layanan keterbukaan informasi publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 space-y-8">

        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
            <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100 mb-3">
                Pejabat Pengelola Informasi dan Dokumentasi
            </h2>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                Pemerintah Kelurahan {{ $site_settings['village_name'] ?? '' }} menyelenggarakan pelayanan informasi publik berdasarkan Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik, Peraturan Pemerintah Nomor 61 Tahun 2010, serta Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
            </p>
        </section>

        <section class="space-y-4">
            <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100">
                Klasifikasi Informasi Publik
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-900 mb-3">
                            Pasal 9 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi Berkala
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Informasi yang wajib disediakan dan diumumkan secara berkala paling sedikit setiap enam bulan sekali, seperti profil kelurahan, publikasi data, dan ringkasan kegiatan.
                        </p>
                    </div>
                    <a href="{{ route('documents.index', ['classification' => 'berkala']) }}" class="inline-flex items-center gap-2 min-h-10 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Lihat Informasi Berkala</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-100 dark:border-amber-900 mb-3">
                            Pasal 10 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi Serta-Merta
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Informasi yang dapat mengancam hajat hidup orang banyak dan ketertiban umum, seperti peringatan dini bencana, kondisi darurat, dan gangguan layanan mendesak.
                        </p>
                    </div>
                    <a href="{{ route('documents.index', ['classification' => 'serta_merta']) }}" class="inline-flex items-center gap-2 min-h-10 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Lihat Informasi Serta-Merta</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-100 dark:border-sky-900 mb-3">
                            Pasal 11 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi Setiap Saat
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Informasi yang wajib tersedia setiap saat bagi pemohon informasi publik, mencakup daftar peraturan, keputusan lurah, data statistik, dan rencana kerja.
                        </p>
                    </div>
                    <a href="{{ route('documents.index', ['classification' => 'setiap_saat']) }}" class="inline-flex items-center gap-2 min-h-10 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Lihat Informasi Setiap Saat</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-100 dark:border-rose-900 mb-3">
                            Pasal 17 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi yang Dikecualikan
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Informasi yang tidak dibuka untuk umum berdasarkan uji konsekuensi dan ketentuan hukum, meliputi data pribadi sensitif warga seperti NIK, nomor Kartu Keluarga, catatan medis, serta dokumen rahasia sesuai peraturan.
                        </p>
                    </div>
                    <a href="{{ route('privacy-policy') }}" class="inline-flex items-center gap-2 min-h-10 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Baca Kebijakan Privasi</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>
        </section>

        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100 mb-2">
                    Tata Cara Permohonan Informasi dan Keberatan
                </h2>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                    Pemohon berhak mengajukan permohonan informasi publik secara tertulis maupun daring. Petugas PPID memberikan tanggapan paling lambat sepuluh hari kerja sejak permohonan diterima lengkap dan dapat diperpanjang paling lama tujuh hari kerja. Apabila permohonan ditolak atau tidak ditanggapi, pemohon berhak mengajukan keberatan.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap gap-3">
                <a href="https://ppidkab.sinjaikab.go.id/"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <span>Ajukan di PPID Sinjai</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                </a>
                <a href="{{ url('/pengaduan') }}"
                   class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <span>Sampaikan Keberatan</span>
                </a>
                <a href="{{ url('/kontak') }}"
                   class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <span>Hubungi Petugas</span>
                </a>
            </div>
        </section>
    </div>
</div>
@endsection
