@props([
    'breadcrumb',
    'title',
    'highlight' => null,
    'description' => null,
])

<div class="relative bg-slate-900 dark:bg-slate-950 py-12 sm:py-16 md:py-24 lg:py-28 overflow-hidden transition-colors duration-500">
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-primary-600/20 via-slate-900 to-slate-900 dark:via-slate-950 dark:to-slate-950 transition-colors duration-500"></div>
        <div class="absolute top-0 left-0 w-full h-full opacity-5 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:20px_20px]"></div>
    </div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex mb-5 sm:mb-8 text-xs font-bold uppercase tracking-wider text-slate-300" aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
                <li class="shrink-0">
                    <a href="/" class="min-h-10 -ml-1.5 px-1.5 py-2 inline-flex items-center gap-1.5 rounded-md hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 transition-colors duration-200">
                        <i class="fa-solid fa-house text-[11px]" aria-hidden="true"></i> Beranda
                    </a>
                </li>
                <li class="flex items-center gap-2 min-w-0">
                    <i class="fa-solid fa-chevron-right text-[11px] text-slate-400 shrink-0" aria-hidden="true"></i>
                    <span class="text-white break-words" aria-current="page">{{ $breadcrumb }}</span>
                </li>
            </ol>
        </nav>

        <div class="{{ isset($aside) ? 'flex flex-col md:flex-row md:items-end md:justify-between gap-6 md:gap-8' : '' }}">
            <div class="max-w-5xl min-w-0">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-heading font-black tracking-tight text-white leading-tight mb-4 sm:mb-6">
                    {{ $title }}@if($highlight) <span class="text-primary-400 italic">{{ $highlight }}</span>@endif
                </h1>
                @if($description)
                    <p class="text-slate-300 text-base sm:text-lg mt-2 leading-relaxed max-w-3xl">
                        {{ $description }}
                    </p>
                @endif
                @if(trim($slot) !== '')
                    <div class="mt-6">{{ $slot }}</div>
                @endif
            </div>
            @isset($aside)
                {{ $aside }}
            @endisset
        </div>
    </div>
</div>
