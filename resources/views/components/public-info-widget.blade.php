<div
    x-data="{
        loading: true,
        weather: null,
        quake: null,
        prayer: null,
        async init() {
            try {
                const res = await fetch('/api/widgets/public-info', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.weather = data.weather;
                this.quake = data.quake;
                this.prayer = data.prayer;
            } catch (e) {
            } finally {
                this.loading = false;
            }
        }
    }"
    x-show="loading || weather || quake || prayer"
    class="bg-white dark:bg-slate-900 py-12 sm:py-16 md:py-20 lg:py-24 border-t border-slate-200/70 dark:border-slate-800/80"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 sm:mb-10 lg:mb-12">
            <div class="flex items-center gap-3 mb-4">
                <div class="h-px w-8 bg-primary-600"></div>
                <span class="text-primary-700 dark:text-primary-400 font-black text-xs uppercase tracking-widest">Informasi Terkini</span>
            </div>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100">
                Cuaca, Gempa, dan <span class="text-primary-700 dark:text-primary-400">Jadwal Shalat</span>
            </h2>
        </div>

        {{-- Kerangka Pemuatan Awal --}}
        <div x-show="loading" role="status" aria-busy="true" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 xl:gap-6 animate-pulse">
            <span class="sr-only">Memuat prakiraan cuaca, gempa terkini, dan jadwal shalat.</span>
            <div class="h-36 rounded-3xl bg-slate-100 dark:bg-slate-800"></div>
            <div class="h-36 rounded-3xl bg-slate-100 dark:bg-slate-800"></div>
            <div class="h-36 rounded-3xl bg-slate-100 dark:bg-slate-800 md:col-span-2 lg:col-span-1"></div>
        </div>

        <div x-show="!loading" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 xl:gap-6">
            {{-- 1. Prakiraan Cuaca BMKG --}}
            <template x-if="weather">
                <div class="rounded-3xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-black uppercase tracking-widest text-primary-700 dark:text-primary-400">Prakiraan Cuaca BMKG</p>
                            <p class="font-heading font-extrabold text-sm sm:text-base text-slate-900 dark:text-slate-100 mt-1 truncate" :title="weather.location" x-text="weather.location"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="weather.weather_desc"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <template x-if="weather.image">
                                <img :src="weather.image" :alt="weather.weather_desc || 'Ikon cuaca'" width="40" height="40" class="w-10 h-10 object-contain" loading="lazy">
                            </template>
                            <span class="font-heading font-black text-2xl tabular-nums text-slate-900 dark:text-slate-100" x-text="weather.temp + '°C'"></span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-slate-600 dark:text-slate-300 pt-3 border-t border-slate-200/70 dark:border-slate-800">
                        <span>Kelembapan <strong class="tabular-nums" x-text="weather.humidity + '%'"></strong></span>
                        <span>Angin <strong class="tabular-nums" x-text="weather.wind_speed + ' km/jam'"></strong></span>
                    </div>
                </div>
            </template>

            {{-- 2. Gempa Terkini BMKG --}}
            <template x-if="quake">
                <div class="rounded-3xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-black uppercase tracking-widest text-primary-700 dark:text-primary-400">Gempa Terkini BMKG</p>
                            <p class="font-heading font-extrabold text-sm sm:text-base text-slate-900 dark:text-slate-100 mt-1 line-clamp-2" x-text="quake.region"></p>
                        </div>
                        <span class="px-3 py-1.5 rounded-2xl bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 font-heading font-black text-sm tabular-nums shrink-0" x-text="'M ' + quake.magnitude"></span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400 pt-3 border-t border-slate-200/70 dark:border-slate-800 tabular-nums">
                        <span x-text="quake.date + ' • ' + quake.time"></span>
                        <span class="font-semibold text-slate-600 dark:text-slate-300" x-text="'Kedalaman ' + quake.depth"></span>
                    </div>
                </div>
            </template>

            {{-- 3. Jadwal Shalat --}}
            <template x-if="prayer">
                <div class="md:col-span-2 lg:col-span-1 rounded-3xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-black uppercase tracking-widest text-primary-700 dark:text-primary-400">Jadwal Shalat</p>
                            <p class="font-heading font-extrabold text-sm sm:text-base text-slate-900 dark:text-slate-100 mt-1 truncate" :title="prayer.location" x-text="prayer.location"></p>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 shrink-0" x-text="prayer.date"></span>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-y-3 gap-x-2 text-center pt-3 border-t border-slate-200/70 dark:border-slate-800">
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Subuh</p>
                            <p class="text-xs font-extrabold tabular-nums text-slate-800 dark:text-slate-100 mt-0.5" x-text="prayer.subuh"></p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Dzuhur</p>
                            <p class="text-xs font-extrabold tabular-nums text-slate-800 dark:text-slate-100 mt-0.5" x-text="prayer.dzuhur"></p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Ashar</p>
                            <p class="text-xs font-extrabold tabular-nums text-slate-800 dark:text-slate-100 mt-0.5" x-text="prayer.ashar"></p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Maghrib</p>
                            <p class="text-xs font-extrabold tabular-nums text-slate-800 dark:text-slate-100 mt-0.5" x-text="prayer.maghrib"></p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Isya</p>
                            <p class="text-xs font-extrabold tabular-nums text-slate-800 dark:text-slate-100 mt-0.5" x-text="prayer.isya"></p>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
