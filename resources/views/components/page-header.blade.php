@props([
    'breadcrumb',
    'title',
    'highlight' => null,
    'description' => null,
])

<div class="relative bg-slate-900 dark:bg-slate-950 py-16 md:py-24 lg:py-28 overflow-hidden transition-colors duration-500">
    <div class="absolute inset-0 z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-primary-600/20 via-slate-900 to-slate-900 dark:via-slate-950 dark:to-slate-950 transition-colors duration-500"></div>
        <div class="absolute top-0 left-0 w-full h-full opacity-5 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:20px_20px]"></div>
    </div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex mb-8 text-xs font-black uppercase tracking-widest text-primary-500/60" aria-label="Breadcrumb">
            <ol class="inline-flex items-center gap-2">
                <li>
                    <a href="/" class="hover:text-primary-400 active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 focus:ring-offset-slate-900 transition-all duration-200 flex items-center gap-1.5 rounded-md px-1 py-0.5">
                        <i class="fa-solid fa-house text-[10px]"></i> Beranda
                    </a>
                </li>
                <li class="flex items-center gap-2">
                    <i class="fa-solid fa-chevron-right text-[9px] text-primary-500/40"></i>
                    <span class="text-white">{{ $breadcrumb }}</span>
                </li>
            </ol>
        </nav>

        @isset($aside)
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-8">
                <div class="max-w-5xl">
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-heading font-black tracking-tight text-white leading-tight mb-4 sm:mb-6 drop-shadow-2xl">
                        {{ $title }}@if($highlight) <span class="text-primary-500 italic">{{ $highlight }}</span>@endif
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
                {{ $aside }}
            </div>
        @else
            <div class="max-w-5xl">
                <h1 class="text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-heading font-black tracking-tight text-white leading-tight mb-4 sm:mb-6 drop-shadow-2xl">
                    {{ $title }}@if($highlight) <span class="text-primary-500 italic">{{ $highlight }}</span>@endif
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
        @endisset
    </div>
</div>
