@extends('layouts.app')

@section('title', 'Agenda Kegiatan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Kalender kegiatan bulanan, agenda tahunan, jadwal musyawarah, serta acara kemasyarakatan resmi Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
<x-page-header
    breadcrumb="Agenda"
    title="Agenda"
    highlight="Kegiatan"
    :description="'Jadwal kegiatan dan agenda tahunan Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

<div
    x-data="agendaPage({
        agendas: {{ Js::from($agendas) }},
        initialTab: {{ Js::from($initialTab) }}
    })"
    class="bg-slate-50 dark:bg-slate-950 min-h-screen pb-16"
>
    {{-- Stats & Tabs Bar --}}
    <div class="bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block animate-pulse"></span>
                    <span class="font-semibold text-slate-700 dark:text-slate-200">Jadwal kegiatan kelurahan</span>
                </div>
                <div class="flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-calendar-check text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $upcomingCount }}</span> akan datang
                </div>
                <div class="flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-rotate text-amber-500" aria-hidden="true"></i>
                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $annualCount }}</span> tahunan
                </div>
            </div>

            <div class="grid grid-cols-3 sm:flex sm:flex-wrap items-center gap-2 w-full lg:w-auto" role="tablist" aria-label="Tampilan Agenda">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'kalender'"
                    @click="activeTab = 'kalender'"
                    class="min-h-11 px-3 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold active:scale-95 transition-all duration-200 cursor-pointer inline-flex items-center justify-center gap-1.5 sm:gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    :class="activeTab === 'kalender' ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                >
                    <i class="fa-regular fa-calendar-days text-xs" aria-hidden="true"></i>
                    <span>Kalender</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'daftar'"
                    @click="activeTab = 'daftar'"
                    class="min-h-11 px-3 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold active:scale-95 transition-all duration-200 cursor-pointer inline-flex items-center justify-center gap-1.5 sm:gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    :class="activeTab === 'daftar' ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                >
                    <i class="fa-solid fa-list-ul text-xs" aria-hidden="true"></i>
                    <span>Daftar</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'tahunan'"
                    @click="activeTab = 'tahunan'"
                    class="min-h-11 px-3 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold active:scale-95 transition-all duration-200 cursor-pointer inline-flex items-center justify-center gap-1.5 sm:gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    :class="activeTab === 'tahunan' ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                >
                    <i class="fa-solid fa-star text-xs" aria-hidden="true"></i>
                    <span>Tahunan</span>
                </button>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-6">
        {{-- Pencarian --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-3.5 sm:p-4 flex items-center justify-between gap-3 shadow-lg shadow-slate-200/40 dark:shadow-slate-950/40">
            <div class="relative w-full sm:w-80">
                <i class="fa-solid fa-magnifying-glass text-xs text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" aria-hidden="true"></i>
                <input
                    type="search"
                    x-model.trim="searchQuery"
                    placeholder="Cari agenda"
                    aria-label="Cari agenda"
                    class="w-full min-h-11 pl-9 pr-3 py-2 text-base sm:text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 dark:placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-500"
                >
            </div>
        </div>

        {{-- MODE 1: KALENDER BULANAN --}}
        <div x-show="activeTab === 'kalender'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 min-w-0 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                <div class="flex items-center justify-between gap-2 mb-4 sm:mb-5">
                    <h2 class="font-heading text-base sm:text-xl font-black text-slate-900 dark:text-slate-100 truncate" x-text="monthTitle"></h2>
                    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                        <button
                            type="button"
                            @click="prevMonth()"
                            aria-label="Bulan sebelumnya"
                            class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-primary-50 dark:hover:bg-primary-950/40 cursor-pointer transition"
                        >
                            <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            @click="goToday()"
                            class="min-h-11 px-2.5 sm:px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-primary-50 dark:hover:bg-primary-950/40 cursor-pointer whitespace-nowrap transition"
                        >
                            Hari Ini
                        </button>
                        <button
                            type="button"
                            @click="nextMonth()"
                            aria-label="Bulan berikutnya"
                            class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-primary-50 dark:hover:bg-primary-950/40 cursor-pointer transition"
                        >
                            <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-1 sm:gap-1.5 text-center text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                    <div>Min</div>
                    <div>Sen</div>
                    <div>Sel</div>
                    <div>Rab</div>
                    <div>Kam</div>
                    <div>Jum</div>
                    <div>Sab</div>
                </div>

                <div class="grid grid-cols-7 gap-1 sm:gap-1.5">
                    <template x-for="(cell, idx) in calendarCells" :key="idx">
                        <button
                            type="button"
                            :disabled="!cell.dateStr"
                            @click="cell.dateStr && (selectedDate = cell.dateStr)"
                            class="relative min-h-11 sm:min-h-14 rounded-xl p-1 sm:p-1.5 flex flex-col items-center justify-center border text-xs sm:text-sm font-bold transition"
                            :class="{
                                'border-transparent bg-transparent cursor-default': !cell.dateStr,
                                'border-primary-600 bg-primary-600 text-white shadow-sm cursor-pointer': cell.dateStr && selectedDate === cell.dateStr,
                                'border-primary-300 dark:border-primary-800 bg-primary-50/70 dark:bg-primary-950/30 text-primary-700 dark:text-primary-300 cursor-pointer hover:border-primary-500': cell.dateStr && selectedDate !== cell.dateStr && cell.events.length > 0,
                                'border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 text-slate-700 dark:text-slate-300 cursor-pointer hover:border-slate-300 dark:hover:border-slate-600': cell.dateStr && selectedDate !== cell.dateStr && cell.events.length === 0
                            }"
                        >
                            <span x-text="cell.day || ''"></span>
                            <template x-if="cell.dateStr && cell.events.length > 0">
                                <span
                                    class="mt-1 inline-flex items-center gap-1 text-[11px] font-black px-1.5 py-0.5 rounded-full"
                                    :class="selectedDate === cell.dateStr ? 'bg-white/20 text-white' : 'bg-primary-600 text-white'"
                                    x-text="cell.events.length"
                                ></span>
                            </template>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Panel Detail Tanggal Terpilih / Kegiatan Bulan Ini --}}
            <div class="lg:col-span-5 min-w-0 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-heading text-base sm:text-lg font-black text-slate-900 dark:text-slate-100">
                        <span x-show="selectedDate" x-text="formatDisplayDate(selectedDate)"></span>
                        <span x-show="!selectedDate" x-text="monthTitle"></span>
                    </h3>
                    <button
                        type="button"
                        x-show="selectedDate"
                        @click="selectedDate = null"
                        class="text-xs font-bold text-primary-700 dark:text-primary-400 hover:underline transition-colors duration-200 cursor-pointer"
                    >
                        Semua Bulan Ini
                    </button>
                </div>

                <template x-if="calendarPanelAgendas.length === 0">
                    <div class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        <i class="fa-regular fa-calendar-xmark text-2xl mb-2 block text-slate-400" aria-hidden="true"></i>
                        <span x-text="searchQuery ? 'Tidak ada agenda yang cocok dengan pencarian.' : (selectedDate ? 'Tidak ada agenda pada tanggal ini.' : 'Belum ada agenda pada bulan ini.')"></span>
                    </div>
                </template>

                <div class="space-y-4 lg:max-h-[34rem] lg:overflow-y-auto lg:pr-1">
                    <template x-for="item in calendarPanelAgendas" :key="item.id">
                        @include('agendas.partials.card', ['compact' => true])
                    </template>
                </div>
            </div>
        </div>

        {{-- MODE 2 & 3: DAFTAR AGENDA / AGENDA TAHUNAN --}}
        <div x-show="activeTab !== 'kalender'" x-cloak>
            <template x-if="filteredListAgendas.length === 0">
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 sm:p-8 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 text-center">
                    <template x-if="searchQuery">
                        <div class="py-6">
                            <i class="fa-solid fa-magnifying-glass text-2xl text-slate-400 mb-3 block" aria-hidden="true"></i>
                            <h3 class="text-base font-heading font-bold text-slate-900 dark:text-slate-100">Agenda tidak ditemukan</h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 mb-4">Coba gunakan kata kunci lain atau hapus pencarian.</p>
                            <button type="button" @click="searchQuery = ''" class="inline-flex items-center justify-center min-h-11 px-5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                Hapus Pencarian
                            </button>
                        </div>
                    </template>
                    <template x-if="!searchQuery">
                        <x-empty-state
                            icon="fa-regular fa-calendar"
                            title="Belum Ada Agenda"
                        />
                    </template>
                </div>
            </template>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <template x-for="item in filteredListAgendas" :key="item.id">
                    @include('agendas.partials.card', ['compact' => false])
                </template>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function agendaPage({ agendas, initialTab }) {
    const now = new Date();
    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    return {
        agendas,
        activeTab: initialTab || 'kalender',
        searchQuery: '',
        currentYear: now.getFullYear(),
        currentMonth: now.getMonth(),
        selectedDate: null,

        get filteredAgendas() {
            const q = this.searchQuery.toLowerCase();
            return this.agendas.filter(item => {
                if (q) {
                    const haystack = `${item.title} ${item.location || ''} ${item.organizer || ''} ${item.description || ''}`.toLowerCase();
                    if (!haystack.includes(q)) return false;
                }
                return true;
            });
        },

        get filteredListAgendas() {
            if (this.activeTab === 'tahunan') {
                return this.filteredAgendas.filter(item => item.is_annual);
            }
            return this.filteredAgendas;
        },

        get monthTitle() {
            return `${monthNames[this.currentMonth]} ${this.currentYear}`;
        },

        get calendarCells() {
            const firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();
            const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
            const cells = [];

            for (let i = 0; i < firstDay; i++) {
                cells.push({ day: null, dateStr: null, events: [] });
            }

            for (let d = 1; d <= daysInMonth; d++) {
                const m = String(this.currentMonth + 1).padStart(2, '0');
                const dayStr = String(d).padStart(2, '0');
                const dateStr = `${this.currentYear}-${m}-${dayStr}`;
                const events = this.filteredAgendas.filter(item => item.start_date <= dateStr && dateStr <= item.end_date);
                cells.push({ day: d, dateStr, events });
            }

            return cells;
        },

        get calendarPanelAgendas() {
            if (this.selectedDate) {
                return this.filteredAgendas.filter(item => item.start_date <= this.selectedDate && this.selectedDate <= item.end_date);
            }
            const m = String(this.currentMonth + 1).padStart(2, '0');
            const monthStart = `${this.currentYear}-${m}-01`;
            const monthEnd = `${this.currentYear}-${m}-31`;
            return this.filteredAgendas.filter(item => item.end_date >= monthStart && item.start_date <= monthEnd);
        },

        prevMonth() {
            this.selectedDate = null;
            if (this.currentMonth === 0) {
                this.currentMonth = 11;
                this.currentYear--;
            } else {
                this.currentMonth--;
            }
        },

        nextMonth() {
            this.selectedDate = null;
            if (this.currentMonth === 11) {
                this.currentMonth = 0;
                this.currentYear++;
            } else {
                this.currentMonth++;
            }
        },

        goToday() {
            const today = new Date();
            this.currentYear = today.getFullYear();
            this.currentMonth = today.getMonth();
            this.selectedDate = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
        },

        formatDisplayDate(dateStr) {
            if (!dateStr) return '';
            const [y, m, d] = dateStr.split('-');
            return `${parseInt(d, 10)} ${monthNames[parseInt(m, 10) - 1]} ${y}`;
        }
    };
}
</script>
@endpush
@endsection
