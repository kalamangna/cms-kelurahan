@extends('layouts.app')

@section('title', 'Potensi Kelurahan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Katalog potensi unggulan, komoditas, kebudayaan, dan pariwisata pada Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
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
        categoriesWithData: {{ json_encode($potentials->pluck('category')->unique()->values()->toArray()) }},
        openModal(potential) {
            this.selectedPotential = potential;
            this.modalOpen = true;
            document.body.classList.add('overflow-hidden');
        },
        closeModal() {
            this.modalOpen = false;
            document.body.classList.remove('overflow-hidden');
        }
     }">
     
     <!-- Category Tabs Filter -->
     <div class="flex flex-wrap items-center justify-center gap-2 mb-12">
        <template x-for="cat in ['Semua', 'Pariwisata', 'Pertanian & Perkebunan', 'Peternakan', 'Industri Kreatif', 'UMKM', 'Seni & Budaya']">
            <button type="button"
                    @click="activeCategory = cat"
                    :class="activeCategory === cat ? 'bg-primary-600 text-white shadow-xl shadow-primary-600/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700'"
                    class="px-4 sm:px-5 py-2.5 min-h-10 rounded-xl text-xs font-bold transition-all duration-300 cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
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
                         onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                    
                    <!-- Floating category badge -->
                    <span class="absolute top-4 left-4 inline-flex items-center text-[10px] font-black uppercase tracking-wider px-3 py-1.5 rounded-xl border backdrop-blur-md shadow-sm
                        @if($pot->category === 'Pariwisata') bg-blue-50/90 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 border-blue-100 dark:border-blue-900
                        @elseif($pot->category === 'Pertanian & Perkebunan') bg-emerald-50/90 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-100 dark:border-emerald-900
                        @elseif($pot->category === 'Peternakan') bg-amber-50/90 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border-amber-100 dark:border-amber-900
                        @elseif($pot->category === 'Industri Kreatif') bg-violet-50/90 dark:bg-violet-950/70 text-violet-700 dark:text-violet-300 border-violet-100 dark:border-violet-900
                        @elseif($pot->category === 'UMKM') bg-orange-50/90 dark:bg-orange-950/70 text-orange-700 dark:text-orange-300 border-orange-100 dark:border-orange-900
                        @else bg-rose-50/90 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-100 dark:border-rose-900 @endif">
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
                            {!! strip_tags($pot->description) !!}
                        </div>
                    </div>

                    <!-- Action Button -->
                    <button type="button"
                            @click="openModal({
                                title: {{ json_encode($pot->title) }},
                                category: {{ json_encode($pot->category) }},
                                image: {{ json_encode($pot->image ? asset('storage/' . $pot->image) : asset('img/meta.webp')) }},
                                description: {{ json_encode($pot->description) }}
                            })"
                            class="w-full inline-flex items-center justify-center gap-2 bg-slate-50 dark:bg-slate-800 hover:bg-primary-50 dark:hover:bg-primary-950/40 text-slate-600 dark:text-slate-300 hover:text-primary-700 dark:hover:text-primary-400 py-3.5 rounded-2xl text-xs font-bold border border-slate-200 dark:border-slate-700 hover:border-primary-100 dark:hover:border-primary-900 transition-all duration-300 cursor-pointer active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950">
                        <i class="fa-solid fa-circle-info"></i> Selengkapnya
                    </button>
                 </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-state
                    icon="fa-solid fa-box-open"
                    title="Belum Ada Potensi Kelurahan"
                    description="Belum ada data potensi yang diinput."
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
                 description="Belum ada data untuk kategori ini."
             />
         </div>
     </div>

     <!-- ===================== DETAIL MODAL (Dark Lightbox Style) ===================== -->
     <div x-show="modalOpen"
          x-cloak
          x-transition:enter="transition ease-out duration-300"
          x-transition:enter-start="opacity-0"
          x-transition:enter-end="opacity-100"
          x-transition:leave="transition ease-in duration-200"
          x-transition:leave-start="opacity-100"
          x-transition:leave-end="opacity-0"
          @keydown.escape.window="closeModal()"
          @click="closeModal()"
          x-effect="document.body.classList.toggle('overflow-hidden', selectedPotential !== null)"
          class="fixed inset-0 z-60 bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4 sm:p-6 md:p-10 cursor-pointer select-none"
          role="dialog"
          aria-modal="true">
          
          <!-- Modal Box -->
          <div class="relative w-full max-w-2xl lg:max-w-3xl bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col max-h-[90vh] cursor-default"
               x-show="selectedPotential !== null"
               @click.stop
               x-transition:enter="transition ease-out duration-300"
               x-transition:enter-start="opacity-0 scale-95 translate-y-4"
               x-transition:enter-end="opacity-100 scale-100 translate-y-0"
               x-transition:leave="transition ease-in duration-200"
               x-transition:leave-start="opacity-100 scale-100 translate-y-0"
               x-transition:leave-end="opacity-0 scale-95 translate-y-4">

               <button
                   type="button"
                   @click.stop="closeModal()"
                   aria-label="Tutup detail potensi"
                   class="absolute top-3 right-3 z-20 text-white bg-slate-900/75 hover:bg-slate-900 w-10 h-10 rounded-full flex items-center justify-center transition backdrop-blur-md border border-white/20 shadow-lg cursor-pointer active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500">
                   <i class="fa-solid fa-xmark text-base"></i>
               </button>

               <!-- Modal Image -->
               <div class="relative w-full h-48 sm:h-60 lg:h-72 bg-slate-100 dark:bg-slate-800 flex-shrink-0 flex items-center justify-center overflow-hidden">
                   <img :src="selectedPotential?.image"
                        :alt="selectedPotential?.title"
                        class="w-full h-full object-cover">
               </div>

               <!-- Modal Content -->
               <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 overflow-y-auto custom-scrollbar">
                   <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider px-3 py-1.5 rounded-xl border mb-4"
                         :class="{
                            'bg-blue-50 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 border-blue-100 dark:border-blue-900': selectedPotential?.category === 'Pariwisata',
                            'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-100 dark:border-emerald-900': selectedPotential?.category === 'Pertanian & Perkebunan',
                            'bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border-amber-100 dark:border-amber-900': selectedPotential?.category === 'Peternakan',
                            'bg-violet-50 dark:bg-violet-950/70 text-violet-700 dark:text-violet-300 border-violet-100 dark:border-violet-900': selectedPotential?.category === 'Industri Kreatif',
                            'bg-orange-50 dark:bg-orange-950/70 text-orange-700 dark:text-orange-300 border-orange-100 dark:border-orange-900': selectedPotential?.category === 'UMKM',
                            'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-100 dark:border-rose-900': selectedPotential?.category !== 'Pariwisata' && selectedPotential?.category !== 'Pertanian & Perkebunan' && selectedPotential?.category !== 'Peternakan' && selectedPotential?.category !== 'Industri Kreatif' && selectedPotential?.category !== 'UMKM'
                         }"
                         x-text="selectedPotential?.category">
                   </span>
                   <h2 class="text-xl sm:text-2xl md:text-3xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-4 sm:mb-5 leading-tight"
                       x-text="selectedPotential?.title"></h2>

                   <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none text-slate-600 dark:text-slate-300 leading-relaxed"
                        x-html="selectedPotential?.description">
                   </div>
               </div>
          </div>
     </div>
</div>

@endsection
