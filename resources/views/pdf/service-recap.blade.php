<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 1.4cm 1.6cm 2.2cm 1.6cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 9.5pt;
            line-height: 1.4;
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
            margin: 10px 0 14px 0;
            page-break-after: avoid;
        }
        .title-block h1 {
            display: inline-block;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1.5px solid #111827;
            padding-bottom: 2px;
            margin: 0;
        }
        .title-block .meta {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: #374151;
            margin: 5px 0 0 0;
        }
        .summary-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 0 0 12px 0;
            font-family: Arial, Helvetica, sans-serif;
        }
        .summary-card-cell {
            padding: 0 3px;
            vertical-align: top;
        }
        .summary-card-cell:first-child {
            padding-left: 0;
        }
        .summary-card-cell:last-child {
            padding-right: 0;
        }
        .summary-card {
            border: 1px solid #94a3b8;
            background-color: #f8fafc;
            padding: 6px 8px;
            text-align: center;
        }
        .summary-label {
            font-size: 7pt;
            text-transform: uppercase;
            color: #475569;
            margin: 0 0 2px 0;
            font-weight: bold;
        }
        .summary-value {
            font-size: 10.5pt;
            line-height: 1.25;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            font-family: Arial, Helvetica, sans-serif;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th {
            background-color: #f1f5f9;
            border: 0.8px solid #94a3b8;
            padding: 5px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            text-align: left;
            vertical-align: middle;
        }
        .data-table td {
            border: 0.8px solid #cbd5e1;
            padding: 4.5px 6px;
            font-size: 7.5pt;
            vertical-align: top;
            color: #111827;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-center {
            text-align: center !important;
        }
        .empty-row {
            text-align: center;
            color: #475569;
            font-style: italic;
            padding: 14px !important;
        }
        .signature-wrapper {
            width: 100%;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-note {
            width: 62%;
            vertical-align: bottom;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.4;
        }
        .signature-box {
            width: 38%;
            text-align: left;
            vertical-align: top;
            font-size: 10pt;
            padding-left: 24px;
        }
        .signature-date {
            margin-bottom: 4px;
        }
        .draft-signature-space {
            height: 58px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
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
        .specimen-mandate {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
        }
        .specimen-position {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .specimen-name {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            text-decoration: underline;
        }
        .specimen-meta {
            font-size: 7.5pt;
            color: #334155;
            margin-top: 1px;
        }
        .footer-note {
            position: fixed;
            bottom: -1.2cm;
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
    <table class="header-table">
        <tr>
            @if($logoDataUri)
                <td class="header-logo">
                    <img src="{{ $logoDataUri }}" alt="{{ $regencyName !== '' ? 'Logo Pemerintah Kabupaten '.$regencyName : 'Logo Pemerintah Kelurahan' }}">
                </td>
            @endif
            <td class="header-text">
                @if($regencyName !== '')
                    <p class="gov-line">PEMERINTAH KABUPATEN {{ strtoupper($regencyName) }}</p>
                @endif
                @if($districtName !== '')
                    <p class="gov-line">KECAMATAN {{ strtoupper($districtName) }}</p>
                @endif
                <p class="village-line">KELURAHAN {{ strtoupper($villageName ?: 'KELURAHAN') }}</p>
                @if(! empty($headerContacts))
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
        <h1>{{ $title }}</h1>
        <p class="meta">
            Periode: {{ $periodLabel }}
            @if($filterNote !== '')
                &nbsp;&bull;&nbsp; {{ $filterNote }}
            @endif
        </p>
    </div>

    @if(! empty($summary))
        <table class="summary-table">
            <tr>
                @foreach($summary as $item)
                    <td class="summary-card-cell">
                        <div class="summary-card">
                            <p class="summary-label">{{ $item['label'] }}</p>
                            <p class="summary-value">{{ $item['value'] }}</p>
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                @foreach($columns as $index => $column)
                    <th @if($index === 0) class="text-center" style="width: 28px;" @endif>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $index => $cell)
                        <td @if($index === 0) class="text-center" @endif>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="empty-row">
                        @if($filterNote !== '')
                            Tidak ada data pada periode dan penyaringan ini. Perluas tanggal atau ubah penyaringan.
                        @else
                            Tidak ada data pada periode ini. Perluas rentang tanggal.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-wrapper">
        <table class="signature-table">
            <tr>
                <td class="signature-note">
                    Waktu cetak: {{ $printedAt }}{{ $timezoneLabel !== '' ? ' '.$timezoneLabel : '' }}<br>
                    Sistem menyamarkan data pribadi sesuai UU PDP.
                </td>
                <td class="signature-box">
                    <div class="signature-date">{{ $villageName ?: 'Kelurahan' }}, {{ $signDate }}</div>
                    @if($showTteVisual ?? false)
                        <table class="specimen-card{{ ($isMockTte ?? false) ? ' is-mock' : '' }}">
                            <tr>
                                @if(! empty($qrCodeDataUri))
                                    <td class="specimen-qr-cell">
                                        @if(! empty($verificationUrl))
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
                                    @if(! empty($signerMandate))
                                        <div class="specimen-mandate">{{ $signerMandate }}</div>
                                    @endif
                                    <div class="specimen-position">{{ $signerPosition }}</div>
                                    <div class="specimen-name">{{ $signerName }}</div>
                                    @if(! empty($signerRank))
                                        <div class="specimen-meta">{{ $signerRank }}</div>
                                    @endif
                                    @if(! empty($signerNip))
                                        <div class="specimen-meta">NIP {{ $signerNip }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    @else
                        @if(! empty($signerMandate))
                            <div><strong>{{ $signerMandate }}</strong></div>
                        @endif
                        <div><strong>{{ $signerPosition }}</strong></div>
                        <div class="draft-signature-space"></div>
                        <p class="signature-name">{{ $signerName }}</p>
                        @if(! empty($signerRank))
                            <div style="font-size: 9pt;">{{ $signerRank }}</div>
                        @endif
                        @if(! empty($signerNip))
                            <div style="font-size: 9pt;">NIP {{ $signerNip }}</div>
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
                    @if(($showTteVisual ?? false) && ! empty($footerText))
                        {{ $title }} &bull; {{ $periodLabel }}<br>
                        <span class="{{ ($isMockTte ?? false) ? 'footer-note-mock' : '' }}">{{ $footerText }}</span>
                    @else
                        {{ $title }} &bull; {{ $periodLabel }}
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
