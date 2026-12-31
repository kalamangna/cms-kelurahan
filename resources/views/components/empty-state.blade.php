{{--
    ┌─────────────────────────────────────────────────────────────────┐
    │  Empty State Component                                          │
    │  resources/views/components/empty-state.blade.php              │
    │                                                                 │
    │  Props:                                                         │
    │  - icon        : FontAwesome class (default: fa-solid fa-inbox) │
    │  - title       : Judul empty state                              │
    │  - description : Deskripsi opsional                             │
    │  - actionLabel : Teks tombol CTA (opsional)                     │
    │  - actionHref  : URL tombol CTA (opsional)                      │
    │  - compact     : Gunakan padding lebih kecil (bool, default: false) │
    ├─────────────────────────────────────────────────────────────────┤
    │  Contoh penggunaan:                                             │
    │                                                                 │
    │  <x-empty-state                                                 │
    │      icon="fa-solid fa-bullhorn"                                │
    │      title="Belum Ada Pengumuman Resmi"                         │
    │      description="Pengumuman resmi akan tampil di sini."        │
    │  />                                                             │
    └─────────────────────────────────────────────────────────────────┘
--}}
@props([
    'icon'        => 'fa-solid fa-inbox',
    'title'       => 'Belum Ada Data',
    'description' => null,
    'actionLabel' => null,
    'actionHref'  => null,
    'compact'     => false,
])

<div class="text-center min-w-0 break-words {{ $compact ? 'py-10 px-4' : 'py-12 sm:py-16 px-4 sm:px-6' }}">
    {{-- Icon Container --}}
    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-4 sm:mb-5">
        <i class="{{ $icon }} text-slate-500 dark:text-slate-400 text-2xl sm:text-3xl" aria-hidden="true"></i>
    </div>

    {{-- Title --}}
    <p class="text-slate-800 dark:text-slate-100 font-heading font-bold text-base mb-2">{{ $title }}</p>

    {{-- Description (optional) --}}
    @if($description)
        <p class="text-slate-500 dark:text-slate-400 text-sm max-w-sm mx-auto leading-relaxed">{{ $description }}</p>
    @endif

    {{-- CTA Button (optional) --}}
    @if($actionLabel && $actionHref)
        <a href="{{ $actionHref }}"
           class="mt-6 inline-flex items-center justify-center gap-2 min-h-11 bg-primary-600 text-white text-sm font-bold px-6 py-3 rounded-xl hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 transition-colors duration-200 shadow-sm shadow-primary-600/20">
            {{ $actionLabel }}
        </a>
    @endif
</div>
