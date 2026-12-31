@extends('layouts.app')

@section('title', 'Pengaduan Warga | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Saluran pelaporan keluhan layanan, saran perbaikan, dan aspirasi warga kepada Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . ' dengan nomor tiket.')
@section('meta_image', asset('img/meta.webp'))

@section('content')
{{-- ===================== HERO ===================== --}}
<x-page-header
    breadcrumb="Pengaduan"
    title="Pengaduan"
    highlight="Warga"
    :description="'Layanan pelaporan keluhan dan aspirasi masyarakat Kelurahan ' . ($site_settings['village_name'] ?? '') . '.'"
/>

{{-- ===================== TABS WRAPPER ===================== --}}
<div class="bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 lg:py-20"
         x-data="{
             activeTab: '{{ isset($complaint) || isset($searched_ticket) ? 'lacak' : (request()->hasAny(['status', 'page']) ? 'daftar' : 'kirim') }}',
             ticket: '{{ $searched_ticket ?? '' }}',
             loading: false,
             searched: {{ isset($searched_ticket) ? 'true' : 'false' }},
             result: {{ isset($complaint) ? json_encode([
                 'found' => true,
                 'ticket_number' => $complaint->ticket_number,
                 'title' => $complaint->title,
                 'content' => $complaint->content,
                 'status' => $complaint->status,
                 'response' => $complaint->response,
                 'created_at' => $complaint->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                 'updated_at' => $complaint->updated_at->locale('id')->translatedFormat('d M Y, H:i'),
             ]) : 'null' }},
             async fetchStatus(ticketNum = null) {
                 if (ticketNum) this.ticket = ticketNum;
                 if (!this.ticket.trim()) return;
                 this.loading = true;
                 this.searched = true;
                 try {
                     const res = await fetch('{{ route('complaints.track') }}?ticket_number=' + encodeURIComponent(this.ticket.trim()), {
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
    >
        
        {{-- Tab Buttons --}}
        <div class="flex justify-start sm:justify-center mb-8 sm:mb-12 md:mb-16">
            <div class="flex gap-4 sm:gap-8 border-b border-slate-200 dark:border-slate-800 overflow-x-auto max-w-full" role="tablist" aria-label="Menu Pengaduan Warga">
                <button type="button"
                    role="tab"
                    :aria-selected="activeTab === 'kirim'"
                    @click="activeTab = 'kirim'"
                    :class="activeTab === 'kirim' ? 'border-primary-600 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 font-semibold'"
                    class="py-3 min-h-11 px-1.5 sm:px-2 text-sm whitespace-nowrap border-b-2 transition-all duration-200 flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer shrink-0"
                >
                    <i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Kirim Laporan
                </button>
                <button type="button"
                    role="tab" :aria-selected="activeTab === 'lacak'" @click="activeTab = 'lacak'"
                    :class="activeTab === 'lacak' ? 'border-primary-600 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 font-semibold'"
                    class="py-3 min-h-11 px-1.5 sm:px-2 text-sm whitespace-nowrap border-b-2 transition-all duration-200 flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer shrink-0"
                >
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Lacak Pengaduan
                </button>
                <button type="button"
                    role="tab" :aria-selected="activeTab === 'daftar'" @click="activeTab = 'daftar'"
                    :class="activeTab === 'daftar' ? 'border-primary-600 text-primary-700 dark:text-primary-400 font-extrabold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 font-semibold'"
                    class="py-3 min-h-11 px-1.5 sm:px-2 text-sm whitespace-nowrap border-b-2 transition-all duration-200 flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 cursor-pointer shrink-0"
                >
                    <i class="fa-solid fa-list-check" aria-hidden="true"></i> Daftar Pengaduan
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $statusCounts['Semua'] ?? 0 }}</span>
                </button>
            </div>
        </div>

        {{-- ===================== TAB: KIRIM PENGADUAN ===================== --}}
        <div x-show="activeTab === 'kirim'" x-transition:enter="transition ease-out duration-300" x-cloak>
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-8 md:p-12 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                
                {{-- Success Modal Popup & Ticket Display --}}
                @if(session('success') && session('ticket_number'))
                    <x-success-modal
                        :title="session('success')"
                        description="Simpan nomor tiket untuk melacak status."
                        :ticket-number="session('ticket_number')"
                    />
                @endif

                {{-- Form Header --}}
                <div class="mb-8">
                    <h3 class="text-xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-2">Buat Laporan Baru</h3>
                    <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">Laporan Anda akan ditindaklanjuti oleh pihak kelurahan.</p>
                </div>

                @error('form_error')
                <div role="alert" class="mb-6 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 rounded-2xl p-4 flex gap-3 items-start text-rose-700 dark:text-rose-300 text-xs font-medium">
                    <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                    <span>{{ $message }}</span>
                </div>
                @enderror

                <form action="{{ route('complaints.store') }}" method="POST" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-6">
                    @csrf
                    <x-honeypot />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Nama Pelapor <span class="text-rose-500">*</span></label>
                            <input type="text" id="name" name="name" @error('name') aria-invalid="true" aria-describedby="err-name" @enderror value="{{ old('name') }}" placeholder="Budi Santoso" required
                                   class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('name') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition text-base sm:text-sm">
                            @error('name')
                                <p id="err-name" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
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
                        <label for="title" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Judul Laporan <span class="text-rose-500">*</span></label>
                        <input type="text" id="title" name="title" @error('title') aria-invalid="true" aria-describedby="err-title" @enderror value="{{ old('title') }}" placeholder="Lampu jalan rusak di Lingkungan Selatan" required
                               class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('title') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition text-base sm:text-sm">
                        @error('title')
                            <p id="err-title" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="content" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2.5 ml-1">Rincian Laporan <span class="text-rose-500">*</span></label>
                        <textarea id="content" name="content" @error('content') aria-invalid="true" aria-describedby="err-content" @enderror rows="6" placeholder="Sertakan lokasi, waktu kejadian, dan rincian kendala" required
                                  class="w-full px-5 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border @error('content') border-rose-500 dark:border-rose-500 focus:ring-rose-500 @else border-slate-200 dark:border-slate-700 focus:ring-primary-500 @enderror focus:outline-none focus:ring-2 focus:border-transparent font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 outline-none transition resize-none text-base sm:text-sm">{{ old('content') }}</textarea>
                        @error('content')
                            <p id="err-content" role="alert" class="mt-1.5 ml-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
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
                            <i class="fa-solid fa-paper-plane text-sm" aria-hidden="true"></i>
                        </template>
                        <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengaduan'"></span>
                    </button>
                </form>
            </div>
        </div>

        {{-- ===================== TAB: LACAK PENGADUAN ===================== --}}
        <div x-show="activeTab === 'lacak'" x-transition:enter="transition ease-out duration-300" x-cloak>
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-8 md:p-12 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 mb-8">
                <div class="mb-6 sm:mb-8">
                    <h3 class="text-xl sm:text-2xl md:text-3xl font-heading font-black tracking-tight text-slate-900 dark:text-slate-100 mb-2">Lacak Status Pengaduan</h3>
                    <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">Masukkan nomor tiket pengaduan Anda di bawah ini.</p>
                </div>

                <form @submit.prevent="fetchStatus()" class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                    <div class="flex-grow relative">
                        <label for="track_complaint_ticket" class="sr-only">Nomor Tiket Pengaduan</label>
                        <input id="track_complaint_ticket" type="text" x-model="ticket" placeholder="ADV-20260716-XXXX" required
                               class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent font-mono font-bold text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-400 outline-none transition text-base sm:text-sm">
                    </div>
                    <button type="submit" :disabled="loading" class="min-h-11 h-11 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed text-white px-6 rounded-xl font-bold transition flex items-center justify-center gap-2 text-sm cursor-pointer active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 shadow-xs">
                        <template x-if="loading">
                            <i class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                        </template>
                        <template x-if="!loading">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </template>
                        <span x-text="loading ? 'Memuat...' : 'Lacak Pengaduan'"></span>
                    </button>
                </form>
            </div>

            {{-- Tracking Results (Real-time Rendered) --}}
            <div x-show="searched" aria-live="polite" x-transition:enter="transition ease-out duration-300">
                <template x-if="result && result.found">
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50 p-5 sm:p-8 md:p-10 space-y-6">

                        {{-- Status Header --}}
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100 dark:border-slate-800">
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
                                          'bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300': result.status === 'Selesai'
                                      }"
                                >
                                    <span x-text="result.status"></span>
                                </span>
                            </div>
                        </div>

                        {{-- Complaint Content --}}
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-2">Rincian Pengaduan</span>
                            <h4 class="font-extrabold text-slate-900 dark:text-slate-100 text-base mb-2" x-text="result.title"></h4>
                            <p class="text-slate-600 dark:text-slate-300 text-sm leading-relaxed whitespace-pre-line font-medium" x-text="result.content"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-semibold mt-3">
                                <i class="fa-regular fa-clock mr-1" aria-hidden="true"></i> Dikirim pada <span x-text="result.created_at"></span>
                            </p>
                        </div>

                        {{-- Admin Response --}}
                        <div class="border-t border-slate-100 dark:border-slate-800 pt-6">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-2.5">Tanggapan Pemerintah Kelurahan</span>
                            <div class="bg-primary-50/60 dark:bg-primary-950/30 rounded-2xl p-5 border border-primary-100/80 dark:border-primary-900/60">
                                <template x-if="result.response">
                                    <div>
                                        <p class="text-slate-800 dark:text-slate-100 text-sm leading-relaxed whitespace-pre-line font-medium" x-text="result.response"></p>
                                        <p class="text-xs text-primary-700 dark:text-primary-400 font-semibold mt-3">
                                            <i class="fa-regular fa-clock mr-1" aria-hidden="true"></i> Ditanggapi pada <span x-text="result.updated_at"></span>
                                        </p>
                                    </div>
                                </template>
                                <template x-if="!result.response">
                                    <p class="text-slate-500 dark:text-slate-400 italic text-sm font-medium">Petugas kelurahan sedang meninjau laporan ini. Cek halaman ini nanti untuk melihat tanggapan.</p>
                                </template>
                            </div>
                        </div>

                    </div>
                </template>

                <template x-if="!loading && searched && (!result || !result.found)">
                    <div class="text-center py-12 animate-in fade-in duration-300">
                        <i class="fa-solid fa-circle-xmark text-rose-400 text-3xl mb-3 block" aria-hidden="true"></i>
                        <h3 class="text-slate-700 dark:text-slate-200 font-bold text-sm">Nomor Tiket Tidak Ditemukan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Periksa kembali nomor tiket yang dimasukkan, contoh ADV-20260716-XXXX.</p>
                    </div>
                </template>
            </div>
        </div>

        {{-- ===================== TAB: DAFTAR PENGADUAN PUBLIK ===================== --}}
        <div x-show="activeTab === 'daftar'" x-transition:enter="transition ease-out duration-300" x-cloak>
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-8 md:p-12 border border-slate-200/80 dark:border-slate-800 shadow-lg shadow-slate-200/50 dark:shadow-slate-950/50">
                <div class="space-y-4 pb-6 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-xl font-heading font-extrabold text-slate-900 dark:text-slate-100 mb-1">Daftar Pengaduan</h3>
                        <p class="text-slate-500 dark:text-slate-400 text-sm font-medium">Pantau status penanganan laporan warga.</p>
                    </div>

                    @php
                        $filterOptions = [
                            '' => ['label' => 'Semua', 'count' => $statusCounts['Semua'] ?? 0],
                            'Menunggu' => ['label' => 'Menunggu', 'count' => $statusCounts['Menunggu'] ?? 0],
                            'Diproses' => ['label' => 'Diproses', 'count' => $statusCounts['Diproses'] ?? 0],
                            'Selesai' => ['label' => 'Selesai', 'count' => $statusCounts['Selesai'] ?? 0],
                        ];
                    @endphp

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                        @foreach($filterOptions as $statusKey => $opt)
                            @php
                                $isActive = ($activeStatus ?? '') === $statusKey;
                                $url = $statusKey === ''
                                    ? route('complaints.index', ['status' => 'semua'])
                                    : route('complaints.index', ['status' => $statusKey]);
                            @endphp
                            <a href="{{ $url }}"
                               class="inline-flex items-center justify-between sm:justify-center gap-2 min-h-11 px-4 rounded-xl text-xs font-bold border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $isActive ? 'bg-primary-600 border-primary-600 text-white shadow-xs' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-primary-400 dark:hover:border-primary-500' }}">
                                <span>{{ $opt['label'] }}</span>
                                <span class="px-1.5 py-0.5 rounded-md text-xs {{ $isActive ? 'bg-white/20 text-white' : 'bg-white dark:bg-slate-900 text-slate-500 dark:text-slate-400' }}">{{ $opt['count'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                @if(isset($complaints) && $complaints->count() > 0)
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($complaints as $item)
                            @php
                                $badgeClass = match ($item->status) {
                                    'Diproses' => 'bg-amber-50 dark:bg-amber-950/60 border-amber-200 dark:border-amber-900 text-amber-700 dark:text-amber-300',
                                    'Selesai' => 'bg-emerald-50 dark:bg-emerald-950/60 border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300',
                                    default => 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300',
                                };
                            @endphp
                            <article class="py-6 first:pt-6 last:pb-0">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClass }}">
                                        {{ $item->status }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                        {{ $item->created_at->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </div>

                                <h4 class="text-base font-extrabold text-slate-900 dark:text-slate-100 mb-1.5 break-words">{{ $item->title }}</h4>
                                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed break-words">{{ \Illuminate\Support\Str::limit($item->content, 220) }}</p>

                                @if(!empty($item->response))
                                    <div class="mt-4 pl-4 border-l-2 border-primary-500/60">
                                        <p class="text-xs font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400 mb-1">Tanggapan Pemerintah Kelurahan</p>
                                        <p class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed break-words">{{ $item->response }}</p>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>

                    @if($complaints->hasPages())
                        <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
                            {{ $complaints->links() }}
                        </div>
                    @endif
                @else
                    <div class="py-12 text-center">
                        <i class="fa-regular fa-comments text-slate-300 dark:text-slate-600 text-3xl mb-3 block" aria-hidden="true"></i>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">
                            {{ ($activeStatus ?? '') !== '' ? 'Belum ada pengaduan berstatus ' . $activeStatus : 'Belum ada pengaduan' }}
                        </p>
                        <div class="mt-4">
                            @if(($activeStatus ?? '') !== '')
                                <a href="{{ route('complaints.index', ['status' => 'semua']) }}"
                                   class="inline-flex items-center justify-center min-h-11 px-5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                                    Tampilkan Semua
                                </a>
                            @else
                                <button type="button" @click="activeTab = 'kirim'"
                                        class="inline-flex items-center justify-center min-h-11 px-5 rounded-xl bg-primary-600 text-white text-xs font-bold hover:bg-primary-700 transition cursor-pointer">
                                    Kirim Pengaduan
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
