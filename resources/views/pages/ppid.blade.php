@extends('layouts.app')

@section('title', 'PPID Pelaksana | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Layanan PPID Pelaksana, klasifikasi informasi publik, serta permohonan dan pelacakan dokumen Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
<x-page-header
    breadcrumb="PPID"
    title="PPID"
    highlight="Pelaksana"
    :description="'Layanan keterbukaan informasi publik Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 space-y-8">

        <section
            id="permohonan-informasi"
            class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-8 shadow-sm space-y-6"
            @if($errors->any() || isset($informationRequest) || isset($searched_ticket))
                x-init="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
            @endif
            x-data="{
                activeTab: '{{ isset($informationRequest) || isset($searched_ticket) ? 'lacak' : 'ajukan' }}',
                ticket: '{{ $searched_ticket ?? '' }}',
                loading: false,
                searched: {{ isset($searched_ticket) ? 'true' : 'false' }},
                result: @js($initialTrackPayload ?? null),
                deliveryMethod: '{{ old('delivery_method', 'Email') }}',
                async fetchStatus(ticketNum = null) {
                    if (ticketNum) this.ticket = ticketNum;
                    if (!this.ticket.trim()) return;
                    this.loading = true;
                    this.searched = true;
                    try {
                        const res = await fetch('{{ route('ppid.requests.track') }}?ticket_number=' + encodeURIComponent(this.ticket.trim()), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        this.result = res.ok ? await res.json() : null;
                    } catch (e) {
                        this.result = null;
                    } finally {
                        this.loading = false;
                    }
                }
            }"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100">
                        Permohonan Informasi Publik
                    </h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Ajukan permintaan informasi publik atau lacak status tiket.
                    </p>
                </div>

                <div class="flex gap-2 shrink-0" role="tablist" aria-label="Menu Permohonan Informasi">
                    <button
                        type="button"
                        id="tab-ppid-ajukan"
                        role="tab"
                        aria-controls="panel-ppid-ajukan"
                        :aria-selected="activeTab === 'ajukan'"
                        :tabindex="activeTab === 'ajukan' ? 0 : -1"
                        @click="activeTab = 'ajukan'"
                        @keydown.arrow-right.prevent="activeTab = 'lacak'; $nextTick(() => document.getElementById('tab-ppid-lacak')?.focus())"
                        @keydown.arrow-left.prevent="activeTab = 'lacak'; $nextTick(() => document.getElementById('tab-ppid-lacak')?.focus())"
                        :class="activeTab === 'ajukan'
                            ? 'bg-primary-600 text-white shadow-sm'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                        class="min-h-11 px-4 rounded-xl text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 cursor-pointer"
                    >
                        Ajukan Permohonan
                    </button>
                    <button
                        type="button"
                        id="tab-ppid-lacak"
                        role="tab"
                        aria-controls="panel-ppid-lacak"
                        :aria-selected="activeTab === 'lacak'"
                        :tabindex="activeTab === 'lacak' ? 0 : -1"
                        @click="activeTab = 'lacak'"
                        @keydown.arrow-right.prevent="activeTab = 'ajukan'; $nextTick(() => document.getElementById('tab-ppid-ajukan')?.focus())"
                        @keydown.arrow-left.prevent="activeTab = 'ajukan'; $nextTick(() => document.getElementById('tab-ppid-ajukan')?.focus())"
                        :class="activeTab === 'lacak'
                            ? 'bg-primary-600 text-white shadow-sm'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                        class="min-h-11 px-4 rounded-xl text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 cursor-pointer"
                    >
                        Lacak Status
                    </button>
                </div>
            </div>

            @if(session('success') && session('ticket_number'))
                <x-success-modal
                    :title="session('success')"
                    description="Simpan nomor tiket untuk melacak status permohonan informasi."
                    :ticket-number="session('ticket_number')"
                />
            @endif

            {{-- Tab 1: Ajukan Permohonan --}}
            <div id="panel-ppid-ajukan" role="tabpanel" aria-labelledby="tab-ppid-ajukan" x-show="activeTab === 'ajukan'" x-cloak class="space-y-5">
                <div class="rounded-2xl border border-sky-200 dark:border-sky-900/60 bg-sky-50 dark:bg-sky-950/30 px-4 py-3 flex items-start sm:items-center gap-3 text-sm text-sky-900 dark:text-sky-200">
                    <i class="fa-solid fa-circle-info text-sky-600 dark:text-sky-400 mt-0.5 sm:mt-0 shrink-0" aria-hidden="true"></i>
                    <p>
                        Periksa
                        <a href="{{ route('documents.index') }}" class="font-bold underline hover:text-sky-700 dark:hover:text-sky-100">Arsip Dokumen</a>
                        terlebih dahulu sebelum mengajukan permohonan.
                    </p>
                </div>

                @error('form_error')
                    <div role="alert" class="mb-6 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 rounded-2xl p-4 flex gap-3 items-start text-rose-700 dark:text-rose-300 text-xs font-medium">
                        <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                        <span>{{ $message }}</span>
                    </div>
                @enderror

                <form action="{{ route('ppid.requests.store') }}" method="POST" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-5">
                    @csrf
                    <x-honeypot />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="applicant_name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                Nama Pemohon <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="applicant_name"
                                name="applicant_name" @error('applicant_name') aria-invalid="true" aria-describedby="err-applicant_name" @enderror
                                value="{{ old('applicant_name') }}"
                                placeholder="Budi Santoso"
                                required
                                class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('applicant_name') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition text-base sm:text-sm"
                            >
                            @error('applicant_name')
                                <p id="err-applicant_name" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="applicant_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                Nomor WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="tel"
                                id="applicant_phone"
                                name="applicant_phone" @error('applicant_phone') aria-invalid="true" aria-describedby="err-applicant_phone" @enderror
                                value="{{ old('applicant_phone') }}"
                                placeholder="081234567890"
                                required
                                class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('applicant_phone') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition text-base sm:text-sm"
                            >
                            @error('applicant_phone')
                                <p id="err-applicant_phone" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="applicant_email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                Email
                                <span x-show="deliveryMethod === 'Email'" class="text-rose-500">*</span>
                                <span x-show="deliveryMethod !== 'Email'" class="font-normal normal-case tracking-normal text-slate-500 dark:text-slate-400">Opsional</span>
                            </label>
                            <input
                                type="email"
                                id="applicant_email"
                                name="applicant_email" @error('applicant_email') aria-invalid="true" aria-describedby="err-applicant_email" @enderror
                                value="{{ old('applicant_email') }}"
                                placeholder="nama@gmail.com"
                                :required="deliveryMethod === 'Email'"
                                class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('applicant_email') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition text-base sm:text-sm"
                            >
                            @error('applicant_email')
                                <p id="err-applicant_email" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="applicant_address" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                Alamat Domisili <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="applicant_address"
                                name="applicant_address" @error('applicant_address') aria-invalid="true" aria-describedby="err-applicant_address" @enderror
                                value="{{ old('applicant_address') }}"
                                placeholder="{{ ! empty($site_settings['village_name']) ? 'Lingkungan Selatan, Kelurahan ' . $site_settings['village_name'] : 'Lingkungan Selatan' }}"
                                required
                                class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('applicant_address') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition text-base sm:text-sm"
                            >
                            @error('applicant_address')
                                <p id="err-applicant_address" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="information_requested" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                            Rincian Informasi yang Dibutuhkan <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="information_requested"
                            name="information_requested" @error('information_requested') aria-invalid="true" aria-describedby="err-information_requested" @enderror
                            rows="3"
                            placeholder="Salinan dokumen rencana kerja dan anggaran kelurahan tahun 2026"
                            required
                            class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('information_requested') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition text-base sm:text-sm"
                        >{{ old('information_requested') }}</textarea>
                        @error('information_requested')
                            <p id="err-information_requested" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="purpose" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                            Tujuan Penggunaan Informasi <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="purpose"
                            name="purpose" @error('purpose') aria-invalid="true" aria-describedby="err-purpose" @enderror
                            rows="2"
                            placeholder="Bahan kajian dan pengawasan program kelurahan"
                            required
                            class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('purpose') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition text-base sm:text-sm"
                        >{{ old('purpose') }}</textarea>
                        @error('purpose')
                            <p id="err-purpose" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="delivery_format" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                Bentuk Salinan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <select
                                    id="delivery_format"
                                    name="delivery_format" @error('delivery_format') aria-invalid="true" aria-describedby="err-delivery_format" @enderror
                                    required
                                    class="w-full pl-4 pr-10 py-3.5 appearance-none rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('delivery_format') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 transition text-base sm:text-sm"
                                >
                                    @foreach(\App\Models\InformationRequest::DELIVERY_FORMATS as $format)
                                        <option value="{{ $format }}" @selected(old('delivery_format', 'Digital') === $format)>{{ $format }}</option>
                                    @endforeach
                                </select>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-500 dark:text-slate-400 pointer-events-none absolute right-4 top-1/2 -translate-y-1/2" aria-hidden="true"></i>
                            </div>
                            @error('delivery_format')
                                <p id="err-delivery_format" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="delivery_method" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                Cara Pengiriman <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <select
                                    id="delivery_method"
                                    name="delivery_method" @error('delivery_method') aria-invalid="true" aria-describedby="err-delivery_method" @enderror
                                    x-model="deliveryMethod"
                                    required
                                    class="w-full pl-4 pr-10 py-3.5 appearance-none rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('delivery_method') border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 transition text-base sm:text-sm"
                                >
                                    @foreach(\App\Models\InformationRequest::DELIVERY_METHODS as $method)
                                        <option value="{{ $method }}" @selected(old('delivery_method', 'Email') === $method)>{{ $method }}</option>
                                    @endforeach
                                </select>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-500 dark:text-slate-400 pointer-events-none absolute right-4 top-1/2 -translate-y-1/2" aria-hidden="true"></i>
                            </div>
                            @error('delivery_method')
                                <p id="err-delivery_method" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="ppid_privacy_consent" class="flex items-start gap-3 min-h-11 py-1 cursor-pointer text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            <input
                                type="checkbox"
                                id="ppid_privacy_consent"
                                name="privacy_consent"
                                value="1"
                                @checked(old('privacy_consent'))
                                @error('privacy_consent') aria-invalid="true" aria-describedby="err-ppid_privacy_consent" @enderror
                                required
                                class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 dark:border-slate-600 text-primary-600 focus:ring-2 focus:ring-primary-500"
                            >
                            <span>Saya menyetujui pemrosesan data pribadi ini untuk keperluan layanan PPID sesuai <a href="{{ route('privacy-policy') }}" class="font-bold text-primary-700 dark:text-primary-400 hover:underline">Kebijakan Privasi</a>. <span class="text-rose-500">*</span></span>
                        </label>
                        @error('privacy_consent')
                            <p id="err-ppid_privacy_consent" role="alert" class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="w-full sm:w-auto min-h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold transition inline-flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 cursor-pointer"
                        >
                            <span x-show="!submitting" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                                <span>Kirim Permohonan</span>
                            </span>
                            <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin text-xs" aria-hidden="true"></i>
                                <span>Mengirim...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Tab 2: Lacak Status --}}
            <div id="panel-ppid-lacak" role="tabpanel" aria-labelledby="tab-ppid-lacak" x-show="activeTab === 'lacak'" x-cloak class="space-y-6">
                <form @submit.prevent="fetchStatus()" class="flex flex-col sm:flex-row gap-3">
                    <label for="track_ppid_ticket" class="sr-only">Nomor Tiket Permohonan</label>
                    <input
                        type="text"
                        id="track_ppid_ticket"
                        x-model="ticket"
                        placeholder="PPID-20261214-XXXXXX"
                        class="flex-1 px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 font-mono text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-base sm:text-sm"
                    >
                    <button
                        type="submit"
                        :disabled="loading"
                        class="min-h-11 px-6 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold transition inline-flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 cursor-pointer shrink-0"
                    >
                        <i class="fa-solid" :class="loading ? 'fa-spinner fa-spin' : 'fa-magnifying-glass'" aria-hidden="true"></i>
                        <span>Cek Status</span>
                    </button>
                </form>

                <div aria-live="polite">
                <template x-if="searched && !loading && !result">
                    <div class="rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 p-5 text-sm text-rose-700 dark:text-rose-300 font-medium">
                        Nomor tiket tidak ditemukan. Pastikan formatnya seperti PPID-20261214-XXXXXX.
                    </div>
                </template>

                <template x-if="result && result.found">
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="font-mono text-sm font-extrabold text-slate-900 dark:text-slate-100" x-text="result.ticket_number"></span>
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold"
                                :class="{
                                    'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200': result.status === 'Menunggu',
                                    'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300': result.status === 'Diproses',
                                    'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300': result.status === 'Selesai',
                                    'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300': result.status === 'Ditolak',
                                }"
                                x-text="result.status"
                            ></span>
                        </div>

                        <div class="space-y-2 text-sm">
                            <p class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">Rincian Informasi</p>
                            <p class="text-slate-800 dark:text-slate-200 leading-relaxed" x-text="result.information_requested"></p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs text-slate-600 dark:text-slate-300 pt-2 border-t border-slate-200 dark:border-slate-700">
                            <div>
                                <span class="block text-slate-500 dark:text-slate-400">Bentuk Salinan</span>
                                <span class="font-bold" x-text="result.delivery_format"></span>
                            </div>
                            <div>
                                <span class="block text-slate-500 dark:text-slate-400">Cara Pengiriman</span>
                                <span class="font-bold" x-text="result.delivery_method"></span>
                            </div>
                            <div>
                                <span class="block text-slate-500 dark:text-slate-400">Diajukan Pada</span>
                                <span class="font-bold" x-text="result.created_at"></span>
                            </div>
                            <template x-if="result.due_at">
                                <div>
                                    <span class="block text-slate-500 dark:text-slate-400">Batas Tanggapan</span>
                                    <span class="font-bold" :class="result.is_overdue ? 'text-rose-600 dark:text-rose-400' : ''" x-text="result.due_at + (result.is_overdue ? ' (Melewati SLA)' : '')"></span>
                                </div>
                            </template>
                        </div>

                        <template x-if="result.response_note">
                            <div class="pt-3 border-t border-slate-200 dark:border-slate-700 space-y-1">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tanggapan Petugas</p>
                                <p class="text-sm text-slate-800 dark:text-slate-200 leading-relaxed" x-text="result.response_note"></p>
                            </div>
                        </template>

                        <template x-if="result.has_response_file && result.download_url">
                            <div class="pt-2">
                                <a
                                    :href="result.download_url"
                                    class="inline-flex items-center justify-center gap-2 min-h-11 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                                >
                                    <i class="fa-solid fa-download text-xs" aria-hidden="true"></i>
                                    <span>Unduh Jawaban Informasi</span>
                                </a>
                            </div>
                        </template>
                    </div>
                </template>
                </div>
            </div>
        </section>

        @if(! empty($ppidSummary) || ! empty($documentCounts))
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan Layanan Informasi Publik">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dokumen DIP</p>
                <p class="mt-2 text-2xl font-heading font-black text-slate-900 dark:text-slate-100">{{ $documentCounts['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Permohonan {{ $ppidSummary['year'] ?? date('Y') }}</p>
                <p class="mt-2 text-2xl font-heading font-black text-slate-900 dark:text-slate-100">{{ $ppidSummary['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Selesai</p>
                <p class="mt-2 text-2xl font-heading font-black text-emerald-700 dark:text-emerald-400">{{ $ppidSummary['completed'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dalam Proses</p>
                <p class="mt-2 text-2xl font-heading font-black text-amber-700 dark:text-amber-400">{{ ($ppidSummary['waiting'] ?? 0) + ($ppidSummary['processing'] ?? 0) }}</p>
            </div>
        </section>
        @endif

        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100">
                    Klasifikasi Informasi Publik
                </h2>
                <a href="{{ route('documents.index') }}" class="inline-flex items-center gap-1.5 min-h-10 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                    <span>Daftar Informasi Publik (DIP)</span>
                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-bold uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-900 mb-3">
                            Pasal 9 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi Berkala
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Diumumkan berkala minimal enam bulan sekali, mencakup profil kelurahan, anggaran, dan laporan kegiatan.
                        </p>
                    </div>
                    <a href="{{ route('documents.index', ['classification' => 'berkala']) }}" class="inline-flex items-center gap-2 min-h-11 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Lihat Informasi Berkala</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-bold uppercase tracking-wider bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-100 dark:border-amber-900 mb-3">
                            Pasal 10 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi Serta-Merta
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Informasi mendesak terkait keselamatan publik dan ketertiban umum, seperti peringatan bencana dan gangguan layanan.
                        </p>
                    </div>
                    <a href="{{ route('documents.index', ['classification' => 'serta_merta']) }}" class="inline-flex items-center gap-2 min-h-11 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Lihat Informasi Serta-Merta</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-bold uppercase tracking-wider bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-100 dark:border-sky-900 mb-3">
                            Pasal 11 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi Setiap Saat
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Tersedia setiap saat bagi pemohon, mencakup regulasi kelurahan, keputusan lurah, statistik, dan rencana kerja.
                        </p>
                    </div>
                    <a href="{{ route('documents.index', ['classification' => 'setiap_saat']) }}" class="inline-flex items-center gap-2 min-h-11 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Lihat Informasi Setiap Saat</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-bold uppercase tracking-wider bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-100 dark:border-rose-900 mb-3">
                            Pasal 17 UU KIP
                        </span>
                        <h3 class="font-heading font-extrabold text-base sm:text-lg text-slate-900 dark:text-slate-100 mb-2">
                            Informasi yang Dikecualikan
                        </h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Dikecualikan berdasarkan uji konsekuensi, mencakup NIK, nomor Kartu Keluarga, rekam medis, dan dokumen rahasia.
                        </p>
                    </div>
                    <a href="{{ route('privacy-policy') }}" class="inline-flex items-center gap-2 min-h-11 text-sm font-bold text-primary-700 dark:text-primary-400 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-md">
                        <span>Baca Kebijakan Privasi</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        @php
            $ppidSkNumber = trim((string) ($site_settings['ppid_sk_number'] ?? ''));
            $ppidSkFile = trim((string) ($site_settings['ppid_sk_file'] ?? ''));
            $hasSafeSkFile = $ppidSkFile !== '' && ! str_contains($ppidSkFile, '..');
            $ppidStructure = \App\Support\HtmlSanitizer::sanitize($site_settings['ppid_structure'] ?? null);
            $ppidMaklumat = \App\Support\HtmlSanitizer::sanitize($site_settings['ppid_maklumat'] ?? null);
            $ppidSop = \App\Support\HtmlSanitizer::sanitize($site_settings['ppid_sop'] ?? null);
            $ppidExemptInfo = \App\Support\HtmlSanitizer::sanitize($site_settings['ppid_exempt_info'] ?? null);
            $parentPortalUrl = trim((string) ($site_settings['ppid_parent_portal_url'] ?? ''));
            $hasSafePortalUrl = $parentPortalUrl !== '' && preg_match('#^https?://#i', $parentPortalUrl) === 1;
            $parentPortalLabel = trim((string) ($site_settings['ppid_parent_portal_label'] ?? '')) ?: 'Portal PPID Daerah';
            $hasInstitutionalInfo = $ppidSkNumber !== '' || $hasSafeSkFile || $ppidStructure !== '' || $ppidMaklumat !== '' || $ppidSop !== '' || $ppidExemptInfo !== '';
        @endphp

        @if($hasInstitutionalInfo)
        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100">
                        Kelembagaan, Maklumat, dan SOP PPID
                    </h2>
                    @if($ppidSkNumber !== '')
                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                            Dasar Penetapan: <span class="font-bold text-slate-900 dark:text-slate-100">SK {{ $ppidSkNumber }}</span>
                        </p>
                    @endif
                </div>
                @if($hasSafeSkFile)
                    <a href="{{ asset('storage/' . ltrim($ppidSkFile, '/')) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 min-h-11 px-5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 shrink-0">
                        <i class="fa-solid fa-file-pdf text-xs" aria-hidden="true"></i>
                        <span>Unduh SK PPID</span>
                        <span class="sr-only"> (buka di tab baru)</span>
                    </a>
                @endif
            </div>

            @if($ppidStructure !== '')
                <div class="space-y-2">
                    <h3 class="font-heading font-extrabold text-base text-slate-900 dark:text-slate-100">Profil, Tugas, dan Struktur PPID</h3>
                    <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none">{!! $ppidStructure !!}</div>
                </div>
            @endif

            @if($ppidMaklumat !== '')
                <div class="space-y-2 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <h3 class="font-heading font-extrabold text-base text-slate-900 dark:text-slate-100">Maklumat Pelayanan Informasi Publik</h3>
                    <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none">{!! $ppidMaklumat !!}</div>
                </div>
            @endif

            @if($ppidSop !== '')
                <div class="space-y-2 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <h3 class="font-heading font-extrabold text-base text-slate-900 dark:text-slate-100">SOP Permohonan, Keberatan, dan Sengketa</h3>
                    <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none">{!! $ppidSop !!}</div>
                </div>
            @endif

            @if($ppidExemptInfo !== '')
                <div class="space-y-2 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <h3 class="font-heading font-extrabold text-base text-slate-900 dark:text-slate-100">Daftar Informasi Dikecualikan dan Uji Konsekuensi</h3>
                    <div class="prose prose-sm sm:prose-base prose-slate dark:prose-invert max-w-none">{!! $ppidExemptInfo !!}</div>
                </div>
            @endif
        </section>
        @endif

        <section class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 shadow-sm space-y-6">
            <div class="space-y-3">
                <h2 class="text-lg sm:text-xl font-heading font-black text-slate-900 dark:text-slate-100">
                    Dasar Hukum, Tata Cara, dan Keberatan
                </h2>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                    Diselenggarakan berdasarkan UU Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik, PP Nomor 61 Tahun 2010, dan UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
                </p>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                    Permohonan ditanggapi maksimal sepuluh hari kerja sejak diterima lengkap dan dapat diperpanjang tujuh hari kerja. Pemohon berhak mengajukan keberatan jika permohonan ditolak atau tidak ditanggapi.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap gap-3">
                @if($hasSafePortalUrl)
                <a href="{{ $parentPortalUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                    <span>{{ $parentPortalLabel }}</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                    <span class="sr-only"> (buka di tab baru)</span>
                </a>
                @endif
                <a href="{{ url('/pengaduan') }}"
                   class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                    <span>Sampaikan Keberatan</span>
                </a>
                <a href="{{ url('/kontak') }}"
                   class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                    <span>Hubungi Petugas</span>
                </a>
            </div>
        </section>
    </div>
</div>
@endsection
