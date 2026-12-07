<?php

namespace App\Services;

use App\Models\ServiceRequest;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LetterRegisterExportService
{
    public function __construct(
        private TenantContext $tenantContext,
    ) {}

    /**
     * Mengambil data buku register surat keluar sesuai filter untuk kelurahan aktif.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, ServiceRequest>
     */
    public function queryRecords(array $filters = []): Collection
    {
        $query = ServiceRequest::query()
            ->with('service:id,title,letter_code')
            ->orderByRaw('COALESCE(letter_date, created_at) asc')
            ->orderBy('id');

        if (! empty($filters['start_date'])) {
            $start = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where(function ($q) use ($start) {
                $q->whereDate('letter_date', '>=', $start->toDateString())
                    ->orWhere(function ($sub) use ($start) {
                        $sub->whereNull('letter_date')->where('created_at', '>=', $start);
                    });
            });
        }

        if (! empty($filters['end_date'])) {
            $end = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where(function ($q) use ($end) {
                $q->whereDate('letter_date', '<=', $end->toDateString())
                    ->orWhere(function ($sub) use ($end) {
                        $sub->whereNull('letter_date')->where('created_at', '<=', $end);
                    });
            });
        }

        if (! empty($filters['service_id'])) {
            $query->where('service_id', (int) $filters['service_id']);
        }

        if (! empty($filters['tte_status'])) {
            $query->where('tte_status', (string) $filters['tte_status']);
        }

        return $query->get();
    }

    /**
     * Membangun rekapitulasi jumlah surat per jenis layanan dan status TTE.
     *
     * @param  Collection<int, ServiceRequest>  $records
     * @return array{
     *     total: int,
     *     by_service: list<array{title: string, total: int, signed: int, draft: int, revoked: int}>,
     *     by_status: array<string, int>,
     * }
     */
    public function buildSummary(Collection $records): array
    {
        $byService = [];
        $byStatus = [
            ServiceRequest::TTE_SIGNED => 0,
            ServiceRequest::TTE_DRAFT => 0,
            ServiceRequest::TTE_REVOKED => 0,
            ServiceRequest::TTE_NONE => 0,
        ];

        foreach ($records as $record) {
            $serviceTitle = $record->service?->title ?? 'Layanan Lainnya';
            $status = $record->tte_status ?: ServiceRequest::TTE_NONE;

            if (! isset($byService[$serviceTitle])) {
                $byService[$serviceTitle] = [
                    'title' => $serviceTitle,
                    'total' => 0,
                    'signed' => 0,
                    'draft' => 0,
                    'revoked' => 0,
                ];
            }

            $byService[$serviceTitle]['total']++;
            if ($status === ServiceRequest::TTE_SIGNED) {
                $byService[$serviceTitle]['signed']++;
            } elseif ($status === ServiceRequest::TTE_DRAFT) {
                $byService[$serviceTitle]['draft']++;
            } elseif ($status === ServiceRequest::TTE_REVOKED) {
                $byService[$serviceTitle]['revoked']++;
            }

            $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
        }

        return [
            'total' => $records->count(),
            'by_service' => array_values($byService),
            'by_status' => $byStatus,
        ];
    }

    /**
     * Menghasilkan biner PDF Buku Register & Rekap Surat Keluar (A4 Landscape).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportPdf(array $filters = []): string
    {
        $records = $this->queryRecords($filters);
        $summary = $this->buildSummary($records);

        $kelurahan = $this->tenantContext->get();
        $settings = Setting::pluck('value', 'key')->all();

        $kelurahanName = $kelurahan?->name ?: trim((string) preg_replace('/^(?:Desa|Kelurahan)\s+/iu', '', (string) ($settings['village_name'] ?? 'Kelurahan')));
        $districtName = $kelurahan?->district_name ?: trim((string) preg_replace('/^(?:Kecamatan|Kec\.)\s+/iu', '', (string) ($settings['district_name'] ?? '')));
        $regencyName = trim((string) preg_replace('/^(?:Kabupaten|Kab\.|Kota)\s+/iu', '', (string) ($settings['regency_name'] ?? 'Sinjai')));

        $periodLabel = $this->formatPeriodLabel($filters);

        $rows = $records->map(fn (ServiceRequest $record, int $index): array => [
            'no' => $index + 1,
            'letter_number' => $record->letter_number ?: '-',
            'letter_date' => ($record->letter_date ?? $record->created_at)?->locale('id')->translatedFormat('d/m/Y') ?? '-',
            'service_title' => $record->service?->title ?? '-',
            'applicant_name' => $record->name ?: '-',
            'applicant_nik_masked' => $this->maskNik($record->nik),
            'signer_name' => $record->signer_name ?: '-',
            'tte_label' => $this->formatTteStatusLabel($record->tte_status),
        ])->all();

        return Pdf::loadView('pdf.letter-register', [
            'kelurahanName' => $kelurahanName,
            'districtName' => $districtName,
            'regencyName' => $regencyName,
            'periodLabel' => $periodLabel,
            'rows' => $rows,
            'summary' => $summary,
            'printedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape')->output();
    }

    /**
     * Menghasilkan berkas sementara .xlsx berisi Buku Register Surat dan Rekap Per Layanan.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportExcel(array $filters = []): string
    {
        $records = $this->queryRecords($filters);
        $summary = $this->buildSummary($records);

        $spreadsheet = new Spreadsheet;

        // Sheet 1: Buku Register Surat
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Buku Register Surat');

        $headers = ['No', 'Nomor Surat', 'Tanggal Surat', 'Jenis Layanan', 'Nama Pemohon', 'NIK (Tersamarkan)', 'Penanda Tangan', 'Status TTE'];
        $sheet1->fromArray($headers, null, 'A1');
        $sheet1->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 2;
        foreach ($records as $index => $record) {
            $sheet1->fromArray([
                $index + 1,
                $record->letter_number ?: '-',
                ($record->letter_date ?? $record->created_at)?->format('d/m/Y') ?? '-',
                $record->service?->title ?? '-',
                $record->name ?: '-',
                $this->maskNik($record->nik),
                $record->signer_name ?: '-',
                $this->formatTteStatusLabel($record->tte_status),
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rekap Per Layanan
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Per Layanan');
        $sheet2->fromArray(['Jenis Layanan', 'Total Permohonan', 'Tertandatangani TTE', 'Draf', 'Dicabut'], null, 'A1');
        $sheet2->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sumRow = 2;
        foreach ($summary['by_service'] as $item) {
            $sheet2->fromArray([
                $item['title'],
                $item['total'],
                $item['signed'],
                $item['draft'],
                $item['revoked'],
            ], null, "A{$sumRow}");
            $sumRow++;
        }

        foreach (range('A', 'E') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'register_surat_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function maskNik(?string $nik): string
    {
        $clean = preg_replace('/\D/', '', (string) $nik);
        if (strlen($clean) >= 16) {
            return substr($clean, 0, 6).'******'.substr($clean, -4);
        }

        return $clean !== '' ? substr($clean, 0, 4).'***' : '-';
    }

    private function formatTteStatusLabel(?string $status): string
    {
        return match ($status) {
            ServiceRequest::TTE_SIGNED => 'Tertandatangani TTE',
            ServiceRequest::TTE_DRAFT => 'Draf',
            ServiceRequest::TTE_REVOKED => 'Dicabut',
            default => 'Belum Diproses',
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function formatPeriodLabel(array $filters): string
    {
        $start = ! empty($filters['start_date']) ? Carbon::parse($filters['start_date'])->locale('id')->translatedFormat('d M Y') : null;
        $end = ! empty($filters['end_date']) ? Carbon::parse($filters['end_date'])->locale('id')->translatedFormat('d M Y') : null;

        if ($start && $end) {
            return "{$start} s.d. {$end}";
        }
        if ($start) {
            return "Mulai {$start}";
        }
        if ($end) {
            return "Hingga {$end}";
        }

        return 'Semua Periode';
    }
}
