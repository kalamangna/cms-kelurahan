@props(['compact' => false])

<article class="min-w-0 break-words flex flex-col justify-between gap-3.5 {{ $compact ? 'rounded-2xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/50 p-4' : 'bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300' }}">
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center gap-1.5">
            <span
                class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold border"
                :class="{
                    'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-900': item.status === 'Berlangsung',
                    'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-900': item.status === 'Akan Datang',
                    'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-700': item.status === 'Selesai'
                }"
                x-text="item.status"
            ></span>
            <template x-if="item.is_annual">
                <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900">Tahunan</span>
            </template>
        </div>

        <h4 class="{{ $compact ? 'text-base' : 'font-heading text-lg font-black' }} font-extrabold text-slate-900 dark:text-slate-100 leading-snug" x-text="item.title"></h4>

        <div class="{{ $compact ? 'text-xs' : 'text-xs sm:text-sm' }} text-slate-600 dark:text-slate-300 space-y-1">
            <div><i class="fa-regular fa-clock w-4 text-primary-600 dark:text-primary-400"></i> <span x-text="item.schedule"></span></div>
            <template x-if="item.location">
                <div><i class="fa-solid fa-location-dot w-4 text-primary-600 dark:text-primary-400"></i> <span x-text="item.location"></span></div>
            </template>
            <template x-if="item.organizer">
                <div><i class="fa-solid fa-users w-4 text-primary-600 dark:text-primary-400"></i> <span x-text="item.organizer"></span></div>
            </template>
        </div>

        <template x-if="item.description">
            <p class="{{ $compact ? 'text-xs line-clamp-2' : 'text-sm' }} text-slate-600 dark:text-slate-400 leading-relaxed" x-text="item.description"></p>
        </template>
    </div>

    <div class="{{ $compact ? 'pt-1' : 'pt-3 border-t border-slate-100 dark:border-slate-800' }} flex flex-wrap items-center gap-2">
        <a :href="item.google_calendar_url" target="_blank" rel="noopener noreferrer" class="{{ $compact ? 'min-h-9 px-3 py-1.5' : 'min-h-10 px-3.5 py-2' }} rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-primary-500 hover:text-primary-700 dark:hover:text-primary-300 inline-flex items-center gap-1.5 transition">
            <i class="fa-regular fa-calendar-plus"></i> Google Calendar
        </a>
        <a :href="item.ics_url" class="{{ $compact ? 'min-h-9 px-3 py-1.5' : 'min-h-10 px-3.5 py-2' }} rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-primary-500 hover:text-primary-700 dark:hover:text-primary-300 inline-flex items-center gap-1.5 transition">
            <i class="fa-solid fa-download"></i> .ics
        </a>
        <a :href="item.whatsapp_url" target="_blank" rel="noopener noreferrer" class="{{ $compact ? 'min-h-9 px-3 py-1.5' : 'min-h-10 px-3.5 py-2' }} rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 inline-flex items-center gap-1.5 transition">
            <i class="fa-brands fa-whatsapp"></i> WhatsApp
        </a>
    </div>
</article>
