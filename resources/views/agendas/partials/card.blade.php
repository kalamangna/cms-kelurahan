@props(['compact' => false])

<article class="min-w-0 break-words flex flex-col justify-between gap-3.5 {{ $compact ? 'rounded-2xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/50 p-4' : 'bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-sm hover:shadow-md transition-shadow duration-200' }}">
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

        @if($compact)
            <h4 class="text-base font-extrabold text-slate-900 dark:text-slate-100 leading-snug" x-text="item.title"></h4>
        @else
            <h3 class="font-heading text-lg font-extrabold text-slate-900 dark:text-slate-100 leading-snug" x-text="item.title"></h3>
        @endif

        <div class="{{ $compact ? 'text-xs' : 'text-xs sm:text-sm' }} text-slate-600 dark:text-slate-300 space-y-1.5">
            <div class="flex items-start gap-2"><i class="fa-regular fa-clock w-4 mt-0.5 shrink-0 text-primary-600 dark:text-primary-400 text-center" aria-hidden="true"></i> <span class="tabular-nums" x-text="item.schedule"></span></div>
            <template x-if="item.location">
                <div class="flex items-start gap-2"><i class="fa-solid fa-location-dot w-4 mt-0.5 shrink-0 text-primary-600 dark:text-primary-400 text-center" aria-hidden="true"></i> <span x-text="item.location"></span></div>
            </template>
            <template x-if="item.organizer">
                <div class="flex items-start gap-2"><i class="fa-solid fa-users w-4 mt-0.5 shrink-0 text-primary-600 dark:text-primary-400 text-center" aria-hidden="true"></i> <span x-text="item.organizer"></span></div>
            </template>
        </div>

        <template x-if="item.description">
            <p class="{{ $compact ? 'text-xs line-clamp-2' : 'text-sm' }} text-slate-600 dark:text-slate-400 leading-relaxed" x-text="item.description"></p>
        </template>
    </div>

    <div class="{{ $compact ? 'pt-1' : 'pt-3 border-t border-slate-100 dark:border-slate-800' }} flex flex-wrap items-center gap-2">
        <a :href="item.google_calendar_url" target="_blank" rel="noopener noreferrer" class="{{ $compact ? 'min-h-11 sm:min-h-10 px-3 py-1.5' : 'min-h-11 px-3.5 py-2' }} rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-primary-500 hover:text-primary-700 dark:hover:text-primary-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-regular fa-calendar-plus" aria-hidden="true"></i> Google Calendar<span class="sr-only"> (buka di tab baru)</span>
        </a>
        <a :href="item.ics_url" class="{{ $compact ? 'min-h-11 sm:min-h-10 px-3 py-1.5' : 'min-h-11 px-3.5 py-2' }} rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-primary-500 hover:text-primary-700 dark:hover:text-primary-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-download" aria-hidden="true"></i> Simpan (.ics)
        </a>
        <a :href="item.whatsapp_url" target="_blank" rel="noopener noreferrer" class="{{ $compact ? 'min-h-11 sm:min-h-10 px-3 py-1.5' : 'min-h-11 px-3.5 py-2' }} rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Bagikan<span class="sr-only"> agenda ke WhatsApp (buka di tab baru)</span>
        </a>
    </div>
</article>
