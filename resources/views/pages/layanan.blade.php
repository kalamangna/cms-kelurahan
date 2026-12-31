@extends('layouts.app')

@section('title', 'Layanan Mandiri | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Panduan syarat, formulir pengajuan surat mandiri daring, pelacakan tiket, dan verifikasi surat Kelurahan ' . ($site_settings['village_name'] ?? '') . ' secara daring.')
@section('meta_image', asset('img/meta.webp'))

@push('head')
@if(!$services->isEmpty())
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@graph": [
        @foreach($services as $idx => $service)
        {
            "@@type": "GovernmentService",
            "@@id": "{{ url('/layanan') }}#service-{{ $service->id }}",
            "name": {!! json_encode($service->title) !!},
            "description": {!! json_encode(strip_tags($service->description)) !!},
            "serviceOperator": {
                "@@type": "GovernmentOrganization",
                "name": "Pemerintah Kelurahan {{ $site_settings['village_name'] ?? 'Website Kelurahan' }}",
                "url": "{{ url('/') }}"
            },
            "provider": {
                "@@type": "GovernmentOffice",
                "name": "Kantor Kelurahan {{ $site_settings['village_name'] ?? 'Website Kelurahan' }}",
                "url": "{{ url('/kontak') }}"
            }
        }{{ $idx < count($services) - 1 ? ',' : '' }}
        @endforeach
    ]
}
</script>
@endif
@endpush

@php
    $servicesMap = $services->mapWithKeys(fn ($service) => [
        $service->id => [
            'title' => $service->title,
            'form_fields' => $service->is_tte_enabled && is_array($service->form_fields)
                ? collect($service->form_fields)->map(fn ($field) => [
                    'key' => $field['key'] ?? '',
                    'label' => $field['label'] ?? '',
                    'type' => $field['type'] ?? 'text',
                    'placeholder' => $field['placeholder'] ?? '',
                    'is_required' => (bool) ($field['is_required'] ?? false),
                ])->filter(fn ($field) => $field['key'] !== '')->values()->all()
                : [],
            'requirements' => $service->requirementItems->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
                'is_required' => (bool) $item->is_required,
            ])->values()->all(),
        ],
    ])->all();

    $oldServiceId = old('service_id') ? (int) old('service_id') : null;
    $oldServiceTitle = $oldServiceId && isset($servicesMap[$oldServiceId])
        ? $servicesMap[$oldServiceId]['title']
        : '';

    $serviceCategories = $services->pluck('category')
        ->filter()
        ->unique()
        ->values()
        ->all();

    $oldFormData = is_array(old('form_data')) ? old('form_data') : [];
    $formDataErrors = [];
    $attachmentErrors = [];
    foreach ($errors->getMessages() as $key => $messages) {
        if (str_starts_with($key, 'attachments.')) {
            $reqId = substr($key, strlen('attachments.'));
            $attachmentErrors[$reqId] = $messages[0] ?? '';
        } elseif (str_starts_with($key, 'form_data.')) {
            $fieldKey = substr($key, strlen('form_data.'));
            $formDataErrors[$fieldKey] = $messages[0] ?? '';
        }
    }
@endphp

@section('content')
{{-- Wrapper with Alpine JS state --}}
<div x-data="{
        servicesMap: @js($servicesMap),
        activeCategory: 'Semua',
        serverAttachmentErrors: @js($attachmentErrors),
        serverFormDataErrors: @js($formDataErrors),
        formDataValues: @js($oldFormData),
        fileStates: {},
        submitting: false,
        showApplyModal: {{ $errors->any() && $oldServiceId ? 'true' : 'false' }},
        applyServiceId: {{ $oldServiceId ?: 'null' }},
        applyServiceTitle: @js($oldServiceTitle),
        showLacak: {{ isset($serviceRequest) || isset($searched_ticket) ? 'true' : 'false' }},
        ticket: @js($searched_ticket ?? ''),
        loading: false,
        searched: {{ isset($searched_ticket) ? 'true' : 'false' }},
        result: {{ isset($serviceRequest) ? json_encode([
            'found' => true,
            'ticket_number' => $serviceRequest->ticket_number,
            'name' => $serviceRequest->name,
            'nik_masked' => $serviceRequest->maskedNik(),
            'service_title' => $serviceRequest->service?->title ?? 'Layanan Umum',
            'status' => $serviceRequest->status,
            'admin_response' => filled($serviceRequest->admin_response) ? trim((string) $serviceRequest->admin_response) : null,
            'tte_status' => $serviceRequest->tte_status ?? \App\Models\ServiceRequest::TTE_NONE,
            'letter_number' => $serviceRequest->letter_number,
            'signed_at' => $serviceRequest->signed_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'can_download_letter' => $serviceRequest->isTteSigned(),
            'verification_url' => $serviceRequest->verification_token && ($serviceRequest->isTteSigned() || $serviceRequest->isTteRevoked())
                ? route('letters.verify', $serviceRequest->verification_token)
                : null,
            'created_at' => $serviceRequest->created_at->locale('id')->translatedFormat('d M Y, H:i'),
            'attachments' => $serviceRequest->attachments->pluck('requirement_name')->values()->all(),
        ]) : 'null' }},
        get activeFormFields() {
            if (!this.applyServiceId || !this.servicesMap[this.applyServiceId]) {
                return [];
            }
            return this.servicesMap[this.applyServiceId].form_fields || [];
        },
        get activeRequirements() {
            if (!this.applyServiceId || !this.servicesMap[this.applyServiceId]) {
                return [];
            }
            return this.servicesMap[this.applyServiceId].requirements || [];
        },
        previouslyFocused: null,
        openApplyModal(serviceId, trigger = null) {
            this.previouslyFocused = trigger || document.activeElement;
            this.applyServiceId = serviceId;
            this.applyServiceTitle = this.servicesMap[serviceId]?.title || '';
            this.fileStates = {};
            this.serverAttachmentErrors = {};
            this.serverFormDataErrors = {};
            this.formDataValues = {};
            this.submitting = false;
            this.showApplyModal = true;
            this.$nextTick(() => this.$refs.applyModalCloseBtn?.focus());
        },
        closeApplyModal() {
            if (this.submitting || !this.showApplyModal) return;
            this.showApplyModal = false;
            this.$nextTick(() => this.previouslyFocused?.focus?.());
        },
        handleFileSelect(reqId, event) {
            const input = event.target;
            const file = input.files && input.files[0];
            delete this.serverAttachmentErrors[reqId];

            if (!file) {
                delete this.fileStates[reqId];
                return;
            }

            const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const maxBytes = 2 * 1024 * 1024;

            if (!allowedExt.includes(ext)) {
                input.value = '';
                this.fileStates[reqId] = { name: '', sizeText: '', error: 'Format berkas harus JPG, PNG, WebP, atau PDF.' };
                return;
            }

            if (file.size > maxBytes) {
                input.value = '';
                this.fileStates[reqId] = { name: '', sizeText: '', error: 'Ukuran berkas melebihi 2 MB.' };
                return;
            }

            const sizeText = file.size >= 1048576
                ? (file.size / 1048576).toFixed(1).replace('.', ',') + ' MB'
                : Math.max(1, Math.round(file.size / 1024)) + ' KB';

            this.fileStates[reqId] = { name: file.name, sizeText, error: '' };
        },
        getAttachmentError(reqId) {
            return this.fileStates[reqId]?.error || this.serverAttachmentErrors[reqId] || '';
        },
        async fetchStatus(ticketNum = null) {
            if (ticketNum) this.ticket = ticketNum;
            if (!this.ticket.trim()) return;
            this.loading = true;
            this.searched = true;
            try {
                const res = await fetch('{{ route('service-requests.track') }}?ticket_number=' + encodeURIComponent(this.ticket.trim()), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    this.result = await res.json();
                } else {
                    this.result = null;
                }
            } catch (e) {
                this.result = null;
            } finally {
                this.loading = false;
            }
        }
     }"
     class="relative"
>

    {{-- ===================== HERO ===================== --}}
    <x-page-header
        breadcrumb="Layanan"
        title="Layanan"
        highlight="Mandiri"
        :description="'Panduan persyaratan dan pengajuan surat administrasi warga Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
    />

    {{-- ===================== SERVICES GRID ===================== --}}
    <div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20">

            {{-- Success Modal Popup & Ticket Display --}}
            @if(session('success') && session('ticket_number'))
                <x-success-modal
                    :title="session('success')"
                    description="Simpan nomor tiket untuk melacak status."
                    :ticket-number="session('ticket_number')"
                />
            @endif

            {{-- Tabs Navigation --}}
            <div class="flex justify-start sm:justify-center mb-8 sm:mb-12 md:mb-16">
                <div class="flex gap-4 sm:gap-8 border-b border-slate-200 dark:border-slate-800 overflow-x-auto max-w-full" role="tablist" aria-label="Menu Layanan Mandiri">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="!showLacak"
                        @click="showLacak = false"
                        :class="!showLacak ? 'border-primary-600 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 font-semibold'"
                        class="py-3 min-h-11 px-1.5 sm:px-2 text-sm whitespace-nowrap border-b-2 transition-all duration-200 flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i> Daftar Layanan
                    </button>
                    <button
                        type="button"
                        role="tab" :aria-selected="showLacak" @click="showLacak = true"
                        :class="showLacak ? 'border-primary-600 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 font-semibold'"
                        class="py-3 min-h-11 px-1.5 sm:px-2 text-sm whitespace-nowrap border-b-2 transition-all duration-200 flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Lacak Pengajuan
                    </button>
                </div>
            </div>

            {{-- PANEL: DAFTAR LAYANAN --}}
            <div x-show="!showLacak" class="space-y-6">
                <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-900/50 p-4 sm:p-5 flex items-start gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <div class="text-sm text-emerald-950 dark:text-emerald-100">
                        <p class="font-bold">Seluruh layanan administrasi kelurahan tidak dipungut biaya.</p>
                        <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-0.5">Waktu penyelesaian dihitung setelah berkas lengkap.</p>
                    </div>
                </div>
                @if(count($serviceCategories) > 1)
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <button type="button"
                                @click="activeCategory = 'Semua'"
                                :class="activeCategory === 'Semua' ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-primary-400'"
                                class="min-h-11 px-4 py-2 rounded-xl border text-xs font-bold transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 cursor-pointer">
                            Semua
                        </button>
                        @foreach($serviceCategories as $category)
                            <button type="button"
                                    @click="activeCategory = @js($category)"
                                    :class="activeCategory === @js($category) ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-primary-400'"
                                    class="min-h-11 px-4 py-2 rounded-xl border text-xs font-bold transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 cursor-pointer">
                                {{ $category }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 items-start gap-5 sm:gap-6 xl:gap-8">
                    @forelse($services as $service)
                    <div x-show="activeCategory === 'Semua' || activeCategory === @js($service->category ?? 'Layanan Lainnya')"
                         class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 flex flex-col overflow-hidden">

                    {{-- Card Top --}}
                    <div class="p-6 xl:p-8 flex-1">
                        {{-- Icon --}}
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-primary-50 dark:bg-primary-950/50 text-primary-600 dark:text-primary-400 flex items-center justify-center text-lg sm:text-xl mb-5 sm:mb-8 shadow-xs">
                            <i class="fa-solid {{ $service->icon }}" aria-hidden="true"></i>
                        </div>

                        {{-- Title --}}
                        <h3 class="text-xl sm:text-2xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100 mb-3">{{ $service->title }}</h3>

                        {{-- Description --}}
                        <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed font-medium mb-4">
                            {{ Str::limit($service->description, 120) }}
                        </p>

                        <div class="flex flex-wrap items-center gap-2 mb-5 text-xs font-semibold">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-2.5 py-1">
                                <i class="fa-regular fa-clock text-xs text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                                {{ $service->estimated_time ?: '1 hari kerja' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 px-2.5 py-1">
                                Gratis
                            </span>
                        </div>

                        {{-- Collapsible Requirements Preview --}}
                        <div x-data="{ open: false }">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                aria-controls="req-preview-{{ $service->id }}"
                                class="flex items-center gap-2 min-h-10 text-xs font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest hover:text-primary-600 dark:hover:text-primary-400 transition mb-0 cursor-pointer">
                                <i class="fa-solid fa-list-ul text-xs" aria-hidden="true"></i>
                                Persyaratan
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
                            </button>
                            <div
                                id="req-preview-{{ $service->id }}"
                                x-show="open"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-2"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 -translate-y-2"
                                class="mt-3 space-y-3 bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700 rounded-2xl p-4 text-xs leading-relaxed"
                                x-cloak>
                                @if($service->requirements)
                                    <div class="prose prose-sm dark:prose-invert max-w-none text-slate-600 dark:text-slate-300">
                                        {!! \App\Support\HtmlSanitizer::sanitize($service->requirements) !!}
                                    </div>
                                @endif

                                @if($service->requirementItems->isNotEmpty())
                                    <div class="{{ $service->requirements ? 'pt-3 border-t border-slate-200/80 dark:border-slate-700' : '' }}">
                                        <p class="text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">
                                            Berkas Unggahan
                                        </p>
                                        <ul class="space-y-1.5">
                                            @foreach($service->requirementItems as $item)
                                                <li class="flex items-center justify-between gap-2 text-slate-700 dark:text-slate-200">
                                                    <span class="font-medium">{{ $item->name }}</span>
                                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold {{ $item->is_required ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-slate-200/70 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                                                        {{ $item->is_required ? 'Wajib' : 'Opsional' }}
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if(! $service->requirements && $service->requirementItems->isEmpty())
                                    <p class="text-slate-500 dark:text-slate-400 italic">Persyaratan belum diisi.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Card Footer --}}
                    <div class="border-t border-slate-100 dark:border-slate-800 px-6 xl:px-8 py-4 sm:py-5 flex items-center justify-center bg-slate-50/50 dark:bg-slate-950/40">
                        <button
                            type="button"
                            @click="openApplyModal({{ $service->id }}, $el)"
                            class="w-full min-h-11 h-11 inline-flex items-center justify-center gap-2 bg-primary-600 text-white px-5 rounded-xl font-bold text-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 transition-all duration-200 shadow-xs cursor-pointer">
                            <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                            Ajukan Layanan
                        </button>
                    </div>
                </div>
                @empty
                <div class="col-span-full py-8">
                    <x-empty-state
                        icon="fa-solid fa-clipboard-list"
                        title="Belum ada layanan tersedia"
                        description="Hubungi petugas kelurahan untuk informasi layanan."
                        action-label="Hubungi Kami"
                        action-href="/kontak"
                    />
                </div>
                @endforelse
                </div>

                @if($services->isNotEmpty())
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden mt-8">
                        <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800">
                            <h3 class="text-lg font-heading font-black text-slate-900 dark:text-slate-100">Waktu Penyelesaian Layanan</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Standar waktu penyelesaian setelah berkas lengkap.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm text-left">
                                <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                    <tr>
                                        <th scope="col" class="px-6 py-3.5">Jenis Layanan</th>
                                        <th scope="col" class="px-6 py-3.5">Kategori</th>
                                        <th scope="col" class="px-6 py-3.5">Waktu Penyelesaian</th>
                                        <th scope="col" class="px-6 py-3.5">Biaya</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach($services as $service)
                                        <tr>
                                            <td class="px-6 py-3.5 font-semibold text-slate-900 dark:text-slate-100">{{ $service->title }}</td>
                                            <td class="px-6 py-3.5 text-slate-600 dark:text-slate-300">{{ $service->category ?? 'Layanan Lainnya' }}</td>
                                            <td class="px-6 py-3.5 text-slate-700 dark:text-slate-200 font-medium">{{ $service->estimated_time ?: '1 hari kerja' }}</td>
                                            <td class="px-6 py-3.5 text-emerald-700 dark:text-emerald-400 font-bold">Gratis</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- PANEL: LACAK PERMOHONAN --}}
            <div x-show="showLacak" class="space-y-6 sm:space-y-8 animate-in fade-in duration-300" x-cloak>
                <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-8 md:p-12 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 mb-6 sm:mb-8 max-w-4xl mx-auto">
                    <div class="mb-6 sm:mb-8">
                        <h3 class="text-xl sm:text-2xl md:text-3xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100 mb-2">Lacak Status Permohonan</h3>
                        <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">Periksa progres permohonan menggunakan nomor tiket.</p>
                    </div>
                    <form @submit.prevent="fetchStatus()" class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                        <div class="flex-grow relative">
                            <label for="track_service_ticket" class="sr-only">Nomor Tiket Pengajuan</label>
                            <input id="track_service_ticket" type="text" x-model="ticket" placeholder="SRV-20261123-A1B2C3" required
                                   class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-mono font-bold text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition text-base sm:text-sm">
                        </div>
                        <button type="submit" :disabled="loading" class="min-h-11 h-11 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed text-white px-6 rounded-xl font-bold transition flex items-center justify-center gap-2 text-sm cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 shadow-xs">
                            <template x-if="loading">
                                <i class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                            </template>
                            <template x-if="!loading">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            </template>
                            <span x-text="loading ? 'Memuat...' : 'Lacak Tiket'"></span>
                        </button>
                    </form>
                </div>

                {{-- Tracking Results (Real-time Rendered) --}}
                <div x-show="searched" aria-live="polite" x-transition:enter="transition ease-out duration-300">
                    <template x-if="result && result.found">
                        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 p-5 sm:p-8 md:p-10 space-y-6 max-w-4xl mx-auto">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-5 border-b border-slate-100 dark:border-slate-800">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nomor Tiket</span>
                                    <h4 class="text-base sm:text-lg font-mono font-black text-slate-900 dark:text-slate-100 mt-0.5 break-all" x-text="result.ticket_number"></h4>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-500 dark:text-slate-400 text-xs font-semibold">Status:</span>
                                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-black uppercase tracking-wider"
                                          :class="{
                                              'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700': result.status === 'Menunggu',
                                              'bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-900 text-amber-700 dark:text-amber-300': result.status === 'Diproses',
                                              'bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300': result.status === 'Selesai',
                                              'bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300': result.status === 'Ditolak'
                                          }"
                                    >
                                        <span x-text="result.status"></span>
                                    </span>
                                </div>
                            </div>

                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Nama Pemohon</dt>
                                    <dd class="text-sm text-slate-900 dark:text-slate-100 font-bold" x-text="result.name"></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">NIK Pemohon</dt>
                                    <dd class="text-sm text-slate-900 dark:text-slate-100 font-mono font-bold" x-text="result.nik_masked"></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Layanan Pengajuan</dt>
                                    <dd class="text-sm text-slate-900 dark:text-slate-100 font-bold" x-text="result.service_title"></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Tanggal Pengajuan</dt>
                                    <dd class="text-sm text-slate-600 dark:text-slate-300 font-medium" x-text="result.created_at"></dd>
                                </div>
                            </dl>

                            <template x-if="result.admin_response">
                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-1.5">Catatan Petugas</span>
                                    <p class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed" x-text="result.admin_response"></p>
                                </div>
                            </template>

                            <template x-if="result.attachments && result.attachments.length > 0">
                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-2.5">Berkas Terlampir</span>
                                    <ul class="flex flex-wrap gap-2">
                                        <template x-for="(itemName, idx) in result.attachments" :key="idx">
                                            <li class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                <i class="fa-solid fa-file-circle-check text-emerald-500 text-xs" aria-hidden="true"></i>
                                                <span x-text="itemName"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            <template x-if="result.can_download_letter">
                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h5 class="text-sm font-bold text-slate-900 dark:text-slate-100">Surat Siap Diunduh</h5>
                                            <p class="text-xs font-mono text-slate-500 dark:text-slate-400" x-text="result.letter_number || '-'"></p>
                                        </div>
                                        <template x-if="result.verification_url">
                                            <a :href="result.verification_url" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-primary-600 dark:text-primary-400 hover:underline">
                                                Verifikasi Surat<span class="sr-only"> (buka di tab baru)</span>
                                            </a>
                                        </template>
                                    </div>

                                    <form action="{{ route('service-requests.download-letter') }}"
                                          method="POST"
                                          x-data="{ downloading: false }"
                                          @submit="downloading = true; setTimeout(() => downloading = false, 4000)"
                                          class="flex flex-col sm:flex-row gap-3">
                                        @csrf
                                        <input type="hidden" name="ticket_number" :value="result.ticket_number">
                                        <div class="flex-1">
                                            <label for="download_nik" class="sr-only">16 digit NIK pemohon</label>
                                            <input id="download_nik"
                                                   type="text"
                                                   name="download_nik" @error('download_nik') aria-invalid="true" aria-describedby="err-download_nik" @enderror
                                                   value="{{ old('download_nik') }}"
                                                   maxlength="16"
                                                   inputmode="numeric"
                                                   placeholder="16 digit NIK pemohon"
                                                   required
                                                   class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border {{ $errors->has('download_nik') ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700' }} focus:outline-none focus:ring-2 focus:ring-primary-500 text-base sm:text-sm font-mono font-bold text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500">
                                            @error('download_nik')
                                                <p id="err-download_nik" role="alert" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <button type="submit"
                                                :disabled="downloading"
                                                class="h-11 px-5 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed active:scale-95 text-white font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition cursor-pointer shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                                            <i class="fa-solid" :class="downloading ? 'fa-spinner fa-spin' : 'fa-download'" aria-hidden="true"></i>
                                            <span x-text="downloading ? 'Mengunduh...' : 'Unduh Surat PDF'"></span>
                                        </button>
                                    </form>
                                </div>
                            </template>

                            <template x-if="result.tte_status === 'revoked'">
                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h5 class="text-sm font-bold text-rose-700 dark:text-rose-400">Surat Elektronik Dicabut</h5>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Keabsahan surat untuk permohonan ini telah dicabut oleh Pemerintah Kelurahan.</p>
                                    </div>
                                    <template x-if="result.verification_url">
                                        <a :href="result.verification_url" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-rose-700 dark:text-rose-400 hover:underline">
                                            Verifikasi Surat<span class="sr-only"> (buka di tab baru)</span>
                                        </a>
                                    </template>
                                </div>
                            </template>

                            <template x-if="result.status === 'Selesai' && !result.can_download_letter && result.tte_status !== 'revoked'">
                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5">
                                    <h5 class="text-sm font-bold text-emerald-700 dark:text-emerald-400">Pengajuan Selesai Diproses</h5>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Dokumen fisik dapat diambil di Kantor Kelurahan pada jam kerja dengan membawa berkas asli terkait.</p>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!loading && searched && (!result || !result.found)">
                        <div class="text-center py-12 max-w-4xl mx-auto animate-in fade-in duration-300">
                            <i class="fa-solid fa-circle-xmark text-rose-400 text-3xl mb-3 block" aria-hidden="true"></i>
                            <h3 class="text-slate-700 dark:text-slate-200 font-bold text-sm">Nomor tiket tidak ditemukan</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Periksa kembali nomor tiket yang dimasukkan, contoh SRV-20261123-A1B2C3.</p>
                        </div>
                    </template>
                </div>
            </div>

        </div>
    </div>

    {{-- ===================== APPLY LAYANAN MODAL ===================== --}}
    <div x-show="showApplyModal"
         x-effect="document.body.classList.toggle('overflow-hidden', showApplyModal)"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-60 flex items-center justify-center p-3 sm:p-4 bg-slate-950/90 backdrop-blur-md cursor-pointer"
         role="dialog"
         aria-modal="true"
         aria-labelledby="apply-service-modal-title"
         @keydown.escape.window="closeApplyModal()"
         @click.self="closeApplyModal()">

        <div x-show="showApplyModal"
             @click.stop
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200 transform"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95"
             class="bg-white dark:bg-slate-900 rounded-3xl shadow-2xl p-5 sm:p-8 md:p-10 max-w-lg w-full max-h-[90dvh] overflow-y-auto border border-slate-100 dark:border-slate-800 relative cursor-default">

            <div class="flex items-start justify-between gap-4 mb-6">
                <div class="min-w-0">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Pengajuan Layanan</span>
                    <h2 id="apply-service-modal-title" class="text-lg sm:text-xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mt-1 break-words" x-text="applyServiceTitle"></h2>
                </div>
                <button
                    type="button"
                    x-ref="applyModalCloseBtn"
                    @click.stop="closeApplyModal()"
                    aria-label="Tutup formulir pengajuan"
                    class="shrink-0 text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 w-11 h-11 rounded-full flex items-center justify-center transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                </button>
            </div>

            @error('form_error')
                <div role="alert" class="mb-5 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 rounded-2xl p-4 flex gap-3 items-start text-rose-700 dark:text-rose-300 text-xs font-medium">
                    <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form action="{{ route('service-requests.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  @submit="submitting = true"
                  class="space-y-5">
                @csrf
                <x-honeypot />
                <input type="hidden" name="service_id" :value="applyServiceId">

                <div>
                    <label for="apply-nik" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2 ml-1">NIK <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="apply-nik"
                           name="nik" @error('nik') aria-invalid="true" aria-describedby="err-nik" @enderror
                           value="{{ old('nik') }}"
                           maxlength="16"
                           inputmode="numeric"
                           placeholder="16 digit NIK"
                           required
                           class="w-full h-12 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border {{ $errors->has('nik') ? 'border-rose-500 dark:border-rose-500' : 'border-slate-200 dark:border-slate-700' }} focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-base sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition">
                    @error('nik')
                        <p id="err-nik" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="apply-name" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2 ml-1">Nama <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="apply-name"
                           name="name" @error('name') aria-invalid="true" aria-describedby="err-name" @enderror
                           value="{{ old('name') }}"
                           placeholder="Budi Santoso"
                           required
                           class="w-full h-12 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border {{ $errors->has('name') ? 'border-rose-500 dark:border-rose-500' : 'border-slate-200 dark:border-slate-700' }} focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-base sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition">
                    @error('name')
                        <p id="err-name" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="apply-phone" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2 ml-1">Nomor WhatsApp <span class="text-rose-500">*</span></label>
                    <input type="tel"
                           id="apply-phone"
                           name="phone" @error('phone') aria-invalid="true" aria-describedby="err-phone" @enderror
                           value="{{ old('phone') }}"
                           placeholder="081234567890"
                           required
                           class="w-full h-12 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border {{ $errors->has('phone') ? 'border-rose-500 dark:border-rose-500' : 'border-slate-200 dark:border-slate-700' }} focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-base sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition">
                    @error('phone')
                        <p id="err-phone" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Dynamic Letter Form Fields --}}
                <template x-if="activeFormFields.length > 0">
                    <div class="space-y-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <h4 class="text-xs font-black uppercase tracking-widest text-slate-700 dark:text-slate-200">Keterangan Surat</h4>

                        <template x-for="field in activeFormFields" :key="field.key">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2 ml-1">
                                    <label :for="'form-data-' + field.key" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">
                                        <span x-text="field.label"></span>
                                        <span x-show="field.is_required" class="text-rose-500">*</span>
                                    </label>
                                    <span x-show="!field.is_required" class="text-xs font-medium text-slate-500 dark:text-slate-400">Opsional</span>
                                </div>

                                <template x-if="field.type === 'textarea'">
                                    <textarea :id="'form-data-' + field.key"
                                              :name="'form_data[' + field.key + ']'"
                                              x-model="formDataValues[field.key]"
                                              :placeholder="field.placeholder || ''"
                                              :required="field.is_required"
                                              rows="2"
                                              :class="serverFormDataErrors[field.key] ? 'border-rose-500 dark:border-rose-500' : 'border-slate-200 dark:border-slate-700'"
                                              class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-800 border focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-base sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition"></textarea>
                                </template>

                                <template x-if="field.type !== 'textarea'">
                                    <input :type="field.type === 'date' ? 'date' : (field.type === 'number' ? 'number' : 'text')"
                                           :id="'form-data-' + field.key"
                                           :name="'form_data[' + field.key + ']'"
                                           x-model="formDataValues[field.key]"
                                           :placeholder="field.placeholder || ''"
                                           :required="field.is_required"
                                           :class="serverFormDataErrors[field.key] ? 'border-rose-500 dark:border-rose-500' : 'border-slate-200 dark:border-slate-700'"
                                           class="w-full h-12 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-medium text-base sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 transition">
                                </template>

                                <template x-if="serverFormDataErrors[field.key]">
                                    <p :id="'err-fd-' + field.key" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400" x-text="serverFormDataErrors[field.key]"></p>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Dynamic Requirement File Uploads --}}
                <template x-if="activeRequirements.length > 0">
                    <div class="space-y-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h4 class="text-xs font-black uppercase tracking-widest text-slate-700 dark:text-slate-200">Berkas Persyaratan</h4>
                            <span class="text-xs text-slate-500 dark:text-slate-400">JPG, PNG, WebP, PDF maks. 2 MB</span>
                        </div>

                        <template x-for="req in activeRequirements" :key="req.id">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <label :for="'attachment-' + req.id" class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                        <span x-text="req.name"></span>
                                        <span x-show="req.is_required" class="text-rose-500">*</span>
                                    </label>
                                    <span x-show="!req.is_required" class="text-xs font-medium text-slate-500 dark:text-slate-400">Opsional</span>
                                </div>

                                <template x-if="req.description">
                                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="req.description"></p>
                                </template>

                                <input type="file"
                                       :id="'attachment-' + req.id"
                                       :name="'attachments[' + req.id + ']'"
                                       :required="req.is_required"
                                       accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       @change="handleFileSelect(req.id, $event)"
                                       :class="getAttachmentError(req.id) ? 'border-rose-500 dark:border-rose-500' : 'border-slate-200 dark:border-slate-700'"
                                       class="block w-full max-w-full overflow-hidden min-h-11 rounded-xl border bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 dark:file:bg-primary-950/60 file:px-3 file:py-2 file:text-xs file:font-bold file:text-primary-700 dark:file:text-primary-300 hover:file:bg-primary-100 dark:hover:file:bg-primary-900/60 focus:outline-none focus:ring-2 focus:ring-primary-500 transition cursor-pointer">

                                <template x-if="fileStates[req.id] && fileStates[req.id].name && !getAttachmentError(req.id)">
                                    <p class="text-xs font-medium text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                        <span class="truncate" x-text="fileStates[req.id].name"></span>
                                        <span class="shrink-0 text-slate-500 dark:text-slate-400" x-text="fileStates[req.id].sizeText"></span>
                                    </p>
                                </template>

                                <template x-if="getAttachmentError(req.id)">
                                    <p :id="'err-att-' + req.id" role="alert" class="text-xs font-medium text-rose-600 dark:text-rose-400" x-text="getAttachmentError(req.id)"></p>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                <div>
                    <label for="service_privacy_consent" class="flex items-start gap-3 min-h-11 py-1 cursor-pointer text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <input
                            type="checkbox"
                            id="service_privacy_consent"
                            name="privacy_consent"
                            value="1"
                            @checked(old('privacy_consent'))
                            @error('privacy_consent') aria-invalid="true" aria-describedby="err-service_privacy_consent" @enderror
                            required
                            class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 dark:border-slate-600 text-primary-600 focus:ring-2 focus:ring-primary-500"
                        >
                        <span>Saya menyetujui pemrosesan data pribadi dan berkas persyaratan sesuai <a href="{{ route('privacy-policy') }}" class="text-primary-600 dark:text-primary-400 font-semibold hover:underline">Kebijakan Privasi</a>. <span class="text-rose-500">*</span></span>
                    </label>
                    @error('privacy_consent')
                        <p id="err-service_privacy_consent" role="alert" class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse sm:flex-row gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button"
                            @click="showApplyModal = false"
                            :disabled="submitting"
                            class="w-full sm:flex-1 min-h-11 flex items-center justify-center gap-2 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 px-4 py-3 rounded-xl font-bold text-sm hover:bg-slate-200 dark:hover:bg-slate-700 disabled:opacity-60 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 transition-all duration-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="submitting"
                            class="w-full sm:flex-1 min-h-11 flex items-center justify-center gap-2 bg-primary-600 text-white px-4 py-3 rounded-xl font-bold text-sm hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 transition-all duration-200 shadow-xs cursor-pointer">
                        <template x-if="submitting">
                            <i class="fa-solid fa-spinner animate-spin text-xs" aria-hidden="true"></i>
                        </template>
                        <template x-if="!submitting">
                            <i class="fa-solid fa-circle-check text-xs" aria-hidden="true"></i>
                        </template>
                        <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengajuan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
