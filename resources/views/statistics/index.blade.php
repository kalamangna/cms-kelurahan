@extends('layouts.app')

@section('title', 'Statistik Kelurahan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Statistik kependudukan, sebaran warga per lingkungan, jenis kelamin, serta indikator sosial ekonomi masyarakat Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')

{{-- ═══════════════════════════════════════════════════════
     HERO
═══════════════════════════════════════════════════════ --}}
<x-page-header
    breadcrumb="Statistik"
    title="Statistik"
    highlight="Kelurahan"
    :description="'Data kependudukan, sosial, dan ekonomi Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
>
    <x-slot:aside>
        {{-- Live indicator --}}
        <div class="flex items-center gap-3 bg-white/5 dark:bg-slate-900/5 backdrop-blur border border-white/10 rounded-2xl px-5 py-3 w-fit mb-2">
            <span class="relative flex h-3 w-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-primary-500"></span>
            </span>
            <span class="text-primary-400 text-xs font-black uppercase tracking-widest">Data Terkini</span>
            <span class="text-slate-400 text-xs font-medium">{{ now()->locale('id')->translatedFormat('d M Y') }}</span>
        </div>
    </x-slot:aside>
</x-page-header>

{{-- ═══════════════════════════════════════════════════════
     MAIN CONTENT
═══════════════════════════════════════════════════════ --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20"
         x-data="statistikApp()"
         x-init="init()"
         id="statistik-main">

        @if($isEmptyDb)
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 max-w-2xl mx-auto">
                <x-empty-state
                    icon="fa-solid fa-users-slash"
                    title="Data Kependudukan Belum Tersedia"
                    description="Impor data warga melalui panel admin."
                />
            </div>
        @else
            {{-- ─── SUMMARY CARDS ─────────────────────────────────────────── --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-10">
                {{-- Total Penduduk --}}
                <div class="bg-gradient-to-br from-primary-600 to-primary-800 rounded-2xl p-4 sm:p-6 text-white shadow-lg shadow-primary-900/10 flex flex-col justify-between min-h-[112px] sm:min-h-[120px]">
                    <span class="text-primary-200 text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5">
                        <i class="fa-solid fa-users text-xs" aria-hidden="true"></i> Total Penduduk
                    </span>
                    <div>
                        <span class="text-2xl sm:text-3xl xl:text-4xl font-black tracking-tight block leading-none break-words">{{ number_format($summaryCards['total_penduduk'], 0, ',', '.') }}</span>
                        <span class="text-primary-200 text-[11px] font-semibold mt-2 block">jiwa aktif {{ $summaryCards['latest_year'] }}</span>
                    </div>
                </div>

                {{-- YoY Growth --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 sm:p-6 border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 flex flex-col justify-between min-h-[112px] sm:min-h-[120px]">
                    <span class="text-slate-500 dark:text-slate-400 text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5">
                        <i class="fa-solid fa-chart-line text-primary-600 text-xs" aria-hidden="true"></i> Pertumbuhan YoY
                    </span>
                    <div>
                        @if(!is_null($summaryCards['yoy_growth']))
                            @php $yoy = $summaryCards['yoy_growth']; @endphp
                            <span class="text-2xl sm:text-3xl font-black tracking-tight block leading-none break-words {{ $yoy >= 0 ? 'text-primary-700 dark:text-primary-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $yoy >= 0 ? '+' : '' }}{{ number_format($yoy, 2, ',', '.') }}%
                            </span>
                            <span class="text-slate-500 dark:text-slate-400 text-[11px] font-semibold mt-2 block">vs {{ $summaryCards['latest_year'] - 1 }}</span>
                        @else
                            <span class="text-2xl sm:text-3xl font-black tracking-tight block leading-none text-slate-300">—</span>
                            <span class="text-slate-500 dark:text-slate-400 text-[11px] font-semibold mt-2 block">data historis belum ada</span>
                        @endif
                    </div>
                </div>

                {{-- Tahun Terkini --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 sm:p-6 border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 flex flex-col justify-between min-h-[112px] sm:min-h-[120px]">
                    <span class="text-slate-500 dark:text-slate-400 text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5">
                        <i class="fa-regular fa-calendar text-primary-600 text-xs" aria-hidden="true"></i> Tahun Data
                    </span>
                    <div>
                        <span class="text-2xl sm:text-3xl font-black tracking-tight text-slate-900 dark:text-slate-100 block leading-none">{{ $summaryCards['latest_year'] }}</span>
                        <span class="text-slate-500 dark:text-slate-400 text-[11px] font-semibold mt-2 block">data real-time</span>
                    </div>
                </div>

                {{-- Lingkungan Terbanyak --}}
                <div class="bg-slate-900 rounded-2xl p-4 sm:p-6 text-white flex flex-col justify-between min-h-[112px] sm:min-h-[120px] shadow-lg shadow-slate-900/40">
                    <span class="text-slate-400 text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5">
                        <i class="fa-solid fa-location-dot text-primary-400 text-xs" aria-hidden="true"></i> Lingkungan Terbanyak
                    </span>
                    <div>
                        <span class="text-base sm:text-xl font-black tracking-tight block leading-snug break-words">{{ $summaryCards['top_lingkungan'] }}</span>
                        <span class="text-slate-400 text-[11px] font-semibold mt-2 block">{{ number_format($summaryCards['top_lingkungan_count'], 0, ',', '.') }} jiwa</span>
                    </div>
                </div>
            </div>

        @if($categories->isNotEmpty())
        {{-- Mobile & Tablet: Dropdown Category & Lingkungan Selector --}}
    <div class="lg:hidden mb-6 grid grid-cols-1 {{ $lingkungans->count() > 0 ? 'sm:grid-cols-2' : '' }} gap-4">
        <div>
            <label for="stat-category-select" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">Pilih Kategori</label>
            <div class="relative">
                <select
                    x-model="activeTab"
                    @change="onCategoryChange($event.target.value)"
                    class="w-full appearance-none bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl px-4 py-3.5 pr-10 text-base sm:text-sm font-bold text-slate-800 dark:text-slate-200 shadow-xs focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                    id="stat-category-select"
                    aria-label="Pilih Kategori Statistik">
                    @foreach($categories as $category)
                    <option value="{{ $category->slug }}">{{ $category->name }} ({{ $category->indicators->count() }} indikator)</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        @if($lingkungans->count() > 0)
        <div>
            <label for="stat-lingkungan-select-tablet" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">Filter Lingkungan</label>
            <div class="relative">
                <select
                    id="stat-lingkungan-select-tablet"
                    aria-label="Filter Lingkungan"
                    @change="onFilterChange()"
                    x-model="selectedLingkungan"
                    class="w-full appearance-none bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl px-4 py-3.5 pr-10 text-base sm:text-sm font-bold text-slate-800 dark:text-slate-200 shadow-xs focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">Semua Lingkungan</option>
                    @foreach($lingkungans as $lingkungan)
                        <option value="{{ $lingkungan->id }}">{{ $lingkungan->name }}</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-slate-400">
                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Layout: Sidebar (desktop) + Content --}}
    <div class="flex gap-8 items-start">

        {{-- ── SIDEBAR (desktop only) ──────────────────────────────────── --}}
        <aside class="hidden lg:block w-64 flex-shrink-0 sticky top-24 self-start">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden max-h-[calc(100dvh-7rem)] flex flex-col">
                <div class="px-5 pt-5 pb-3 shrink-0">
                    <span class="text-[11px] font-black uppercase tracking-[0.25em] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-layer-group text-primary-600" aria-hidden="true"></i> Kategori
                    </span>
                </div>
                <nav class="pb-3 overflow-y-auto min-h-0 flex-1">
                    @foreach($categories as $category)
                    <button type="button"
                        @click="onCategoryChange('{{ $category->slug }}')"
                        :class="activeTab === '{{ $category->slug }}'
                            ? 'bg-primary-50/80 dark:bg-primary-950/40 text-primary-700 dark:text-primary-400 font-extrabold border-l-4 border-primary-600 dark:border-primary-500'
                            : 'text-slate-600 dark:text-slate-400 border-l-4 border-transparent hover:bg-slate-50 dark:hover:bg-slate-800/50 hover:text-slate-900 dark:hover:text-white font-semibold'"
                        class="w-full text-left flex items-center justify-between gap-2 px-5 py-3 text-sm transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer"
                        id="sidebar-tab-{{ $category->slug }}">
                        <span class="flex items-center gap-2.5 leading-snug">
                            <i class="fa-solid fa-chart-bar text-[11px] flex-shrink-0"
                               :class="activeTab === '{{ $category->slug }}' ? 'text-primary-600' : 'text-slate-400'" aria-hidden="true"></i>
                            {{ $category->name }}
                        </span>
                        <span
                            :class="activeTab === '{{ $category->slug }}' ? 'bg-primary-100 dark:bg-primary-900/50 text-primary-800 font-black' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold'"
                            class="text-[11px] px-2 py-0.5 rounded-full flex-shrink-0 transition-all duration-200">
                            {{ $category->indicators->count() }}
                        </span>
                    </button>
                    @endforeach
                </nav>

                {{-- Filter Lingkungan & Tahun --}}
                <div class="border-t border-slate-100 dark:border-slate-800 px-5 py-4 shrink-0">
                    <form method="GET" action="/statistik" @submit.prevent>
                        <input type="hidden" name="kategori" :value="activeTab">

                        @if($lingkungans->count() > 0)
                        {{-- Filter Lingkungan --}}
                        <div class="mb-4">
                            <label for="filter-lingkungan-select" class="block text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-primary-600" aria-hidden="true"></i> Filter Lingkungan
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-lingkungan-select"
                                    aria-label="Filter Lingkungan"
                                    name="lingkungan_id"
                                    @change="onFilterChange()"
                                    x-model="selectedLingkungan"
                                    class="w-full min-h-11 appearance-none bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 pr-8 text-base sm:text-xs font-semibold text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    <option value="">Semua Lingkungan</option>
                                    @foreach($lingkungans as $lingkungan)
                                        <option value="{{ $lingkungan->id }}">{{ $lingkungan->name }}</option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-slate-400">
                                    <i class="fa-solid fa-chevron-down text-[9px]" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div x-show="selectedLingkungan" x-cloak>
                            <button type="button" @click="resetFilters()" class="inline-flex items-center gap-1 min-h-10 text-[11px] text-rose-600 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 font-semibold mt-2 transition-colors active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 rounded">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Hapus filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </aside>

        {{-- ── MAIN PANEL ───────────────────────────────────────────────── --}}
        <div class="flex-1 min-w-0">

            @foreach($categories as $catIndex => $category)
            @php
                $totalIndicators = $category->indicators->count();
                $allYears = $category->indicators->flatMap(fn($i) => $i->data ? $i->data->pluck('year') : collect())->unique()->sort()->values();
                $isPendudukCategory = str_contains(strtolower($category->name), 'penduduk');
            @endphp

            <div x-show="activeTab === '{{ $category->slug }}'"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-3"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 data-panel-slug="{{ $category->slug }}"
                 x-data="{
                     currentType: 'bar',
                     showPercent: false,
                     filterYear: 'all',
                     compareYear: 'none',
                     activeSecondaryKey: 'none',
                     renderChart() {
                         window.renderStatChart('{{ $category->slug }}', this.currentType, this.showPercent, this.filterYear, this.compareYear, this.activeSecondaryKey);
                     }
                 }"
                 x-init="setTimeout(() => { if (activeTab === '{{ $category->slug }}') renderChart(); }, 150)"
                 x-cloak>

                {{-- ── CHART CONTAINER ───────────────────────────────────── --}}
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden p-5 sm:p-6 xl:p-8 mb-6">

                    {{-- Toolbar --}}
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
                        <div>
                            <h3 class="text-base font-heading font-extrabold text-slate-900 dark:text-slate-100" x-text="'Grafik {{ addslashes($category->name) }}' + getLingkunganTitleSuffix()">Grafik {{ $category->name }}</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-xs font-medium mt-0.5">{{ $totalIndicators }} indikator &mdash; {{ $allYears->count() > 1 ? $allYears->first() . '–' . $allYears->last() : ($allYears->first() ?? date('Y')) }}</p>
                        </div>

                        {{-- Controls --}}
                        <div class="flex flex-wrap items-center gap-2">

                            {{-- Compare Year --}}
                            @if($allYears->count() > 1)
                            <div class="relative">
                                <label :for="'compare-year-' + '{{ $category->slug }}'" class="sr-only">Bandingkan Tahun</label>
                                <select :id="'compare-year-' + '{{ $category->slug }}'"
                                        aria-label="Bandingkan Tahun"
                                        x-model="compareYear"
                                        @change="renderChart()"
                                        class="appearance-none bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 min-h-11 pr-7 text-base sm:text-xs font-bold text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-pointer">
                                    <option value="none">Bandingkan tahun...</option>
                                    @foreach($allYears as $yr)
                                    <option value="{{ $yr }}">vs {{ $yr }}</option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-2 flex items-center text-slate-400">
                                    <i class="fa-solid fa-chevron-down text-[9px]" aria-hidden="true"></i>
                                </div>
                            </div>
                            @endif

                            {{-- Toggle Persentase --}}
                            <button type="button" @click="showPercent = !showPercent; renderChart()"
                                    :class="showPercent ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-primary-400'"
                                    class="px-3.5 py-2 min-h-11 rounded-xl text-xs font-bold border transition-all duration-200 active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-percent text-[10px]" aria-hidden="true"></i>
                                <span x-text="showPercent ? 'Persentase' : 'Jumlah'"></span>
                            </button>

                            {{-- Dropdown Pembanding Dinamis (Sumbu Ke-2) --}}
                            <div class="relative" x-show="compareYear === 'none' && Object.keys(categoryData['{{ $category->slug }}']?.secondaryConfigs || {}).length > 0">
                                <label :for="'secondary-key-' + '{{ $category->slug }}'" class="sr-only">Pembanding Dinamis</label>
                                <select :id="'secondary-key-' + '{{ $category->slug }}'"
                                        aria-label="Pembanding Dinamis"
                                        x-model="activeSecondaryKey"
                                        @change="if (activeSecondaryKey !== 'none') currentType = 'bar'; renderChart()"
                                        class="appearance-none bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 min-h-11 pr-7 text-base sm:text-xs font-bold text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 cursor-pointer">
                                    <option value="none">Tanpa Pembanding</option>
                                    <template x-for="(conf, key) in (categoryData['{{ $category->slug }}']?.secondaryConfigs || {})" :key="key">
                                        <option :value="key" x-text="'Pisah: ' + conf.label"></option>
                                    </template>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-2 flex items-center text-slate-400">
                                    <i class="fa-solid fa-chevron-down text-[9px]" aria-hidden="true"></i>
                                </div>
                            </div>

                            {{-- Tipe Grafik (hanya tampil jika Tanpa Pembanding) --}}
                            <div class="inline-flex bg-slate-100 dark:bg-slate-800 p-1 rounded-xl border border-slate-200 dark:border-slate-700" x-show="activeSecondaryKey === 'none'">
                                <button type="button" @click="currentType = 'bar'; renderChart()"
                                        :aria-pressed="currentType === 'bar'"
                                        :class="currentType === 'bar' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                        class="px-3 py-1.5 min-h-11 rounded-lg text-xs font-bold transition flex items-center gap-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-95 disabled:opacity-50"
                                        aria-label="Grafik Batang">
                                    <i class="fa-solid fa-chart-bar" aria-hidden="true"></i>
                                </button>
                                <button type="button" @click="currentType = 'doughnut'; renderChart()"
                                        :aria-pressed="currentType === 'doughnut'"
                                        :class="currentType === 'doughnut' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                        class="px-3 py-1.5 min-h-11 rounded-lg text-xs font-bold transition flex items-center gap-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-95 disabled:opacity-50"
                                        aria-label="Grafik Lingkaran">
                                    <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Chart area --}}
                    <div class="relative min-h-[380px]">
                        <div id="chart-{{ $category->slug }}" role="img" aria-label="Grafik statistik {{ $category->name }}" class="w-full"></div>
                    </div>
                </div>

                {{-- ── TABEL DETAIL ───────────────────────────────────────── --}}
                @if($totalIndicators > 0)
                @php
                    $isCitizens = ($category->mapping_table === 'citizens');
                    $tableYear = $selectedYear
                        ? (int)$selectedYear
                        : (int)($allYears->last() ?? date('Y'));
                @endphp
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden mb-8">
                    <div class="flex items-center justify-between gap-3 px-4 sm:px-6 md:px-8 pt-5 sm:pt-6 pb-4">
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-heading font-extrabold text-slate-900 dark:text-slate-100 break-words"
                                x-text="'Tabel {{ addslashes($category->name) }}' + (activeSecondaryKey !== 'none' && categoryData['{{ $category->slug }}']?.secondaryConfigs?.[activeSecondaryKey] ? ' (Berdasarkan ' + categoryData['{{ $category->slug }}'].secondaryConfigs[activeSecondaryKey].label + ')' : '') + getLingkunganTitleSuffix()">
                                Tabel {{ $category->name }}
                            </h3>
                            <p class="text-slate-500 dark:text-slate-400 text-xs font-medium mt-0.5">
                                Tahun {{ $tableYear }}
                            </p>
                        </div>
                        {{-- Tombol Ekspor --}}
                        <div class="relative shrink-0" x-data="{ open: false }">
                            <button type="button" @click="open = !open" @click.outside="open = false"
                                    :aria-expanded="open"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 min-h-11 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-primary-600 hover:text-white hover:border-primary-600 active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-all duration-200 cursor-pointer">
                                <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                                <span>Ekspor</span>
                                <i class="fa-solid fa-chevron-down text-[9px] transition-transform duration-200" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
                            </button>
                            <div x-show="open" x-transition
                                 class="absolute right-0 mt-1.5 w-40 bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 py-1.5 z-30">
                                <button type="button" onclick="exportTableCSV('tabel-{{ $category->slug }}', '{{ addslashes($category->name) }}', '{{ addslashes($site_settings['village_name'] ?? '') }}')"
                                        class="flex items-center gap-2.5 w-full min-h-11 px-4 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition active:scale-95">
                                    <i class="fa-solid fa-file-csv text-emerald-500 w-4 text-center" aria-hidden="true"></i> CSV
                                </button>
                                <button type="button" onclick="exportTableExcel('tabel-{{ $category->slug }}', '{{ addslashes($category->name) }}', '{{ addslashes($site_settings['village_name'] ?? '') }}')"
                                        class="flex items-center gap-2.5 w-full min-h-11 px-4 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition active:scale-95">
                                    <i class="fa-solid fa-file-excel text-emerald-600 w-4 text-center" aria-hidden="true"></i> Excel
                                </button>
                                <button type="button" onclick="exportTablePDF('tabel-{{ $category->slug }}', '{{ addslashes($category->name) }}', '{{ addslashes($site_settings['village_name'] ?? '') }}')"
                                        class="flex items-center gap-2.5 w-full min-h-11 px-4 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition active:scale-95">
                                    <i class="fa-solid fa-file-pdf text-red-500 w-4 text-center" aria-hidden="true"></i> PDF
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        @php
                            $firstIndicatorUnit = $category->indicators->first()->unit ?? ($isCitizens ? 'Jiwa' : 'Keluarga');
                        @endphp
                        <table id="tabel-{{ $category->slug }}" class="w-full text-sm border-collapse">
                            <thead id="thead-{{ $category->slug }}">
                                <tr class="border-t border-slate-100 dark:border-slate-800 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950">
                                    <th class="text-left px-3 sm:px-6 md:px-8 py-3 text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 sticky left-0 bg-slate-50 dark:bg-slate-950 z-20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] min-w-[130px] sm:min-w-[200px]">Indikator</th>
                                    <th class="text-right px-3 sm:px-6 md:px-8 py-2.5 text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 whitespace-nowrap leading-tight">
                                        Total<br>
                                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 normal-case tracking-normal">{{ $firstIndicatorUnit }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="tbody-{{ $category->slug }}" class="divide-y divide-slate-50 dark:divide-slate-800/50">
                                @php
                                    $grandTotal = 0;
                                    foreach ($category->indicators as $ind) {
                                        $dp = $ind->data ? $ind->data->firstWhere('year', $tableYear) : null;
                                        $grandTotal += $dp ? (int)($dp->value ?? 0) : 0;
                                    }
                                @endphp
                                @foreach($category->indicators as $indicator)
                                @php
                                    $dp  = $indicator->data ? $indicator->data->firstWhere('year', $tableYear) : null;
                                    $valT = $dp ? (int)($dp->value ?? 0) : 0;
                                    $pctT = $grandTotal > 0 ? round(($valT / $grandTotal) * 100, 1) : 0;
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors duration-100 group">
                                    <td class="px-3 sm:px-6 md:px-8 py-3.5 font-semibold text-slate-800 dark:text-slate-200 sticky left-0 bg-white dark:bg-slate-900 group-hover:bg-slate-50 dark:group-hover:bg-slate-800/50 z-10 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] transition-colors text-xs leading-snug">
                                        {{ $indicator->name }}
                                    </td>
                                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-right text-xs font-extrabold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                        {{ number_format($valT, 0, ',', '.') }}
                                        @if($grandTotal > 0)
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium ml-1">({{ str_replace('.', ',', (string)$pctT) }}%)</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot id="tfoot-{{ $category->slug }}" class="border-t-2 border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 font-extrabold text-slate-900 dark:text-slate-100">
                                <tr>
                                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-xs text-slate-900 dark:text-slate-100 font-extrabold uppercase tracking-wider sticky left-0 bg-slate-100 dark:bg-slate-800 z-20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Total</td>
                                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-right text-xs font-black text-slate-900 dark:text-slate-100 whitespace-nowrap">{{ number_format($grandTotal, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                @endif

            </div>{{-- /tab panel --}}
            @endforeach

        </div>{{-- /main panel --}}
    </div>{{-- /layout --}}
        @else
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 max-w-2xl mx-auto">
                <x-empty-state
                    icon="fa-solid fa-chart-pie"
                    title="Indikator Statistik Belum Tersedia"
                    description="Tambahkan kategori dan indikator statistik melalui panel admin."
                />
            </div>
        @endif

    @endif
</div>{{-- /alpine wrapper --}}
</div>{{-- /bg-slate-50 dark:bg-slate-950 --}}

@endsection

@push('scripts')
<style>
    /* Dark mode override for ApexCharts Toolbar & Menu */
    html.dark .apexcharts-toolbar svg {
        fill: #94a3b8; /* slate-400 */
    }
    html.dark .apexcharts-toolbar svg:hover {
        fill: #f8fafc; /* slate-50 */
    }
    html.dark .apexcharts-menu {
        background-color: #0f172a; /* slate-900 */
        border: 1px solid #334155; /* slate-700 */
        color: #f8fafc; /* slate-50 */
    }
    html.dark .apexcharts-theme-light .apexcharts-menu-item:hover {
        background-color: #1e293b; /* slate-800 */
    }
</style>
<script defer src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    // Muat pustaka ekspor (XLSX & jsPDF) hanya saat tombol ekspor diklik agar tidak memblokir muatan awal halaman
    const _loadedExportScripts = {};
    function loadExportScript(src) {
        if (_loadedExportScripts[src]) return _loadedExportScripts[src];
        _loadedExportScripts[src] = new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = () => {
                delete _loadedExportScripts[src];
                reject(new Error('Gagal memuat pustaka ekspor.'));
            };
            document.head.appendChild(s);
        });
        return _loadedExportScripts[src];
    }

    // ── Palette ────────────────────────────────────────────────────────────
    const palette = [
        '#10b981','#0ea5e9','#f59e0b','#8b5cf6','#ec4899',
        '#f43f5e','#06b6d4','#14b8a6','#f97316','#3b82f6',
    ];

    // ── Category data (server-rendered) ────────────────────────────────────
    @php
        $phpPalette = [
            '#10b981','#0ea5e9','#f59e0b','#8b5cf6','#ec4899',
            '#f43f5e','#06b6d4','#14b8a6','#f97316','#3b82f6',
        ];
    @endphp
    const categoryData = {
        @foreach($categories as $category)
        '{{ $category->slug }}': {
            name: {!! json_encode($category->name) !!},
            isCitizens: {{ $category->mapping_table === 'citizens' ? 'true' : 'false' }},
            isPenduduk: {{ str_contains(strtolower($category->name), 'penduduk') ? 'true' : 'false' }},
            isEducation: {{ str_contains(strtolower($category->name), 'pendidikan') ? 'true' : 'false' }},
            secondaryConfigs: {!! json_encode($category->secondaryConfigs ?? new stdClass) !!},
            years: {!! json_encode($category->indicators->flatMap(fn($i) => $i->data ? $i->data->pluck('year') : collect())->unique()->sort()->values()->toArray()) !!},
            indicators: [
                @foreach($category->indicators as $idx => $indicator)
                @php
                    $c = $phpPalette[$idx % count($phpPalette)];
                    if (str_contains(strtolower($indicator->name), 'laki-laki') || str_contains(strtolower($indicator->name), 'laki laki')) {
                        $c = '#0ea5e9';
                    } elseif (str_contains(strtolower($indicator->name), 'perempuan')) {
                        $c = '#ec4899';
                    }
                @endphp
                {
                    name: {!! json_encode($indicator->name) !!},
                    unit: {!! json_encode($indicator->unit ?? 'Jiwa') !!},
                    color: '{{ $c }}',
                    breakdowns: {!! json_encode($indicator->breakdowns ?? new stdClass) !!},
                    data: {!! json_encode(($indicator->data ?? collect())->map(fn($d) => [
                        'year'         => (int)$d->year,
                        'value'        => (int)$d->value,
                        'value_male'   => (int)($d->value_male ?? 0),
                        'value_female' => (int)($d->value_female ?? 0),
                    ])->toArray()) !!}
                },
                @endforeach
            ]
        },
        @endforeach
    };

    // ── Chart instances store ───────────────────────────────────────────────
    const chartInstances = {};

    const educationOrder = [
        'tidak punya ijazah','tidak/belum pernah sekolah','tidak sekolah','belum sekolah',
        'sd','smp','sma','d1','d2','d3','d4','s1','profesi','s2','s3'
    ];

    function sortIndicators(cat, indicators) {
        let sorted = [...indicators];
        if (cat.isEducation) {
            sorted.sort((a, b) => {
                const na = a.name.toLowerCase().trim();
                const nb = b.name.toLowerCase().trim();
                let ia = educationOrder.findIndex(o => na.includes(o));
                let ib = educationOrder.findIndex(o => nb.includes(o));
                if (ia === -1) ia = 999;
                if (ib === -1) ib = 999;
                return ia - ib;
            });
        } else if (cat.isPenduduk) {
            sorted.sort((a, b) => {
                const na = a.name.toLowerCase();
                const nb = b.name.toLowerCase();
                if (na.includes('laki') && !nb.includes('laki')) return -1;
                if (!na.includes('laki') && nb.includes('laki')) return 1;
                return 0;
            });
        } else {
            const latestYear = cat.years.length ? Math.max(...cat.years.map(Number)) : new Date().getFullYear();
            sorted.sort((a, b) => {
                const va = a.data.find(d => Number(d.year) === Number(latestYear))?.value || 0;
                const vb = b.data.find(d => Number(d.year) === Number(latestYear))?.value || 0;
                return vb - va;
            });
        }
        return sorted;
    }

    // Escape teks sebelum disisipkan ke innerHTML untuk mencegah XSS
    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    const safeColor = (value) => /^#[0-9a-fA-F]{3,8}$/.test(String(value ?? '')) ? String(value) : '#64748b';

    // ── Update Dynamic Table DOM ─────────────────────────────────────────────
    window.updateStatTableDOM = function(slug, secondaryKey, selectedYear) {
        const cat = categoryData[slug];
        if (!cat) return;
        const table = document.getElementById('tabel-' + slug);
        const thead = document.getElementById('thead-' + slug);
        const tbody = document.getElementById('tbody-' + slug);
        const tfoot = document.getElementById('tfoot-' + slug);
        if (!table || !tbody) return;

        const sortedIndicators = sortIndicators(cat, cat.indicators);
        const tableYear = selectedYear ? Number(selectedYear) : (cat.years.length ? Math.max(...cat.years.map(Number)) : new Date().getFullYear());
        const firstUnit = sortedIndicators[0]?.unit || (cat.isCitizens ? 'Jiwa' : 'Keluarga');
        const safeUnit = escapeHtml(firstUnit);

        const secConf = (secondaryKey && secondaryKey !== 'none' && cat.secondaryConfigs) ? cat.secondaryConfigs[secondaryKey] : null;

        if (secConf && secConf.options && secConf.options.length > 0) {
            const options = secConf.options;
            const colors = secConf.colors || [];

            const grandTotal = sortedIndicators.reduce((sum, ind) => {
                const d = ind.data.find(d => Number(d.year) === tableYear);
                return sum + (d ? d.value : 0);
            }, 0);

            if (thead) {
                let ths = `<tr class="border-t border-slate-100 dark:border-slate-800 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950">
                    <th class="text-left px-3 sm:px-6 md:px-8 py-3 text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 sticky left-0 bg-slate-50 dark:bg-slate-950 z-20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] min-w-[130px] sm:min-w-[200px]">Indikator</th>`;
                options.forEach((opt, idx) => {
                    const colColor = safeColor(colors[idx]);
                    ths += `<th class="text-right px-3 sm:px-4 py-2.5 text-[11px] font-black uppercase tracking-widest whitespace-nowrap leading-tight" style="color: ${colColor}">
                        ${escapeHtml(opt)}<br>
                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 normal-case tracking-normal">${safeUnit}</span>
                    </th>`;
                });
                ths += `<th class="text-right px-3 sm:px-6 md:px-8 py-2.5 text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 whitespace-nowrap leading-tight">
                    Total<br>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 normal-case tracking-normal">${safeUnit}</span>
                </th></tr>`;
                thead.innerHTML = ths;
            }

            const colSums = {};
            options.forEach(opt => colSums[opt] = 0);
            let tbodyHtml = '';

            sortedIndicators.forEach(ind => {
                const d = ind.data.find(d => Number(d.year) === tableYear);
                const indTotal = d ? (d.value || 0) : 0;
                const indBreakdown = ind.breakdowns?.[secondaryKey] || {};
                const pctInd = grandTotal > 0 ? (Math.round((indTotal / grandTotal) * 1000) / 10) : 0;

                tbodyHtml += `<tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors duration-100 group">
                    <td class="px-3 sm:px-6 md:px-8 py-3.5 font-semibold text-slate-800 dark:text-slate-200 sticky left-0 bg-white dark:bg-slate-900 group-hover:bg-slate-50 dark:group-hover:bg-slate-800/50 z-10 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] transition-colors text-xs leading-snug">
                        ${escapeHtml(ind.name)}
                    </td>`;

                options.forEach((opt, idx) => {
                    const val = indBreakdown[opt] ?? 0;
                    colSums[opt] += val;
                    const colColor = safeColor(colors[idx]);
                    const pctCell = indTotal > 0 ? (Math.round((val / indTotal) * 1000) / 10) : 0;

                    tbodyHtml += `<td class="px-3 sm:px-4 py-3.5 text-right whitespace-nowrap">
                        <span class="text-xs font-bold" style="color: ${colColor}">${val.toLocaleString('id-ID')}</span>
                        ${indTotal > 0 ? `<span class="text-[11px] font-semibold ml-1 opacity-80" style="color: ${colColor}">(${pctCell.toString().replace('.', ',')}%)</span>` : ''}
                    </td>`;
                });

                tbodyHtml += `<td class="px-3 sm:px-6 md:px-8 py-3.5 text-right text-xs font-extrabold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                    ${indTotal.toLocaleString('id-ID')}
                    ${grandTotal > 0 ? `<span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium ml-1">(${pctInd.toString().replace('.', ',')}%)</span>` : ''}
                </td></tr>`;
            });
            tbody.innerHTML = tbodyHtml;

            if (tfoot) {
                let tfootHtml = `<tr>
                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-xs text-slate-900 dark:text-slate-100 font-extrabold uppercase tracking-wider sticky left-0 bg-slate-100 dark:bg-slate-800 z-20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Total</td>`;
                options.forEach((opt, idx) => {
                    const sumVal = colSums[opt] || 0;
                    const colColor = safeColor(colors[idx]);
                    const pctCol = grandTotal > 0 ? (Math.round((sumVal / grandTotal) * 1000) / 10) : 0;

                    tfootHtml += `<td class="px-3 sm:px-4 py-3.5 text-right text-xs font-black whitespace-nowrap" style="color: ${colColor}">
                        ${sumVal.toLocaleString('id-ID')}
                        ${grandTotal > 0 ? `<span class="text-[11px] font-bold ml-1 opacity-90" style="color: ${colColor}">(${pctCol.toString().replace('.', ',')}%)</span>` : ''}
                    </td>`;
                });
                tfootHtml += `<td class="px-3 sm:px-6 md:px-8 py-3.5 text-right text-xs font-black text-slate-900 dark:text-slate-100 whitespace-nowrap">
                    ${grandTotal.toLocaleString('id-ID')}
                </td></tr>`;
                tfoot.innerHTML = tfootHtml;
            }

        } else {
            const grandTotal = sortedIndicators.reduce((sum, ind) => {
                const d = ind.data.find(d => Number(d.year) === tableYear);
                return sum + (d ? d.value : 0);
            }, 0);

            if (thead) {
                thead.innerHTML = `<tr class="border-t border-slate-100 dark:border-slate-800 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950">
                    <th class="text-left px-3 sm:px-6 md:px-8 py-3 text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 sticky left-0 bg-slate-50 dark:bg-slate-950 z-20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] min-w-[130px] sm:min-w-[200px]">Indikator</th>
                    <th class="text-right px-3 sm:px-6 md:px-8 py-2.5 text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 whitespace-nowrap leading-tight">
                        Total<br>
                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 normal-case tracking-normal">${safeUnit}</span>
                    </th>
                </tr>`;
            }

            let tbodyHtml = '';
            sortedIndicators.forEach(ind => {
                const d = ind.data.find(d => Number(d.year) === tableYear);
                const valT = d ? (d.value ?? 0) : 0;
                const pctT = grandTotal > 0 ? (Math.round((valT / grandTotal) * 1000) / 10) : 0;

                tbodyHtml += `<tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors duration-100 group">
                    <td class="px-3 sm:px-6 md:px-8 py-3.5 font-semibold text-slate-800 dark:text-slate-200 sticky left-0 bg-white dark:bg-slate-900 group-hover:bg-slate-50 dark:group-hover:bg-slate-800/50 z-10 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] transition-colors text-xs leading-snug">
                        ${escapeHtml(ind.name)}
                    </td>
                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-right text-xs font-extrabold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                        ${valT.toLocaleString('id-ID')}
                        ${grandTotal > 0 ? `<span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium ml-1">(${pctT.toString().replace('.', ',')}%)</span>` : ''}
                    </td>
                </tr>`;
            });
            tbody.innerHTML = tbodyHtml;

            if (tfoot) {
                tfoot.innerHTML = `<tr>
                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-xs text-slate-900 dark:text-slate-100 font-extrabold uppercase tracking-wider sticky left-0 bg-slate-100 dark:bg-slate-800 z-20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Total</td>
                    <td class="px-3 sm:px-6 md:px-8 py-3.5 text-right text-xs font-black text-slate-900 dark:text-slate-100 whitespace-nowrap">${grandTotal.toLocaleString('id-ID')}</td>
                </tr>`;
            }
        }
    };

    // ── Main render function ────────────────────────────────────────────────
    window.renderStatChart = function(slug, type, showPercent, filterYear, compareYear, secondaryKey) {
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#e2e8f0' : '#334155'; // slate-200 / slate-700
        const mutedColor = isDark ? '#94a3b8' : '#64748b'; // slate-400 / slate-500
        const titleColor = isDark ? '#f8fafc' : '#0f172a'; // slate-50 / slate-900

        const cat = categoryData[slug];
        if (!cat) return;
        const el = document.getElementById('chart-' + slug);
        if (!el || !el.isConnected) return;

        try {
            if (chartInstances[slug]) {
                chartInstances[slug].destroy();
                delete chartInstances[slug];
            }
        } catch (e) {
            delete chartInstances[slug];
        }

        let filteredIndicators = sortIndicators(cat, cat.indicators);

        let activeYears = cat.years.map(Number);
        if (filterYear && filterYear !== 'all') {
            activeYears = [Number(filterYear)];
        }

        let compareYearNum = null;
        if (compareYear && compareYear !== 'none') {
            compareYearNum = Number(compareYear);
        }

        // Render dynamic table matching chart
        window.updateStatTableDOM(slug, secondaryKey, filterYear !== 'all' ? filterYear : null);

        // ── DYNAMIC SECONDARY BREAKDOWN CHART (HORIZONTAL STACKED BAR) ────
        if (compareYear === 'none' && secondaryKey && secondaryKey !== 'none' && cat.secondaryConfigs && cat.secondaryConfigs[secondaryKey]) {
            const secConf = cat.secondaryConfigs[secondaryKey];
            const options = secConf.options || [];
            const secColors = secConf.colors || [];

            const yr = activeYears[0];
            const series = options.map((opt) => {
                return {
                    name: opt,
                    data: filteredIndicators.map(ind => {
                        const raw = ind.breakdowns?.[secondaryKey]?.[opt] ?? 0;
                        const indData = ind.data.find(d => Number(d.year) === yr);
                        const indTotal = indData ? indData.value : 0;
                        if (showPercent && indTotal > 0) {
                            return Math.round((raw / indTotal) * 1000) / 10;
                        }
                        return raw;
                    })
                };
            });

            const calculatedHeight = Math.max(380, filteredIndicators.length * 48);

            const config = {
                chart: {
                    type: 'bar',
                    stacked: true,
                    stackType: showPercent ? '100%' : undefined,
                    height: calculatedHeight,
                    fontFamily: 'Inter, sans-serif',
                    toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } }
                },
                colors: secColors,
                series: series,
                dataLabels: { enabled: false },
                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 4,
                        barHeight: '62%',
                    }
                },
                xaxis: {
                    categories: filteredIndicators.map(i => i.name),
                    min: 0,
                    labels: {
                        style: { colors: mutedColor, fontWeight: 600, fontSize: '11px' },
                        formatter: (val) => showPercent ? val + '%' : (val % 1 === 0 ? val.toLocaleString('id-ID') : '')
                    },
                    axisBorder: { show: false }, axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        show: true,
                        style: { colors: textColor, fontWeight: 700, fontSize: '11px' }
                    }
                },
                grid: { borderColor: 'rgba(148,163,184,0.08)', strokeDashArray: 5, xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } } },
                legend: {
                    show: true,
                    position: 'bottom',
                    fontFamily: 'Inter, sans-serif',
                    fontWeight: 600,
                    fontSize: '11px',
                    labels: { colors: mutedColor },
                    markers: { width: 8, height: 8, radius: 8, offsetY: -1 }
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    y: { formatter: (val, opts) => {
                        const unit = filteredIndicators[opts.dataPointIndex]?.unit || '';
                        if (showPercent) return val + '%';
                        return val.toLocaleString('id-ID') + (unit ? ' ' + unit : '');
                    }}
                }
            };
            chartInstances[slug] = new ApexCharts(el, config);
            chartInstances[slug].render();
            return;
        }

        // Calculate grand total (for percentage)
        const grandTotals = {};
        if (showPercent) {
            activeYears.forEach(yr => {
                grandTotals[yr] = filteredIndicators.reduce((sum, ind) => {
                    const d = ind.data.find(d => Number(d.year) === yr);
                    return sum + (d ? d.value : 0);
                }, 0);
            });
        }

        const getValue = (ind, yr) => {
            const d = ind.data.find(d => Number(d.year) === yr);
            const raw = d ? d.value : 0;
            if (showPercent && grandTotals[yr] > 0) {
                return Math.round((raw / grandTotals[yr]) * 1000) / 10;
            }
            return raw;
        };

        // ── BAR / LINE (STANDARD) ──────────────────────────────────────────
        if (type === 'bar' || type === 'line') {
            let series;

            if (compareYearNum !== null && activeYears.length === 1) {
                const yr1 = activeYears[0];
                const yr2 = compareYearNum;
                series = [
                    {
                        name: String(yr1),
                        data: filteredIndicators.map(ind => getValue(ind, yr1)),
                    },
                    {
                        name: String(yr2),
                        data: filteredIndicators.map(ind => getValue(ind, yr2)),
                    },
                ];
            } else if (filteredIndicators.length === 1 && activeYears.length > 1) {
                series = [{
                    name: filteredIndicators[0].name,
                    data: activeYears.map(yr => getValue(filteredIndicators[0], yr)),
                }];
            } else {
                if (activeYears.length === 1) {
                    const yr = activeYears[0];
                    series = [{
                        name: String(yr),
                        data: filteredIndicators.map(ind => getValue(ind, yr)),
                    }];
                } else {
                    series = filteredIndicators.map(ind => ({
                        name: ind.name,
                        data: activeYears.map(yr => getValue(ind, yr)),
                    }));
                }
            }

            const colors = (compareYearNum !== null && activeYears.length === 1)
                ? ['#10b981', '#0ea5e9']
                : filteredIndicators.map((i, idx) => i.color || palette[idx % palette.length]);

            const xCats = (compareYearNum !== null && activeYears.length === 1)
                ? filteredIndicators.map(i => i.name)
                : (activeYears.length === 1 ? filteredIndicators.map(i => i.name) : activeYears.map(String));

            const config = {
                chart: {
                    type: type,
                    height: 380,
                    fontFamily: 'Inter, sans-serif',
                    toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } }
                },
                colors: colors,
                series: series,
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: type === 'line' ? 3 : 0 },
                plotOptions: { bar: { borderRadius: 6, columnWidth: filteredIndicators.length > 6 ? '80%' : '55%', distributed: (type === 'bar' && series.length === 1) } },
                xaxis: {
                    categories: xCats,
                    labels: {
                        show: type !== 'bar' || series.length > 1,
                        rotate: -35,
                        rotateAlways: false,
                        hideOverlappingLabels: true,
                        style: { colors: mutedColor, fontWeight: 600, fontSize: '11px' }
                    },
                    axisBorder: { show: false }, axisTicks: { show: false }
                },
                yaxis: {
                    min: 0,
                    labels: {
                        style: { colors: mutedColor, fontWeight: 600, fontSize: '11px' },
                        formatter: (val) => {
                            if (showPercent) return val + '%';
                            if (val % 1 === 0) return val.toLocaleString('id-ID');
                            return '';
                        }
                    }
                },
                grid: { borderColor: 'rgba(148,163,184,0.08)', strokeDashArray: 5, xaxis: { lines: { show: false } }, yaxis: { lines: { show: true } } },
                legend: {
                    show: true,
                    position: 'bottom',
                    fontFamily: 'Inter, sans-serif',
                    fontWeight: 600,
                    fontSize: '11px',
                    labels: { colors: mutedColor },
                    markers: { width: 8, height: 8, radius: 8, offsetY: -1 }
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    y: { formatter: (val, opts) => {
                        const usePointIndex = activeYears.length === 1 || compareYearNum !== null;
                        const unit = filteredIndicators[usePointIndex ? opts.dataPointIndex : opts.seriesIndex]?.unit || '';
                        if (showPercent) return val + '%';
                        return val.toLocaleString('id-ID') + (unit ? ' ' + unit : '');
                    }}
                }
            };
            chartInstances[slug] = new ApexCharts(el, config);
            chartInstances[slug].render();
            return;
        }

        // ── DOUGHNUT ───────────────────────────────────────────────────────
        if (type === 'doughnut') {
            const latestYear = activeYears.length ? Math.max(...activeYears) : new Date().getFullYear();
            const values = filteredIndicators.map(ind => getValue(ind, latestYear));
            const colors = filteredIndicators.map((i, idx) => i.color || palette[idx % palette.length]);

            const config = {
                chart: { type: 'donut', height: 380, fontFamily: 'Inter, sans-serif' },
                colors: colors,
                labels: filteredIndicators.map(i => i.name),
                series: values,
                dataLabels: { enabled: false },
                stroke: { show: false },
                plotOptions: {
                    pie: { donut: {
                        size: '72%',
                        labels: {
                            show: true,
                            name: { show: true, fontFamily: 'Poppins, sans-serif', fontWeight: 700, fontSize: '13px', color: mutedColor },
                            value: { show: true, fontFamily: 'Inter, sans-serif', fontWeight: 800, fontSize: '22px', color: titleColor,
                                formatter: (val) => showPercent ? val + '%' : Number(val).toLocaleString('id-ID') },
                            total: {
                                show: true,
                                label: 'Total (' + latestYear + ')',
                                fontFamily: 'Poppins, sans-serif', fontWeight: 700, fontSize: '11px', color: mutedColor,
                                formatter: (w) => {
                                    const tot = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                    return showPercent ? '100%' : tot.toLocaleString('id-ID');
                                }
                            }
                        }
                    }}
                },
                legend: { position: 'bottom', fontFamily: 'Inter, sans-serif', fontWeight: 600, fontSize: '11px', labels: { colors: mutedColor }, markers: { width: 8, height: 8, radius: 8, offsetY: -1 } },
                tooltip: { theme: isDark ? 'dark' : 'light', y: { formatter: (val) => {
                    if (showPercent) return val + '%';
                    return val.toLocaleString('id-ID');
                }}}
            };
            chartInstances[slug] = new ApexCharts(el, config);
            chartInstances[slug].render();
        }
    };

    // ── Lingkungans Map ─────────────────────────────────────────────────────────
    const lingkunganNames = {
        @foreach($lingkungans as $d)
        '{{ $d->id }}': '{{ addslashes($d->name) }}',
        @endforeach
    };

    // ── Alpine component ───────────────────────────────────────────────────
    window.statistikApp = function() {
        const defaultSlug = '{{ request()->query('kategori', $categories->first()?->slug ?? '') }}';
        return {
            activeTab: defaultSlug || Object.keys(categoryData)[0] || '',
            selectedLingkungan: '{{ $selectedLingkunganId ?? '' }}',
            selectedYear: '{{ date('Y') }}',
            isLoading: false,

            getLingkunganTitleSuffix() {
                if (this.selectedLingkungan && lingkunganNames[this.selectedLingkungan]) {
                    return ' - Lingkungan ' + lingkunganNames[this.selectedLingkungan];
                }
                return '';
            },

            init() {
                this.$nextTick(() => {
                    this.renderActiveChart();
                    this.updateUrl(this.activeTab);
                });

                new MutationObserver(() => {
                    this.renderActiveChart();
                }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            },
            onCategoryChange(slug) {
                this.activeTab = slug;
                this.$nextTick(() => {
                    this.renderActiveChart();
                    this.updateUrl(slug);
                });
            },
            onFilterChange() {
                this.fetchData();
            },
            resetFilters() {
                this.selectedLingkungan = '';
                this.selectedYear = '{{ date('Y') }}';
                this.fetchData();
            },
            async fetchData() {
                this.isLoading = true;
                const params = new URLSearchParams();
                if (this.activeTab) params.set('kategori', this.activeTab);
                if (this.selectedLingkungan) params.set('lingkungan_id', this.selectedLingkungan);
                if (this.selectedYear) params.set('year', this.selectedYear);
                params.set('json', '1');

                try {
                    const res = await fetch(`/statistik?${params.toString()}`);
                    if (!res.ok) throw new Error('Fetch failed');
                    const json = await res.json();

                    Object.keys(json).forEach(slug => {
                        if (categoryData[slug]) {
                            const newCat = json[slug];
                            categoryData[slug].years = newCat.years || [];
                            categoryData[slug].indicators = newCat.indicators;
                            if (newCat.secondaryConfigs) {
                                categoryData[slug].secondaryConfigs = newCat.secondaryConfigs;
                            }
                        }
                    });

                    this.renderActiveChart();
                    this.updateUrl(this.activeTab);
                } catch (e) {
                    console.error('Error fetching stat data:', e);
                } finally {
                    this.isLoading = false;
                }
            },
            renderActiveChart() {
                if (!categoryData[this.activeTab]) return;
                setTimeout(() => {
                    const chartCard = document.querySelector(`[data-panel-slug="${this.activeTab}"] [x-data]`);
                    if (chartCard && chartCard._x_dataStack && chartCard._x_dataStack[0]) {
                        const state = chartCard._x_dataStack[0];
                        window.renderStatChart(this.activeTab, state.currentType || 'bar', state.showPercent || false, state.filterYear || 'all', state.compareYear || 'none', state.activeSecondaryKey || 'none');
                    } else {
                        window.renderStatChart(this.activeTab, 'bar', false, 'all', 'none', 'none');
                    }
                }, 50);
            },
            updateUrl(slug) {
                const url = new URL(window.location);
                url.searchParams.set('kategori', slug);
                if (this.selectedLingkungan) {
                    url.searchParams.set('lingkungan_id', this.selectedLingkungan);
                } else {
                    url.searchParams.delete('lingkungan_id');
                }
                if (this.selectedYear) {
                    url.searchParams.set('year', this.selectedYear);
                } else {
                    url.searchParams.delete('year');
                }
                window.history.replaceState({}, '', url.toString());
            }
        };
    };
</script>

<script>
// ── Ekspor Tabel ───────────────────────────────────────────────────────────
function getTableData(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return { headers: [], rows: [] };

    const headers = [];
    table.querySelectorAll('thead tr:first-child th').forEach(th => {
        headers.push(th.innerText.trim());
    });

    const rows = [];
    table.querySelectorAll('tbody tr, tfoot tr').forEach(tr => {
        const row = [];
        tr.querySelectorAll('td').forEach(td => {
            row.push(td.innerText.trim().replace(/\n/g, ' '));
        });
        if (row.length) rows.push(row);
    });

    return { headers, rows };
}

function generateExportFilename(categoryName, villageName, ext) {
    const vName = villageName ? villageName.toLowerCase().replace(/[^a-z0-9]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '') : '';
    const cName = categoryName ? categoryName.toLowerCase().replace(/[^a-z0-9]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '') : 'data';
    const year = document.querySelector('[x-model="selectedYear"]')?.value || new Date().getFullYear();
    
    let filename = 'statistik_' + cName;
    if (vName) {
        filename = 'desa_' + vName + '_' + filename;
    }
    filename += '_' + year + '.' + ext;
    return filename;
}

function exportTableCSV(tableId, categoryName, villageName) {
    const { headers, rows } = getTableData(tableId);
    const escape = v => '"' + String(v).replace(/"/g, '""') + '"';
    const lines = [];

    if (villageName) {
        lines.push(escape('PEMERINTAH KELURAHAN ' + villageName.toUpperCase()));
    }
    lines.push(escape('TABEL STATISTIK ' + (categoryName || '').toUpperCase()));
    lines.push(escape('Diekspor: ' + new Date().toLocaleDateString('id-ID', { dateStyle: 'long' })));
    lines.push('');

    lines.push(headers.map(escape).join(','));
    rows.forEach(row => lines.push(row.map(escape).join(',')));

    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = generateExportFilename(categoryName, villageName, 'csv');
    a.click();
}

async function exportTableExcel(tableId, categoryName, villageName) {
    if (typeof XLSX === 'undefined') {
        try {
            await loadExportScript('https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js');
        } catch (e) {
            alert('Pustaka Excel gagal dimuat. Periksa koneksi internet lalu coba lagi.');
            return;
        }
    }
    const { headers, rows } = getTableData(tableId);
    const headerRows = [];

    if (villageName) {
        headerRows.push(['PEMERINTAH KELURAHAN ' + villageName.toUpperCase()]);
    }
    headerRows.push(['TABEL STATISTIK ' + (categoryName || '').toUpperCase()]);
    headerRows.push(['Diekspor: ' + new Date().toLocaleDateString('id-ID', { dateStyle: 'long' })]);
    headerRows.push([]);

    const ws = XLSX.utils.aoa_to_sheet([...headerRows, headers, ...rows]);

    ws['!cols'] = headers.map((h, i) => ({
        wch: Math.max(h.length, ...rows.map(r => String(r[i] || '').length), 12) + 4
    }));

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, categoryName || 'Data');
    XLSX.writeFile(wb, generateExportFilename(categoryName, villageName, 'xlsx'));
}

@php
    $pdfLetterhead = [
        'regencyName' => trim((string) preg_replace('/^(?:Kabupaten|Kab\.|Kota)\s+/iu', '', trim((string) ($site_settings['regency_name'] ?? '')))),
        'districtName' => trim((string) preg_replace('/^(?:Kecamatan|Kec\.)\s+/iu', '', trim((string) ($site_settings['district_name'] ?? '')))),
        'villageName' => trim((string) preg_replace('/^(?:Desa|Kelurahan)\s+/iu', '', trim((string) ($site_settings['village_name'] ?? '')))),
        'address' => trim((string) ($site_settings['village_address'] ?? '')),
        'email' => trim((string) ($site_settings['village_email'] ?? '')),
        'website' => (string) preg_replace('/^www\./i', '', (string) (parse_url(url('/'), PHP_URL_HOST) ?: '')),
        'logoUrl' => file_exists(public_path('img/sinjai.png')) ? asset('img/sinjai.png') : (! empty($site_settings['site_logo']) ? asset('storage/' . ltrim((string) $site_settings['site_logo'], '/')) : null),
        'unitLabel' => 'KELURAHAN',
        'showDistrictLine' => true,
    ];
@endphp

async function loadPdfLogoDataUrl(url) {
    if (!url) return null;
    try {
        const img = await new Promise((resolve, reject) => {
            const el = new Image();
            el.crossOrigin = 'anonymous';
            el.onload = () => resolve(el);
            el.onerror = reject;
            el.src = url;
        });
        const canvas = document.createElement('canvas');
        canvas.width = img.naturalWidth;
        canvas.height = img.naturalHeight;
        canvas.getContext('2d').drawImage(img, 0, 0);
        return { dataUrl: canvas.toDataURL('image/png'), ratio: img.naturalWidth / Math.max(img.naturalHeight, 1) };
    } catch (e) {
        return null;
    }
}

async function exportTablePDF(tableId, categoryName, villageName) {
    try {
        if (typeof window.jspdf === 'undefined') {
            await loadExportScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js');
        }
        if (!window.jspdf?.jsPDF?.API?.autoTable) {
            await loadExportScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js');
        }
    } catch (e) {
        alert('Pustaka PDF gagal dimuat. Periksa koneksi internet lalu coba lagi.');
        return;
    }

    const letterhead = @json($pdfLetterhead);
    const { jsPDF } = window.jspdf;
    const { headers, rows } = getTableData(tableId);
    const logo = await loadPdfLogoDataUrl(letterhead.logoUrl);

    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const pageWidth = doc.internal.pageSize.getWidth();
    const pageHeight = doc.internal.pageSize.getHeight();
    const marginX = 16;
    const centerX = pageWidth / 2;

    // Kop surat resmi terpusat (selaras dengan service-letter & service-recap)
    let headerY = 17;
    const headerStartY = 12;
    if (logo) {
        let logoW = 17;
        let logoH = logoW / logo.ratio;
        if (logoH > 20) {
            logoH = 20;
            logoW = logoH * logo.ratio;
        }
        doc.addImage(logo.dataUrl, 'PNG', marginX, headerStartY + 1, logoW, logoH);
    }

    doc.setTextColor(17, 24, 39);
    if (letterhead.regencyName) {
        doc.setFont('times', 'bold');
        doc.setFontSize(11.5);
        doc.text('PEMERINTAH KABUPATEN ' + letterhead.regencyName.toUpperCase(), centerX, headerY, { align: 'center' });
        headerY += 5.2;
    }
    if (letterhead.showDistrictLine && letterhead.districtName) {
        doc.setFont('times', 'bold');
        doc.setFontSize(11.5);
        doc.text('KECAMATAN ' + letterhead.districtName.toUpperCase(), centerX, headerY, { align: 'center' });
        headerY += 5.2;
    }
    const cleanUnitName = (letterhead.villageName || villageName || 'Kelurahan').replace(/^(?:Desa|Kelurahan|Kecamatan)\s+/i, '').trim();
    doc.setFont('times', 'bold');
    doc.setFontSize(14.5);
    doc.text(letterhead.unitLabel + ' ' + cleanUnitName.toUpperCase(), centerX, headerY + 0.8, { align: 'center' });
    headerY += 5.6;

    const contacts = [letterhead.address, letterhead.email, letterhead.website].filter(Boolean);
    if (contacts.length > 0) {
        doc.setFont('times', 'italic');
        doc.setFontSize(9);
        doc.setTextColor(55, 65, 81);
        doc.text(contacts.join(' • '), centerX, headerY, { align: 'center' });
        headerY += 4;
    }

    const dividerY = Math.max(headerY + 1.5, logo ? headerStartY + 23 : headerY + 1.5);
    doc.setDrawColor(17, 24, 39);
    doc.setLineWidth(0.75);
    doc.line(marginX, dividerY, pageWidth - marginX, dividerY);
    doc.setLineWidth(0.25);
    doc.line(marginX, dividerY + 1.4, pageWidth - marginX, dividerY + 1.4);

    // Blok judul dokumen terpusat
    const titleText = categoryName ? 'Tabel Statistik ' + categoryName : 'Data Statistik';
    const titleUpper = titleText.toUpperCase();
    const titleY = dividerY + 8.5;
    doc.setFont('times', 'bold');
    doc.setFontSize(12);
    doc.setTextColor(17, 24, 39);
    doc.text(titleUpper, centerX, titleY, { align: 'center' });
    const titleWidth = doc.getTextWidth(titleUpper);
    doc.setDrawColor(17, 24, 39);
    doc.setLineWidth(0.45);
    doc.line(centerX - titleWidth / 2, titleY + 1.2, centerX + titleWidth / 2, titleY + 1.2);

    const exportDate = new Date().toLocaleDateString('id-ID', { dateStyle: 'long' });
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8.5);
    doc.setTextColor(55, 65, 81);
    doc.text('Waktu ekspor: ' + exportDate, centerX, titleY + 6, { align: 'center' });

    doc.autoTable({
        head: [headers],
        body: rows,
        startY: titleY + 10.5,
        styles: {
            font: 'helvetica',
            fontSize: 8.5,
            cellPadding: 2.5,
            valign: 'middle',
            textColor: [17, 24, 39],
            lineColor: [203, 213, 225],
            lineWidth: 0.2,
        },
        headStyles: {
            fillColor: [241, 245, 249],
            textColor: [15, 23, 42],
            fontStyle: 'bold',
            halign: 'left',
            lineColor: [148, 163, 184],
            lineWidth: 0.25,
        },
        columnStyles: { 0: { halign: 'left' } },
        alternateRowStyles: { fillColor: [248, 250, 252] },
        didParseCell(data) {
            if (data.section === 'body' && data.row.index === rows.length - 1) {
                data.cell.styles.fontStyle = 'bold';
                data.cell.styles.fillColor = [241, 245, 249];
            }
        },
        margin: { top: 14, left: marginX, right: marginX, bottom: 22 },
    });

    // Footer resmi di setiap halaman (selaras dengan service-letter & service-recap)
    const totalPages = doc.internal.getNumberOfPages();
    const footerLineY = pageHeight - 13.5;
    const footerTextY = pageHeight - 9.5;
    for (let i = 1; i <= totalPages; i++) {
        doc.setPage(i);
        doc.setDrawColor(203, 213, 225);
        doc.setLineWidth(0.25);
        doc.line(marginX, footerLineY, pageWidth - marginX, footerLineY);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(7.5);
        doc.setTextColor(71, 85, 105);
        doc.text(titleText + ' • ' + exportDate, marginX, footerTextY);
        doc.text('Halaman ' + i + ' dari ' + totalPages, pageWidth - marginX, footerTextY, { align: 'right' });
    }

    doc.save(generateExportFilename(categoryName, villageName, 'pdf'));
}
</script>
@endpush
