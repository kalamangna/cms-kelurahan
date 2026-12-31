<?php

namespace App\Services;

use App\Exceptions\BsreException;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\GuestBook;
use App\Models\InformationRequest;
use App\Models\Service;
use App\Models\ServiceRecapDocument;
use App\Models\ServiceRequest;
use App\Models\ServiceSurvey;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OverflowException;
use Throwable;

class ServiceRecapPdfService
{
    public const MAX_ROWS = 500;

    public const DISK = 'local';

    public const SIGNED_DIRECTORY = 'service-recaps';

    /**
     * Definisi modul rekap PDF pada grup menu Layanan beserta izin Shield terkait.
     *
     * @var array<string, array{title: string, permission: string}>
     */
    public const MODULES = [
        'service-requests' => [
            'title' => 'Rekap Permohonan Layanan',
            'permission' => 'ViewAny:ServiceRequest',
        ],
        'complaints' => [
            'title' => 'Rekap Pengaduan Warga',
            'permission' => 'ViewAny:Complaint',
        ],
        'information-requests' => [
            'title' => 'Rekap Permohonan Informasi Publik (PPID)',
            'permission' => 'ViewAny:InformationRequest',
        ],
        'service-surveys' => [
            'title' => 'Rekap Survei Kepuasan Masyarakat (IKM)',
            'permission' => 'ViewAny:ServiceSurvey',
        ],
        'guest-books' => [
            'title' => 'Rekap Buku Tamu',
            'permission' => 'ViewAny:GuestBook',
        ],
    ];

    public function __construct(
        private readonly LetterDocumentService $letterDocumentService,
        private readonly BsreService $bsreService,
    ) {}

    public static function isValidModule(string $module): bool
    {
        return array_key_exists($module, self::MODULES);
    }

    public static function moduleTitle(string $module): string
    {
        return self::MODULES[$module]['title'] ?? 'Rekap Layanan';
    }

    public static function modulePermission(string $module): string
    {
        return self::MODULES[$module]['permission'] ?? '';
    }

    /**
     * Membentuk nama berkas PDF rekap berbahasa Indonesia yang konsisten dengan surat layanan.
     */
    public static function buildFilename(string $module, ?string $startDate = null, ?string $endDate = null, bool $signed = false): string
    {
        $base = match ($module) {
            'service-requests' => 'rekap-permohonan-layanan',
            'complaints' => 'rekap-pengaduan-warga',
            'information-requests' => 'rekap-permohonan-informasi-ppid',
            'service-surveys' => 'rekap-survei-ikm',
            'guest-books' => 'rekap-buku-tamu',
            default => 'rekap-'.Str::slug($module),
        };

        $startCode = self::formatDateCode($startDate);
        $endCode = self::formatDateCode($endDate);

        $datePart = match (true) {
            $startCode !== null && $endCode !== null && $startCode === $endCode => $startCode,
            $startCode !== null && $endCode !== null => "{$startCode}-{$endCode}",
            $startCode !== null => $startCode,
            $endCode !== null => $endCode,
            default => now()->format('Ymd'),
        };

        $suffix = $signed ? '-tte' : '';

        return "{$base}-{$datePart}{$suffix}.pdf";
    }

    private static function formatDateCode(?string $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value))->format('Ymd');
        } catch (Throwable) {
            return null;
        }
    }

    public function canAccess(string $module, ?User $user): bool
    {
        if (! $user || ! self::isValidModule($module)) {
            return false;
        }

        return $user->hasRole('super_admin')
            || $user->can(self::modulePermission($module));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function countMatching(string $module, array $filters): int
    {
        return $this->buildQuery($module, $filters)->count();
    }

    /**
     * Membangun query terfilter sesuai modul dan parameter yang sudah di-whitelist.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildQuery(string $module, array $filters): Builder
    {
        if (! self::isValidModule($module)) {
            throw new InvalidArgumentException("Modul rekap tidak dikenal: {$module}");
        }

        $query = match ($module) {
            'service-requests' => ServiceRequest::query()->with('service'),
            'complaints' => Complaint::query(),
            'information-requests' => InformationRequest::query(),
            'service-surveys' => ServiceSurvey::query()->with('service'),
            'guest-books' => GuestBook::query(),
        };

        $startDate = $this->parseDate($filters['start_date'] ?? null);
        $endDate = $this->parseDate($filters['end_date'] ?? null);

        if ($startDate && $endDate) {
            if ($startDate->gt($endDate)) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $query->whereBetween('created_at', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ]);
        } elseif ($startDate) {
            $query->where('created_at', '>=', $startDate->copy()->startOfDay());
        } elseif ($endDate) {
            $query->where('created_at', '<=', $endDate->copy()->endOfDay());
        }

        match ($module) {
            'service-requests' => $this->applyServiceRequestFilters($query, $filters),
            'complaints' => $this->applyStatusFilter($query, $filters['status'] ?? null, ['Menunggu', 'Diproses', 'Selesai']),
            'information-requests' => $this->applyStatusFilter($query, $filters['status'] ?? null, InformationRequest::STATUSES),
            'service-surveys' => $this->applyServiceSurveyFilters($query, $filters),
            default => null,
        };

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Merender dokumen PDF rekap A4 landscape dan mencatat log audit tanpa data pribadi.
     *
     * @param  array<string, mixed>  $filters
     * @return array{binary: string, filename: string, total: int}
     */
    public function renderPdf(string $module, array $filters, ?User $actor = null): array
    {
        $viewData = $this->buildViewData($module, $filters);
        $total = $viewData['totalRows'];

        $shortPeriod = $this->formatShortPeriod($viewData['startDateRaw'], $viewData['endDateRaw']);

        $this->recordAudit(
            'exported_recap',
            "{$viewData['title']} ({$shortPeriod}, {$total} data)",
            $actor,
            [
                'module' => $module,
                'start_date' => $viewData['startDateRaw'],
                'end_date' => $viewData['endDateRaw'],
                'total_rows' => $total,
            ],
        );

        $pdf = Pdf::loadView('pdf.service-recap', $viewData)
            ->setPaper('a4', 'landscape');
        LetterDocumentService::stampPageNumbers($pdf, 1.6, 1.0);
        $binary = $pdf->output();

        return [
            'binary' => $binary,
            'filename' => self::buildFilename($module, $viewData['startDateRaw'], $viewData['endDateRaw']),
            'total' => $total,
        ];
    }

    /**
     * Menandatangani rekap PDF secara elektronik via BSrE dan menyimpan arsip privat beserta token verifikasi QR.
     *
     * @param  array<string, mixed>  $filters
     */
    public function signWithBsre(string $module, array $filters, string $passphrase, ?User $actor = null): ServiceRecapDocument
    {
        $signer = $this->letterDocumentService->resolveDefaultSigner();
        $signerNik = preg_replace('/\D/', '', (string) Setting::where('key', 'tte_default_signer_nik')->value('value')) ?? '';

        if (! $signer || strlen($signerNik) !== 16) {
            throw new BsreException('Lengkapi data Lurah di Aparatur Kelurahan dan NIK 16 digit di Pengaturan.');
        }

        $viewData = $this->buildViewData($module, $filters);
        $token = Str::random(40);
        $verificationUrl = route('letters.verify', $token);

        $isMockTte = (bool) config('bsre.mock');

        $viewData['showTteVisual'] = true;
        $viewData['isMockTte'] = $isMockTte;
        $viewData['verificationUrl'] = $verificationUrl;
        $viewData['qrCodeDataUri'] = $this->letterDocumentService->generateQrCodeDataUri($verificationUrl);
        $viewData['footerText'] = $isMockTte ? LetterDocumentService::MOCK_FOOTER_TEXT : LetterDocumentService::FOOTER_TEXT;

        $toSignPdf = Pdf::loadView('pdf.service-recap', $viewData)
            ->setPaper('a4', 'landscape');
        LetterDocumentService::stampPageNumbers($toSignPdf, 1.6, 1.0);
        $toSignPdfBinary = $toSignPdf->output();

        $tmpRelativePath = self::SIGNED_DIRECTORY."/tmp-{$token}.pdf";
        Storage::disk(self::DISK)->put($tmpRelativePath, $toSignPdfBinary);
        $tmpAbsolutePath = Storage::disk(self::DISK)->path($tmpRelativePath);

        try {
            $result = $this->bsreService->signPdf($tmpAbsolutePath, $signerNik, $passphrase);
        } catch (Throwable $e) {
            $shortPeriod = $this->formatShortPeriod($viewData['startDateRaw'], $viewData['endDateRaw']);

            $this->recordAudit(
                'tte_sign_failed',
                "Gagal tanda tangan elektronik {$viewData['title']} ({$shortPeriod})",
                $actor,
                [
                    'module' => $module,
                    'signer_name' => $signer->name,
                    'error' => mb_substr($e->getMessage(), 0, 250),
                ],
            );

            throw $e;
        } finally {
            Storage::disk(self::DISK)->delete($tmpRelativePath);
        }

        $tenantSlug = Str::slug(app(TenantContext::class)->slug() ?: 'default');
        $slug = Str::slug($module);
        $signedRelativePath = self::SIGNED_DIRECTORY."/{$tenantSlug}/{$slug}/".now()->format('Ymd').'-'.Str::uuid().'.pdf';
        Storage::disk(self::DISK)->put($signedRelativePath, $result['pdf_binary']);

        $maskedSignerNik = substr($signerNik, 0, 6).'******'.substr($signerNik, -4);
        $signedPdfHash = hash('sha256', $result['pdf_binary']);

        try {
            $document = ServiceRecapDocument::create([
                'module' => $module,
                'title' => $viewData['title'],
                'period_label' => $viewData['periodLabel'],
                'filters' => array_filter($filters, fn (mixed $value): bool => filled($value)),
                'total_rows' => $viewData['totalRows'],
                'signed_pdf_path' => $signedRelativePath,
                'signed_pdf_hash' => $signedPdfHash,
                'verification_token' => $token,
                'signer_official_id' => $signer->id,
                'signer_name' => $signer->name,
                'signer_position' => $signer->position,
                'signer_nik_masked' => $maskedSignerNik,
                'signed_by_user_id' => $actor?->id,
                'signed_at' => now(),
                'is_mock' => (bool) ($result['is_mock'] ?? false),
            ]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($signedRelativePath);

            throw $e;
        }

        $shortPeriod = $this->formatShortPeriod($viewData['startDateRaw'], $viewData['endDateRaw']);
        $mockTag = $document->is_mock ? ', uji coba' : '';

        $this->recordAudit(
            'tte_signed',
            "{$document->title} ({$shortPeriod}, {$document->total_rows} data{$mockTag}) oleh {$signer->name}",
            $actor,
            [
                'module' => $module,
                'recap_document_id' => $document->id,
                'total_rows' => $document->total_rows,
                'signer_name' => $signer->name,
                'signed_pdf_hash' => $signedPdfHash,
                'is_mock' => $document->is_mock,
            ],
        );

        return $document;
    }

    public function resolveSignedPdfPath(ServiceRecapDocument $document): ?string
    {
        $relative = ltrim(str_replace('\\', '/', (string) $document->signed_pdf_path), '/');
        if ($relative === '' || str_contains($relative, '..') || ! str_starts_with($relative, self::SIGNED_DIRECTORY.'/')) {
            return null;
        }

        if (! Storage::disk(self::DISK)->exists($relative)) {
            return null;
        }

        $root = realpath(Storage::disk(self::DISK)->path(self::SIGNED_DIRECTORY));
        $fullPath = realpath(Storage::disk(self::DISK)->path($relative));

        if (! $root || ! $fullPath || ! str_starts_with($fullPath, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $fullPath;
    }

    /**
     * Menyusun seluruh data view untuk template Blade PDF (memudahkan pengujian tanpa parse binary PDF).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildViewData(string $module, array $filters): array
    {
        $query = $this->buildQuery($module, $filters);
        $total = (clone $query)->count();

        if ($total > self::MAX_ROWS) {
            throw new OverflowException(
                "{$total} data melebihi batas ".self::MAX_ROWS.' baris. Persempit tanggal atau tambah filter.'
            );
        }

        $records = $query->get();
        $settings = Setting::pluck('value', 'key')->toArray();

        $villageName = $this->stripAdminPrefix((string) ($settings['village_name'] ?? 'Kelurahan'), ['Kelurahan', 'Desa']) ?: 'Kelurahan';
        $districtName = $this->stripAdminPrefix((string) ($settings['district_name'] ?? ''), ['Kecamatan', 'Kec\.']);
        $regencyName = $this->stripAdminPrefix((string) ($settings['regency_name'] ?? ''), ['Kabupaten', 'Kab\.', 'Kota']);

        $startDate = $this->parseDate($filters['start_date'] ?? null);
        $endDate = $this->parseDate($filters['end_date'] ?? null);
        if ($startDate && $endDate && $startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $periodLabel = match (true) {
            $startDate && $endDate => $startDate->locale('id')->translatedFormat('d F Y').' s.d. '.$endDate->locale('id')->translatedFormat('d F Y'),
            $startDate !== null => 'Sejak '.$startDate->locale('id')->translatedFormat('d F Y'),
            $endDate !== null => 'Hingga '.$endDate->locale('id')->translatedFormat('d F Y'),
            default => 'Semua Periode',
        };

        $table = match ($module) {
            'service-requests' => $this->formatServiceRequests($records),
            'complaints' => $this->formatComplaints($records),
            'information-requests' => $this->formatInformationRequests($records),
            'service-surveys' => $this->formatServiceSurveys($records),
            'guest-books' => $this->formatGuestBooks($records),
        };

        $signer = $this->letterDocumentService->resolveDefaultSigner();

        return [
            'title' => self::moduleTitle($module),
            'module' => $module,
            'villageName' => $villageName,
            'districtName' => $districtName,
            'regencyName' => $regencyName,
            'address' => trim((string) ($settings['village_address'] ?? '')),
            'headerContacts' => array_values(array_filter([
                trim((string) ($settings['village_address'] ?? '')),
                trim((string) ($settings['village_email'] ?? '')),
                trim($this->letterDocumentService->resolveWebsiteDomain()),
            ], fn (string $item): bool => $item !== '')),
            'logoDataUri' => $this->letterDocumentService->resolveVillageLogoDataUri($settings['site_logo'] ?? null),
            'periodLabel' => $periodLabel,
            'filterNote' => $this->buildFilterNote($module, $filters),
            'startDateRaw' => $startDate?->toDateString(),
            'endDateRaw' => $endDate?->toDateString(),
            'printedAt' => now()->locale('id')->translatedFormat('d F Y, H:i'),
            'timezoneLabel' => match (config('app.timezone')) {
                'Asia/Jakarta' => 'WIB',
                'Asia/Makassar' => 'WITA',
                'Asia/Jayapura' => 'WIT',
                default => '',
            },
            'signDate' => now()->locale('id')->translatedFormat('d F Y'),
            'signerName' => $signer?->name ?? 'Lurah',
            'signerPosition' => $signer?->position ?? 'Lurah',
            'signerMandate' => $signer?->is_plt ? 'Plt.' : null,
            'signerRank' => trim((string) ($signer?->rank ?? '')) ?: null,
            'signerNip' => $this->letterDocumentService->formatNip($signer?->nip),
            'summary' => $table['summary'],
            'columns' => $table['columns'],
            'rows' => $table['rows'],
            'totalRows' => $total,
        ];
    }

    /**
     * Sensor nomor telepon/WA agar tetap dapat dikenali tanpa membocorkan digit penuh.
     */
    public static function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) ($phone ?? '')) ?? '';
        $len = strlen($digits);

        if ($len === 0) {
            return '-';
        }
        if ($len <= 6) {
            return substr($digits, 0, 2).'***'.substr($digits, -1);
        }

        return substr($digits, 0, 4).'****'.substr($digits, -4);
    }

    /**
     * Sensor sebagian alamat email sesuai prinsip minimasi data UU PDP.
     */
    public static function maskEmail(?string $email): string
    {
        $email = trim((string) ($email ?? ''));
        if ($email === '' || ! str_contains($email, '@')) {
            return '-';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyServiceRequestFilters(Builder $query, array $filters): void
    {
        $this->applyStatusFilter($query, $filters['status'] ?? null, ['Menunggu', 'Diproses', 'Selesai', 'Ditolak']);

        $tteStatus = $filters['tte_status'] ?? null;
        if (is_string($tteStatus) && in_array($tteStatus, [
            ServiceRequest::TTE_NONE,
            ServiceRequest::TTE_DRAFT,
            ServiceRequest::TTE_SIGNED,
        ], true)) {
            $query->where('tte_status', $tteStatus);
        }

        if (! empty($filters['service_id']) && is_numeric($filters['service_id'])) {
            $query->where('service_id', (int) $filters['service_id']);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyServiceSurveyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['service_id']) && is_numeric($filters['service_id'])) {
            $query->where('service_id', (int) $filters['service_id']);
        }

        $gender = $filters['gender'] ?? null;
        if (is_string($gender) && in_array($gender, ['Laki-laki', 'Perempuan'], true)) {
            $query->where('gender', $gender);
        }
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function applyStatusFilter(Builder $query, mixed $status, array $allowed): void
    {
        if (is_string($status) && in_array($status, $allowed, true)) {
            $query->where('status', $status);
        }
    }

    /**
     * @param  Collection<int, ServiceRequest>  $records
     * @return array{summary: array<int, array{label: string, value: string}>, columns: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function formatServiceRequests($records): array
    {
        $total = $records->count();
        $pending = $records->where('status', 'Menunggu')->count();
        $processing = $records->where('status', 'Diproses')->count();
        $completed = $records->where('status', 'Selesai')->count();
        $rejected = $records->where('status', 'Ditolak')->count();
        $signed = $records->where('tte_status', ServiceRequest::TTE_SIGNED)->count();

        $rows = [];
        foreach ($records as $index => $row) {
            $tteLabel = match ($row->tte_status) {
                ServiceRequest::TTE_DRAFT => 'Draf',
                ServiceRequest::TTE_SIGNED => 'Sudah TTE',
                default => 'Belum Ada',
            };

            $rows[] = [
                (string) ($index + 1),
                (string) $row->ticket_number,
                (string) ($row->created_at?->locale('id')->translatedFormat('d M Y') ?? '-'),
                (string) $row->name,
                $row->maskedNik(),
                self::maskPhone($row->phone),
                (string) ($row->service?->title ?? '-'),
                (string) $row->status,
                $tteLabel,
            ];
        }

        return [
            'summary' => [
                ['label' => 'Total', 'value' => number_format($total, 0, ',', '.')],
                ['label' => 'Menunggu', 'value' => number_format($pending, 0, ',', '.')],
                ['label' => 'Diproses', 'value' => number_format($processing, 0, ',', '.')],
                ['label' => 'Selesai', 'value' => number_format($completed, 0, ',', '.')],
                ['label' => 'Ditolak', 'value' => number_format($rejected, 0, ',', '.')],
                ['label' => 'Sudah TTE', 'value' => number_format($signed, 0, ',', '.')],
            ],
            'columns' => ['No', 'Nomor Tiket', 'Tanggal', 'Pemohon', 'NIK', 'Kontak', 'Layanan', 'Status', 'Status TTE'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, Complaint>  $records
     * @return array{summary: array<int, array{label: string, value: string}>, columns: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function formatComplaints($records): array
    {
        $total = $records->count();
        $pending = $records->where('status', 'Menunggu')->count();
        $processing = $records->where('status', 'Diproses')->count();
        $completed = $records->where('status', 'Selesai')->count();

        $rows = [];
        foreach ($records as $index => $row) {
            $rows[] = [
                (string) ($index + 1),
                (string) $row->ticket_number,
                (string) ($row->created_at?->locale('id')->translatedFormat('d M Y') ?? '-'),
                (string) $row->name,
                self::maskPhone($row->phone),
                (string) $row->title,
                (string) $row->status,
                Str::limit(trim((string) ($row->response ?? '-')), 80),
            ];
        }

        return [
            'summary' => [
                ['label' => 'Total', 'value' => number_format($total, 0, ',', '.')],
                ['label' => 'Menunggu', 'value' => number_format($pending, 0, ',', '.')],
                ['label' => 'Diproses', 'value' => number_format($processing, 0, ',', '.')],
                ['label' => 'Selesai', 'value' => number_format($completed, 0, ',', '.')],
            ],
            'columns' => ['No', 'Nomor Tiket', 'Tanggal', 'Pelapor', 'Kontak', 'Judul Pengaduan', 'Status', 'Tanggapan'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, InformationRequest>  $records
     * @return array{summary: array<int, array{label: string, value: string}>, columns: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function formatInformationRequests($records): array
    {
        $total = $records->count();
        $pending = $records->where('status', 'Menunggu')->count();
        $processing = $records->where('status', 'Diproses')->count();
        $completed = $records->where('status', 'Selesai')->count();
        $rejected = $records->where('status', 'Ditolak')->count();
        $overdue = $records->filter(fn (InformationRequest $item): bool => $item->isOverdue())->count();

        $rows = [];
        foreach ($records as $index => $row) {
            $dueLabel = $row->dueAt()->locale('id')->translatedFormat('d M Y');
            $slaText = $row->isOverdue() ? "Terlambat ({$dueLabel})" : $dueLabel;
            $contact = filled($row->applicant_phone)
                ? self::maskPhone($row->applicant_phone)
                : self::maskEmail($row->applicant_email);

            $rows[] = [
                (string) ($index + 1),
                (string) $row->ticket_number,
                (string) ($row->created_at?->locale('id')->translatedFormat('d M Y') ?? '-'),
                (string) $row->applicant_name,
                $contact,
                Str::limit(trim((string) $row->information_requested), 70),
                (string) $row->delivery_method,
                (string) $row->status,
                $slaText,
            ];
        }

        return [
            'summary' => [
                ['label' => 'Total', 'value' => number_format($total, 0, ',', '.')],
                ['label' => 'Menunggu', 'value' => number_format($pending, 0, ',', '.')],
                ['label' => 'Diproses', 'value' => number_format($processing, 0, ',', '.')],
                ['label' => 'Selesai', 'value' => number_format($completed, 0, ',', '.')],
                ['label' => 'Ditolak', 'value' => number_format($rejected, 0, ',', '.')],
                ['label' => 'Lewat SLA', 'value' => number_format($overdue, 0, ',', '.')],
            ],
            'columns' => ['No', 'Nomor Tiket', 'Tanggal', 'Pemohon', 'Kontak', 'Informasi Diminta', 'Pengiriman', 'Status', 'Jatuh Tempo SLA'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, ServiceSurvey>  $records
     * @return array{summary: array<int, array{label: string, value: string}>, columns: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function formatServiceSurveys($records): array
    {
        $total = $records->count();
        $avgIkm = $total > 0
            ? round($records->avg(fn (ServiceSurvey $item): float => $item->ikmScore()), 2)
            : 0.0;
        $grade = $total > 0 ? ServiceSurvey::gradeForScore($avgIkm) : ['grade' => '-', 'label' => 'Belum Ada Data'];
        $male = $records->where('gender', 'Laki-laki')->count();
        $female = $records->where('gender', 'Perempuan')->count();

        $rows = [];
        foreach ($records as $index => $row) {
            $score = $row->ikmScore();
            $rowGrade = ServiceSurvey::gradeForScore($score);

            $rows[] = [
                (string) ($index + 1),
                (string) ($row->created_at?->locale('id')->translatedFormat('d M Y') ?? '-'),
                (string) $row->respondent_name,
                (string) ($row->gender ?? '-'),
                $row->age ? "{$row->age} thn" : '-',
                (string) ($row->service?->title ?? 'Layanan Umum'),
                number_format($score, 2, ',', '.'),
                "{$rowGrade['grade']} ({$rowGrade['label']})",
                Str::limit(trim((string) ($row->feedback ?? '-')), 70),
            ];
        }

        return [
            'summary' => [
                ['label' => 'Responden', 'value' => number_format($total, 0, ',', '.')],
                ['label' => 'Laki-laki', 'value' => number_format($male, 0, ',', '.')],
                ['label' => 'Perempuan', 'value' => number_format($female, 0, ',', '.')],
                ['label' => 'Rata-rata IKM', 'value' => number_format($avgIkm, 2, ',', '.')],
                ['label' => 'Mutu Pelayanan', 'value' => $total > 0 ? "{$grade['grade']} ({$grade['label']})" : '-'],
            ],
            'columns' => ['No', 'Tanggal', 'Responden', 'Jenis Kelamin', 'Usia', 'Layanan', 'Nilai IKM', 'Mutu', 'Saran'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, GuestBook>  $records
     * @return array{summary: array<int, array{label: string, value: string}>, columns: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function formatGuestBooks($records): array
    {
        $total = $records->count();
        $today = $records->filter(fn (GuestBook $item): bool => (bool) $item->created_at?->isToday())->count();

        $rows = [];
        foreach ($records as $index => $row) {
            $rows[] = [
                (string) ($index + 1),
                (string) ($row->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-'),
                (string) $row->name,
                (string) ($row->institution_address ?? '-'),
                self::maskPhone($row->phone),
                Str::limit(trim((string) ($row->purpose ?? '-')), 100),
            ];
        }

        return [
            'summary' => [
                ['label' => 'Total Kunjungan', 'value' => number_format($total, 0, ',', '.')],
                ['label' => 'Hari Ini', 'value' => number_format($today, 0, ',', '.')],
            ],
            'columns' => ['No', 'Waktu Kunjungan', 'Nama Tamu', 'Instansi atau Alamat', 'Kontak', 'Keperluan'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildFilterNote(string $module, array $filters): string
    {
        $parts = [];

        if (! empty($filters['status']) && is_string($filters['status'])) {
            $parts[] = "Status: {$filters['status']}";
        }
        if ($module === 'service-requests' && ! empty($filters['tte_status']) && is_string($filters['tte_status'])) {
            $tteLabel = match ($filters['tte_status']) {
                ServiceRequest::TTE_NONE => 'Belum Ada',
                ServiceRequest::TTE_DRAFT => 'Draf',
                ServiceRequest::TTE_SIGNED => 'Sudah TTE',
                default => $filters['tte_status'],
            };
            $parts[] = "Status TTE: {$tteLabel}";
        }
        if (in_array($module, ['service-requests', 'service-surveys'], true) && ! empty($filters['service_id']) && is_numeric($filters['service_id'])) {
            $serviceTitle = Service::whereKey((int) $filters['service_id'])->value('title');
            if ($serviceTitle) {
                $parts[] = "Layanan: {$serviceTitle}";
            }
        }
        if ($module === 'service-surveys' && ! empty($filters['gender']) && is_string($filters['gender'])) {
            $parts[] = "Jenis Kelamin: {$filters['gender']}";
        }

        return implode(' | ', $parts);
    }

    private function formatShortPeriod(?string $startDateRaw, ?string $endDateRaw): string
    {
        $start = $this->parseDate($startDateRaw)?->locale('id')->translatedFormat('d M Y');
        $end = $this->parseDate($endDateRaw)?->locale('id')->translatedFormat('d M Y');

        return match (true) {
            $start !== null && $end !== null && $start === $end => $start,
            $start !== null && $end !== null => "{$start} - {$end}",
            $start !== null => "sejak {$start}",
            $end !== null => "hingga {$end}",
            default => 'semua periode',
        };
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, string>  $prefixes
     */
    private function stripAdminPrefix(string $value, array $prefixes): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        $pattern = '/^(?:'.implode('|', $prefixes).')\s+/iu';
        $cleaned = preg_replace($pattern, '', $trimmed);

        return trim($cleaned ?? $trimmed);
    }

    /**
     * @param  array<string, mixed>  $newValues
     */
    private function recordAudit(
        string $event,
        string $description,
        ?User $actor,
        array $newValues = []
    ): void {
        try {
            AuditLog::create([
                'user_id' => $actor?->id,
                'user_name' => $actor?->name ?? 'Sistem',
                'event' => $event,
                'description' => $description,
                'new_values' => $newValues,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal menulis audit log rekap.', [
                'event' => $event,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
