@extends('layouts.app')

@section('title', 'Kontak Kami | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Alamat kantor, jam operasional, nomor telepon, email, lokasi peta, dan kanal media sosial resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@php
    $officeFacility = $office_facility ?? null;
    $officeLat = is_numeric($officeFacility?->latitude)
        ? (float) $officeFacility->latitude
        : (is_numeric($site_settings['village_latitude'] ?? null) ? (float) $site_settings['village_latitude'] : null);
    $officeLng = is_numeric($officeFacility?->longitude)
        ? (float) $officeFacility->longitude
        : (is_numeric($site_settings['village_longitude'] ?? null) ? (float) $site_settings['village_longitude'] : null);
    $hasCoords = $officeLat !== null && $officeLng !== null;
    $mapVillageName = trim((string) ($site_settings['village_name'] ?? ''));
    $mapCleanVillage = trim((string) preg_replace('/^(?:Desa|Kelurahan)\s+/iu', '', $mapVillageName));
    $mapOfficeTitle = $mapCleanVillage !== '' ? "Kantor Kelurahan {$mapCleanVillage}" : 'Kantor Kelurahan';
    $mapRegionQuery = \App\Helpers\AddressHelper::formatRegion($site_settings);
    $mapStreet = trim((string) ($site_settings['village_address'] ?? ''));
    $googleMapsUrl = $hasCoords
        ? "https://www.google.com/maps/search/?api=1&query={$officeLat},{$officeLng}"
        : ($mapRegionQuery !== '' ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($mapRegionQuery) : null);
    $googleDirectionsUrl = $hasCoords
        ? "https://www.google.com/maps/dir/?api=1&destination={$officeLat},{$officeLng}"
        : ($mapRegionQuery !== '' ? 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($mapRegionQuery) : null);
@endphp

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "GovernmentOffice",
    "@@id": "{{ url('/kontak') }}#governmentoffice",
    "name": {!! json_encode($mapOfficeTitle) !!},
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
        "addressRegion": {!! json_encode(($site_settings['regency_name'] ?? '') . ', SULAWESI SELATAN') !!},@if(trim((string) ($site_settings['village_postal_code'] ?? '')) !== '')
        "postalCode": {!! json_encode(trim((string) $site_settings['village_postal_code'])) !!},@endif
        "addressCountry": "ID"
    }@if($googleMapsUrl),
    "hasMap": {!! json_encode($googleMapsUrl, JSON_UNESCAPED_SLASHES) !!}@endif
    @if($hasCoords),
    "geo": {
        "@@type": "GeoCoordinates",
        "latitude": "{{ $officeLat }}",
        "longitude": "{{ $officeLng }}"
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
    :description="'Alamat kantor, telepon, email, dan media sosial Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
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
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-400 mb-1">Alamat Kantor</p>
                        <address class="not-italic">
                            @if($mapStreet !== '')
                                <p class="text-slate-800 dark:text-slate-200 font-semibold leading-relaxed text-sm">{{ $mapStreet }}</p>
                                @if($mapRegionQuery !== '')
                                    <p class="text-slate-600 dark:text-slate-400 text-xs leading-relaxed mt-1">{{ $mapRegionQuery }}</p>
                                @endif
                            @else
                                <p class="text-slate-800 dark:text-slate-200 font-semibold leading-relaxed text-sm">{{ $mapRegionQuery ?: '-' }}</p>
                            @endif
                        </address>
                    </div>
                </div>

                {{-- Telepon / WA --}}
                <div class="flex items-start gap-5 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                    <div class="w-12 h-12 rounded-2xl bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-400 mb-1">Telepon / WhatsApp</p>
                        @php
                            $phone = trim((string) ($site_settings['village_phone'] ?? ''));
                            $waNumber = preg_replace('/[^0-9]/', '', $phone) ?? '';
                            if (str_starts_with($waNumber, '0')) {
                                $waNumber = '62' . substr($waNumber, 1);
                            }
                        @endphp
                        @if($phone !== '' && $waNumber !== '')
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer"
                           class="text-slate-800 dark:text-slate-200 font-semibold text-sm hover:text-primary-700 dark:hover:text-primary-400 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 inline-flex flex-wrap items-center gap-2 py-2 min-h-11 rounded-md px-1 -ml-1">
                            {{ $phone }}
                            <span class="inline-flex items-center gap-1 bg-emerald-100 dark:bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 rounded-full px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wide border border-emerald-200 dark:border-emerald-500/20">
                                <i class="fa-brands fa-whatsapp text-[10px]" aria-hidden="true"></i> Chat<span class="sr-only"> via WhatsApp (buka di tab baru)</span>
                            </span>
                        </a>
                        @elseif($phone !== '')
                        <p class="text-slate-800 dark:text-slate-200 font-semibold text-sm">{{ $phone }}</p>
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
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-400 mb-1">Email Resmi</p>
                        @php
                            $contactPageEmail = trim((string) ($site_settings['village_email'] ?? ''));
                        @endphp
                        @if($contactPageEmail !== '' && filter_var($contactPageEmail, FILTER_VALIDATE_EMAIL))
                        <a href="mailto:{{ $contactPageEmail }}" class="text-slate-800 dark:text-slate-200 font-semibold text-sm hover:text-primary-700 dark:hover:text-primary-400 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 break-all inline-flex items-center py-2 min-h-11 rounded-md px-1 -ml-1">
                            {{ $contactPageEmail }}
                        </a>
                        @elseif($contactPageEmail !== '')
                        <p class="text-slate-800 dark:text-slate-200 font-semibold text-sm break-all">{{ $contactPageEmail }}</p>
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
                        <p class="text-[11px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-400 mb-1">Jam Operasional</p>
                        <p class="text-slate-800 dark:text-slate-200 font-semibold text-sm">Senin – Jumat, 08.00 – 16.00 WITA</p>
                    </div>
                </div>
                </div>

                {{-- Social Media --}}
                @php
                    $activeSocials = array_values(array_filter([
                        !empty($site_settings['social_facebook']) ? ['label' => 'Facebook', 'url' => $site_settings['social_facebook'], 'icon' => 'fa-facebook-f', 'classes' => 'bg-[#1877F2] hover:bg-[#0c59c2] border-[#1877F2]'] : null,
                        !empty($site_settings['social_instagram']) ? ['label' => 'Instagram', 'url' => $site_settings['social_instagram'], 'icon' => 'fa-instagram', 'classes' => 'bg-[#E1306C] hover:bg-[#ba2255] border-[#E1306C]'] : null,
                        !empty($site_settings['social_youtube']) ? ['label' => 'YouTube', 'url' => $site_settings['social_youtube'], 'icon' => 'fa-youtube', 'classes' => 'bg-[#FF0000] hover:bg-[#cc0000] border-[#FF0000]'] : null,
                        !empty($site_settings['social_tiktok']) ? ['label' => 'TikTok', 'url' => $site_settings['social_tiktok'], 'icon' => 'fa-tiktok', 'classes' => 'bg-black hover:bg-slate-800 border-white/15'] : null,
                    ]));
                @endphp
                @if($activeSocials !== [])
                <div class="bg-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-lg shadow-slate-900/40">
                    <h2 class="text-xs font-black uppercase tracking-widest text-primary-400 mb-5">Ikuti Media Sosial</h2>
                    <div class="flex flex-wrap gap-3">
                        @foreach($activeSocials as $social)
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 min-h-11 border text-white px-4 py-2.5 rounded-xl font-bold text-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-all duration-200 shadow-xs {{ $social['classes'] }}">
                            <i class="fa-brands {{ $social['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $social['label'] }}</span>
                            <span class="sr-only"> (buka di tab baru)</span>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Link Pengaduan --}}
                <a href="/pengaduan" class="flex items-center gap-4 bg-primary-50 dark:bg-primary-950/40 hover:bg-primary-100/80 dark:hover:bg-primary-900/50 border border-primary-200/80 dark:border-primary-900/50 rounded-2xl p-5 sm:p-6 min-h-11 transition-all duration-200 group active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <div class="w-12 h-12 rounded-2xl bg-primary-600 text-white flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-slate-900 dark:text-slate-100 font-extrabold text-sm">Punya pengaduan atau aspirasi?</p>
                        <p class="text-primary-700 dark:text-primary-400 text-xs font-semibold mt-0.5">Kirim laporan lewat halaman Pengaduan</p>
                    </div>
                    <i class="fa-solid fa-chevron-right text-primary-700 dark:text-primary-400 text-xs flex-shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"></i>
                </a>
            </div>

            {{-- ========== RIGHT: Peta ========== --}}
            <div class="lg:sticky lg:top-24 self-start">
                <div class="rounded-3xl overflow-hidden shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <div class="h-[340px] sm:h-[420px] md:h-[460px] lg:h-[min(520px,calc(100dvh-13rem))] relative bg-slate-100 dark:bg-slate-800">
                        @if($hasCoords)
                            <div
                                id="contact-map"
                                role="region"
                                aria-label="Peta lokasi {{ $mapOfficeTitle }}"
                                class="w-full h-full relative z-0"
                            ></div>
                            <div id="contact-map-fallback" class="hidden absolute inset-0 flex-col items-center justify-center text-slate-600 dark:text-slate-300 p-6 text-center bg-slate-100 dark:bg-slate-800">
                                <i class="fa-solid fa-map-location-dot text-5xl mb-3 text-slate-400 dark:text-slate-500" aria-hidden="true"></i>
                                <p class="font-bold text-slate-700 dark:text-slate-200 text-sm">Peta gagal dimuat</p>
                                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Gunakan tombol di bawah untuk membuka lokasi di Google Maps.</p>
                            </div>
                        @else
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-slate-600 dark:text-slate-300 p-6 text-center">
                                <i class="fa-solid fa-map-location-dot text-6xl mb-4 text-slate-400 dark:text-slate-500 opacity-60" aria-hidden="true"></i>
                                <p class="font-bold text-slate-700 dark:text-slate-200">Peta interaktif belum tersedia</p>
                                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1 max-w-xs">Gunakan alamat kantor atau tombol di bawah untuk membuka lokasi di Google Maps.</p>
                            </div>
                        @endif
                    </div>

                    @if($googleMapsUrl)
                        <div class="p-4 sm:p-5 border-t border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">{{ $mapOfficeTitle }}</p>
                                @if($hasCoords)
                                    <p class="text-xs text-slate-600 dark:text-slate-400 tabular-nums mt-0.5" title="Koordinat lokasi kantor" aria-label="Koordinat lokasi {{ number_format($officeLat, 5) }}, {{ number_format($officeLng, 5) }}">{{ number_format($officeLat, 5) }}, {{ number_format($officeLng, 5) }}</p>
                                @elseif($mapRegionQuery !== '')
                                    <p class="text-xs text-slate-600 dark:text-slate-400 truncate mt-0.5">{{ $mapRegionQuery }}</p>
                                @endif
                            </div>
                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2 sm:shrink-0">
                                <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center justify-center gap-2 min-h-11 px-3 sm:px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold whitespace-nowrap transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-95">
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i>
                                    <span>{{ $hasCoords ? 'Buka Peta' : 'Cari Lokasi' }}</span>
                                    <span class="sr-only"> di Google Maps (buka di tab baru)</span>
                                </a>
                                <a href="{{ $googleDirectionsUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center justify-center gap-2 min-h-11 px-3 sm:px-4 py-2.5 rounded-xl bg-primary-700 hover:bg-primary-800 text-white text-xs font-bold whitespace-nowrap transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-95">
                                    <i class="fa-solid fa-diamond-turn-right text-xs" aria-hidden="true"></i>
                                    <span>Petunjuk Arah</span>
                                    <span class="sr-only"> di Google Maps (buka di tab baru)</span>
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@if($hasCoords)
@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<style>
    #contact-map .leaflet-popup-content {
        margin: 12px 16px;
    }
    html.dark #contact-map .leaflet-tile {
        filter: invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%);
    }
    html.dark #contact-map .leaflet-popup-content-wrapper,
    html.dark #contact-map .leaflet-popup-tip {
        background-color: #0f172a;
        color: #f1f5f9;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5), 0 4px 6px -2px rgba(0, 0, 0, 0.25);
    }
    html.dark #contact-map .leaflet-popup-close-button {
        color: #94a3b8;
    }
    html.dark #contact-map .leaflet-popup-close-button:hover {
        color: #f8fafc;
    }
    html.dark #contact-map .leaflet-bar,
    html.dark #contact-map .leaflet-bar a {
        background-color: #0f172a;
        color: #f1f5f9;
        border-color: #334155;
    }
    html.dark #contact-map .leaflet-bar a:hover {
        background-color: #1e293b;
    }
    html.dark #contact-map .leaflet-control-attribution {
        background-color: rgba(15, 23, 42, 0.85);
        color: #94a3b8;
    }
    html.dark #contact-map .leaflet-control-attribution a {
        color: #cbd5e1;
    }
    .contact-map-pin {
        background: transparent;
        border: 0;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const container = document.getElementById('contact-map');
        const fallback = document.getElementById('contact-map-fallback');

        if (!container) {
            return;
        }

        if (typeof L === 'undefined') {
            container.classList.add('hidden');
            if (fallback) {
                fallback.classList.remove('hidden');
                fallback.classList.add('flex');
            }
            return;
        }

        const lat = @json($officeLat);
        const lng = @json($officeLng);
        const officeTitle = @json($mapOfficeTitle);
        const officeAddress = @json($mapStreet !== '' ? $mapStreet : $mapRegionQuery);

        const map = L.map(container, {
            scrollWheelZoom: false,
        }).setView([lat, lng], 16);

        map.on('click', function () {
            map.scrollWheelZoom.enable();
        });
        map.on('mouseout', function () {
            map.scrollWheelZoom.disable();
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>'
        }).addTo(map);

        const pinIcon = L.divIcon({
            className: 'contact-map-pin text-primary-600 dark:text-primary-500',
            html: '<svg width="32" height="42" viewBox="0 0 32 42" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M16 0C7.163 0 0 7.163 0 16c0 11.2 16 26 16 26s16-14.8 16-26C32 7.163 24.837 0 16 0z" fill="currentColor" stroke="#ffffff" stroke-width="2"/><circle cx="16" cy="16" r="6" fill="#ffffff"/></svg>',
            iconSize: [32, 42],
            iconAnchor: [16, 42],
            popupAnchor: [0, -36],
        });

        const popupContent = document.createElement('div');
        popupContent.className = 'text-sm leading-snug';

        const titleEl = document.createElement('p');
        titleEl.className = 'font-bold';
        titleEl.textContent = officeTitle;
        popupContent.appendChild(titleEl);

        if (officeAddress) {
            const addrEl = document.createElement('p');
            addrEl.className = 'text-xs mt-1 opacity-80';
            addrEl.textContent = officeAddress;
            popupContent.appendChild(addrEl);
        }

        L.marker([lat, lng], {
            icon: pinIcon,
            title: officeTitle,
            alt: officeTitle,
        })
            .addTo(map)
            .bindPopup(popupContent);
    });
</script>
@endpush
@endif


