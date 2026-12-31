<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $datasetTitle ?? 'Dataset Profil Keluarga Kelurahan' }}</title>
    <style>
        @page { margin: 1.2cm 1.2cm 1.6cm 1.2cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; line-height: 1.35; color: #111827; margin: 0; padding: 0; }
        .header { margin-bottom: 12px; border-bottom: 2px solid #111827; padding-bottom: 8px; page-break-after: avoid; }
        h1 { font-size: 13pt; color: #0f172a; margin: 0 0 3px 0; font-weight: bold; text-transform: uppercase; }
        h2 { font-size: 10pt; color: #1e293b; margin: 0 0 4px 0; font-weight: bold; text-transform: uppercase; }
        .meta { margin: 0; color: #475569; font-size: 8pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background-color: #f1f5f9; color: #0f172a; border: 0.8px solid #94a3b8; text-align: left; padding: 5px 6px; font-size: 7.5pt; font-weight: bold; text-transform: uppercase; word-wrap: break-word; overflow-wrap: break-word; }
        td { border: 0.8px solid #cbd5e1; padding: 4.5px 6px; font-size: 7.5pt; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
        tbody tr:nth-child(even) td { background-color: #f8fafc; }
        .text-center { text-align: center; }
        .empty-row { text-align: center; color: #475569; font-style: italic; padding: 14px; }
        .footer { position: fixed; bottom: -0.95cm; left: 0; right: 0; border-top: 0.75px solid #cbd5e1; padding-top: 4px; font-size: 7pt; color: #475569; }
        .footer-table { width: 100%; border-collapse: collapse; margin: 0; table-layout: auto; }
        .footer-table td { border: none; padding: 0; background: none !important; font-size: 7pt; color: #475569; }
        .page-number { text-align: right; white-space: nowrap; }
        .page-number::after { content: "Halaman " counter(page) " dari " counter(pages); }
    </style>
</head>
<body>
    @php
        $resolvedVillage = trim((string) ($villageName ?? ''));
        $villageLabel = $resolvedVillage !== ''
            ? trim((string) preg_replace('/^Kelurahan\s+/iu', '', $resolvedVillage))
            : 'Kelurahan';
        $downloadedAt = now()->locale('id')->translatedFormat('d F Y, H:i');
    @endphp
    <div class="header">
        <h1>PEMERINTAH KELURAHAN {{ strtoupper($villageLabel) }}</h1>
        <h2>{{ strtoupper($datasetTitle ?? 'DATASET PROFIL KELUARGA KELURAHAN') }}</h2>
        <p class="meta">Portal Data Terbuka Kelurahan {{ $villageLabel }} &bull; Waktu unduh: {{ $downloadedAt }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                @foreach($activeCols as $col)
                    <th>{{ $familyColumnMap[$col] ?? ucfirst($col) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($families as $index => $family)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                @foreach($activeCols as $col)
                    <td>
                        @switch($col)
                            @case('lingkungan') {{ $family->lingkungan?->name ?? '-' }} @break
                            @case('rt_rw') RT {{ $family->rt ?? '-' }} / RW {{ $family->rw ?? '-' }} @break
                            @case('assistance_type') {{ $family->assistance_type ?? 'Tidak Ada' }} @break
                            @case('ownership_status') {{ $family->ownership_status ?? '-' }} @break
                            @case('house_condition') {{ $family->house_condition ?? '-' }} @break
                            @case('water_source') {{ $family->water_source ?? '-' }} @break
                            @case('sanitation_type') {{ $family->sanitation_type ?? '-' }} @break
                            @case('electricity_power') {{ $family->electricity_power ?? '-' }} @break
                            @case('livestock') {{ $family->livestock ?? '-' }} @break
                            @default -
                        @endswitch
                    </td>
                @endforeach
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($activeCols) + 1 }}" class="empty-row">Tidak ada data keluarga.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td>Sistem menganonimkan data sesuai UU No. 27 Tahun 2022 tentang Perlindungan Data Pribadi (UU PDP).</td>
                <td class="page-number"></td>
            </tr>
        </table>
    </div>
</body>
</html>
