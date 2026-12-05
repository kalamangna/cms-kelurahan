# Changelog

Seluruh perubahan penting pada proyek **CMS Kelurahan Kabupaten Sinjai** dicatat dalam berkas ini mengikuti format [Keep a Changelog](https://keepachangelog.com/id-ID/1.0.0/).

## [1.0.7] - 2026-12-05

### Perbaikan
- Merapikan label tab `Tampilan & Tema` menjadi `Tema` dan label warna `Royal Blue Bawaan` menjadi `Royal Blue` pada `ManageSettings`.

## [1.0.6] - 2026-12-05

### Perbaikan
- Menyeragamkan tata letak card form pada 17 berkas Filament (membungkus form polos dengan `Section::make(...)->columnSpanFull()`, menambahkan `->columnSpanFull()` pada `LingkunganForm` dan `StatisticCategoryForm`, serta menonaktifkan card bersarang di dalam `Tabs` menggunakan `->contained(false)` pada `CitizenForm`, `FamilyForm`, `ServiceRequestForm`, dan `ServiceForm`).

## [1.0.5] - 2026-12-05

### Perbaikan
- Mengubah warna primer bawaan website publik (`resources/css/app.css`, `SettingSeeder`, `DefaultDataSeeder`, `InitKelurahanCommand`) dan panel admin Filament (`AdminPanelProvider`, `ManageSettings`) menjadi Royal Blue (`#3b82f6`) sebagai pembeda identitas visual dari CMS Desa.

## [1.0.4] - 2026-12-05

### Perbaikan
- Menambahkan normalisasi nama pegawai UPPERCASE beserta gelar akademik baku, penulisan pangkat `Tk. I` (Romawi), serta tampilan NIP 18 digit berformat BKN (`8-6-1-3`) pada `/aparatur`.
- Menghapus field `eselon` dan `nik` dari `OfficialForm` serta menghentikan penyimpanan keduanya pada sinkronisasi SIMPEG sehingga NIK penanda tangan dikelola khusus di `Pengaturan → Surat dan TTE`.
- Menghapus dropdown manual Pejabat Penanda Tangan (`tte_default_signer_official_id`) sehingga penanda tangan TTE otomatis diarahkan ke Lurah aktif (`level = 1`).

## [1.0.3] - 2026-12-05

### Perbaikan
- Menambahkan `->defaultKeySort(false)` pada `TopLocationsTableWidget` dan `TopPagesTableWidget` untuk mengatasi error MySQL 8 `only_full_group_by` pada kolom `visitor_logs.id`.
- Membersihkan seluruh sisa label, judul halaman, placeholder, dan teks bantuan `Desa` pada 17 berkas Filament menjadi `Kelurahan`.
- Menghapus pengaturan switch dan posisi Widget Aksesibilitas Sinjai (`enable_a11y_widget`, `a11y_widget_position`) sehingga widget dimuat statis di posisi `bottom-left`.
- Menghapus input `Tahun Mulai Jabatan` dan `Tahun Akhir Jabatan` (`village_period_start`, `village_period_end`) dari `ManageSettings` serta tampilan atau ekspor periode jabatan pada halaman `/aparatur`.

## [1.0.2] - 2026-12-05

### Perbaikan
- Memperbaiki `TelegramHelper::getAppName()` agar footer notifikasi Telegram menampilkan nama kelurahan aktif berdasarkan `Filament::getTenant()` atau `TenantContext` dengan awalan `Kelurahan`, alih-alih selalu menampilkan `Desa Alehanuae`.

## [1.0.1] - 2026-12-05

### Perbaikan
- Memperbaiki deteksi tenant pada halaman `/admin/login` dengan menambahkan middleware `ResolveKelurahan` di `AdminPanelProvider` serta mengubah subheading login menjadi `Pemerintah Kelurahan ...`.
- Menyembunyikan dropdown pemilih kelurahan (`tenantMenu`) bagi peran `admin_kelurahan` agar hanya tampil untuk `super_admin`, serta memindahkan menu `Lingkungan` kembali ke grup navigasi `Master`.
- Membersihkan seluruh sisa label `Desa` dan `Pemerintah Desa` pada 20 berkas tampilan Blade publik dan templat PDF menjadi `Kelurahan`.
- Menyempurnakan normalisasi jabatan ASN SIMPEG pada `SimpegService::normalizePosition()` (penyeragaman `Lurah`, `Sekretaris Kelurahan`, penghapusan akhiran kecamatan/kelurahan/`Kantor`, penghapusan akhiran `Seksi` pada jabatan pelaksana, kata hubung huruf kecil, serta perbaikan typo `Pemberdayan`, `Pelayanaan`, dan `Pembengunan`).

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
