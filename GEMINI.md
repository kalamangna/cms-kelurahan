# GEMINI.md

Panduan bagi agen AI dalam mengembangkan dan memelihara repositori **CMS Kelurahan Kabupaten Sinjai** (`cms-kelurahan`).

## Gambaran Proyek

Portal resmi dan layanan administrasi kelurahan multi-tenant (1 aplikasi Laravel 12 + Filament v4, 1 basis data, melayani 13 subdomain `*.sinjaikab.go.id`) di server Pemerintah Kabupaten Sinjai.

## Arsitektur Inti

- **Multi-Tenancy (`Kelurahan`)**:
  - Middleware `ResolveKelurahan` membaca `request()->getHost()` dan mengikat entitas `Kelurahan` aktif ke singleton `App\Services\TenantContext`.
  - Seluruh model domain memakai trait `App\Traits\BelongsToKelurahan` (global scope `kelurahan_id` dan auto-assignment saat create).
  - Panel admin Filament menggunakan `->tenant(Kelurahan::class, slugAttribute: 'slug')` dan `SyncFilamentTenantContext`.
  - Seluruh `Cache::remember` wajib menggunakan `app(TenantContext::class)->cacheKey(...)`.
- **Domain Kelurahan**:
  - Wilayah menggunakan `Lingkungan` (`lingkungans`, termasuk `rt_rw_directory` dan `show_public_contacts`), `Family`, dan `Citizen`.
  - Potensi menggunakan `KelurahanPotential` (`kelurahan_potentials`).
  - Modul keuangan desa (APBDes & Siskeudes) tidak digunakan pada aplikasi kelurahan.
- **Integrasi SIMPEG (Manual)**:
  - `App\Services\SimpegService` menarik pegawai dari `get_pegawai?unit_id=<kode_kecamatan>` lalu memfilter berdasarkan kata kunci kelurahan.
  - Sinkronisasi berjalan manual lewat tombol **Sinkronkan SIMPEG** di `ListOfficials` atau command `php artisan simpeg:sync` (tanpa cron otomatis).
  - `officials.nik` disimpan terenkripsi (`encrypted` cast + `$hidden`) khusus untuk auto-fill TTE BSrE dan dilarang ditampilkan di halaman publik.
- **Persuratan & Bridge TTE BSrE**:
  - `BsreService` terhubung ke Bridge TTE Pemkab Sinjai (`https://tte.sinjaikab.go.id/bridge`) dengan `tampilan=invisible`.
  - `LetterDocumentService` merender kop kelurahan 3 tingkat, spesimen TTE ASN (Mandat, Jabatan, Nama, Pangkat/Golongan, NIP), dan menyimpan snapshot `signer_nip`, `signer_rank`, `signer_mandate`.
  - `LetterTemplatePresets` menyediakan 16 layanan standar kelurahan dan `LetterRegisterExportService` mengekspor Buku Register & Rekap Surat Keluar (PDF & `.xlsx`).
- **RBAC**:
  - `super_admin` (Diskominfo, akses seluruh 13 kelurahan) dan `admin_kelurahan` (terkunci pada kelurahannya masing-masing, langsung memproses dan menandatangani TTE).

## Perintah Penting

```bash
php artisan migrate:fresh --seed
php artisan kelurahan:init --all
php artisan simpeg:sync
./vendor/bin/pint
php -d memory_limit=512M vendor/bin/phpunit
```
