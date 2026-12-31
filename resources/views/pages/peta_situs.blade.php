@extends('layouts.app')

@section('title', 'Peta Situs | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Indeks lengkap halaman publik, kanal informasi, dokumen transparansi, serta layanan daring pada portal Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
<x-page-header
    breadcrumb="Peta Situs"
    title="Peta"
    highlight="Situs"
    :description="'Daftar seluruh halaman pada portal Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

@php
    $sections = [
        [
            'title' => 'Halaman Utama',
            'links' => [
                ['label' => 'Beranda', 'url' => url('/')],
                ['label' => 'Pencarian Global', 'url' => route('search.index')],
                ['label' => 'Peta Spasial', 'url' => url('/peta')],
            ],
        ],
        [
            'title' => 'Profil Kelurahan',
            'links' => [
                ['label' => 'Profil Kelurahan', 'url' => url('/profil')],
                ['label' => 'Aparatur Kelurahan', 'url' => url('/aparatur')],
                ['label' => 'Lembaga Kelurahan', 'url' => url('/lembaga')],
                ['label' => 'Potensi Kelurahan', 'url' => url('/potensi')],
            ],
        ],
        [
            'title' => 'Informasi Publik',
            'links' => [
                ['label' => 'Berita Kelurahan', 'url' => url('/berita')],
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => 'Agenda Kegiatan', 'url' => url('/agenda')],
                ['label' => 'Galeri Foto & Video', 'url' => url('/galeri')],
                ['label' => 'Arsip Dokumen', 'url' => url('/dokumen')],
                ['label' => 'PPID Pelaksana', 'url' => route('ppid.index')],
            ],
        ],
        [
            'title' => 'Transparansi',
            'links' => [
                ['label' => 'Statistik Kelurahan', 'url' => url('/statistik')],
                ['label' => 'Open Data', 'url' => url('/dataset')],
                ['label' => 'Publikasi Data', 'url' => url('/publikasi')],
            ],
        ],
        [
            'title' => 'Layanan dan Bantuan',
            'links' => [
                ['label' => 'Layanan Mandiri', 'url' => url('/layanan')],
                ['label' => 'Pengaduan Warga', 'url' => url('/pengaduan')],
                ['label' => 'Survei Kepuasan', 'url' => route('survei.index')],
                ['label' => 'Buku Tamu', 'url' => url('/buku-tamu')],
                ['label' => 'Tanya Jawab', 'url' => route('faq.index')],
                ['label' => 'Kontak Kami', 'url' => url('/kontak')],
                ['label' => 'Kebijakan Privasi', 'url' => route('privacy-policy')],
                ['label' => 'RSS Feed Berita', 'url' => route('feed')],
            ],
        ],
    ];
@endphp

<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($sections as $section)
                <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm">
                    <h2 class="text-base sm:text-lg font-heading font-black text-slate-900 dark:text-slate-100 mb-4 pb-3 border-b border-slate-100 dark:border-slate-800">
                        {{ $section['title'] }}
                    </h2>
                    <ul class="space-y-1">
                        @foreach($section['links'] as $link)
                            <li>
                                <a href="{{ $link['url'] }}"
                                   class="flex items-center justify-between gap-2 min-h-11 px-3 py-2 rounded-xl text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-primary-50 dark:hover:bg-primary-950/40 hover:text-primary-700 dark:hover:text-primary-300 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                    <span>{{ $link['label'] }}</span>
                                    <i class="fa-solid fa-arrow-right text-[11px] opacity-50" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
