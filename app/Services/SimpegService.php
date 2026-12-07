<?php

namespace App\Services;

use App\Exceptions\SimpegException;
use App\Models\Kelurahan;
use App\Models\Official;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SimpegService
{
    public function __construct(
        private TenantContext $tenantContext,
    ) {}

    /**
     * Mengambil seluruh daftar pegawai pada satu unit kerja kecamatan dari API SIMPEG.
     *
     * @return list<array<string, mixed>>
     */
    public function fetchByUnit(string $unitId): array
    {
        $cleanUnitId = trim($unitId);
        if ($cleanUnitId === '') {
            throw new SimpegException('Kode unit kerja SIMPEG belum diatur untuk kelurahan ini.');
        }

        $baseUrl = rtrim((string) config('services.simpeg.base_url', 'https://apps.sinjaikab.go.id/api/pegawai'), '/');
        $timeout = max(5, (int) config('services.simpeg.timeout', 15));
        $verifySsl = (bool) config('services.simpeg.verify_ssl', true);

        try {
            $response = Http::timeout($timeout)
                ->withOptions(['verify' => $verifySsl])
                ->acceptJson()
                ->get("{$baseUrl}/get_pegawai", ['unit_id' => $cleanUnitId]);
        } catch (Throwable $e) {
            throw new SimpegException('Gagal terhubung ke API SIMPEG: '.$e->getMessage(), 0, $e);
        }

        $body = $response->body();

        if (
            $response->status() === 429
            || stripos($body, 'Too Many Requests') !== false
            || stripos($body, 'Rate Limit') !== false
        ) {
            throw new SimpegException('Batas permintaan API SIMPEG terlampaui (Rate Limit). Coba beberapa saat lagi.');
        }

        if (! $response->successful()) {
            throw new SimpegException("API SIMPEG mengembalikan status {$response->status()}.");
        }

        $decoded = $response->json();
        if (! is_array($decoded)) {
            throw new SimpegException('Respons API SIMPEG tidak valid.');
        }

        if (isset($decoded['error'])) {
            throw new SimpegException((string) $decoded['error']);
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /**
     * Menyaring pegawai milik kelurahan tertentu dan hanya mengambil field yang diizinkan.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{
     *     nip: string,
     *     name: string,
     *     position: string,
     *     rank: ?string,
     *     is_plt: bool,
     *     level: int,
     *     simpeg_jabatan_id: ?string,
     *     simpeg_atasan_id: ?string,
     * }>
     */
    public function filterForKelurahan(array $rows, string $keyword): array
    {
        $needle = mb_strtolower(trim($keyword));
        if ($needle === '') {
            return [];
        }

        $filteredByNip = [];

        foreach ($rows as $row) {
            $jabatanNama = trim((string) ($row['jabatan_nama'] ?? $row['jabatan'] ?? ''));
            $jabatanGrup = trim((string) ($row['jabatan_grup'] ?? ''));
            $haystack = mb_strtolower($jabatanNama.' '.$jabatanGrup);

            if (! str_contains($haystack, $needle)) {
                continue;
            }

            $nip = preg_replace('/\D/', '', (string) ($row['nip'] ?? ''));
            $name = $this->normalizeName((string) ($row['nama'] ?? ''));
            if ($nip === '' || $name === '') {
                continue;
            }

            $position = $this->normalizePosition($jabatanNama !== '' ? $jabatanNama : 'Staf Kelurahan', $keyword);
            $eselon = trim((string) ($row['jabatan_jenis_eselon'] ?? '')) ?: null;
            $statusId = (int) ($row['jabatan_status_id'] ?? 1);
            $isPlt = $statusId === 2
                || str_starts_with(mb_strtolower($position), 'plt')
                || str_starts_with(mb_strtolower($position), 'plh');

            $rank = $this->normalizeRank(
                (string) ($row['pangkat_nama'] ?? ''),
                (string) ($row['pangkat_golruang'] ?? '')
            );

            $candidate = [
                'nip' => $nip,
                'name' => $name,
                'position' => $position,
                'rank' => $rank,
                'is_plt' => $isPlt,
                'level' => $this->determineLevel($position, $eselon),
                'simpeg_jabatan_id' => isset($row['jabatan_id']) ? (string) $row['jabatan_id'] : null,
                'simpeg_atasan_id' => isset($row['jabatan_atasan_id']) ? (string) $row['jabatan_atasan_id'] : null,
            ];

            // Prioritaskan jabatan definitif dibanding Plt/Plh jika NIP muncul ganda
            if (isset($filteredByNip[$nip])) {
                $existing = $filteredByNip[$nip];
                if (! $existing['is_plt'] && $candidate['is_plt']) {
                    continue;
                }
                if ($existing['is_plt'] === $candidate['is_plt'] && $existing['level'] <= $candidate['level']) {
                    continue;
                }
            }

            $filteredByNip[$nip] = $candidate;
        }

        $filtered = array_values($filteredByNip);

        usort($filtered, fn (array $a, array $b) => [$a['level'], $a['name']] <=> [$b['level'], $b['name']]);

        return $filtered;
    }

    /**
     * Menentukan tingkat hierarki jabatan di kelurahan berdasarkan jabatan dan eselon.
     */
    public function determineLevel(string $position, ?string $eselon): int
    {
        $lower = mb_strtolower($position);

        if ((preg_match('/\blurah\b/', $lower) && ! str_contains($lower, 'sekretaris')) || $eselon === 'IV.a') {
            return 1;
        }

        if (str_contains($lower, 'sekretaris')) {
            return 2;
        }

        if (str_contains($lower, 'kepala seksi') || preg_match('/\bkasi\b/', $lower) || $eselon === 'IV.b') {
            return 3;
        }

        if (str_contains($lower, 'kepala lingkungan')) {
            return 4;
        }

        return 5;
    }

    /**
     * Menyinkronkan data ASN satu kelurahan dari API SIMPEG ke tabel officials.
     *
     * @param  list<array<string, mixed>>|null  $prefetchedUnitRows
     * @return array{synced: int, deactivated: int, total_unit: int}
     */
    public function syncForKelurahan(Kelurahan $kelurahan, ?array $prefetchedUnitRows = null): array
    {
        $unitId = trim((string) $kelurahan->simpeg_unit_id);
        if ($unitId === '') {
            throw new SimpegException("Kode unit SIMPEG untuk Kelurahan {$kelurahan->name} masih kosong.");
        }

        $keyword = trim((string) ($kelurahan->simpeg_keyword ?: $kelurahan->name));
        $unitRows = $prefetchedUnitRows ?? $this->fetchByUnit($unitId);
        $items = $this->filterForKelurahan($unitRows, $keyword);

        $previousTenant = $this->tenantContext->get();
        $this->tenantContext->set($kelurahan);

        try {
            $activeNips = [];
            $officialsByJabatanId = [];
            $atasanMap = [];
            $order = 1;

            foreach ($items as $item) {
                $activeNips[] = $item['nip'];

                $official = Official::withTrashed()
                    ->where('kelurahan_id', $kelurahan->id)
                    ->where('nip', $item['nip'])
                    ->first();

                $attributes = [
                    'kelurahan_id' => $kelurahan->id,
                    'nip' => $item['nip'],
                    'name' => $item['name'],
                    'position' => $item['position'],
                    'is_plt' => $item['is_plt'],
                    'level' => $item['level'],
                    'order' => $order++,
                    'source' => 'simpeg',
                    'simpeg_jabatan_id' => $item['simpeg_jabatan_id'],
                    'synced_at' => now(),
                ];

                if ($official) {
                    $official->fill($attributes);
                    if ($official->trashed()) {
                        $official->deleted_at = null;
                    }
                    $official->save();
                } else {
                    $official = Official::create($attributes);
                }

                if (! empty($item['simpeg_jabatan_id'])) {
                    $officialsByJabatanId[$item['simpeg_jabatan_id']] = $official;
                }
                if (! empty($item['simpeg_atasan_id'])) {
                    $atasanMap[$official->id] = $item['simpeg_atasan_id'];
                }
            }

            $deactivated = Official::query()
                ->where('kelurahan_id', $kelurahan->id)
                ->where('source', 'simpeg')
                ->when($activeNips !== [], fn ($q) => $q->whereNotIn('nip', $activeNips))
                ->delete();

            // Susun relasi atasan-bawahan otomatis setelah seluruh pegawai tersimpan
            $syncedOfficials = Official::query()
                ->where('kelurahan_id', $kelurahan->id)
                ->where('source', 'simpeg')
                ->orderBy('level')
                ->orderBy('order')
                ->get();

            $lurah = $syncedOfficials->firstWhere('level', 1);
            $seklur = $syncedOfficials->firstWhere('level', 2);

            foreach ($syncedOfficials as $official) {
                $parentId = null;

                if ($official->level === 2 || $official->level === 3) {
                    $parentId = $lurah?->id;
                } elseif ($official->level >= 4) {
                    $atasanJabatanId = $atasanMap[$official->id] ?? null;
                    if ($atasanJabatanId && isset($officialsByJabatanId[$atasanJabatanId])) {
                        $candidate = $officialsByJabatanId[$atasanJabatanId];
                        if ($candidate->id !== $official->id) {
                            $parentId = $candidate->id;
                        }
                    }
                    $parentId ??= $seklur?->id ?? $lurah?->id;
                }

                if ($official->parent_id !== $parentId) {
                    $official->parent_id = $parentId;
                    $official->save();
                }
            }

            return [
                'synced' => count($items),
                'deactivated' => $deactivated,
                'total_unit' => count($unitRows),
            ];
        } finally {
            $this->tenantContext->set($previousTenant);
        }
    }

    /**
     * Menyinkronkan seluruh kelurahan aktif dengan mengelompokkan request per unit kecamatan.
     *
     * @return array<string, array{synced: int, deactivated: int, total_unit: int}|array{error: string}>
     */
    public function syncAllKelurahans(): array
    {
        $kelurahans = Kelurahan::query()
            ->where('is_active', true)
            ->whereNotNull('simpeg_unit_id')
            ->where('simpeg_unit_id', '!=', '')
            ->orderBy('name')
            ->get();

        $results = [];
        $grouped = $kelurahans->groupBy('simpeg_unit_id');

        foreach ($grouped as $unitId => $group) {
            try {
                $unitRows = $this->fetchByUnit((string) $unitId);
            } catch (SimpegException $e) {
                foreach ($group as $kelurahan) {
                    $results[$kelurahan->slug] = ['error' => $e->getMessage()];
                }

                continue;
            }

            foreach ($group as $kelurahan) {
                try {
                    $results[$kelurahan->slug] = $this->syncForKelurahan($kelurahan, $unitRows);
                } catch (Throwable $e) {
                    $results[$kelurahan->slug] = ['error' => $e->getMessage()];
                }
            }
        }

        return $results;
    }

    /**
     * Menormalkan penulisan jabatan ASN dari API SIMPEG menjadi format baku yang seragam.
     */
    public function normalizePosition(string $raw, ?string $kelurahanKeyword = null): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $raw));
        if ($clean === '') {
            return 'Staf Kelurahan';
        }

        $mandatePrefix = '';
        if (preg_match('/^(Plt|Plh)\.?\s+/iu', $clean, $matches)) {
            $mandatePrefix = ucfirst(mb_strtolower($matches[1])).'. ';
            $clean = trim((string) substr($clean, strlen($matches[0])));
        }

        $clean = trim((string) preg_replace('/\s+(?:Kec\.?|Kecamatan)\b.*$/iu', '', $clean));

        if (preg_match('/^Lurah\b/iu', $clean)) {
            $clean = 'Lurah';
        } elseif (preg_match('/^Sekretaris\s+(?:Lurah|Kelurahan|Kel\.?)\b/iu', $clean)) {
            $clean = 'Sekretaris Kelurahan';
        } else {
            $clean = trim((string) preg_replace('/\s+(?:Pada\s+)?(?:Kantor\s+)?(?:Kel\.?|Kelurahan)\b.*$/iu', '', $clean));

            if (! preg_match('/^(?:Kepala\s+Seksi|Kasi)\b/iu', $clean)) {
                $strippedSection = trim((string) preg_replace('/\s+(?:Pada\s+)?Seksi\b.*$/iu', '', $clean));
                if ($strippedSection !== '') {
                    $clean = $strippedSection;
                }
            }

            $keyword = trim((string) $kelurahanKeyword);
            if ($keyword !== '') {
                $stripped = trim((string) preg_replace('/\s+(?:Pada\s+)?(?:Kantor\s+)?'.preg_quote($keyword, '/').'$/iu', '', $clean));
                if ($stripped !== '') {
                    $clean = $stripped;
                }
            }
        }

        $titled = Str::title(mb_strtolower($clean));
        $titled = (string) preg_replace_callback('/(?<=\s)(Dan|Di|Pada|Atau|Untuk|Serta|Yang|Dari|Ke)(?=\s)/u', function (array $matches): string {
            return mb_strtolower($matches[1]);
        }, $titled);
        $titled = str_replace(
            ['Pemberdayan', 'Pelayanaan', 'Pembengunan', 'Tehnis', 'Pengelolah', 'Kesejahtraan', 'Ketentraman', 'Masayarakat'],
            ['Pemberdayaan', 'Pelayanan', 'Pembangunan', 'Teknis', 'Pengolah', 'Kesejahteraan', 'Ketenteraman', 'Masyarakat'],
            $titled
        );
        $titled = str_replace(
            'Kepala Seksi Pembangunan Pemberdayaan Masyarakat',
            'Kepala Seksi Pembangunan dan Pemberdayaan Masyarakat',
            $titled
        );

        return trim($mandatePrefix.$titled) ?: 'Staf Kelurahan';
    }

    /**
     * Menormalkan penulisan nama pegawai dan gelar akademik dari API SIMPEG.
     */
    public function normalizeName(string $raw): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $raw));
        $clean = trim((string) preg_replace('/\.{2,}/', '.', $clean));
        if ($clean === '') {
            return '';
        }

        // Sisipkan koma jika gelar menempel di akhir nama tanpa koma (mis. "NAMA.SE", "NAMA S.IP.", "NAMA S. Ak")
        if (! str_contains($clean, ',')) {
            $clean = (string) preg_replace(
                '/^(.+?)(?:\s+|\.)((?:(?:S\.\s*[A-Za-z.]+|SE\.?|SH\.?|SP\.?|ST\.?|M\.\s*[A-Za-z.]+|MM\.?|A\.?\s*Md(?:\.[A-Za-z.]+)?|AMK\.?|Ns\.?)(?:\s+(?:S\.\s*[A-Za-z.]+|M\.\s*[A-Za-z.]+|MM\.?|A\.?\s*Md(?:\.[A-Za-z.]+)?|AMK\.?|Ns\.?))*))$/iu',
                '$1, $2',
                $clean
            );
        }

        $segments = array_values(array_filter(array_map('trim', explode(',', $clean)), fn (string $s): bool => $s !== ''));
        $rawName = array_shift($segments) ?? '';

        // Pisahkan inisial atau singkatan gelar depan yang menempel pada kata berikutnya (mis. "A.OJA", "Hj.andi")
        $rawName = (string) preg_replace('/\b(Muh|Drs|Dra|Dr|Ir|Hj|St|Abd|Mhd|[A-Za-z])\.([A-Za-z]{2,})/iu', '$1. $2', $rawName);

        // Hapus titik nyasar di akhir kata nama lengkap (> 2 huruf, kecuali singkatan baku)
        $abbreviations = ['muh', 'st', 'drs', 'dra', 'dr', 'ir', 'hj', 'is', 'abd', 'mhd'];
        $words = preg_split('/\s+/', trim($rawName)) ?: [];
        $normalizedWords = [];
        foreach ($words as $word) {
            if (preg_match('/^([A-Za-z]{3,})\.$/u', $word, $match)) {
                if (! in_array(mb_strtolower($match[1]), $abbreviations, true)) {
                    $word = $match[1];
                }
            }
            $normalizedWords[] = $this->formatNameWord($word);
        }
        $formattedName = implode(' ', array_filter($normalizedWords, fn (string $w): bool => $w !== ''));

        if ($segments === []) {
            return $formattedName;
        }

        $degreeMap = [
            'se' => 'S.E.',
            'sh' => 'S.H.',
            'sp' => 'S.P.',
            'st' => 'S.T.',
            'sip' => 'S.IP.',
            'ssos' => 'S.Sos.',
            'sstp' => 'S.STP.',
            'spd' => 'S.Pd.',
            'spdi' => 'S.Pd.I.',
            'spsi' => 'S.Psi.',
            'sap' => 'S.AP.',
            'skep' => 'S.Kep.',
            'skepns' => 'S.Kep., Ns.',
            'ns' => 'Ns.',
            'skom' => 'S.Kom.',
            'skm' => 'S.KM.',
            'sag' => 'S.Ag.',
            'spi' => 'S.Pi.',
            'spt' => 'S.Pt.',
            'ssi' => 'S.Si.',
            'sak' => 'S.Ak.',
            'san' => 'S.AN.',
            'skomi' => 'S.Kom.I.',
            'sipust' => 'S.I.Pust.',
            'strp' => 'S.Tr.P.',
            'strip' => 'S.Tr.IP.',
            'mm' => 'M.M.',
            'msi' => 'M.Si.',
            'mh' => 'M.H.',
            'mpd' => 'M.Pd.',
            'map' => 'M.A.P.',
            'madmkp' => 'M.Adm.KP.',
            'ap' => 'AP.',
            'amd' => 'A.Md.',
            'amdkep' => 'A.Md.Kep.',
            'amdkom' => 'A.Md.Kom.',
            'amk' => 'AMK.',
            'km' => 'KM.',
        ];

        $formattedDegrees = [];
        foreach ($segments as $segment) {
            $compactKey = mb_strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $segment));
            if ($compactKey !== '' && isset($degreeMap[$compactKey])) {
                $formattedDegrees[] = $degreeMap[$compactKey];

                continue;
            }

            // Pecah beberapa gelar yang dipisahkan spasi atau titik tanpa koma (mis. "S.Pd M.Si", "S.Pi.M.Si", "AP.MH")
            $subParts = preg_split('/(?:\s+|\.)(?=(?:S\.|M\.|A\.?Md|Ns\b|AMK\b|SE\b|SH\b|SP\b|ST\b|MM\b|MH\b))/iu', trim($segment)) ?: [];
            if (count($subParts) > 1) {
                foreach ($subParts as $subPart) {
                    $subKey = mb_strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $subPart));
                    $formattedDegrees[] = ($subKey !== '' && isset($degreeMap[$subKey]))
                        ? $degreeMap[$subKey]
                        : trim($subPart);
                }
            } else {
                $formattedDegrees[] = trim($segment);
            }
        }

        return $formattedName.', '.implode(', ', $formattedDegrees);
    }

    private function formatNameWord(string $word): string
    {
        if ($word === '') {
            return '';
        }

        // Pertahankan inisial murni tanpa vokal seperti "GS"
        if (preg_match('/^[A-Z]{2,3}$/', $word) && ! preg_match('/[AEIOU]/', $word)) {
            return $word;
        }

        $lower = mb_strtolower($word);

        return mb_strtoupper(mb_substr($lower, 0, 1)).mb_substr($lower, 1);
    }

    /**
     * Menormalkan penulisan pangkat dan golongan ASN (mengubah "Tk. 1" menjadi "Tk. I").
     */
    public function normalizeRank(?string $pangkatNama, ?string $pangkatGol): ?string
    {
        $nama = trim((string) preg_replace('/\s+/', ' ', (string) $pangkatNama));
        $gol = trim((string) preg_replace('/\s+/', ' ', (string) $pangkatGol));

        if ($nama !== '') {
            $nama = (string) preg_replace('/\bTk\.?\s*1\b/iu', 'Tk. I', $nama);
        }

        return implode(', ', array_values(array_filter([$nama, $gol], fn (string $v): bool => $v !== ''))) ?: null;
    }
}
