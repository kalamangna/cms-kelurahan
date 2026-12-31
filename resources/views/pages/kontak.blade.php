@extends('layouts.app')

@section('title', 'Kontak Kami | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Alamat kantor, jam operasional, nomor telepon, email, lokasi peta, dan kanal media sosial resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "GovernmentOffice",
    "@@id": "{{ url('/kontak') }}#governmentoffice",
    "name": "Kantor Kelurahan {{ $site_settings['village_name'] ?? 'Website Kelurahan' }}",
    "url": "{{ url('/kontak') }}",
    "logo": {
        "@@type": "ImageObject",
        "url": "{{ asset('img/sinjai.webp') }}"
    },
    "image": "{{ asset('img/meta.webp') }}",
    "description": "Kantor pelayanan publik dan administrasi Pemerintah Kelurahan {{ $site_settings['village_name'] ?? '' }}.",
    "telephone": {!! json_encode($site_settings['village_phone'] ?? '') !!},
    "email": {!! json_encode($site_settings['village_email'] ?? '') !!},
    "address": {
        "@@type": "PostalAddress",
        "streetAddress": {!! json_encode($site_settings['village_address'] ?? '') !!},
        "addressLocality": {!! json_encode($site_settings['district_name'] ?? '') !!},
        "addressRegion": {!! json_encode(($site_settings['regency_name'] ?? '') . ', SULAWESI SELATAN') !!},@if(!empty($site_settings['village_postal_code']))
        "postalCode": {!! json_encode($site_settings['village_postal_code']) !!},@endif
        "addressCountry": "ID"
    }
    @if(!empty($site_settings['village_latitude']) && !empty($site_settings['village_longitude'])),
    "geo": {
        "@@type": "GeoCoordinates",
        "latitude": "{{ $site_settings['village_latitude'] }}",
        "longitude": "{{ $site_settings['village_longitude'] }}"
    }
    @endif
}
</script>
@endpush

@section('content')

{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Kontak"
    title="Kontak"
    highlight="Kami"
    :description="'Alamat kantor dan saluran komunikasi resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== MAIN LAYOUT ===================== --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">

            {{-- ========== LEFT: Info Kontak + Sosmed ========== --}}
            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-1 gap-4 md:gap-5 lg:gap-6">
                {{-- Alamat --}}
                <div class="flex items-start gap-5 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                    <div class="w-12 h-12 rounded-2xl bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-1">Alamat Kantor</p>
                        <p class="text-slate-800 dark:text-slate-200 font-semibold leading-relaxed text-sm">{{ implode(', ', array_filter([trim((string) ($site_settings['village_address'] ?? '')), !empty($site_settings['village_postal_code']) ? 'Kode Pos ' . trim((string) $site_settings['village_postal_code']) : ''])) ?: '-' }}</p>
                    </div>
                </div>

                {{-- Telepon / WA --}}
                <div class="flex items-start gap-5 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                    <div class="w-12 h-12 rounded-2xl bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-1">Telepon / WhatsApp</p>
                        @php
                            $phone = $site_settings['village_phone'] ?? '';
                            $waNumber = preg_replace('/[^0-9]/', '', $phone);
                            if (str_starts_with($waNumber, '0')) {
                                $waNumber = '62' . substr($waNumber, 1);
                            }
                        @endphp
                        @if($phone)
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer"
                           class="text-slate-800 dark:text-slate-200 font-semibold text-sm hover:text-primary-700 dark:hover:text-primary-400 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 inline-flex flex-wrap items-center gap-2 py-2 min-h-11 rounded-md px-1 -ml-1">
                            {{ $phone }}
                            <span class="inline-flex items-center gap-1 bg-emerald-100 dark:bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 rounded-full px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wide border border-emerald-200 dark:border-emerald-500/20">
                                <i class="fa-brands fa-whatsapp text-[10px]" aria-hidden="true"></i> Chat
                            </span>
                        </a>
                        @else
                        <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">-</p>
                        @endif
                    </div>
                </div>

                {{-- Email --}}
                <div class="flex items-start gap-5 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                    <div class="w-12 h-12 rounded-2xl bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-1">Email Resmi</p>
                        @if(!empty($site_settings['village_email']))
                        <a href="mailto:{{ $site_settings['village_email'] }}" class="text-slate-800 dark:text-slate-200 font-semibold text-sm hover:text-primary-700 dark:hover:text-primary-400 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 break-all inline-flex items-center py-2 min-h-11 rounded-md px-1 -ml-1">
                            {{ $site_settings['village_email'] }}
                        </a>
                        @else
                        <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">-</p>
                        @endif
                    </div>
                </div>

                {{-- Jam Operasional --}}
                <div class="flex items-start gap-5 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                    <div class="w-12 h-12 rounded-2xl bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-1">Jam Operasional Pelayanan</p>
                        <p class="text-slate-800 dark:text-slate-200 font-semibold text-sm">Senin – Jumat, 08.00 – 16.00 WITA</p>
                    </div>
                </div>
                </div>

                {{-- Social Media --}}
                <div class="bg-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-lg shadow-slate-900/40">
                    <h4 class="text-xs font-black uppercase tracking-widest text-primary-400 mb-6">Ikuti Media Sosial</h4>
                    <div class="flex flex-wrap gap-3">
                        @if(!empty($site_settings['social_facebook']))
                        <a href="{{ $site_settings['social_facebook'] }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center gap-2 min-h-11 bg-[#1877F2] hover:bg-[#0c59c2] border border-[#1877F2] text-white px-4 py-2.5 rounded-xl font-bold text-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 shadow-xs cursor-pointer">
                            <i class="fa-brands fa-facebook-f" aria-hidden="true"></i> Facebook
                        </a>
                        @else
                        <span aria-hidden="true" class="flex items-center gap-2 min-h-11 bg-white/5 border border-white/5 text-slate-500 px-4 py-2.5 rounded-xl font-bold text-sm cursor-not-allowed opacity-40 select-none" title="Belum diatur">
                            <i class="fa-brands fa-facebook-f" aria-hidden="true"></i> Facebook
                        </span>
                        @endif

                        @if(!empty($site_settings['social_instagram']))
                        <a href="{{ $site_settings['social_instagram'] }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center gap-2 min-h-11 bg-[#E1306C] hover:bg-[#ba2255] border border-[#E1306C] text-white px-4 py-2.5 rounded-xl font-bold text-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 shadow-xs cursor-pointer">
                            <i class="fa-brands fa-instagram" aria-hidden="true"></i> Instagram
                        </a>
                        @else
                        <span aria-hidden="true" class="flex items-center gap-2 min-h-11 bg-white/5 border border-white/5 text-slate-500 px-4 py-2.5 rounded-xl font-bold text-sm cursor-not-allowed opacity-40 select-none" title="Belum diatur">
                            <i class="fa-brands fa-instagram" aria-hidden="true"></i> Instagram
                        </span>
                        @endif

                        @if(!empty($site_settings['social_youtube']))
                        <a href="{{ $site_settings['social_youtube'] }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center gap-2 min-h-11 bg-[#FF0000] hover:bg-[#cc0000] border border-[#FF0000] text-white px-4 py-2.5 rounded-xl font-bold text-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 shadow-xs cursor-pointer">
                            <i class="fa-brands fa-youtube" aria-hidden="true"></i> YouTube
                        </a>
                        @else
                        <span aria-hidden="true" class="flex items-center gap-2 min-h-11 bg-white/5 border border-white/5 text-slate-500 px-4 py-2.5 rounded-xl font-bold text-sm cursor-not-allowed opacity-40 select-none" title="Belum diatur">
                            <i class="fa-brands fa-youtube" aria-hidden="true"></i> YouTube
                        </span>
                        @endif

                        @if(!empty($site_settings['social_tiktok']))
                        <a href="{{ $site_settings['social_tiktok'] }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center gap-2 min-h-11 bg-black hover:bg-slate-800 border border-white/15 text-white px-4 py-2.5 rounded-xl font-bold text-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 shadow-xs cursor-pointer">
                            <i class="fa-brands fa-tiktok" aria-hidden="true"></i> TikTok
                        </a>
                        @else
                        <span aria-hidden="true" class="flex items-center gap-2 min-h-11 bg-white/5 border border-white/5 text-slate-500 px-4 py-2.5 rounded-xl font-bold text-sm cursor-not-allowed opacity-40 select-none" title="Belum diatur">
                            <i class="fa-brands fa-tiktok" aria-hidden="true"></i> TikTok
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Link Pengaduan --}}
                <a href="/pengaduan" class="flex items-center gap-4 bg-primary-50 dark:bg-primary-950/40 hover:bg-primary-100/80 dark:hover:bg-primary-900/50 border border-primary-200/80 dark:border-primary-900/50 rounded-2xl p-6 transition-all duration-200 group active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <div class="w-12 h-12 rounded-2xl bg-primary-600 text-white flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-slate-900 dark:text-slate-100 font-extrabold text-sm">Punya pengaduan atau aspirasi?</p>
                        <p class="text-primary-700 dark:text-primary-400 text-xs font-semibold mt-0.5">Sampaikan melalui halaman Pengaduan</p>
                    </div>
                </a>
            </div>

            {{-- ========== RIGHT: Peta ========== --}}
            <div class="lg:sticky lg:top-24 self-start">
                <div class="rounded-3xl overflow-hidden shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 h-[340px] sm:h-[420px] md:h-[460px] lg:h-[min(600px,calc(100dvh-8rem))] relative bg-slate-100 dark:bg-slate-800">
                    @if(!empty($site_settings['village_name']))
                    <iframe
                        title="Peta lokasi kantor"
                        class="w-full h-full absolute inset-0 z-0 border-0 transition-all duration-500 dark:invert dark:hue-rotate-180 dark:opacity-90"
                        src="https://maps.google.com/maps?q=Kelurahan+{{ urlencode($site_settings['village_name']) }}+Kecamatan+{{ urlencode($site_settings['district_name'] ?? '') }}+Kabupaten+{{ urlencode($site_settings['regency_name'] ?? '') }}&z=12&output=embed"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                    @else
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-slate-500 dark:text-slate-400 p-6 text-center">
                        <i class="fa-solid fa-map-location-dot text-7xl mb-4 opacity-30" aria-hidden="true"></i>
                        <p class="font-bold text-slate-500 dark:text-slate-400">Peta belum dikonfigurasi</p>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tambahkan nama kelurahan di pengaturan untuk mengaktifkan peta.</p>
                    </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>
@endsection


