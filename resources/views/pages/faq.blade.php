@extends('layouts.app')

@section('title', 'Tanya Jawab | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Kumpulan pertanyaan umum dan jawaban seputar syarat pengajuan surat, jadwal layanan, serta informasi resmi Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
    @php
        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faqs)->map(fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['answer'],
                ],
            ])->values()->all(),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<x-page-header
    breadcrumb="Tanya Jawab"
    title="Tanya"
    highlight="Jawab"
    :description="'Pertanyaan umum seputar layanan dan informasi Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

<div class="bg-slate-50 dark:bg-slate-950 min-h-screen"
     x-data="{
        activeCategory: 'Semua',
        search: '',
        openIndex: 0,
        faqs: {{ json_encode($faqs) }},
        get categories() {
            return ['Semua', ...new Set(this.faqs.map(item => item.category))];
        },
        get filteredFaqs() {
            const q = this.search.trim().toLowerCase();
            return this.faqs.filter(item => {
                const matchCategory = this.activeCategory === 'Semua' || item.category === this.activeCategory;
                const matchQuery = q === '' || item.question.toLowerCase().includes(q) || item.answer.toLowerCase().includes(q) || item.category.toLowerCase().includes(q);
                return matchCategory && matchQuery;
            });
        }
     }">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">

        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 shadow-sm mb-8">
            <label for="faq-search-input" class="sr-only">Cari pertanyaan</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm" aria-hidden="true"></i>
                <input
                    id="faq-search-input"
                    type="search"
                    x-model="search"
                    @input="openIndex = 0"
                    placeholder="Cari pertanyaan"
                    class="w-full h-11 pl-11 pr-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 dark:placeholder-slate-400 text-base sm:text-sm font-medium focus:outline-none focus:ring-2 focus:ring-primary-500"
                >
            </div>

            <div class="flex items-center gap-2 mt-4 overflow-x-auto py-1 sm:flex-wrap sm:overflow-visible sm:py-0">
                <template x-for="category in categories" :key="category">
                    <button
                        type="button"
                        @click="activeCategory = category; openIndex = 0"
                        :class="activeCategory === category
                            ? 'bg-primary-600 text-white shadow-xl shadow-primary-600/20'
                            : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700'"
                        class="shrink-0 whitespace-nowrap px-4 sm:px-5 py-2.5 min-h-11 rounded-xl text-xs font-bold transition-all duration-300 cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                        x-text="category"
                    ></button>
                </template>
            </div>
        </div>

        <div class="space-y-4">
            <template x-for="(item, idx) in filteredFaqs" :key="item.question">
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden transition-all duration-200">
                    <h3>
                        <button
                            type="button"
                            @click="openIndex = openIndex === idx ? null : idx"
                            :aria-expanded="openIndex === idx"
                            :aria-controls="'faq-answer-' + idx"
                            class="w-full min-h-12 flex items-center justify-between gap-3 sm:gap-4 px-4 py-4 sm:px-6 sm:py-5 text-left hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors duration-200 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"
                        >
                            <div class="min-w-0 flex-1">
                                <span class="inline-flex items-center px-3 py-1 rounded-xl text-[11px] font-black uppercase tracking-wider bg-primary-50 dark:bg-primary-950/50 text-primary-700 dark:text-primary-300 border border-primary-100 dark:border-primary-900 mb-2" x-text="item.category"></span>
                                <span class="block font-heading font-extrabold text-sm sm:text-base text-slate-900 dark:text-slate-100 leading-snug break-words" x-text="item.question"></span>
                            </div>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 shrink-0 transition-transform duration-200" :class="openIndex === idx ? 'rotate-180 text-primary-600 dark:text-primary-400' : ''" aria-hidden="true"></i>
                        </button>
                    </h3>
                    <div :id="'faq-answer-' + idx"
                         x-show="openIndex === idx"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-cloak
                         class="px-4 pb-5 pt-3 sm:px-6 sm:pb-6 sm:pt-4 border-t border-slate-100 dark:border-slate-800">
                        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed break-words" x-text="item.answer"></p>
                        <template x-if="item.link_url">
                            <div class="mt-4">
                                <a :href="item.link_url" class="inline-flex items-center gap-2 min-h-11 text-xs sm:text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                                    <span x-text="item.link_label"></span>
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </a>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="filteredFaqs.length === 0" x-cloak class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-8 text-center shadow-sm">
                <p class="text-sm font-medium text-slate-600 dark:text-slate-300 mb-4">Pertanyaan yang dicari belum ditemukan pada daftar ini.</p>
                <button
                    type="button"
                    @click="search = ''; activeCategory = 'Semua'; openIndex = 0"
                    class="inline-flex items-center justify-center h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                >
                    Tampilkan Semua Pertanyaan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
