@php
    use App\Models\ServiceRequest;

    $status = $record?->tte_status ?? ServiceRequest::TTE_NONE;
    $statusLabel = match ($status) {
        ServiceRequest::TTE_DRAFT => 'Draf',
        ServiceRequest::TTE_SIGNED => 'Sudah TTE',
        ServiceRequest::TTE_REVOKED => 'Dicabut',
        default => 'Belum Dibuat',
    };

    $badgeColor = match ($status) {
        ServiceRequest::TTE_DRAFT => 'warning',
        ServiceRequest::TTE_SIGNED => 'success',
        ServiceRequest::TTE_REVOKED => 'danger',
        default => 'gray',
    };
@endphp

<div style="display: flex; flex-direction: column; gap: 12px; padding: 4px 2px 16px 2px; border-bottom: 1px solid color-mix(in srgb, var(--gray-400) 28%, transparent);">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
            <x-filament::badge :color="$badgeColor">
                {{ $statusLabel }}
            </x-filament::badge>

            @if($record?->signer_name)
                <span style="font-size: 13px; font-weight: 500; opacity: 0.85;">
                    {{ $record->signer_name }}
                    @if($record->signed_at)
                        &bull; {{ $record->signed_at->locale('id')->translatedFormat('d M Y, H:i') }}
                    @endif
                </span>
            @endif
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            @if($record?->hasDraftPdf() && ! $record->isTteSigned())
                <x-filament::button
                    tag="a"
                    :href="route('admin.service-request-letters.preview', ['serviceRequest' => $record->id, 'type' => 'draft'])"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Lihat Draf (buka di tab baru)"
                    color="gray"
                    outlined
                    size="sm"
                    icon="heroicon-o-eye"
                >
                    Lihat Draf
                </x-filament::button>
                <x-filament::button
                    tag="a"
                    :href="route('admin.service-request-letters.download', ['serviceRequest' => $record->id, 'type' => 'draft'])"
                    color="primary"
                    size="sm"
                    icon="heroicon-o-arrow-down-tray"
                >
                    Unduh Draf
                </x-filament::button>
            @endif

            @if($record?->isTteSigned())
                <x-filament::button
                    tag="a"
                    :href="route('admin.service-request-letters.preview', ['serviceRequest' => $record->id, 'type' => 'signed'])"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Lihat Surat (buka di tab baru)"
                    color="success"
                    outlined
                    size="sm"
                    icon="heroicon-o-eye"
                >
                    Lihat Surat
                </x-filament::button>
                <x-filament::button
                    tag="a"
                    :href="route('admin.service-request-letters.download', ['serviceRequest' => $record->id, 'type' => 'signed'])"
                    color="success"
                    size="sm"
                    icon="heroicon-o-arrow-down-tray"
                >
                    Unduh Surat
                </x-filament::button>
            @endif
        </div>
    </div>

    @if(! ($record?->service?->is_tte_enabled ?? false))
        <p style="margin: 0; font-size: 13px; font-weight: 500; opacity: 0.78;">
            TTE belum aktif untuk layanan ini.
        </p>
    @elseif(! ($isGlobalTteEnabled ?? false))
        <p role="status" style="margin: 0; padding: 8px 12px; border-radius: 8px; background-color: color-mix(in srgb, var(--warning-500) 12%, transparent); border: 1px solid color-mix(in srgb, var(--warning-500) 35%, transparent); font-size: 13px; font-weight: 500; line-height: 1.5; color: light-dark(var(--warning-800), var(--warning-300));">
            TTE BSrE belum aktif di Pengaturan.
        </p>
    @elseif(($isGlobalTteEnabled ?? false) && config('bsre.mock'))
        <p role="status" style="margin: 0; padding: 8px 12px; border-radius: 8px; background-color: color-mix(in srgb, var(--warning-500) 12%, transparent); border: 1px solid color-mix(in srgb, var(--warning-500) 35%, transparent); font-size: 13px; font-weight: 500; line-height: 1.5; color: light-dark(var(--warning-800), var(--warning-300));">
            Mode simulasi BSrE aktif. Surat terbitan belum memakai sertifikat elektronik resmi.
        </p>
    @endif

    @if($status === ServiceRequest::TTE_REVOKED && $record?->revocation_reason)
        <p role="alert" style="margin: 0; padding: 8px 12px; border-radius: 8px; background-color: color-mix(in srgb, var(--danger-500) 12%, transparent); border: 1px solid color-mix(in srgb, var(--danger-500) 35%, transparent); font-size: 13px; font-weight: 500; line-height: 1.5; color: light-dark(var(--danger-800), var(--danger-300));">
            Alasan pencabutan: {{ $record->revocation_reason }}
        </p>
    @endif

    @if($record?->signed_pdf_hash && $record->isTteSigned())
        <p style="margin: 0; word-break: break-all; font-family: monospace; font-size: 11px; opacity: 0.78;">
            SHA-256: {{ $record->signed_pdf_hash }}
        </p>
    @endif
</div>
