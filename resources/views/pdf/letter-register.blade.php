<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Register Surat Keluar</title>
    <style>
        @page { margin: 1.4cm 1.6cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #0f172a; line-height: 1.35; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header p { margin: 1px 0; text-transform: uppercase; font-weight: bold; }
        .header .gov { font-size: 10pt; }
        .header .kel { font-size: 12pt; }
        .title { text-align: center; margin-bottom: 10px; }
        .title h1 { font-size: 11pt; text-transform: uppercase; margin: 0 0 3px 0; }
        .title p { font-size: 8.5pt; color: #475569; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 8.5pt; }
        .num { text-align: center; width: 28px; }
        .section-title { font-size: 9.5pt; font-weight: bold; margin: 10px 0 6px 0; text-transform: uppercase; }
        .footer { font-size: 7.5pt; color: #64748b; text-align: right; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="gov">PEMERINTAH KABUPATEN {{ strtoupper($regencyName) }}</p>
        @if(!empty($districtName))
            <p class="gov">KECAMATAN {{ strtoupper($districtName) }}</p>
        @endif
        <p class="kel">KELURAHAN {{ strtoupper($kelurahanName) }}</p>
    </div>

    <div class="title">
        <h1>Buku Register dan Rekapitulasi Surat Keluar</h1>
        <p>Periode: {{ $periodLabel }} | Total Surat: {{ $summary['total'] }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="num">No</th>
                <th>Nomor Surat</th>
                <th>Tanggal</th>
                <th>Jenis Layanan</th>
                <th>Nama Pemohon</th>
                <th>NIK Pemohon</th>
                <th>Penanda Tangan</th>
                <th>Status TTE</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="num">{{ $row['no'] }}</td>
                    <td>{{ $row['letter_number'] }}</td>
                    <td>{{ $row['letter_date'] }}</td>
                    <td>{{ $row['service_title'] }}</td>
                    <td>{{ $row['applicant_name'] }}</td>
                    <td>{{ $row['applicant_nik_masked'] }}</td>
                    <td>{{ $row['signer_name'] }}</td>
                    <td>{{ $row['tte_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: #64748b;">Tidak ada data surat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($summary['by_service']))
        <div class="section-title">Rekapitulasi Per Jenis Layanan</div>
        <table style="width: 65%;">
            <thead>
                <tr>
                    <th>Jenis Layanan</th>
                    <th style="text-align: center;">Total</th>
                    <th style="text-align: center;">TTE</th>
                    <th style="text-align: center;">Draf</th>
                    <th style="text-align: center;">Dicabut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary['by_service'] as $item)
                    <tr>
                        <td>{{ $item['title'] }}</td>
                        <td style="text-align: center;">{{ $item['total'] }}</td>
                        <td style="text-align: center;">{{ $item['signed'] }}</td>
                        <td style="text-align: center;">{{ $item['draft'] }}</td>
                        <td style="text-align: center;">{{ $item['revoked'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">Dicetak pada {{ $printedAt }}</div>
</body>
</html>
