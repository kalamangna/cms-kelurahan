@extends('layouts.app')

@section('title', 'Buku Tamu | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Pencatatan kunjungan resmi, keperluan tamu, dan buku tamu digital bagi masyarakat di Kantor Kelurahan ' . ($site_settings['village_name'] ?? '') . ' secara daring.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Buku Tamu"
    title="Buku"
    highlight="Tamu"
    :description="'Pencatatan kunjungan resmi dan tamu umum Kantor Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== FORM SECTION ===================== --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-8 md:p-12 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
            
            {{-- Success Modal Popup --}}
            @if(session('success'))
                <x-success-modal
                    :title="session('success')"
                    description="Data kunjungan berhasil disimpan."
                />
            @endif

            @error('form_error')
            <div role="alert" class="mb-6 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 rounded-2xl p-4 flex gap-3 items-start text-rose-700 dark:text-rose-300 text-xs font-medium">
                <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                <span>{{ $message }}</span>
            </div>
            @enderror

            <div class="mb-8">
                <h3 class="text-2xl md:text-3xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100 mb-2">Catat Kunjungan</h3>
                <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">Isi formulir berikut dengan data yang valid.</p>
            </div>

            <form action="{{ route('guest-book.store') }}" method="POST" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-6">
                @csrf
                <x-honeypot />
                <div>
                    <label for="name" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" @error('name') aria-invalid="true" aria-describedby="err-name" @enderror value="{{ old('name') }}" placeholder="Budi Santoso" required
                           class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('name') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition text-base sm:text-sm">
                    @error('name')
                        <p id="err-name" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="institution_address" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Instansi atau Alamat <span class="text-rose-500">*</span></label>
                        <input type="text" id="institution_address" name="institution_address" @error('institution_address') aria-invalid="true" aria-describedby="err-institution_address" @enderror value="{{ old('institution_address') }}" placeholder="Dinas Kominfo" required
                               class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('institution_address') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition text-base sm:text-sm">
                        @error('institution_address')
                            <p id="err-institution_address" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Nomor WhatsApp <span class="text-rose-500">*</span></label>
                        <input type="tel" id="phone" name="phone" @error('phone') aria-invalid="true" aria-describedby="err-phone" @enderror value="{{ old('phone') }}" placeholder="081234567890" required
                               class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('phone') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition text-base sm:text-sm">
                        @error('phone')
                            <p id="err-phone" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="purpose" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Keperluan Kunjungan <span class="text-rose-500">*</span></label>
                    <textarea id="purpose" name="purpose" @error('purpose') aria-invalid="true" aria-describedby="err-purpose" @enderror rows="5" placeholder="Koordinasi pengelolaan website kelurahan" required
                              class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('purpose') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition resize-none text-base sm:text-sm">{{ old('purpose') }}</textarea>
                    @error('purpose')
                        <p id="err-purpose" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Diproses sesuai <a href="{{ route('privacy-policy') }}" class="text-primary-600 dark:text-primary-400 font-semibold hover:underline">Kebijakan Privasi</a>.
                </p>

                <button type="submit"
                        :disabled="submitting"
                        class="w-full min-h-11 flex items-center justify-center gap-3 bg-primary-600 text-white py-3 px-6 rounded-xl font-bold text-sm hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 transition-all duration-200 shadow-xs cursor-pointer">
                    <template x-if="submitting">
                        <i class="fa-solid fa-spinner animate-spin text-sm" aria-hidden="true"></i>
                    </template>
                    <template x-if="!submitting">
                        <i class="fa-solid fa-pen-nib text-sm" aria-hidden="true"></i>
                    </template>
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan Buku Tamu'"></span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
