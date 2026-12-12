@extends('layouts.app')

@section('title', 'Peta Spasial | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Peta interaktif batas lingkungan, fasilitas umum, dan sebaran penduduk Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@php
    $palette = ['#10b981', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316', '#14b8a6', '#6366f1'];
    $mappedCount = 0;
    foreach($lingkungans as $index => $lingkungan) {
        $color = $palette[$index % count($palette)];
        $lingkungan->setAttribute('color', $color);
        if (!empty($lingkungan->geojson)) {
            $mappedCount++;
        }
    }
@endphp

@push('head')
<script>
    function spatialMapSidebar() {
        return {
            activeTab: @js($mappedCount > 0 ? 'lingkungan' : 'fasilitas'),
            searchQuery: '',
            selectedCategory: 'Semua',
            facilities: @json($facilities),
            get filteredFacilities() {
                return this.facilities.filter(f => {
                    const matchesSearch = f.name.toLowerCase().includes(this.searchQuery.toLowerCase()) || 
                                         (f.address && f.address.toLowerCase().includes(this.searchQuery.toLowerCase()));
                    const matchesCategory = this.selectedCategory === 'Semua' || f.type === this.selectedCategory;
                    return matchesSearch && matchesCategory;
                });
            },
            getFacilityColorClass(type) {
                switch(type) {
                    case 'Pendidikan': return 'bg-blue-600 border-blue-200';
                    case 'Ibadah': return 'bg-emerald-600 border-emerald-200';
                    case 'Kesehatan': return 'bg-rose-600 border-rose-200';
                    case 'Pemerintahan': return 'bg-slate-950 border-slate-800';
                    default: return 'bg-amber-500 border-amber-300';
                }
            },
            getFacilityIconClass(type) {
                switch(type) {
                    case 'Pendidikan': return 'fa-solid fa-graduation-cap';
                    case 'Ibadah': return 'fa-solid fa-mosque';
                    case 'Kesehatan': return 'fa-solid fa-heart-pulse';
                    case 'Pemerintahan': return 'fa-solid fa-building-flag';
                    default: return 'fa-solid fa-map-pin';
                }
            },
            focusFacility(facility) {
                if (window.focusFacilityOnMap) {
                    window.focusFacilityOnMap(facility);
                }
            },
            filterMarkers() {
                if (window.filterFacilityMarkers) {
                    window.filterFacilityMarkers(this.selectedCategory, this.searchQuery);
                }
            },
            init() {
                this.$watch('searchQuery', () => this.filterMarkers());
                this.$watch('selectedCategory', () => this.filterMarkers());
            }
        };
    }
    window.spatialMapSidebar = spatialMapSidebar;

    document.addEventListener('alpine:init', () => {
        Alpine.data('spatialMapSidebar', spatialMapSidebar);
    });
    if (window.Alpine) {
        Alpine.data('spatialMapSidebar', spatialMapSidebar);
    }
</script>
@endpush

@section('content')

{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Peta Spasial"
    title="Peta"
    highlight="Spasial"
    :description="'Peta interaktif batas lingkungan, fasilitas umum, dan sebaran penduduk Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== MAP SECTION ===================== --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 xl:gap-8">
            
            {{-- Map View (Main Area) --}}
            <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-3xl p-2 border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 relative overflow-hidden h-[360px] sm:h-[420px] md:h-[460px] lg:h-[min(600px,calc(100vh-8rem))] min-h-[320px] z-0">
                    <div id="spatialMap" class="w-full h-full rounded-2xl absolute inset-0 z-0"></div>
                    
                    {{-- Legend Overlay --}}
                    @if($mappedCount > 0)
                    <div class="absolute bottom-6 left-6 bg-white/95 dark:bg-slate-900/95 backdrop-blur px-4 py-3 rounded-2xl shadow-xl border border-slate-200/80 dark:border-slate-700 z-[1000] hidden sm:block max-w-[220px]">
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Legenda Lingkungan</p>
                        <div class="space-y-1.5">
                            @foreach($lingkungans as $lingkungan)
                                @if($lingkungan->geojson)
                                <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300">
                                    <span class="w-3.5 h-3.5 rounded-md border border-white shadow-xs flex-shrink-0" style="background-color: {{ $lingkungan->color ?? '#10b981' }}"></span>
                                    <span class="truncate">Lingkungan {{ $lingkungan->name }}</span>
                                </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Sidebar (Lingkungan list & Information Card) --}}
            <div class="lg:col-span-5 xl:col-span-4 grid grid-cols-1 md:grid-cols-2 lg:flex lg:flex-col gap-6 md:items-start lg:items-stretch"
                 x-data="spatialMapSidebar()">
                
                {{-- Tabbed Selector Card --}}
                <div class="w-full bg-white dark:bg-slate-900 rounded-3xl p-4 sm:p-5 xl:p-6 border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 flex flex-col gap-4">
                    <!-- Tab Buttons -->
                    <div class="flex border-b border-slate-100 dark:border-slate-800 pb-1">
                        <button type="button"
                                @click="activeTab = 'lingkungan'"
                                :class="activeTab === 'lingkungan' ? 'border-primary-600 dark:border-primary-500 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300 hover:border-slate-300 dark:hover:border-slate-700 font-semibold'"
                                class="flex-1 py-3 min-h-11 px-2 whitespace-nowrap text-center border-b-2 text-xs transition-all duration-200 flex items-center justify-center gap-1.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer">
                            <i class="fa-solid fa-map-location-dot"></i>
                            Wilayah
                        </button>
                        <button type="button"
                                @click="activeTab = 'fasilitas'"
                                :class="activeTab === 'fasilitas' ? 'border-primary-600 dark:border-primary-500 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300 hover:border-slate-300 dark:hover:border-slate-700 font-semibold'"
                                class="flex-1 py-3 min-h-11 px-2 whitespace-nowrap text-center border-b-2 text-xs transition-all duration-200 flex items-center justify-center gap-1.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer">
                            <i class="fa-solid fa-building-circle-check"></i>
                            Fasilitas Umum
                        </button>
                    </div>

                    <!-- Tab Content: Lingkungan -->
                    <div x-show="activeTab === 'lingkungan'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
                        <div class="space-y-1.5 max-h-[260px] overflow-y-auto pr-1">
                            @forelse($lingkungans as $lingkungan)
                                <button type="button"
                                        onclick="focusLingkungan({{ $lingkungan->id }})"
                                        id="btn-lingkungan-{{ $lingkungan->id }}"
                                        class="w-full flex items-center justify-between px-3.5 py-3 rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/50 hover:bg-primary-50/50 dark:hover:bg-primary-950/40 text-slate-800 dark:text-slate-200 hover:border-primary-300 dark:hover:border-primary-700/50 text-left transition-all duration-200 font-bold text-sm cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                    <span class="flex items-center gap-2.5 truncate">
                                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: {{ $lingkungan->color ?? '#10b981' }}"></span>
                                        <span class="truncate">Lingkungan {{ $lingkungan->name }}</span>
                                    </span>
                                    <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 flex-shrink-0">
                                        {{ number_format($lingkungan->citizens_count, 0, ',', '.') }} Jiwa
                                    </span>
                                </button>
                            @empty
                                <x-empty-state
                                    icon="fa-solid fa-map-pin"
                                    title="Data Wilayah Belum Tersedia"
                                    :compact="true"
                                />
                            @endforelse
                        </div>
                    </div>

                    <!-- Tab Content: Fasilitas Umum -->
                    <div x-show="activeTab === 'fasilitas'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-cloak>
                        <!-- Search & Filter Controls -->
                        <div class="space-y-2.5 mb-3">
                            <!-- Search Input -->
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[10px]"></i>
                                </span>
                                <input type="text"
                                       x-model="searchQuery"
                                       placeholder="Kantor kelurahan atau puskesmas"
                                       aria-label="Cari fasilitas umum"
                                       class="w-full pl-9 pr-3 py-2.5 min-h-10 text-base sm:text-xs font-semibold bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                            </div>

                            <!-- Category Pill Filter -->
                            <div class="flex gap-1.5 overflow-x-auto pb-1 scrollbar-none">
                                <template x-for="cat in ['Semua', 'Pendidikan', 'Ibadah', 'Kesehatan', 'Pemerintahan', 'Umum']">
                                    <button type="button"
                                            @click="selectedCategory = cat; filterMarkers();"
                                            :class="selectedCategory === cat ? 'bg-primary-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200/80 dark:hover:bg-slate-700/80'"
                                            class="px-3 py-2 min-h-10 rounded-xl text-xs font-bold whitespace-nowrap transition-all duration-200 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer"
                                            x-text="cat === 'Umum' ? 'Umum' : cat">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Facility List -->
                        <div class="space-y-1.5 max-h-[220px] overflow-y-auto pr-1">
                            <template x-for="facility in filteredFacilities" :key="facility.id">
                                <button type="button"
                                        @click="focusFacility(facility)"
                                        :id="'btn-facility-' + facility.id"
                                        class="w-full flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200/80 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/50 hover:bg-primary-50/50 dark:hover:bg-primary-950/40 hover:border-primary-300 dark:hover:border-primary-700/50 text-left transition-all duration-200 cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                    <!-- Icon based on type -->
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 text-white shadow-xs text-[10px]"
                                         :class="getFacilityColorClass(facility.type)">
                                        <i :class="getFacilityIconClass(facility.type)"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-slate-900 dark:text-slate-100 font-bold text-xs truncate" x-text="facility.name"></p>
                                        <p class="text-slate-400 text-[10px] truncate mt-0.5" x-show="facility.address" x-text="facility.address"></p>
                                    </div>
                                </button>
                            </template>
                            <div x-show="filteredFacilities.length === 0" 
                                 class="col-span-full"
                                 x-cloak>
                                <x-empty-state
                                    icon="fa-solid fa-location-dot"
                                    title="Fasilitas Tidak Ditemukan"
                                    :compact="true"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Detail Information Card --}}
                <div id="lingkunganInfoCard" class="w-full bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 flex flex-col gap-4 transition-all duration-300 relative overflow-hidden group">
                    <div class="absolute top-0 left-0 w-2 h-full bg-slate-300" id="infoCardBorder"></div>
                    
                    <div class="pl-2">
                        <span class="inline-flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider mb-1.5" id="infoBadge">
                            <i class="fa-solid fa-map-pin"></i> Info
                        </span>
                        <h4 class="text-base font-heading font-extrabold text-slate-900 dark:text-slate-100 leading-tight" id="infoTitle">Detail Wilayah</h4>
                        <p class="text-slate-400 dark:text-slate-500 text-xs font-medium mt-0.5" id="infoSubtitle">Pilih lingkungan atau fasilitas untuk melihat detail.</p>
                    </div>

                    {{-- Stats grid, initially hidden --}}
                    <div id="infoStatsGrid" class="hidden grid grid-cols-1 gap-3 pl-2">
                        <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-200/80 dark:border-slate-700">
                            <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Kepala Lingkungan</p>
                            <p class="text-slate-800 dark:text-slate-200 font-bold text-sm" id="infoHead">-</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-200/80 dark:border-slate-700">
                                <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Penduduk</p>
                                <p class="text-slate-950 dark:text-slate-100 font-heading font-black text-lg leading-none mt-1" id="infoPopulation">0</p>
                                <p class="text-slate-500 dark:text-slate-400 text-[10px] font-bold mt-1">Jiwa</p>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-200/80 dark:border-slate-700">
                                <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Keluarga</p>
                                <p class="text-slate-950 dark:text-slate-100 font-heading font-black text-lg leading-none mt-1" id="infoFamilies">0</p>
                                <p class="text-slate-500 dark:text-slate-400 text-[10px] font-bold mt-1">KK</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- Leaflet JS & CSS --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<style>
    /* Polygon tidak dapat difokuskan lewat keyboard, jadi outline hanya muncul sebagai kotak pembatas saat diklik di Chrome */
    .leaflet-container path.leaflet-interactive:focus {
        outline: none;
    }

    /* Dark mode styling for map tiles */
    html.dark .leaflet-tile {
        filter: invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%);
    }
    
    /* Dark mode styling for Leaflet popups */
    html.dark .leaflet-popup-content-wrapper,
    html.dark .leaflet-popup-tip {
        background-color: #0f172a; /* slate-900 */
        color: #f1f5f9; /* slate-100 */
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5), 0 4px 6px -2px rgba(0, 0, 0, 0.25);
    }
    html.dark .leaflet-popup-close-button {
        color: #94a3b8 !important; /* slate-400 */
    }
    html.dark .leaflet-popup-close-button:hover {
        color: #f8fafc !important; /* slate-50 */
    }
</style>

<script>
    let map;
    const layers = {}; // Storage for geojson layers
    const lingkunganData = @json($lingkungans);

    document.addEventListener('DOMContentLoaded', function () {
        const centerLat = {{ $site_settings['village_latitude'] ?? '-5.23' }};
        const centerLng = {{ $site_settings['village_longitude'] ?? '120.21' }};
        
        map = L.map('spatialMap').setView([centerLat, centerLng], 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Layer Groups for control
        const boundaryLayerGroup = L.featureGroup().addTo(map);
        const lingkunganLayerGroup = L.featureGroup().addTo(map);
        const facilityLayerGroup = L.featureGroup().addTo(map);

        // Draw overall village boundary outline if available
        @if(!empty($site_settings['village_geojson']))
        try {
            const rawVillageGeoJson = @json($site_settings['village_geojson']);
            const villageBoundaryObj = typeof rawVillageGeoJson === 'string' ? JSON.parse(rawVillageGeoJson) : rawVillageGeoJson;
            L.geoJSON(villageBoundaryObj, {
                style: {
                    color: '#0f172a', // Slate 900
                    weight: 4,
                    dashArray: '8, 8',
                    opacity: 0.9,
                    fillColor: 'transparent',
                    fillOpacity: 0
                }
            }).addTo(boundaryLayerGroup);
        } catch (e) {
            console.error("Failed to parse village boundary GeoJSON:", e);
        }
        @endif

        // Track if we have any valid polygons
        let hasPolygons = false;

        // Loop through each lingkungan to draw boundaries
        lingkunganData.forEach(lingkungan => {
            if (!lingkungan.geojson) return;

            try {
                const geoJsonObj = JSON.parse(lingkungan.geojson);
                
                // Add styling
                const layer = L.geoJSON(geoJsonObj, {
                    style: {
                        color: lingkungan.color || '#10b981',
                        weight: 3,
                        opacity: 0.85,
                        fillColor: lingkungan.color || '#10b981',
                        fillOpacity: 0.25
                    }
                });

                // Bind Popup
                const popupContent = `
                    <div class="p-2 text-slate-800 dark:text-slate-200 font-sans">
                        <h5 class="font-heading font-black text-sm text-primary-700 dark:text-primary-400 mb-1">Lingkungan ${lingkungan.name}</h5>
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">Kepala Lingkungan: <strong>${lingkungan.head_name || '-'}</strong></p>
                        <div class="grid grid-cols-2 gap-2 text-center bg-slate-50 dark:bg-slate-950 p-2 rounded-lg border border-slate-200/80 dark:border-slate-700">
                            <div>
                                <p class="text-[9px] font-black uppercase text-slate-400">Penduduk</p>
                                <p class="text-xs font-bold text-slate-900 dark:text-slate-100">${lingkungan.citizens_count} Jiwa</p>
                            </div>
                            <div>
                                <p class="text-[9px] font-black uppercase text-slate-400">Keluarga</p>
                                <p class="text-xs font-bold text-slate-900 dark:text-slate-100">${lingkungan.families_count} KK</p>
                            </div>
                        </div>
                    </div>
                `;
                layer.bindPopup(popupContent);

                // Click event on polygon
                layer.on('click', function () {
                    highlightLingkunganInfo(lingkungan);
                });

                // Store layer reference
                layers[lingkungan.id] = layer;
                lingkunganLayerGroup.addLayer(layer);
                hasPolygons = true;

            } catch (error) {
                console.error("Invalid GeoJSON for Lingkungan: " + lingkungan.name, error);
            }
        });

        // Plot Public Facilities
        const facilityData = @json($facilities);
        const facilityMarkers = [];

        facilityData.forEach(facility => {
            if (!facility.latitude || !facility.longitude) return;

            let colorClass = '';
            let iconClass = '';

            switch(facility.type) {
                case 'Pendidikan':
                    colorClass = 'bg-blue-600 border-blue-200 text-white';
                    iconClass = 'fa-solid fa-graduation-cap';
                    break;
                case 'Ibadah':
                    colorClass = 'bg-emerald-600 border-emerald-200 text-white';
                    iconClass = 'fa-solid fa-mosque';
                    break;
                case 'Kesehatan':
                    colorClass = 'bg-rose-600 border-rose-200 text-white';
                    iconClass = 'fa-solid fa-heart-pulse';
                    break;
                case 'Pemerintahan':
                    colorClass = 'bg-slate-950 border-slate-800 text-white';
                    iconClass = 'fa-solid fa-building-flag';
                    break;
                default:
                    colorClass = 'bg-amber-500 border-amber-300 text-white';
                    iconClass = 'fa-solid fa-map-pin';
            }

            const customIcon = L.divIcon({
                html: `<div class="flex items-center justify-center w-8 h-8 rounded-full border-2 shadow-lg ${colorClass}"><i class="${iconClass} text-xs"></i></div>`,
                className: 'custom-facility-marker',
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            const marker = L.marker([facility.latitude, facility.longitude], { icon: customIcon })
                .bindPopup(`
                    <div class="p-2 text-slate-800 dark:text-slate-200 font-sans min-w-[150px]">
                        <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block">${facility.type}</span>
                        <h5 class="font-heading font-black text-sm text-slate-900 dark:text-slate-100 mt-0.5">${facility.name}</h5>
                        ${facility.address ? `<p class="text-xs text-slate-500 dark:text-slate-400 leading-normal mt-2"><i class="fa-solid fa-location-dot text-slate-400"></i> ${facility.address}</p>` : ''}
                        ${facility.description ? `<p class="text-xs text-slate-400 italic leading-normal mt-2 border-t border-slate-100 dark:border-slate-800 pt-2">${facility.description}</p>` : ''}
                    </div>
                `);

            marker.on('click', function() {
                highlightFacilityInfo(facility);
            });

            marker.facilityId = facility.id;
            marker.facilityType = facility.type;
            marker.facilityName = facility.name;
            marker.facilityAddress = facility.address || '';
            facilityMarkers.push(marker);

            facilityLayerGroup.addLayer(marker);
        });

        // Fit map bounds to show Lingkungans, else Facilities, else default village center
        if (hasPolygons) {
            map.fitBounds(lingkunganLayerGroup.getBounds(), { padding: [40, 40] });
        } else if (facilityMarkers.length > 0) {
            map.fitBounds(facilityLayerGroup.getBounds(), { padding: [40, 40] });
        }

        // Add Layer Control only for layers with active data
        const overlayMaps = {};
        if (hasPolygons) {
            overlayMaps["Batas Wilayah Lingkungan"] = lingkunganLayerGroup;
        }
        @if(!empty($site_settings['village_geojson']))
        overlayMaps["Batas Luar Kelurahan"] = boundaryLayerGroup;
        @endif
        if (facilityMarkers.length > 0) {
            overlayMaps["Fasilitas Umum"] = facilityLayerGroup;
        }

        if (Object.keys(overlayMaps).length > 1) {
            L.control.layers(null, overlayMaps, { collapsed: true }).addTo(map);
        }

        // Global functions for Alpine to call
        window.focusFacilityOnMap = function(facility) {
            const marker = facilityMarkers.find(m => m.facilityId === facility.id);
            if (marker) {
                if (!facilityLayerGroup.hasLayer(marker)) {
                    facilityLayerGroup.addLayer(marker);
                }
                const currentZoom = map.getZoom();
                const targetZoom = Math.max(currentZoom, 16);
                map.setView([facility.latitude, facility.longitude], targetZoom);
                marker.openPopup();
                highlightFacilityInfo(facility);
            }
        };

        window.filterFacilityMarkers = function(category, query) {
            facilityLayerGroup.clearLayers();
            facilityMarkers.forEach(marker => {
                const matchesCategory = category === 'Semua' || marker.facilityType === category;
                const matchesSearch = marker.facilityName.toLowerCase().includes(query.toLowerCase()) || 
                                     marker.facilityAddress.toLowerCase().includes(query.toLowerCase());
                if (matchesCategory && matchesSearch) {
                    facilityLayerGroup.addLayer(marker);
                }
            });
        };
    });

    function highlightLingkunganInfo(lingkungan) {
        // Update Card styling & values
        const borderEl = document.getElementById('infoCardBorder');
        const badgeEl = document.getElementById('infoBadge');
        const titleEl = document.getElementById('infoTitle');
        const subtitleEl = document.getElementById('infoSubtitle');
        const statsEl = document.getElementById('infoStatsGrid');
        
        const headEl = document.getElementById('infoHead');
        const popEl = document.getElementById('infoPopulation');
        const famEl = document.getElementById('infoFamilies');

        // Color mapping
        borderEl.style.backgroundColor = lingkungan.color || '#10b981';
        badgeEl.style.backgroundColor = (lingkungan.color || '#10b981') + '15'; // translucent
        badgeEl.style.color = lingkungan.color || '#10b981';
        badgeEl.innerHTML = `<i class="fa-solid fa-map-pin"></i> Lingkungan`;

        titleEl.textContent = `Lingkungan ${lingkungan.name}`;
        subtitleEl.classList.add('hidden');

        // Restore Lingkungan stats
        statsEl.innerHTML = `
            <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-100/50 dark:border-slate-800">
                <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Kepala Lingkungan</p>
                <p class="text-slate-800 dark:text-slate-200 font-bold text-sm">${lingkungan.head_name || '-'}</p>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-100/50 dark:border-slate-800">
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Penduduk</p>
                    <p class="text-slate-950 dark:text-slate-100 font-heading font-black text-lg leading-none mt-1">${Number(lingkungan.citizens_count).toLocaleString('id-ID')} <span class="text-slate-400 text-[10px] font-medium">Jiwa</span></p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-100/50 dark:border-slate-800">
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Keluarga</p>
                    <p class="text-slate-950 dark:text-slate-100 font-heading font-black text-lg leading-none mt-1">${Number(lingkungan.families_count).toLocaleString('id-ID')} <span class="text-slate-400 text-[10px] font-medium">KK</span></p>
                </div>
            </div>
        `;

        statsEl.classList.remove('hidden');

        // Toggle buttons border highlight
        lingkunganData.forEach(d => {
            const btn = document.getElementById(`btn-lingkungan-${d.id}`);
            if (btn) {
                if (d.id === lingkungan.id) {
                    btn.classList.add('border-emerald-500', 'bg-emerald-50/20', 'dark:border-emerald-500/80', 'dark:bg-emerald-950/40');
                } else {
                    btn.classList.remove('border-emerald-500', 'bg-emerald-50/20', 'dark:border-emerald-500/80', 'dark:bg-emerald-950/40');
                }
            }
        });

        // Remove active styling from any facility items
        document.querySelectorAll('[id^="btn-facility-"]').forEach(btn => {
            btn.classList.remove('border-emerald-500', 'bg-emerald-50/20', 'dark:border-emerald-500/80', 'dark:bg-emerald-950/40');
        });
    }

    function highlightFacilityInfo(facility) {
        const borderEl = document.getElementById('infoCardBorder');
        const badgeEl = document.getElementById('infoBadge');
        const titleEl = document.getElementById('infoTitle');
        const subtitleEl = document.getElementById('infoSubtitle');
        const statsEl = document.getElementById('infoStatsGrid');

        let color = '#d97706'; // default amber-600
        let icon = 'fa-map-pin';

        switch(facility.type) {
            case 'Pendidikan':
                color = '#2563eb';
                icon = 'fa-graduation-cap';
                break;
            case 'Ibadah':
                color = '#059669';
                icon = 'fa-mosque';
                break;
            case 'Kesehatan':
                color = '#e11d48';
                icon = 'fa-heart-pulse';
                break;
            case 'Pemerintahan':
                color = '#0f172a';
                icon = 'fa-building-flag';
                break;
        }

        borderEl.style.backgroundColor = color;
        badgeEl.style.backgroundColor = color + '15'; // translucent
        badgeEl.style.color = color;
        badgeEl.innerHTML = `<i class="fa-solid ${icon}"></i> ${facility.type}`;

        titleEl.textContent = facility.name;
        subtitleEl.classList.add('hidden');

        let facilityInfoHtml = '';
        if (facility.address) {
            facilityInfoHtml += `
                <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-100/50 dark:border-slate-800">
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Alamat</p>
                    <p class="text-slate-800 dark:text-slate-200 font-medium text-xs leading-relaxed"><i class="fa-solid fa-location-dot text-slate-400 mr-1"></i> ${facility.address}</p>
                </div>
            `;
        }
        if (facility.description) {
            facilityInfoHtml += `
                <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-100/50 dark:border-slate-800">
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-0.5">Catatan</p>
                    <p class="text-slate-700 dark:text-slate-300 text-xs leading-relaxed">${facility.description}</p>
                </div>
            `;
        }
        if (!facilityInfoHtml) {
            facilityInfoHtml = `
                <div class="bg-slate-50 dark:bg-slate-950 rounded-2xl p-3 border border-slate-100/50 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                    Lokasi fasilitas terverifikasi pada peta.
                </div>
            `;
        }

        statsEl.innerHTML = `<div class="space-y-2.5">${facilityInfoHtml}</div>`;

        statsEl.classList.remove('hidden');

        // Toggle buttons border highlight on facility list
        document.querySelectorAll('[id^="btn-facility-"]').forEach(btn => {
            btn.classList.remove('border-emerald-500', 'bg-emerald-50/20', 'dark:border-emerald-500/80', 'dark:bg-emerald-950/40');
        });
        const currentBtn = document.getElementById(`btn-facility-${facility.id}`);
        if (currentBtn) {
            currentBtn.classList.add('border-emerald-500', 'bg-emerald-50/20', 'dark:border-emerald-500/80', 'dark:bg-emerald-950/40');
        }

        // Remove active styling from any lingkungan items
        lingkunganData.forEach(d => {
            const btn = document.getElementById(`btn-lingkungan-${d.id}`);
            if (btn) btn.classList.remove('border-emerald-500', 'bg-emerald-50/20', 'dark:border-emerald-500/80', 'dark:bg-emerald-950/40');
        });
    }

    function focusLingkungan(lingkunganId) {
        const layer = layers[lingkunganId];
        const lingkungan = lingkunganData.find(d => d.id === lingkunganId);
        
        if (lingkungan) {
            if (layer) {
                map.fitBounds(layer.getBounds());
                layer.openPopup();
            }
            highlightLingkunganInfo(lingkungan);
        }
    }
</script>
@endpush
