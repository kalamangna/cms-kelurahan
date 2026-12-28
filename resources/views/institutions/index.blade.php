@extends('layouts.app')

@section('title', 'Lembaga Kelurahan | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Daftar lembaga kemasyarakatan mitra pembangunan Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@graph": [
        {
            "@type": "GovernmentOrganization",
            "@id": "{{ url('/lembaga') }}#organization",
            "name": "Pemerintah Kelurahan {{ $site_settings['village_name'] ?? '' }}",
            "url": "{{ url('/') }}",
            "logo": "{{ asset('img/sinjai.webp') }}",
            "subOrganization": [
                @foreach($institutions as $idx => $institution)
                {
                    "@type": "Organization",
                    "name": "{{ $institution->name }}",
                    "logo": "{{ $institution->logo ? asset('storage/' . $institution->logo) : asset('img/meta.webp') }}"
                }{{ $idx < count($institutions) - 1 ? ',' : '' }}
                @endforeach
            ]
        }
    ]
}
</script>
@endpush

@section('content')

{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Lembaga Kelurahan"
    title="Lembaga"
    highlight="Kelurahan"
    :description="'Daftar lembaga kemasyarakatan mitra pembangunan Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== INSTITUTIONS GRID ===================== --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-20 lg:py-28"
     x-data="{ 
        selectedInstitution: null,
        modalOpen: false,
        openModal(institution) {
            this.selectedInstitution = institution;
            this.modalOpen = true;
            document.body.classList.add('overflow-hidden');
        },
        closeModal() {
            this.modalOpen = false;
            document.body.classList.remove('overflow-hidden');
        }
     }">

    @if($institutions->isEmpty())
    <x-empty-state
        icon="fa-solid fa-building-columns"
        title="Data Lembaga Belum Diisi"
    />
    @else
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 md:gap-8">
        @foreach($institutions as $institution)
        <div class="flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left bg-white dark:bg-slate-900 rounded-3xl p-6 xl:p-8 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 overflow-hidden gap-5 xl:gap-6 h-full">

            {{-- Logo --}}
            <div class="flex-shrink-0">
                <div class="w-24 h-24 xl:w-32 xl:h-32 rounded-full overflow-hidden ring-4 ring-white dark:ring-slate-800 shadow-xl shadow-slate-300/40 dark:shadow-slate-950/40 mx-auto sm:mx-0">
                    <img
                        src="{{ $institution->logo ? asset('storage/' . $institution->logo) : asset('img/meta.webp') }}"
                        class="w-full h-full object-cover"
                        alt="{{ $institution->name }}"
                        loading="lazy"
                        decoding="async"
                        onerror="this.onerror=null;this.src='{{ asset('img/meta.webp') }}'">
                </div>
            </div>

            {{-- Info --}}
            <div class="flex-1 min-w-0 w-full flex flex-col justify-between h-full">
                <div class="mb-5">
                    <h3 class="text-xl md:text-2xl font-heading font-extrabold tracking-tight text-slate-900 dark:text-slate-100 mb-3 break-words">{{ $institution->name }}</h3>
                    @if($institution->description)
                    <div class="prose prose-sm prose-slate dark:prose-invert max-w-none text-slate-500 dark:text-slate-400 text-sm leading-relaxed line-clamp-3">
                        {!! strip_tags($institution->description) !!}
                    </div>
                    @endif
                </div>

                {{-- Action Button --}}
                <button type="button"
                        @click="openModal({
                            name: {{ json_encode($institution->name) }},
                            logo: {{ json_encode($institution->logo ? asset('storage/' . $institution->logo) : asset('img/meta.webp')) }},
                            description: {{ json_encode($institution->description) }},
                            management: {{ json_encode($institution->management ?? []) }}
                        })"
                        class="w-full sm:w-auto mt-auto inline-flex items-center justify-center gap-2 bg-slate-50 dark:bg-slate-800 hover:bg-primary-50 dark:hover:bg-primary-950/40 text-slate-600 dark:text-slate-300 hover:text-primary-700 dark:hover:text-primary-300 py-3 px-5 rounded-2xl text-xs font-bold border border-slate-200 dark:border-slate-700 hover:border-primary-100 dark:hover:border-primary-900/50 transition-all duration-300 cursor-pointer active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900">
                    <i class="fa-solid fa-sitemap"></i> Lihat Detail
                </button>
            </div>
        </div>
        @endforeach
    </div>

    <!-- ===================== DETAIL MODAL ===================== -->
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
         x-effect="document.body.classList.toggle('overflow-hidden', selectedInstitution !== null)"
         class="fixed inset-0 z-60 bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-6 md:p-10 cursor-pointer"
         role="dialog"
         aria-modal="true"
         aria-labelledby="institution-modal-title">
         
         <!-- Modal Box -->
         <div class="relative w-full max-w-3xl bg-white dark:bg-slate-900 rounded-2xl md:rounded-3xl overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col max-h-[90dvh] cursor-default"
              x-show="selectedInstitution !== null"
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
                  aria-label="Tutup detail lembaga"
                  class="absolute top-3 right-3 z-20 text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-white bg-white/90 dark:bg-slate-800/90 hover:bg-slate-100 dark:hover:bg-slate-700 w-11 h-11 rounded-full flex items-center justify-center transition border border-slate-200 dark:border-slate-700 shadow-sm cursor-pointer active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500">
                  <i class="fa-solid fa-xmark text-base"></i>
              </button>

              <!-- Modal Header (Logo + Title) -->
              <div class="p-5 sm:p-8 bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center gap-4 sm:gap-8 flex-shrink-0">
                  <div class="w-20 h-20 sm:w-28 sm:h-28 rounded-full overflow-hidden ring-4 ring-white dark:ring-slate-800 shadow-lg flex-shrink-0 bg-white dark:bg-slate-900">
                      <img :src="selectedInstitution?.logo"
                           :alt="selectedInstitution?.name"
                           loading="lazy"
                           class="w-full h-full object-cover">
                  </div>
                  <div class="text-center sm:text-left flex-1 min-w-0">
                      <h2 id="institution-modal-title" class="text-xl sm:text-3xl font-heading font-extrabold text-slate-900 dark:text-slate-100 leading-tight break-words"
                          x-text="selectedInstitution?.name"></h2>
                  </div>
              </div>

              <!-- Modal Content (Description + Management) -->
              <div class="p-5 sm:p-8 bg-white dark:bg-slate-900 overflow-y-auto custom-scrollbar flex-1 min-h-0">
                  <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none text-slate-600 dark:text-slate-300 leading-relaxed break-words"
                       x-html="selectedInstitution?.description">
                  </div>

                  <template x-if="selectedInstitution?.management && selectedInstitution.management.length > 0">
                      <div class="mt-10 border-t border-slate-200 dark:border-slate-800 pt-8">
                          <h4 class="text-sm font-black uppercase tracking-widest text-primary-600 dark:text-primary-400 mb-6">
                              Struktur Pengurus
                          </h4>
                          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                              <template x-for="member in selectedInstitution.management" :key="member.name + member.position">
                                  <div class="flex flex-col p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                      <span class="text-[11px] font-black uppercase tracking-wider text-primary-600/80 dark:text-primary-400/80 mb-1" x-text="member.position"></span>
                                      <span class="text-sm font-bold text-slate-800 dark:text-slate-200" x-text="member.name"></span>
                                  </div>
                              </template>
                          </div>
                      </div>
                  </template>
              </div>
         </div>
    </div>
    @endif

</div>
@endsection
