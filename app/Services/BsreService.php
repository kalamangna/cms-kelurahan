<?php

namespace App\Services;

use App\Exceptions\BsreException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class BsreService
{
    /**
     * Kirim berkas PDF ke API BSrE e-Sign v1 untuk ditandatangani secara elektronik.
     *
     * @return array{pdf_binary: string, is_mock: bool}
     */
    public function signPdf(
        string $absolutePdfPath,
        string $nik,
        string $passphrase
    ): array {
        $cleanNik = preg_replace('/\D/', '', $nik);
        if (strlen($cleanNik) !== 16) {
            throw new BsreException('NIK penanda tangan harus tepat 16 digit.');
        }

        if (trim($passphrase) === '') {
            throw new BsreException('Passphrase TTE wajib diisi.');
        }

        if (! is_file($absolutePdfPath) || ! is_readable($absolutePdfPath)) {
            throw new BsreException('Berkas draf PDF tidak ditemukan.');
        }

        $pdfBinary = file_get_contents($absolutePdfPath);
        if ($pdfBinary === false || ! str_starts_with($pdfBinary, '%PDF')) {
            throw new BsreException('Format berkas draf PDF tidak valid.');
        }

        if (config('bsre.mock')) {
            if (trim($passphrase) === 'invalid') {
                throw new BsreException('Simulasi BSrE: Passphrase tidak sesuai.');
            }

            return [
                'pdf_binary' => $pdfBinary,
                'is_mock' => true,
            ];
        }

        $baseUrl = rtrim((string) config('bsre.base_url'), '/');
        $username = (string) config('bsre.username');
        $password = (string) config('bsre.password');

        if ($baseUrl === '' || $username === '' || $password === '') {
            throw new BsreException('Konfigurasi API BSrE belum lengkap di berkas lingkungan.');
        }

        $endpoint = $baseUrl.'/api/sign/pdf';
        $timeout = max(10, (int) config('bsre.timeout', 60));
        $verifySsl = (bool) config('bsre.verify_ssl', true);

        try {
            $response = Http::withBasicAuth($username, $password)
                ->connectTimeout(min(10, $timeout))
                ->timeout($timeout)
                ->withOptions(['verify' => $verifySsl])
                ->attach('file', $pdfBinary, basename($absolutePdfPath), ['Content-Type' => 'application/pdf'])
                ->post($endpoint, [
                    'nik' => $cleanNik,
                    'passphrase' => $passphrase,
                    'tampilan' => 'invisible',
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Server BSrE tidak merespons atau timeout.', [
                'message' => $e->getMessage(),
            ]);

            throw new BsreException(
                'Server BSrE tidak merespons atau melebihi batas waktu. Coba lagi nanti atau cetak PDF untuk tanda tangan manual.',
                previous: $e,
                isServerUnavailable: true,
            );
        } catch (Throwable $e) {
            Log::warning('Koneksi ke server BSrE gagal.', [
                'message' => $e->getMessage(),
            ]);

            throw new BsreException(
                'Gagal terhubung ke server BSrE. Periksa koneksi jaringan atau cetak PDF untuk tanda tangan manual.',
                previous: $e,
                isServerUnavailable: true,
            );
        }

        $body = $response->body();

        if (! $response->successful() || ! str_starts_with($body, '%PDF')) {
            $status = $response->status();
            $isUnavailable = $status >= 500 || ($response->successful() && ! str_starts_with($body, '%PDF'));
            $errorDetail = $this->extractSafeErrorMessage($body, $status, $isUnavailable);

            Log::warning('Permintaan tanda tangan BSrE ditolak.', [
                'status' => $status,
                'detail' => $errorDetail,
            ]);

            throw new BsreException($errorDetail, isServerUnavailable: $isUnavailable);
        }

        return [
            'pdf_binary' => $body,
            'is_mock' => false,
        ];
    }

    /**
     * Periksa status sertifikat penanda tangan pada API BSrE.
     *
     * @return array{registered: bool, status: string, message: string}
     */
    public function checkUserStatus(string $nik): array
    {
        $cleanNik = preg_replace('/\D/', '', $nik);
        if (strlen($cleanNik) !== 16) {
            throw new BsreException('NIK harus tepat 16 digit.');
        }

        if (config('bsre.mock')) {
            return [
                'registered' => true,
                'status' => 'ACTIVE',
                'message' => 'Simulasi BSrE: Sertifikat elektronik aktif.',
            ];
        }

        $baseUrl = rtrim((string) config('bsre.base_url'), '/');
        $username = (string) config('bsre.username');
        $password = (string) config('bsre.password');

        if ($baseUrl === '' || $username === '' || $password === '') {
            throw new BsreException('Konfigurasi API BSrE belum lengkap.');
        }

        try {
            $response = Http::withBasicAuth($username, $password)
                ->connectTimeout(10)
                ->timeout(max(10, (int) config('bsre.timeout', 60)))
                ->withOptions(['verify' => (bool) config('bsre.verify_ssl', true)])
                ->get($baseUrl.'/api/user/status/'.$cleanNik);
        } catch (Throwable $e) {
            throw new BsreException(
                'Server BSrE sedang tidak merespons. Coba periksa status sertifikat beberapa saat lagi.',
                previous: $e,
                isServerUnavailable: true,
            );
        }

        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            $status = $response->status();
            $isUnavailable = $status >= 500 || ($response->successful() && ! is_array($json));

            throw new BsreException(
                $this->extractSafeErrorMessage($response->body(), $status, $isUnavailable),
                isServerUnavailable: $isUnavailable,
            );
        }

        $status = strtoupper((string) ($json['status'] ?? $json['data']['status'] ?? 'UNKNOWN'));

        return [
            'registered' => in_array($status, ['ACTIVE', 'ISSUE', 'VALID'], true),
            'status' => $status,
            'message' => (string) ($json['message'] ?? 'Status sertifikat diterima.'),
        ];
    }

    private function extractSafeErrorMessage(string $body, int $status, bool $isUnavailable = false): string
    {
        if ($isUnavailable) {
            return $status >= 500
                ? "Server BSrE sedang gangguan (kode {$status}). Coba lagi nanti atau cetak PDF untuk tanda tangan manual."
                : 'Respons server BSrE tidak valid (kemungkinan sedang pemeliharaan). Coba lagi nanti atau cetak PDF untuk tanda tangan manual.';
        }

        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $message = $decoded['error'] ?? $decoded['message'] ?? null;
            if (is_string($message) && trim($message) !== '') {
                return 'Penandatanganan BSrE gagal: '.trim($message);
            }
        }

        if ($status === 401 || $status === 403) {
            return 'Autentikasi server BSrE ditolak. Periksa kredensial aplikasi.';
        }

        $trimmedBody = ltrim($body);
        if ($trimmedBody !== '' && ! str_starts_with($trimmedBody, '<')) {
            $plainText = trim(strip_tags($trimmedBody));
            if ($plainText !== '') {
                return 'Penandatanganan BSrE gagal: '.mb_substr($plainText, 0, 200);
            }
        }

        return 'Penandatanganan BSrE gagal diproses dengan kode '.$status.'.';
    }
}
