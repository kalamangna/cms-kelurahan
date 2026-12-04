# Changelog

Seluruh perubahan penting pada proyek **CMS Kelurahan Kabupaten Sinjai** dicatat dalam berkas ini mengikuti format [Keep a Changelog](https://keepachangelog.com/id-ID/1.0.0/).

## [1.0.0] - 2026-12-04

### Fitur
- **Arsitektur Multi-Tenant 13 Subdomain**: Menambahkan tabel `kelurahans`, seeder 13 kelurahan Kabupaten Sinjai (`KelurahanSeeder`), middleware `ResolveKelurahan`, `TenantContext`, trait `BelongsToKelurahan`, isolasi cache & direktori berkas per kelurahan, serta integrasi Filament Tenancy untuk `super_admin` dan `admin_kelurahan`.
- **Domain Kelurahan & Direktori Wilayah**: Mengubah domain wilayah dan potensi menjadi `Lingkungan` dan `KelurahanPotential`, serta menambahkan direktori publik **Lingkungan, RW, dan RT** beserta kontrol privasi kontak (`show_public_contacts`) di halaman `/profil`.
- **Integrasi Manual API Pegawai SIMPEG**: Menambahkan `SimpegService`, command `simpeg:sync`, tombol **Sinkronkan SIMPEG** di Filament, serta penyimpanan `officials.nik` terenkripsi (`$hidden`) untuk pengisian otomatis penanda tangan TTE BSrE.
- **Persuratan Kelurahan & TTE BSrE**: Memperbarui kop surat 3 tingkat (`PEMERINTAH KABUPATEN SINJAI`, `KECAMATAN ...`, `KELURAHAN ...`), spesimen TTE ASN dengan Pangkat/Golongan, NIP, dan mandat (`Plt.` / `a.n. Lurah`), penomoran `{kode_kelurahan}`, serta 16 preset surat standar kelurahan.
- **Buku Register & Rekap Surat Keluar**: Menambahkan ekspor laporan PDF dan Excel (`LetterRegisterExportService`) dengan filter periode, jenis layanan, dan status TTE pada halaman admin Permohonan Layanan.
- **Provisioning & Dokumentasi Produksi**: Menambahkan command `kelurahan:init` untuk inisialisasi kelurahan secara idempotent dan panduan VirtualHost Apache 13 subdomain di `docs/DEPLOYMENT_APACHE.md`.

### Dihapus
- Menghapus modul APBDes (`BudgetCategory`, `BudgetRealization`, `APBDesController`, `/apbdes`) dan integrasi Siskeudes (`SiskeudesService`, `SyncSiskeudesCommand`).
