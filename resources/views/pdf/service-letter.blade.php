<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letterTitle }}</title>
    <style>
        @page {
            margin: 1.6cm 2.2cm 2.4cm 2.2cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.45;
            color: #111827;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .header-logo {
            width: 72px;
            vertical-align: middle;
        }
        .header-logo img {
            width: 66px;
            height: auto;
            max-height: 76px;
            display: block;
        }
        .header-text {
            text-align: center;
            vertical-align: middle;
        }
        .header-text .gov-line {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.25;
        }
        .header-text .village-line {
            font-size: 14.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 2px 0;
            line-height: 1.2;
        }
        .header-text .address-line {
            font-size: 9pt;
            font-style: italic;
            margin: 3px 0 0 0;
            color: #374151;
        }
        .header-divider {
            border-top: 2.5px solid #111827;
            border-bottom: 0.8px solid #111827;
            height: 2px;
            margin: 8px 0 16px 0;
        }
        .title-block {
            text-align: center;
            margin: 10px 0 18px 0;
            page-break-after: avoid;
        }
        .title-block h1 {
            display: inline-block;
            font-size: 12.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1.5px solid #111827;
            padding-bottom: 2px;
            margin: 0;
        }
        .title-block .number {
            font-size: 11pt;
            margin: 5px 0 0 0;
        }
        .content {
            text-align: justify;
        }
        .content p {
            margin: 0 0 10px 0;
            orphans: 3;
            widows: 3;
        }
        .content table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 12px 0;
        }
        .content td {
            padding: 2.5px 4px;
            vertical-align: top;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .content td p {
            margin: 0;
        }
        .content table td:first-child {
            width: 175px;
            padding-left: 16px;
        }
        .content table td:nth-child(2) {
            width: 14px;
            text-align: center;
        }
        .signature-wrapper {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-spacer {
            width: 46%;
        }
        .signature-box {
            width: 54%;
            text-align: left;
            vertical-align: top;
        }
        .signature-date {
            font-size: 11pt;
            margin-bottom: 6px;
        }
        .specimen-card {
            width: 100%;
            border: 1px solid #94a3b8;
            border-radius: 6px;
            border-collapse: separate;
            border-spacing: 0;
            background-color: #f8fafc;
            page-break-inside: avoid;
        }
        .specimen-card.is-mock {
            border-color: #b45309;
            background-color: #fffbeb;
        }
        .specimen-qr-cell {
            width: 80px;
            padding: 8px;
            vertical-align: middle;
            text-align: center;
            border-right: 1px solid #cbd5e1;
        }
        .specimen-card.is-mock .specimen-qr-cell {
            border-right-color: #fcd34d;
        }
        .specimen-qr-cell img {
            width: 72px;
            height: 72px;
            display: block;
            margin: 0 auto;
        }
        .specimen-info-cell {
            padding: 8px 10px;
            vertical-align: middle;
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.35;
        }
        .specimen-label {
            font-size: 8pt;
            color: #475569;
            margin-bottom: 3px;
        }
        .specimen-card.is-mock .specimen-label {
            color: #92400e;
            font-weight: bold;
        }
        .specimen-position {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .specimen-mandate {
            font-size: 8.5pt;
            font-weight: bold;
            color: #334155;
            margin-bottom: 2px;
        }
        .specimen-name {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            text-decoration: underline;
        }
        .specimen-meta {
            font-size: 8pt;
            color: #334155;
            margin-top: 2px;
        }
        .draft-signature-space {
            height: 58px;
        }
        .footer-note {
            position: fixed;
            bottom: -1.4cm;
            left: 0;
            right: 0;
            border-top: 0.75px solid #cbd5e1;
            padding-top: 5px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.35;
        }
        .footer-note-mock {
            color: #92400e;
            font-weight: bold;
        }
        .footer-note-table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-note-table td:first-child {
            padding-right: 96px;
        }
    </style>
</head>
<body>
    @php
        $resolvedRegency = $regencyName ?? ($settings['regency_name'] ?? '');
        $resolvedDistrict = $districtName ?? ($settings['district_name'] ?? '');
        $resolvedVillage = $villageName ?? ($settings['village_name'] ?? 'Kelurahan');
        $headerAddress = implode(', ', array_filter([
            trim((string) ($settings['village_address'] ?? '')),
            trim((string) ($settings['village_postal_code'] ?? '')) !== '' ? 'Kode Pos '.trim((string) $settings['village_postal_code']) : '',
        ], fn (string $item): bool => $item !== ''));
        $headerContacts = array_values(array_filter([
            $headerAddress,
            trim((string) ($settings['village_email'] ?? '')),
            trim((string) ($websiteUrl ?? '')),
        ], fn (string $item): bool => $item !== ''));
        $logoAlt = ! empty($resolvedRegency)
            ? 'Logo Pemerintah Kabupaten '.$resolvedRegency
            : 'Logo Pemerintah Kelurahan';
    @endphp
    <table class="header-table">
        <tr>
            @if($logoDataUri)
                <td class="header-logo">
                    <img src="{{ $logoDataUri }}" alt="{{ $logoAlt }}">
                </td>
            @endif
            <td class="header-text">
                @if(!empty($resolvedRegency))
                    <p class="gov-line">PEMERINTAH KABUPATEN {{ strtoupper($resolvedRegency) }}</p>
                @endif
                @if(!empty($resolvedDistrict))
                    <p class="gov-line">KECAMATAN {{ strtoupper($resolvedDistrict) }}</p>
                @endif
                <p class="village-line">KELURAHAN {{ strtoupper($resolvedVillage ?: 'KELURAHAN') }}</p>
                @if($headerContacts !== [])
                    <p class="address-line">{{ implode(' • ', $headerContacts) }}</p>
                @endif
            </td>
            @if($logoDataUri)
                <td class="header-logo"></td>
            @endif
        </tr>
    </table>
    <div class="header-divider"></div>

    <div class="title-block">
        <h1>{{ $letterTitle }}</h1>
        <p class="number">Nomor: {{ $letterNumber }}</p>
    </div>

    <div class="content">
        {!! $bodyHtml !!}
    </div>

    <div class="signature-wrapper">
        <table class="signature-table">
            <tr>
                <td class="signature-spacer"></td>
                <td class="signature-box">
                    <div class="signature-date">{{ $resolvedVillage ?: 'Kelurahan' }}, {{ $letterDateFormatted }}</div>
                    @if($showTteVisual ?? false)
                        <table class="specimen-card{{ ($isMockTte ?? false) ? ' is-mock' : '' }}">
                            <tr>
                                @if(!empty($qrCodeDataUri))
                                    <td class="specimen-qr-cell">
                                        @if(!empty($verificationUrl))
                                            <a href="{{ $verificationUrl }}" style="display: inline-block; text-decoration: none;">
                                                <img src="{{ $qrCodeDataUri }}" alt="QR Verifikasi TTE">
                                            </a>
                                        @else
                                            <img src="{{ $qrCodeDataUri }}" alt="QR Verifikasi TTE">
                                        @endif
                                    </td>
                                @endif
                                <td class="specimen-info-cell">
                                    <div class="specimen-label">{{ ($isMockTte ?? false) ? 'Simulasi TTE (uji coba):' : 'Ditandatangani secara elektronik oleh:' }}</div>
                                    @if(!empty($signerMandate))
                                        <div class="specimen-mandate">{{ $signerMandate }}</div>
                                    @endif
                                    <div class="specimen-position">{{ $signerPosition }}</div>
                                    <div class="specimen-name">{{ $signerName }}</div>
                                    @if(!empty($signerRank))
                                        <div class="specimen-meta">{{ $signerRank }}</div>
                                    @endif
                                    @if(!empty($signerNip))
                                        <div class="specimen-meta">NIP {{ $signerNip }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    @else
                        @if(!empty($signerMandate))
                            <div><strong>{{ $signerMandate }}</strong></div>
                        @endif
                        <div><strong>{{ $signerPosition }}</strong></div>
                        <div class="draft-signature-space"></div>
                        <div><strong><u>{{ $signerName }}</u></strong></div>
                        @if(!empty($signerRank))
                            <div style="font-size: 10.5pt;">{{ $signerRank }}</div>
                        @endif
                        @if(!empty($signerNip))
                            <div style="font-size: 10.5pt;">NIP {{ $signerNip }}</div>
                        @endif
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-note">
        <table class="footer-note-table">
            <tr>
                <td>
                    @if($showTteVisual ?? false)
                        {{ $letterTitle }} &bull; Nomor: {{ $letterNumber }}<br>
                        <span class="{{ ($isMockTte ?? false) ? 'footer-note-mock' : '' }}">{{ $footerText }}</span>
                    @else
                        {{ $letterTitle }} &bull; Nomor: {{ $letterNumber }}
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
