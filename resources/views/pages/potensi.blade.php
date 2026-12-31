@extends('layouts.app')

@section('title', 'Potensi Kelurahan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Sektor unggulan pariwisata, perdagangan, UMKM, jasa, serta seni budaya lokal yang berkembang di wilayah Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
@if(!$potentials->isEmpty())
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@graph": [
        @foreach($potentials as $pot)
        {
            "@@type": "TouristAttraction",
            "@@id": "{{ url('/potensi') }}#potensi-{{ $pot->id }}",
            "name": {!! json_encode($pot->title) !!},
            "description": {!! json_encode(strip_tags($pot->description)) !!},
            "image": "{{ $pot->image ? asset('storage/' . $pot->image) : asset('img/meta.webp') }}",
            "location": {
                "@@type": "Place",
                "name": "Kelurahan {{ $site_settings['village_name'] ?? '' }}"
            }
        }@if(!$loop->last),@endif
        @endforeach
    ]
}
</script>
@endif
@endpush

@section('content')

{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Potensi Kelurahan"
    title="Potensi"
    highlight="Kelurahan"
    :description="'Sektor unggulan, komoditas lokal, pariwisata, dan budaya Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== GRID SECTION (With Alpine.js Filters) ===================== --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24"
     x-data="{ 
        activeCategory: 'Semua',
        selectedPotential: null,
        modalOpen: false,
        previouslyFocused: null,
        categoriesWithData: @js(array_values(array_intersect(array_keys(\App\Models\KelurahanPotential::CATEGORIES), $potentials->pluck('category')->unique()->all()))),
        openModal(potential, trigger = null) {
            this.previouslyFocused = trigger || document.activeElement;
            this.selectedPotential = potential;
            this.modalOpen = true;
            this.$nextTick(() => this.$refs.modalCloseBtn?.focus());
        },
        closeModal() {
            if (!this.modalOpen) return;
            this.modalOpen = false;
            this.$nextTick(() => this.previouslyFocused?.focus?.());
        }
     }"
     x-effect="document.body.classList.toggle('overflow-hidden', modalOpen)">
     
     <!-- Category Tabs Filter -->
     <div x-show="categoriesWithData.length > 0" class="flex flex-wrap items-center justify-center gap-2 mb-12">
        <template x-for="cat in ['Semua', ...categoriesWithData]" :key="cat">
            <button type="button"
                    @click="activeCategory = cat"
                    :class="activeCategory === cat ? 'bg-primary-600 text-white shadow-xl shadow-primary-600/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700'"
                    class="px-4 sm:px-5 py-2.5 min-h-11 rounded-xl text-xs font-bold transition-all duration-300 cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                    x-text="cat">
            </button>
        </template>
     </div>

     <!-- Potentials Grid -->
     <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @forelse($potentials as $pot)
            <div x-show="activeCategory === 'Semua' || activeCategory === '{{ $pot->category }}'"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden flex flex-col h-full transition-all duration-300">

                 <!-- Image Header -->
                 <div class="relative aspect-video w-full overflow-hidden bg-slate-100 dark:bg-slate-800 flex-shrink-0">
                    <img src="{{ $pot->image ? asset('storage/' . $pot->image) : asset('img/meta.webp') }}"
                         class="w-full h-full object-cover"
                         alt="{{ $pot->title }}"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                    
                    <!-- Floating category badge -->
                    <span class="absolute top-4 left-4 inline-flex items-center text-[11px] font-black uppercase tracking-wider px-3 py-1.5 rounded-xl border backdrop-blur-md shadow-sm {{ \App\Models\KelurahanPotential::badgeClasses($pot->category) }}">
                        {{ $pot->category }}
                    </span>
                 </div>

                 <!-- Content Body -->
                 <div class="p-6 flex-1 flex flex-col justify-between">
                    <div class="mb-5">
                        <h3 class="text-xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100 transition-colors duration-200 line-clamp-2 leading-snug">
                            {{ $pot->title }}
                        </h3>
                        <div class="text-slate-500 dark:text-slate-400 text-xs font-medium leading-relaxed mt-2.5 line-clamp-3">
                            {{ trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $pot->description), ENT_QUOTES, 'UTF-8'))) }}
                        </div>
                    </div>

                    <!-- Action Button -->
                    <button type="button"
                            @click="openModal({
                                title: @js($pot->title),
                                category: @js($pot->category),
                                badgeClass: @js(\App\Models\KelurahanPotential::badgeClasses($pot->category)),
                                image: @js($pot->image ? asset('storage/' . $pot->image) : asset('img/meta.webp')),
                                description: @js($pot->description)
                            }, $el)"
                            class="w-full min-h-11 inline-flex items-center justify-center gap-2 bg-slate-50 dark:bg-slate-800 hover:bg-primary-50 dark:hover:bg-primary-950/40 text-slate-600 dark:text-slate-300 hover:text-primary-700 dark:hover:text-primary-400 py-3 rounded-2xl text-xs font-bold border border-slate-200 dark:border-slate-700 hover:border-primary-100 dark:hover:border-primary-900 transition-colors duration-200 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Lihat Detail
                    </button>
                 </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-state
                    icon="fa-solid fa-box-open"
                    title="Belum Ada Potensi Kelurahan"
                />
            </div>
        @endforelse

         <!-- Empty category state -->
         <div x-show="activeCategory !== 'Semua' && !categoriesWithData.includes(activeCategory)"
              class="col-span-full"
              x-cloak>
             <x-empty-state
                 icon="fa-solid fa-box-open"
                 title="Tidak Ada di Kategori Ini"
             />
         </div>
     </div>

     <!-- ===================== DETAIL MODAL ===================== -->
     <div x-show="modalOpen"
          x-cloak
          x-transition:enter="transition ease-out duration-200"
          x-transition:enter-start="opacity-0"
          x-transition:enter-end="opacity-100"
          x-transition:leave="transition ease-in duration-150"
          x-transition:leave-start="opacity-100"
          x-transition:leave-end="opacity-0"
          @keydown.escape.window="closeModal()"
          @click.self="closeModal()"
          class="fixed inset-0 z-60 bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-6 md:p-10 cursor-pointer"
          role="dialog"
          aria-modal="true"
          aria-labelledby="potential-modal-title">

          <!-- Modal Box -->
          <div class="relative w-full max-w-2xl lg:max-w-3xl bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-800 max-h-[90dvh] flex flex-col cursor-default"
               x-show="modalOpen"
               @click.stop
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="opacity-0 scale-95 translate-y-2"
               x-transition:enter-end="opacity-100 scale-100 translate-y-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="opacity-100 scale-100 translate-y-0"
               x-transition:leave-end="opacity-0 scale-95 translate-y-2">

               <button
                   type="button"
                   x-ref="modalCloseBtn"
                   @click.stop="closeModal()"
                   aria-label="Tutup detail potensi"
                   class="absolute top-3 right-3 z-20 text-white bg-slate-900/75 hover:bg-slate-900 w-11 h-11 rounded-full flex items-center justify-center transition-colors backdrop-blur-md border border-white/20 shadow-lg cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                   <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
               </button>

               <!-- Scrollable Area (image + content scroll together on short/landscape screens) -->
               <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar">
                   <!-- Modal Image -->
                   <div class="relative w-full aspect-video bg-slate-100 dark:bg-slate-800 overflow-hidden">
                       <img :src="selectedPotential?.image || @js(asset('img/meta.webp'))"
                            :alt="selectedPotential?.title || 'Foto potensi kelurahan'"
                            onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'"
                            class="w-full h-full object-cover">
                   </div>

                   <!-- Modal Content -->
                   <div class="p-5 sm:p-8 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800">
                       <span class="inline-flex items-center text-[11px] font-black uppercase tracking-wider px-3 py-1.5 rounded-xl border mb-4"
                             :class="selectedPotential?.badgeClass"
                             x-text="selectedPotential?.category">
                       </span>
                       <h2 id="potential-modal-title" class="text-xl sm:text-2xl md:text-3xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-4 sm:mb-5 leading-tight break-words"
                           x-text="selectedPotential?.title"></h2>

                       <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none text-slate-600 dark:text-slate-300 leading-relaxed break-words"
                            x-html="selectedPotential?.description">
                       </div>

                       <div class="mt-6 pt-5 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                           <button type="button"
                                   @click="closeModal()"
                                   class="w-full sm:w-auto min-h-11 px-6 rounded-xl bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white text-sm font-bold transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                               Tutup
                           </button>
                       </div>
                   </div>
               </div>
          </div>
     </div>
</div>

@endsection
