@extends('layouts.app')

@php
    $isRecap = isset($recapDocument) && $recapDocument !== null;
    $isValid = $isRecap ? true : ($serviceRequest->tte_status === \App\Models\ServiceRequest::TTE_SIGNED);
    $tzLabel = match (config('app.timezone')) {
        'Asia/Jakarta' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
        default => '',
    };
@endphp

@section('title', ($isRecap ? 'Verifikasi Rekap' : 'Verifikasi Surat') . ' | Kelurahan ' . ($site_settings['village_name'] ?? ''))
@section('meta_description', 'Pemeriksaan keaslian surat dan rekap elektronik Pemerintah Kelurahan ' . ($site_settings['village_name'] ?? '') . '.')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="bg-slate-50 dark:bg-slate-950 py-10 sm:py-16 min-h-[70dvh]">
    <div class="max-w-xl mx-auto px-4 sm:px-6">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-6 border-b border-slate-100 dark:border-slate-800 {{ $isValid ? 'bg-emerald-50/60 dark:bg-emerald-950/30' : 'bg-rose-50/60 dark:bg-rose-950/30' }}">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isValid ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
                        <i class="fa-solid {{ $isValid ? 'fa-check' : 'fa-ban' }} text-base" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-lg sm:text-xl leading-snug font-heading font-bold {{ $isValid ? 'text-emerald-900 dark:text-emerald-100' : 'text-rose-900 dark:text-rose-100' }}">
                            {{ $isValid ? 'Dokumen Terverifikasi' : 'Dokumen Dicabut' }}
                        </h1>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                            Pemerintah Kelurahan {{ $site_settings['village_name'] ?? '' }}
                        </p>
                    </div>
                </div>

                @if(! $isValid)
                    <p class="mt-3 text-xs text-rose-700 dark:text-rose-300 tabular-nums">
                        Dicabut pada {{ $serviceRequest->revoked_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}{{ $tzLabel !== '' && $serviceRequest->revoked_at ? ' '.$tzLabel : '' }}.
                        @if($serviceRequest->revocation_reason)
                            Alasan: {{ $serviceRequest->revocation_reason }}
                        @endif
                    </p>
                @elseif($isRecap && $recapDocument->is_mock)
                    <p role="status" class="mt-3 rounded-lg border border-amber-300/70 dark:border-amber-700/60 bg-amber-50 dark:bg-amber-950/40 px-3 py-2 text-xs text-amber-900 dark:text-amber-200">
                        Mode simulasi BSrE. Dokumen uji coba ini tanpa sertifikat resmi.
                    </p>
                @endif
            </div>

            <dl class="divide-y divide-slate-100 dark:divide-slate-800 px-5 sm:px-6 text-sm">
                @if($isRecap)
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Jenis Dokumen</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right min-w-0 break-words">{{ $recapDocument->title }}</dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Periode</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right min-w-0">{{ $recapDocument->period_label }}</dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Jumlah Data</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right tabular-nums">{{ number_format($recapDocument->total_rows, 0, ',', '.') }} data</dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Penanda Tangan</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right min-w-0 break-words">
                            {{ $recapDocument->signer_name }}
                            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $recapDocument->signer_position }}</span>
                        </dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Waktu TTE</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right tabular-nums">{{ $recapDocument->signed_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}{{ $tzLabel !== '' && $recapDocument->signed_at ? ' '.$tzLabel : '' }}</dd>
                    </div>
                    <div class="py-3.5 space-y-1">
                        <dt class="text-slate-500 dark:text-slate-400">Hash SHA-256</dt>
                        <dd class="select-all break-all font-mono text-xs text-slate-600 dark:text-slate-300">{{ $recapDocument->signed_pdf_hash }}</dd>
                    </div>
                @else
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Nomor Surat</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100 sm:text-right tabular-nums">{{ $serviceRequest->letter_number ?: '-' }}</dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Jenis Surat</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right min-w-0 break-words">{{ $serviceRequest->service?->title ?? '-' }}</dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Pemohon</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right min-w-0 break-words">{{ $serviceRequest->name }}</dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Penanda Tangan</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right min-w-0 break-words">
                            {{ $serviceRequest->signer_name ?: '-' }}
                            @if($serviceRequest->signer_position)
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $serviceRequest->signer_position }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                        <dt class="text-slate-500 dark:text-slate-400 shrink-0">Waktu TTE</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100 sm:text-right tabular-nums">{{ $serviceRequest->signed_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}{{ $tzLabel !== '' && $serviceRequest->signed_at ? ' '.$tzLabel : '' }}</dd>
                    </div>
                    <div class="py-3.5 space-y-1">
                        <dt class="text-slate-500 dark:text-slate-400">Hash SHA-256</dt>
                        <dd class="select-all break-all font-mono text-xs text-slate-600 dark:text-slate-300">{{ $serviceRequest->signed_pdf_hash ?: '-' }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    </div>
</div>
@endsection
