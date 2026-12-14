@extends('layouts.app')

@section('title', 'Survei Kepuasan Masyarakat | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Survei Kepuasan Masyarakat terhadap pelayanan publik Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
<x-page-header
    breadcrumb="Survei Kepuasan"
    title="Survei"
    highlight="Kepuasan"
    :description="'Penilaian kualitas pelayanan publik Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . ' oleh masyarakat.'"
/>

<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20 space-y-10">

        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 p-4 flex items-center justify-between gap-4 text-emerald-800 dark:text-emerald-200">
                <p class="text-sm font-bold">{{ session('success') }}</p>
                <button type="button" @click="show = false" aria-label="Tutup notifikasi" class="p-1.5 rounded-lg hover:bg-emerald-100 dark:hover:bg-emerald-900 transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        @endif

        {{-- Ringkasan Indeks Kepuasan Masyarakat --}}
        <section class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 sm:p-8 shadow-sm space-y-6 sm:space-y-8">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6 items-start sm:items-center">
                <div>
                    <p class="text-xs font-black uppercase tracking-widest text-primary-700 dark:text-primary-400">Indeks Kepuasan</p>
                    <div class="flex items-baseline gap-2.5 mt-1.5">
                        <span class="text-4xl sm:text-5xl font-heading font-black text-slate-900 dark:text-slate-100">{{ $summary['ikm_formatted'] }}</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-500 dark:text-slate-400">dari 100</span>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mutu Pelayanan</p>
                    @php
                        $gradeClasses = match ($summary['grade_color']) {
                            'emerald' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                            'sky' => 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300',
                            'amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                            'rose' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                        };
                    @endphp
                    <div class="mt-2 inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-sm font-extrabold {{ $gradeClasses }}">
                        <span>Mutu {{ $summary['grade'] }}</span>
                        <span>&bull;</span>
                        <span>{{ $summary['grade_label'] }}</span>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Responden</p>
                    <p class="text-2xl sm:text-3xl font-heading font-black text-slate-900 dark:text-slate-100 mt-1">
                        {{ number_format($summary['total_respondents'], 0, ',', '.') }} <span class="text-sm font-semibold text-slate-500 dark:text-slate-400">Warga</span>
                    </p>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-200/70 dark:border-slate-800">
                <h2 class="text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-4">Skor 9 Unsur Pelayanan</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-4">
                    @foreach($summary['elements'] as $index => $item)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-xs font-bold mb-1.5">
                                <span class="text-slate-700 dark:text-slate-200 truncate">{{ $index + 1 }}. {{ $item['label'] }}</span>
                                <span class="text-primary-700 dark:text-primary-400 shrink-0">{{ number_format($item['average'], 2, ',', '.') }}</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-primary-600 dark:bg-primary-500 transition-all duration-500" style="width: {{ $item['percentage'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Formulir Penilaian SKM --}}
        <section class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 sm:p-8 shadow-sm">
            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-heading font-black text-slate-900 dark:text-slate-100">Isi Survei Kepuasan</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Bantu peningkatan layanan kelurahan. Identitas dan masukan hanya untuk admin.</p>
            </div>

            @error('form_error')
                <div class="mb-6 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 rounded-2xl p-4 flex gap-3 items-start text-rose-700 dark:text-rose-300 text-xs font-medium">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form
                action="{{ route('survei.store') }}"
                method="POST"
                x-data="{ submitting: false }"
                @submit="submitting = true"
                class="space-y-6"
            >
                @csrf
                <x-honeypot />

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label for="respondent_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">Nama Responden <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            id="respondent_name"
                            name="respondent_name"
                            value="{{ old('respondent_name') }}"
                            placeholder="Ahmad Hidayat"
                            required
                            class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('respondent_name') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        >
                        @error('respondent_name')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="age" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">Usia <span class="text-rose-500">*</span></label>
                        <input
                            type="number"
                            id="age"
                            name="age"
                            min="15"
                            max="100"
                            inputmode="numeric"
                            value="{{ old('age') }}"
                            placeholder="32"
                            required
                            class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('age') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        >
                        @error('age')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="gender" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">Jenis Kelamin <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <select
                                id="gender"
                                name="gender"
                                required
                                class="w-full h-11 pl-4 pr-10 appearance-none rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('gender') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                            >
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="Laki-laki" @selected(old('gender') === 'Laki-laki')>Laki-laki</option>
                                <option value="Perempuan" @selected(old('gender') === 'Perempuan')>Perempuan</option>
                            </select>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>
                        @error('gender')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="education" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">Pendidikan Terakhir <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <select
                                id="education"
                                name="education"
                                required
                                class="w-full h-11 pl-4 pr-10 appearance-none rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('education') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                            >
                                <option value="">Pilih Pendidikan</option>
                                @foreach($educations as $education)
                                    <option value="{{ $education }}" @selected(old('education') === $education)>{{ $education }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>
                        @error('education')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="occupation" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">Pekerjaan <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <select
                                id="occupation"
                                name="occupation"
                                required
                                class="w-full h-11 pl-4 pr-10 appearance-none rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('occupation') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                            >
                                <option value="">Pilih Pekerjaan</option>
                                @foreach($occupations as $occupation)
                                    <option value="{{ $occupation }}" @selected(old('occupation') === $occupation)>{{ $occupation }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>
                        @error('occupation')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="service_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">Layanan yang Dinilai <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <select
                                id="service_id"
                                name="service_id"
                                required
                                class="w-full h-11 pl-4 pr-10 appearance-none rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('service_id') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                            >
                                <option value="">Pilih Layanan</option>
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>{{ $service->title }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>
                        @error('service_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- 9 Unsur Pelayanan --}}
                <div class="space-y-4 pt-4 border-t border-slate-200/70 dark:border-slate-800">
                    @foreach($elements as $key => $meta)
                        <div class="py-4 border-b border-slate-100 dark:border-slate-800/80 last:border-b-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                {{ $loop->iteration }}. {{ $meta['label'] }} <span class="text-rose-500">*</span>
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-3">{{ $meta['question'] }}</p>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach($scaleLabels as $score => $scaleLabel)
                                    <label class="relative flex items-center justify-center text-center min-h-11 px-2.5 sm:px-3 py-2 rounded-xl border cursor-pointer text-xs font-bold transition border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-200 has-[:checked]:bg-primary-600 has-[:checked]:border-primary-600 has-[:checked]:text-white focus-within:ring-2 focus-within:ring-primary-500">
                                        <input
                                            type="radio"
                                            name="{{ $key }}"
                                            value="{{ $score }}"
                                            @checked((string) old($key) === (string) $score)
                                            required
                                            class="sr-only"
                                        >
                                        <span>{{ $score }}. {{ $scaleLabel }}</span>
                                    </label>
                                @endforeach
                            </div>

                            @error($key)
                                <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <label for="feedback" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Saran dan Masukan</label>
                        <span class="text-xs font-medium text-slate-400 dark:text-slate-500">Opsional</span>
                    </div>
                    <textarea
                        id="feedback"
                        name="feedback"
                        rows="3"
                        placeholder="Pelayanan cepat dan petugas ramah"
                        class="w-full p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border {{ $errors->has('feedback') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} text-base sm:text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    >{{ old('feedback') }}</textarea>
                    @error('feedback')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Diproses sesuai <a href="{{ route('privacy-policy') }}" class="text-primary-600 dark:text-primary-400 font-semibold hover:underline">Kebijakan Privasi</a>.
                </p>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full sm:w-auto h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                    >
                        <span x-show="!submitting">Kirim Penilaian</span>
                        <span x-show="submitting" x-cloak>Mengirim...</span>
                    </button>
                </div>
            </form>
        </section>

    </div>
</div>
@endsection
