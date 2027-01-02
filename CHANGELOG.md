# Changelog

Seluruh perubahan penting pada proyek **CMS Kelurahan Kabupaten Sinjai** dicatat dalam berkas ini mengikuti format [Keep a Changelog](https://keepachangelog.com/id-ID/1.0.0/).

## [1.12.2] - 2027-01-02

### Ditambahkan
- **Parameter Telemetri Ringan (`TelemetryController`)**: Tambahkan query `?light=1` pada `GET /api/v1/internal/telemetry` untuk melewati pengecekan cadangan Google Drive dan mengembalikan `backup: null`.

## [1.12.1] - 2027-01-02

### Ditambahkan
- **Metadata Statis Kelurahan di JSON (`database/data/spatial.json`)**: Satukan `adm4_code`, `domain`, `simpeg_unit_id`, dan `simpeg_keyword` untuk `13/13` kelurahan ke satu berkas JSON (`20 KB`).

### Diubah
- **Sumber Data Statis (`PublicWidgetService`, `KelurahanSeeder`)**: Hapus peta duplikat `SINJAI_ADM4_BY_DISTRICT_VILLAGE` dan array PHP kelurahan, lalu baca langsung dari `database/data/spatial.json`.
- **Halaman Berita (`posts/index`)**: Selaraskan perbaikan aksesibilitas dan microcopy dengan `cms-kecamatan` (kontras dark mode `dark:text-primary-400`, `text-white` pada kartu pengumuman, `focus-visible:ring-2`, `min-h-11`, `aria-current="page"`, `tabular-nums`, placeholder pencarian, teks tautan `Baca berita`/`Baca selengkapnya`, dan deskripsi empty state).

### Diperbaiki
- **Hitungan `Semua Berita` (`posts/index`)**: Ganti `$posts->total()` menjadi `$categories->sum('posts_count')` agar jumlah total tidak menyusut saat kategori difilter.

## [1.12.0] - 2027-01-02

### Ditambahkan
- **Pemisahan Token Transfer Pegawai (`VerifyOfficialTransferToken`, `bootstrap/app`, `routes/api`, `config/services`, `.env.example`)**: Pindahkan rute `POST /api/v1/internal/officials/transfer` dan `/revoke` ke middleware `official_transfer.auth` memakai `OFFICIAL_TRANSFER_TOKEN` (tetap fallback sementara ke `MONITORING_API_KEY` sebelum token khusus dipasang di server).
- **Berkas Data Spasial & Auto-Fill (`database/data/spatial.json`, `InitKelurahanCommand`)**: Simpan GeoJSON batas wilayah, koordinat titik pusat, luas wilayah, dan kode pos terverifikasi `13/13` kelurahan dalam satu berkas JSON kompak (`18,7 KB`), lalu isi otomatis nilai yang masih kosong saat menjalankan `kelurahan:init`.
- **Pimpinan Kelurahan di Telemetri (`TelemetryController`)**: Sertakan field non-breaking `head_official` (`name`, `position` dari `Official` level 1) pada `GET /api/v1/internal/telemetry` untuk sinkronisasi direktori kecamatan.

### Diubah
- **Pengelolaan Lingkungan (`LingkunganForm`, `LingkungansTable`)**: Hapus input `geojson` dari formulir admin, tetap izinkan admin kelurahan mengelola data lingkungan, tambahkan validasi `maxLength(120)` serta `integer()->minValue(0)` pada jumlah RW/RT, urutkan nama secara bawaan, dan ringkas kueri status GeoJSON serta jumlah warga.

### Diperbaiki
- **Penghapusan Jabatan Kepala Lingkungan (`Lingkungan`)**: Perbaiki `removeSyncedHeadOfficial()` agar menerima jabatan lama (`?string $oldPosition`) dan gunakan helper `formatHeadPosition()`.

## [1.11.13] - 2027-01-02

### Diubah
- **Nama Tab Admin (`ManageProfile`, `ManageSettings`)**: Ubah tab `Karakteristik & Wilayah` menjadi `Karakteristik Wilayah`, ubah `Pemerintahan` menjadi `Sambutan Lurah`, serta seragamkan `Kontak & Alamat` dan `Surat & TTE`.

## [1.11.12] - 2027-01-02

### Diubah
- **Filter Statistik Pengunjung (`TrackVisitor`)**: Saring User-Agent `webmonsinjai` dan `httpx` agar ping pemantauan serta pemindai otomatis tidak mencemari tabel `visitor_logs`.
- **Tautan PPID Induk (`layouts/app`, `pages/ppid`)**: Arahkan tautan `PPID Sinjai` langsung ke `https://ppidkab.sinjaikab.go.id/` tanpa membaca key `ppid_parent_portal_url` dan `ppid_parent_portal_label`.

### Dihapus
- **Kode & Key Usang (`ManageSettings`, `InitKelurahanCommand`, `SettingSeeder`, `routes/web`)**: Hapus `unset($data['tte_default_signer_official_id'])`, penghapusan `userway_widget_id`, entri bawaan `village_area_unit`, serta referensi tabel `village_potentials` di rute `/init`.

## [1.11.11] - 2027-01-02

### Diubah
- **Satuan Luas Wilayah (`ManageProfile`, `InitKelurahanCommand`, `SettingSeeder`, `home`, `pages/profil`)**: Tetapkan satuan luas wilayah menjadi `km²`, hapus dropdown `village_area_unit`, tambah validasi angka desimal dan konversi titik ke koma saat simpan, serta samakan default inisialisasi dan seeder ke `km²`.

## [1.11.10] - 2027-01-01

### Ditambahkan
- **Penjadwalan Sinkronisasi SIMPEG (`routes/console`)**: Jadwalkan `simpeg:sync` bulanan setiap tanggal 1 pukul `05:15` dengan `withoutOverlapping()`.

### Diubah
- **Pengaturan Admin (`ManageSettings`)**: Kunci seluruh field tab `Identitas Kelurahan` khusus `super_admin` (`disabled` dan `dehydrated(false)`), hapus tab `Integrasi SIMPEG` (data tetap dibaca `SimpegService` dari tabel `kelurahans`), serta hapus input `ppid_parent_portal_label` dan `ppid_parent_portal_url`.
- **Halaman PPID (`pages/ppid`)**: Samakan fallback tombol portal PPID induk ke `https://ppidkab.sinjaikab.go.id/` (`PPID Sinjai`).

## [1.11.9] - 2027-01-01

### Ditambahkan
- **Helper Media Sosial (`SocialLinkHelper`)**: Pusatkan daftar platform media sosial (`Facebook`, `Instagram`, `YouTube`, `TikTok`), validasi URL `http`/`https`, ikon, dan kelas warna brand untuk footer, halaman `/kontak`, serta JSON-LD `sameAs`.

### Diubah
- **Footer & Halaman Kontak (`layouts/app`, `kontak`)**: Sembunyikan ikon media sosial yang belum diatur pada footer, tampilkan kanal aktif lewat `@foreach` dengan `flex-wrap`, fokus keyboard `focus-visible:ring-2`, `aria-label` menyebut nama kelurahan dan `(buka di tab baru)`, warna ikon `text-slate-200` dengan hover warna brand resmi, serta hapus `mb-6` pada `<address>` saat tidak ada kanal aktif.
- **Validasi Tautan Media Sosial (`ManageSettings`)**: Tambah validasi `->url()->rule('url:http,https')->maxLength(255)` pada input Facebook, Instagram, YouTube, dan TikTok.

## [1.11.8] - 2027-01-01

### Diubah
- **Petunjuk Alamat Fasilitas Umum (`PublicFacilityForm`)**: Tambah placeholder generik `Jalan Merdeka No. 1, Lingkungan Tengah` dan teks bantu agar admin cukup mengisi jalan dan lingkungan tanpa mengulang nama kelurahan, kecamatan, kabupaten, atau kode pos.

## [1.11.7] - 2027-01-01

### Diperbaiki
- **Koordinat Peta Kontak (`AppServiceProvider`)**: Kirim `$office_facility` ke `pages.kontak` (sebelumnya hanya ke `layouts.app`) agar peta interaktif tampil meski `village_latitude`/`village_longitude` kosong.
- **Prioritas Kantor Kelurahan (`AppServiceProvider`)**: Prioritaskan fasilitas bernama `kantor kelurahan` pada cache `office_facility_coords` agar pin tidak mengarah ke kantor instansi lain.
- **URL `hasMap` JSON-LD (`layouts/app`)**: Render URL Google Maps memakai `json_encode` agar query string tidak berubah menjadi `&amp;`.

## [1.11.6] - 2027-01-01

### Ditambahkan
- **Helper Format Alamat (`AddressHelper`, `AddressHelperTest`)**: Pusatkan format alamat singkat (`formatShort`) untuk kop PDF dan format wilayah serta kode pos (`formatRegion`) untuk footer dan halaman kontak dengan default awalan `Kelurahan`.

### Diubah
- **Top Bar & Footer (`layouts/app`)**: Ganti alamat pada top bar menjadi tautan email (`mailto:`) dan telepon (`tel:`), pindahkan alamat lengkap dua baris ke kolom kiri footer tanpa deskripsi berulang di bawah logo, ubah judul nama kelurahan menjadi `<h2>`, dan ubah email serta telepon di kolom Kontak Kami menjadi tautan ramah sentuh (`min-h-10 sm:min-h-0`).
- **Peta & Halaman Kontak (`kontak`)**: Ganti iframe Google Maps menjadi Leaflet + OpenStreetMap dengan koordinat `$office_facility`, pin SVG dinamis, dark mode khusus tile, fallback saat peta gagal dimuat atau koordinat kosong, serta tombol sejajar **Buka Peta**/**Cari Lokasi** dan **Petunjuk Arah** ke Google Maps. Tampilkan alamat dua baris dalam `<address>`, sembunyikan kanal media sosial yang belum diatur, tambah `sr-only` pada tautan eksternal, naikkan kontras label ke `text-slate-600`, dan rapikan teks hero serta empty state.
- **Kop PDF Statistik (`statistics/index`)**: Sertakan kode pos lewat `AddressHelper::formatShort`.

### Diperbaiki
- **JSON-LD & Validasi Kontak (`layouts/app`, `kontak`)**: Arahkan `hasMap` dan `geo` ke koordinat `$office_facility` tanpa duplikasi awalan `Kabupaten Kabupaten`, bersihkan `name` pada JSON-LD dengan `$mapOfficeTitle`, konsistenkan cek `postalCode` memakai `trim() !== ''`, validasi tautan `mailto:` dengan `FILTER_VALIDATE_EMAIL`, dan cek `$waNumber !== ''` sebelum membuat tautan `wa.me`.

## [1.11.5] - 2027-01-01

### Diubah
- **Format Kode Pos (`layouts/app`, `service-letter`)**: Tampilkan kode pos dengan label `Kode Pos` pada footer dan kop surat PDF, sama seperti halaman kontak.

## [1.11.4] - 2027-01-01

### Diperbaiki
- **Contoh Isian Alamat dan Kode Pos (`ManageSettings`)**: Ganti placeholder `Alamat Kantor` dan `Kode Pos` dengan contoh generik, karena placeholder lama memuat alamat dan kode pos nyata satu wilayah.

## [1.11.3] - 2027-01-01

### Diubah
- **Petunjuk Alamat Kantor (`ManageSettings`)**: Tambah teks bantu pada kolom `Alamat Kantor` yang meminta admin mengisi jalan dan lingkungan saja. Admin mengatur nama kelurahan, kecamatan, dan kabupaten di tab `Identitas Kelurahan`.

## [1.11.2] - 2027-01-01

### Ditambahkan
- **Field Kode Pos (`ManageSettings`, `kontak`, `layouts/app`, `service-letter`)**: Tambah input opsional `village_postal_code` (`Kode Pos`, validasi `digits:5`, `inputmode="numeric"`) pada tab `Kontak & Lokasi`, serta tampilkan di halaman kontak, footer, kop surat PDF, dan JSON-LD `PostalAddress.postalCode` saat terisi.

## [1.11.1] - 2027-01-01

### Diubah
- **Penyeragaman Copy & Format Notifikasi Telegram (`AppServiceProvider`, `bootstrap/app.php`, `HasTelegramNotification`, `TelegramHelper`)**: Ganti baris emoji saja dengan label singkat (`Pengguna:`, `Peran:`, `IP:`, `Perangkat:`, `Akun:`, `Oleh:`, `Jenis:`, `Lokasi:`, `Pesan:`, `Alamat:`, `Dihapus:`, `Tersimpan:`, `Berkas:`, `Ukuran:`); format slug peran dengan `Str::headline()`; seragamkan judul (`BERHASIL MASUK`, `GAGAL MASUK`, `AKUN BARU`, `AKUN DIHAPUS`, `GANGGUAN SISTEM`, `PEMBERSIHAN BERHASIL`, `BACKUP BERHASIL`, `Lokal`); sesuaikan zona waktu footer dengan `config('app.timezone')`.

### Diperbaiki
- **Keamanan HTML, Cooldown, & Privasi Telegram (`AppServiceProvider`, `bootstrap/app.php`, `SystemMonitorNotification`, `HasTelegramNotification`)**: Tambahkan `shouldNotifyForException()` (cooldown lock file `300` detik) seperti `cms-desa`; escape seluruh nilai dinamis, judul, dan exception backup dengan `e()`; ganti `substr()` dengan `mb_substr()`; strip karakter kontrol `\x00-\x1F`/`\x7F` dari username `login_failed`; ganti `request()->fullUrl()` dengan `request()->url()`; tambah cooldown `login_failed` per IP (`180` detik via `Cache::add()`); catat kegagalan kirim Telegram dengan `Log::warning()`.

## [1.11.0] - 2027-01-01

### Ditambahkan
- **Ekspor CSV & JSON Audit Log (`ListAuditLogs`, `AuditLogResource`)**: Tambah tombol header `Ekspor` (`Unduh CSV`, `Unduh JSON`) khusus `super_admin` yang mengikuti filter dan pencarian aktif, memakai stream `cursor()`, BOM UTF-8, sanitasi formula CSV (melewati `'-'` tunggal), snapshot `$maxId`, notifikasi `Data ekspor kosong`, dan log audit `exported_audit_log` (`Ekspor Audit`).
- **Filter & Retensi Audit Log (`AuditLog`, `AuditLogResource`)**: Tambah trait `Prunable` (`RETENTION_DAYS = 180`), keterangan `Riwayat 180 hari terakhir.`, label zona waktu (`Waktu (WIB)`/`WITA`/`WIT`), serta filter `Pengguna`, `Aksi`, dan `Rentang Tanggal` lengkap dengan indikator tanggal bahasa Indonesia.
- **Cakupan & Keamanan Audit (`Setting`, `Official`, `Service`, `AppServiceProvider`, `Auditable`)**: Pasang trait `Auditable` pada `Setting`, `Official`, dan `Service`; abaikan `nip` pada `Auditable`; sensor nilai `Setting` sensitif (`[disembunyikan]`); catat percobaan `login_failed` (`Gagal Masuk`) tanpa karakter kontrol `\x00-\x1F`/`\x7F`; tambahkan `Log::warning()` pada kegagalan tulis log.

### Diubah
- **Penyederhanaan Tabel & Copy Audit Log (`AuditLogResource`, `Auditable`, `LetterDocumentService`, `ServiceRecapPdfService`, `AppServiceProvider`)**: Hapus modal detail beserta `detail.blade.php`; tampilkan `Alamat IP` (`FontFamily::Mono`) dan `Perangkat` secara default; simpan rincian `old_values`/`new_values` pada kolom toggleable `Perubahan`; seragamkan label `Aksi` (`Tambah Data`, `Ubah Data`, `Hapus Data`, `Masuk`, `Gagal Masuk`, `Keluar`, `Buat Draf`, `Ekspor Rekap`, `Ekspor Audit`, `TTE Berhasil`, `TTE Gagal`); pusatkan `MODEL_LABELS` (sesuai model kelurahan) dan `FIELD_LABELS` (termasuk `signer_nip`/`signer_rank`) pada `AuditLog`; selaraskan teks auth dan tanda tangan elektronik (`uji coba`, `Gagal tanda tangan elektronik`); tampilkan `-` pada kolom `Deskripsi` untuk `login`/`logout`.
- **Pembersihan Logika Cabut TTE (`ServiceRequest`, `LetterDocumentService`, `ServiceRecapPdfService`, `LetterRegisterExportService`, `letter-register`, `LetterVerificationController`, `ServiceRequestController`, `tte-status`, `layanan`, `verifikasi-surat`, `ServiceRequestTteTest`)**: Hapus konstanta `TTE_REVOKED`, atribut dan relasi `revoked_*`, method `revoke()`, kolom/ringkasan `Dicabut` pada register surat dan verifikasi, serta skenario tes pencabutan TTE. Migrasi database lama dan alur `OfficialTransfer` tidak diubah.

### Diperbaiki
- **Penulisan Audit Log Fail-Safe (`LetterDocumentService`, `ServiceRecapPdfService`)**: Bungkus seluruh `AuditLog::create()` pada proses surat, TTE, dan rekap ke helper `recordAudit()` dengan `try/catch (Throwable)` dan `Log::warning()` agar kegagalan tulis log tidak menghentikan proses utama.
- **Ketat Hak Akses Audit Log (`AuditLogResource`)**: Batasi `canViewAny()` hanya untuk peran `super_admin` dan tambahkan pengecekan `abort_unless(..., 403)` pada aksi ekspor.

## [1.10.4] - 2026-12-31

### Ditambahkan
- **Penanganan Gangguan Server BSrE (`BsreException`, `BsreService`, `EditServiceRequest`, `ServiceRecapAction`)**: Memisahkan kegagalan koneksi, batas waktu (`connectTimeout` maks. 10 detik), respons HTTP `>= 500`, dan respons non-PDF melalui penanda `isServerUnavailable`. Menampilkan notifikasi persisten berisi tombol `Buka Draf PDF` atau `Buka PDF Manual` agar petugas tetap dapat mencetak manual untuk tanda tangan basah, serta menyembunyikan teks HTML gateway mentah dan pesan `Throwable` internal.
- **Pratinjau Otomatis Setelah TTE (`EditServiceRequest`)**: Membuka berkas `signed` di tab baru otomatis setelah penandatanganan surat berhasil dan menambahkan tombol `Lihat Surat` pada notifikasi sukses sebagai cadangan bila browser memblokir popup.

### Diubah
- **Penyeragaman Kop, Kartu Tanda Tangan, & Footer PDF (`service-letter`, `service-recap`, `statistics/index`)**: Menyelaraskan dimensi kartu spesimen (`80px` QR cell, `72×72px` gambar QR), atribut pejabat (`Plt.`, pangkat, NIP), gaya amber mode simulasi, margin bawah aman `1.0cm`, serta format ekspor `jsPDF` A4 Landscape tabel statistik agar mengikuti kop surat resmi kelurahan.
- **Pembersihan Penanda Draf & Duplikasi Tanggal PDF**: Menghapus teks `Belum TTE` pada footer, menghapus teks `Draf belum bertanda tangan elektronik` agar ruang `58px` siap cetak tanda tangan basah, menghapus tanggal ganda di bawah nama penanda tangan, dan menghapus CSS mati pada `.draft-signature-space`.
- **Peringkasan Copy Mode Simulasi BSrE**: Menyingkat peringatan simulasi di footer PDF (`SIMULASI TTE: Tanpa sertifikat resmi BSrE/BSSN.`), label kartu (`Simulasi TTE (uji coba):`), modal TTE/Rekap, tab `Surat TTE`, Pengaturan, dan halaman verifikasi rekap.
- **Penghapusan Aksi `Cabut TTE` di UI (`EditServiceRequest`, `ServiceRequestsTable`, `LetterDocumentService`)**: Menghapus tombol `Cabut TTE` dari halaman edit permohonan dan menyesuaikan pesan penghapusan massal serta penandatanganan ganda (data historis `revoked` tetap terbaca).
- **Pemusatan Helper Status & Guard Permohonan (`ServiceRequest`, `ServiceRequestsTable`, `ServiceRequestForm`, `tte-status`)**: Memusatkan `STATUS_LABELS`, `TTE_STATUS_LABELS`, `statusColor()`, `tteStatusLabel()`, dan `tteStatusColor()`; mewajibkan `admin_response` saat status `Ditolak`; mengunci `status` di server saat `isTteSigned()`; menambahkan peringatan status `Selesai` manual di modal `Tandatangani`.

### Diperbaiki
- **Nomor Halaman `Halaman 1 dari 0` & Alignment Footer (`LetterDocumentService::stampPageNumbers()`)**: Mengganti CSS `counter(pages)` pada `position: fixed` dengan `canvas->page_script()` dan menyelaraskan baseline vertikal nomor halaman (`- 9.75pt`) agar sejajar tepat dengan baris bawah footer pada surat maupun rekap.
- **Tepi Kartu Ringkasan Rekap (`service-recap.blade.php`)**: Mengganti `border-spacing: 6px 0` dengan `border-collapse: collapse` dan `.summary-card-cell` agar tepi luar kartu `TOTAL` dan `SUDAH TTE` sejajar dengan tabel data.
- **Transisi Status & Audit Nomor Surat (`LetterDocumentService`, `ServiceRequest`)**: Memajukan `status` `Menunggu` ke `Diproses` saat membuat draf, memakai `$freshRequest` pada `signWithBsre()` agar `AuditLog` mencatat nomor surat terbaru, dan mencegah pesan WA `DICABUT` menimpa status `Diproses`/`Ditolak` pada data historis `revoked`.

## [1.10.3] - 2026-12-31

### Diubah
- **Header Aksi Permohonan Layanan (`ListServiceRequests`, `ServiceRecapAction`)**: Menghapus tombol `Unduh Rekap PDF` (`exportRegisterPdf`) dan `Unduh Rekap Excel` (`exportRegisterExcel`) beserta `getRegisterFilterFormSchema()` agar hanya tersisa satu tombol `Rekap PDF` seragam dengan `cms-desa`.

## [1.10.2] - 2026-12-31

### Diubah
- **Nama Berkas PDF Rekap & Surat (`ServiceRecapPdfService`, `ServiceRecapPdfController`, `LetterDocumentService`)**: Mengganti slug modul Inggris pada nama unduhan rekap menjadi bahasa Indonesia beserta rentang tanggal dan akhiran `-tte` sebelum `.pdf`, serta memangkas tanda hubung berlebih hasil `Str::limit()` pada nama surat layanan.

## [1.10.1] - 2026-12-31

### Diubah
- **Placeholder Form Publik & Pencarian (12 halaman)**: Menghapus contoh teks umum pada form buku tamu, pengaduan, PPID, survei IKM, dan pengajuan layanan; menyeragamkan format NIK (`16 digit angka`) dan email (`nama@email.com`); menyeragamkan pencarian menjadi `Cari <objek>`; serta menaikkan kontras ke `placeholder-slate-500 dark:placeholder-slate-400`.
- **Placeholder Form Panel Admin (28 berkas Filament)**: Menghapus contoh umum, angka, rupiah, dan kata sandi pada form kependudukan, pengaturan, profil, login, layanan, lingkungan, dan konten; mempertahankan format khusus serta label `Pilih ...` pada `Select`.

## [1.10.0] - 2026-12-31

### Ditambahkan
- **Rekap PDF per Layanan dengan TTE BSrE**: Menambahkan aksi `Rekap PDF Layanan` di `ServiceRequests` (tanpa menghapus rekap register surat lama) serta `Rekap PDF` di `Complaints`, `InformationRequests`, `ServiceSurveys`, dan `GuestBooks` dengan filter rentang tanggal, pratinjau inline A4 landscape (maks. 500 baris), penyamaran data pribadi sesuai UU PDP, indikator SLA PPID dan skor IKM, serta log audit `exported_recap`.
- **Arsip Multi-Tenant & Verifikasi Rekap TTE**: Menambahkan tabel `service_recap_documents` dengan kolom `kelurahan_id`, model `ServiceRecapDocument` ber-trait `BelongsToKelurahan`, penyimpanan PDF privat per tenant, opsi tanda tangan elektronik BSrE, dan verifikasi QR publik di `/verifikasi/{token}` tanpa data pribadi pemohon.

### Diubah
- **Format & Penulisan PDF**: Menyelaraskan `service-recap.blade.php` dengan kop surat kelurahan dan penomoran halaman; menambahkan `page-break` guard, `alt` logo dinamis, perbaikan kontras cetak, dan penyederhanaan kalimat aktif di `service-letter.blade.php`, `service-recap.blade.php`, `keluarga.blade.php`, serta `penduduk.blade.php`.
- **Halaman Verifikasi Publik (`verifikasi-surat.blade.php`)**: Menambahkan dukungan verifikasi rekap, label zona waktu (`WIB`/`WITA`/`WIT`), peringatan mode simulasi BSrE, `break-words` untuk nama panjang, dan `select-all` pada hash SHA-256.
- **Label Log Audit (`AuditLogResource.php`)**: Memetakan event `exported_recap` menjadi label `Ekspor Rekap` dengan lencana `info`.

### Diperbaiki
- **Penanganan Galat & File Orphan Rekap TTE**: Menghapus berkas PDF privat secara otomatis di `ServiceRecapPdfService::signWithBsre()` bila penyimpanan ke basis data gagal, serta menyembunyikan pesan galat internal pada notifikasi `ServiceRecapAction`.

## [1.9.1] - 2026-12-31

### Diperbaiki
- **Kedip Border & Shadow Saat Ganti Tema (`layouts/app.blade.php`)**: Menambahkan class sementara `html.theme-switching` (`transition: none !important`) selama pergantian tema di `toggleTheme()` dengan *reflow* dan pelepasan setelah 2 `requestAnimationFrame` agar warna latar, border, dan shadow berubah serentak tanpa animasi tertinggal.

## [1.9.0] - 2026-12-31

### Ditambahkan
- **Indeks `audit_logs` (`2026_12_31_171000_add_indexes_to_audit_logs_table`)**: Menambahkan indeks `created_at` dan `event` pada tabel `audit_logs` untuk mempercepat pengurutan dan pemfilteran log audit.
- **Aksesibilitas Grafik Publik (`home`, `statistics`)**: Menambahkan `role="img"` dan `aria-label` deskriptif pada kontainer grafik ApexCharts.

### Diubah
- **Optimasi Performa Panel Admin Filament**:
  - `FamiliesTable`: Menambahkan `withCount('citizens')` dan memakai `citizens_count` untuk menghilangkan N+1 `2N` query per halaman.
  - `CitizenForm`: Menghapus `preload()` pada `family_id` agar daftar KK dicari secara asinkron.
  - `ListCitizens`: Mengganti loop pembaruan `family_member_count` pasca-impor menjadi satu query agregat `GROUP BY family_id` dan batch parameterized `UPDATE ... CASE id` per 200 KK.
  - `VisitorChartWidget`, `VisitorStatsOverviewWidget`, `VisitorDeviceChartWidget`: Mengganti loop query per hari menjadi agregat `whereBetween` + `GROUP BY visit_date`, mengganti `whereYear`/`whereMonth` ke `whereBetween`, memakai `toBase()`, meng-cache 5 menit dengan isolasi `TenantContext::cacheKey()`, dan menambahkan `$maxHeight = '320px'` pada grafik tren kunjungan.
  - `ManageSettings`: Menambahkan helper `fetchWilayahJson()` yang hanya meng-cache respons sukses tidak kosong (24 jam) dan memakai ulang cache provinsi/kabupaten mentah.
  - `ServiceRequestsTable`: Memeriksa digit nomor telepon langsung pada `visible()` tombol WhatsApp agar tidak memanggil `buildWhatsAppNotification()` dua kali per baris.
- **Responsivitas Panel Admin Filament**:
  - Menjadikan kolom sekunder `toggleable(isToggledHiddenByDefault: true)` pada `ServiceRequestsTable`, `ServiceSurveysTable`, `InformationRequestsTable`, `LingkungansTable`, dan `OfficialsTable`.
  - Menambahkan `labeled-from="sm"` pada tombol `Lihat Website` di topbar (`AdminPanelProvider`), menaikkan `min-height` tautan WhatsApp di `ServiceRequestForm` menjadi `44px`, dan menyetel `columns(['default' => 1, 'sm' => 2])` pada `CheckboxList` di `FamilyForm` serta `CitizenForm`.
- **Perapian Grafik & Tombol Tema (`statistics`, `home`, `layouts/app`)**:
  - Menambahkan `MutationObserver` (`attributeFilter: ['class']`) pada grafik `statistics` agar mengikuti perubahan dark mode, menyetel tinggi eksplisit `380`, memakai warna tetap kontras pada mode `compareYear`, menambahkan `defer` pada script CDN ApexCharts, dan mengganti `parseInt(val)` dengan `Number(val)`.
  - Menghapus animasi `active:scale-95 transition-all duration-200` pada tombol switch dark/light mode desktop dan mobile di `layouts/app.blade.php`.

### Diperbaiki
- **Bug Unit Tooltip & XSS Tabel Statistik (`statistics/index.blade.php`)**: Menggunakan `opts.dataPointIndex` saat menampilkan satu tahun atau mode perbandingan pada grafik bar/line, serta menambahkan `escapeHtml()` dan validasi warna hex `safeColor()` sebelum menyisipkan data ke `innerHTML`.
- **Antrean Callback Loader ApexCharts (`home.blade.php`)**: Menyimpan callback `loadApexCharts()` dalam antrean `apexChartsCallbacks` hingga `script.onload` selesai dan mereset state saat `script.onerror`.

## [1.8.1] - 2026-12-31

### Diperbaiki
- **Ikon Switch Dark Mode (`layouts/app.blade.php`)**: Mengganti kontrol tampil/sembunyi `x-show`/`x-cloak` pada ikon matahari dan bulan dengan CSS `html.dark` (`theme-icon-light`, `theme-icon-dark`) agar ikon tidak berkedip saat berpindah halaman dan tidak tertimpa aturan `display` Font Awesome.
- **Sinkronisasi State & Label Tombol Tema (`layouts/app.blade.php`)**: Memindahkan state `dark` dan fungsi `toggleTheme()` (dengan `try/catch` pada `localStorage`) ke `<nav x-data>` agar `aria-label` dan `title` tombol desktop serta mobile tetap sinkron saat ukuran layar berubah.

## [1.8.0] - 2026-12-31

### Ditambahkan
- **Pengaturan Kelembagaan PPID (`ManageSettings`, `PageController`, `ppid.blade.php`)**: Menambahkan tab `PPID` untuk SK Tim PPID (nomor dan berkas PDF maks 5 MB), tautan portal PPID induk dinamis, profil/struktur PPID, maklumat pelayanan, SOP permohonan/keberatan/sengketa, serta daftar informasi dikecualikan dan ringkasan uji konsekuensi. Halaman `/ppid` kini menampilkan ringkasan dokumen DIP dan status permohonan tahun berjalan tanpa data pribadi pemohon.
- **SLA 10 Hari Kerja PPID (`InformationRequest`, `InformationRequestsTable`, `InformationRequestController`)**: Menambahkan perhitungan jatuh tempo `dueAt()` (10 hari kerja), status keterlambatan `isOverdue()`, kolom badge `Jatuh Tempo SLA` di panel admin, dan field `due_at`/`is_overdue` pada respons lacak tiket.
- **Persetujuan Privasi Eksplisit (`layanan.blade.php`, `ppid.blade.php`, `ServiceRequestController`, `InformationRequestController`)**: Menambahkan checkbox `privacy_consent` wajib dengan validasi `accepted`, `aria-invalid`, dan pesan galat di bawah kolom terkait.
- **Audit Trail Aman UU PDP (`Auditable`, `Citizen`, `Family`, `ServiceRequest`, `Complaint`, `InformationRequest`)**: Mengaktifkan pencatatan `Auditable` pada data kependudukan, layanan, pengaduan, dan PPID sekaligus menyaring kolom sensitif (`nik`, `kk_number`, `head_nik`, `phone`, `applicant_*`, `email`, `address`, `electricity_id`, `photo_kk`, `form_data`, `letter_payload`, token/hash TTE, serta awalan `illness_*`, `disability_*`, dan `income_*`).

### Diubah
- **Penyimpanan Privat Berkas Jawaban PPID (`InformationRequestForm`, `InformationRequestController`, `InformationRequest`)**: Memindahkan unggahan baru `response_file` ke disk `local` (`private`) dengan fallback baca disk `public` untuk berkas lama, header `Cache-Control: no-store, private` serta `X-Content-Type-Options: nosniff`, dan penghapusan berkas fisik saat record dihapus.
- **Tautan Footer & Aksesibilitas Tab PPID (`layouts/app.blade.php`, `ppid.blade.php`)**: Menautkan link PPID footer ke pengaturan portal PPID induk (fallback tetap ke `PPID Sinjai`), menambahkan teks `sr-only` `(buka di tab baru)` pada 5 tautan eksternal footer, serta melengkapi tab PPID dengan `id`, `aria-controls`, `role="tabpanel"`, `aria-labelledby`, `tabindex`, `aria-live`, dan navigasi panah keyboard.
- **Sinkronisasi `sitemap.xml` & `robots.txt` (`SitemapController`, `sitemap.blade.php`)**: Menambahkan `/agenda` dan `/survei`, memakai `lastmod` aktual untuk `/pengumuman` dan `/publikasi`, serta menambahkan `Disallow` untuk `/verifikasi/`, `/cari`, dan endpoint lacak/unduh.

### Diperbaiki
- **Anonimisasi & Hardcode Ekspor Dataset (`DatasetController`, `DatasetForm`)**: Menghapus kolom `rt_rw` dan `disability_type` serta menyaring ulang kolom dataset lama dengan whitelist, menghapus default `Kalamang` dan label `desa`/`2026` hardcoded dengan tetap mempertahankan `lingkungan` dan penamaan kelurahan.
- **Hardcode Portal PPID Daerah (`ppid.blade.php`)**: Menghapus tautan hardcoded `Portal PPID Sinjai` pada halaman `/ppid` dan menggantinya dengan tautan dinamis dari pengaturan.
- **Pembaruan Tes Otomatis (`tests/Feature/*`)**: Menyesuaikan `InformationRequestTest`, `ServiceStandardizationTest`, `ServiceRequestTteTest`, `ServiceRequestAttachmentTest`, dan `PublicFormSecurityTest`.

## [1.7.5] - 2026-12-31

### Diubah
- **Penyesuaian Tampilan & Kejelasan Halaman Publik (`resources/views/`)**: Menyeragamkan target sentuh minimal `44px`, kontras WCAG AA `4.5:1`, angka `tabular-nums`, viewport `dvh`, meta description, breadcrumb, serta teks tombol, tab, dan empty state di seluruh halaman publik.
- **Panel Admin Filament (`app/Filament/`, `AdminPanelProvider`, `resources/views/filament/`)**: Menjadikan grid, tab, dan `CheckboxList` responsif di ponsel, menambahkan `tel()` dan `inputmode`, menghapus `helperText` dan deskripsi section redundan, menerjemahkan event `AuditLogResource`, serta menyeragamkan label `Draf`, `Username`, `Alamat IP`, `RT/RW`, dan badge ketersediaan berkas `Dataset`.
- **Komponen Reusable**: Memperbarui `page-header`, `empty-state`, `success-modal`, `public-info-widget`, `agendas/partials/card`, `attachments-list`, dan `tte-status` untuk semantik heading, fokus keyboard, pengumuman `aria-live`, dan prosa yang lebih ringkas.
- **Pembersihan Prosa**: Menghapus filler, kalimat pasif, dan em-dash pada teks antarmuka publik dan admin.

### Diperbaiki
- **Bug Scroll-Lock & Fokus Modal (`potensi`, `institutions`, `officials`, `galleries`, `home`, `pages/layanan`)**: Mengikat kunci scroll ke `modalOpen`, memulihkan fokus saat dialog ditutup, memakai rasio `aspect-video` murni di modal potensi, memperbaiki typo kelas `shadow-2xl-all` dan `object-contain` di lightbox aparatur, serta melonggarkan batas tinggi video di layar landscape.
- **Ikon & Tautan Rusak di Admin (`FamilyForm`, `ServiceRequestForm`, `ComplaintForm`, `InformationRequestForm`)**: Mengganti tag Blade `<x-filament::icon>` mentah dan ikon Font Awesome yang tidak dimuat di Filament dengan `renderPhotoLink()` serta gaya `color-mix` / `light-dark` ramah mode gelap dengan `rel="noopener noreferrer"`.
- **Default Tingkat Jabatan & Publikasi (`OfficialForm`, `PublicationForm`)**: Menghapus `default(4)` pada `Tingkat Jabatan` dan memperbaiki placeholder `Kecamatan Dalam Angka 2026` menjadi `Kelurahan Dalam Angka 2026`.
- **Keamanan Login & Sesi Idle (`Login`, `AdminPanelProvider`)**: Menghapus `tabindex="1"` positif, mengganti placeholder `admin`, menambahkan `autocomplete="username"`, menampilkan peringatan `?timeout=1` saat logout idle, dan mencegah duplikasi awalan `Kelurahan `.
- **Aset Tidak Terpakai & Gerakan Hover**: Menghapus `public/img/bupati_wakil_sinjai.png` dan `public/img/meta.png`, menghapus efek gerak hover pada tombol dan tautan, serta mengunci SHA commit skrip `a11y-sinjaikab`.

## [1.7.4] - 2026-12-30

### Ditambahkan
- **Mode *Merge* Impor Excel Keluarga & Penduduk (`ImportMergeHelper`, `ListFamilies`, `ListCitizens`)**: Menambahkan toggle **Pertahankan data lama jika kolom kosong** (aktif bawaan) pada modal `Import Excel` agar pembaruan berdasarkan `No KK`/`NIK` melewati kolom yang tidak ada atau sel kosong di Excel tanpa menimpa data lama admin (termasuk mencegah reset angka ke `0`, `null`, `family_member_count`, dan `status`). Dilengkapi unit test `ImportMergeHelperTest`.

### Diperbaiki
- **Pesan Validasi Unggahan Berkas Bahasa Indonesia (`lang/id/validation.php`, `KelurahanPotentialForm.php`)**: Menambahkan terjemahan `mimetypes`, `file`, `uploaded`, dan `dimensions` agar pesan kesalahan tidak tampil mentah sebagai `validation.mimetypes`, serta memperjelas pesan dan petunjuk format foto (`JPG, PNG, atau WebP`, maksimal `2 MB`) pada unggahan foto Potensi Kelurahan.

## [1.7.3] - 2026-12-28

### Diperbaiki
- **Jarak & Struktur Wrapper Beranda (`home.blade.php`)**: Memindahkan `<x-public-info-widget />` dan section **Sinergi Program** ke luar wrapper `<div>` **Galeri** (menjaga lightbox modal di dalam `x-data` galeri) agar tombol **Semua Galeri** memiliki padding bawah normal sebelum **Informasi Terkini** dan menghilangkan *double padding* sebelum footer.

## [1.7.2] - 2026-12-28

### Diperbaiki
- **Widget Informasi Publik (`public-info-widget.blade.php`)**: Memulihkan isi komponen widget cuaca, gempa, dan jadwal shalat yang terhapus pada rilis `1.7.1` sekaligus mempertahankan perbaikan grid `grid-cols-3 sm:grid-cols-5`, ukuran label `text-[11px]`, dan kontras `text-slate-500 dark:text-slate-400`.

## [1.7.1] - 2026-12-28

### Ditambahkan
- **Ikon Aplikasi & Warna Tema Browser (`layouts/app.blade.php`)**: Menambahkan `<link rel="apple-touch-icon">` serta `<meta name="theme-color">` terpisah untuk mode terang (tervalidasi hex dari `primary_color`, fallback `#3b82f6`) dan mode gelap (`#020617`).
- **Sistem Desain (`DESIGN.md`, `.impeccable/design.json`)**: Menambahkan dokumentasi sistem desain berbasis palet default `blue` lengkap dengan frontmatter YAML dan snippet komponen terisolasi.

### Diperbaiki
- **Metadata & Perlindungan Indeksasi (`layouts/app.blade.php`, `verifikasi-surat.blade.php`, `errors/404.blade.php`, `posts/index.blade.php`)**: Membaca `@yield('meta_robots')` pada layout utama (default `index, follow`) agar `/cari` memakai `noindex, follow`, menambahkan `noindex, follow` saat filter `?search=` aktif di `/berita`, serta menambahkan `noindex, nofollow` pada halaman token verifikasi surat dan halaman `404` beserta `meta_description`.
- **Aksesibilitas, Kontras, & Performa UI (`resources/css/app.css`, `resources/views/*`)**: Menambahkan tautan *skip-to-content* (`#main-content`), `alt="Logo Kabupaten Sinjai"`, aturan `@media (prefers-reduced-motion: reduce)`, pin versi `@alpinejs/intersect@3.14.1`, `loading="lazy"` pada gambar konten dan modal, `alt="" aria-hidden="true" fetchpriority="high"` pada latar hero berita, cincin fokus keyboard dan `:aria-pressed` pada toggle grafik `/statistik`, 69 peningkatan kontras `text-slate-400 dark:text-slate-500` ke `text-slate-500 dark:text-slate-400`, 101 peningkatan teks mikro ke `text-[11px]`, serta migrasi warna hex `.prose` ke token `var(--color-slate-*)`.
- **Responsivitas Layar Sentuh & Copy UI (`public-info-widget`, `galleries`, `home`, `layouts/app`, `agendas`, `pengaduan`)**: Mengubah grid jadwal shalat ponsel menjadi `grid-cols-3 sm:grid-cols-5`, mencegah auto-zoom Safari iOS pada input (`min-h-11 text-base sm:text-sm`), menampilkan caption galeri di layar sentuh tanpa hover, memperbesar target sentuh tautan footer mobile, menyeragamkan label `Dasbor`, `Keluar`, `Masuk`, dan `Statistik Kelurahan`, memadatkan pesan status pengaduan, serta menambahkan tombol reset pencarian pada empty state agenda.
- **Ketahanan Widget Jadwal Shalat (`PublicWidgetService`)**: Menaikkan batas waktu API MyQuran dari 2 detik ke 5 detik dan menyimpan cadangan jadwal terakhir selama 7 hari agar kartu Jadwal Shalat tetap tampil saat API sempat timeout.

## [1.7.0] - 2026-12-17

### Ditambahkan
- **Modul Agenda & Kalender Kegiatan (`Agenda`, `AgendaResource`, `AgendaController`, `/agenda`)**: Menambahkan manajemen agenda dan kalender kegiatan kelurahan multi-tenant (`kelurahan_id`) pada panel admin Filament serta halaman publik `/agenda` dengan kalender bulanan interaktif, daftar agenda, filter agenda tahunan, pencarian, status waktu (`Berlangsung`, `Akan Datang`, `Selesai`), ekspor `.ics`, Google Calendar, bagikan WhatsApp, dan blok **Agenda Terdekat** di beranda.

### Diubah
- **Perapian Kartu Dokumen (`Document`, `documents/index.blade.php`)**: Memindahkan mapping gaya file, ukuran berkas, dan badge klasifikasi PPID ke model `Document`, membatasi badge kartu maksimal 2 pill, serta menambahkan tombol pratinjau **Lihat** untuk berkas PDF.

## [1.6.4] - 2026-12-16

### Diubah
- **Standarisasi Dokumentasi (`README.md`)**: Menyelaraskan struktur `README.md` menjadi empat bagian baku yaitu `Fitur Utama`, `Prasyarat Sistem`, `Langkah Instalasi`, dan `Perintah Operasional Utama`.

## [1.6.3] - 2026-12-16

### Ditambahkan
- **Auto Logout Idle Panel Admin (`AdminIdleTimeout`, `AdminPanelProvider`, `config/session.php`, `AdminIdleTimeoutTest`)**: Menambahkan middleware batas waktu idle sesi admin (`ADMIN_IDLE_TIMEOUT=30` menit), pemantau aktivitas lintas tab berbasis `localStorage` di sisi klien, serta notifikasi `Sesi admin berakhir` saat otomatis keluar ke halaman login.

## [1.6.2] - 2026-12-16

### Ditambahkan
- **Media Sosial TikTok (`ManageSettings`, `app.blade.php`, `kontak.blade.php`)**: Menambahkan pengaturan `TikTok URL` (`social_tiktok`) di panel admin, ikon footer, halaman kontak, serta pembaruan `sameAs` skema JSON-LD agar menyertakan YouTube dan TikTok.
- **Video Facebook & YouTube Shorts di Galeri (`Gallery`, `GalleryForm`, `GalleryVideoTest`)**: Menambahkan dukungan tautan video Facebook (`facebook.com` dan `fb.watch`), YouTube Shorts (`youtube.com/shorts/...`), validasi sumber tautan video, serta unggahan thumbnail opsional untuk video.

### Diperbaiki
- **Filter & Tampilan Galeri (`GalleryController`, `galleries/index.blade.php`, `home.blade.php`)**: Mengubah filter `Semua`, `Foto`, dan `Video` di `/galeri` menjadi filter sisi server (`?type=foto` dan `?type=video`) agar akurat lintas halaman paginasi, memusatkan ekstraksi URL embed di model `Gallery`, menghapus `text-[10px]`, serta menyeragamkan tombol filter.

## [1.6.1] - 2026-12-15

### Diperbaiki
- **Resolusi Tenant Halaman 404 (`bootstrap/app.php`)**: Memindahkan `ResolveKelurahan` ke global middleware agar konteks kelurahan tetap terdeteksi saat rute tidak ditemukan dan halaman 404 tidak menampilkan data tenant lain dari cache global.

## [1.6.0] - 2026-12-14

### Ditambahkan
- **Formulir Permohonan Informasi PPID (`/ppid`)**: Menambahkan modul pengajuan permohonan informasi publik daring terisolasi per `kelurahan_id` (`InformationRequest`, `InformationRequestController`, tabel `information_requests`), pelacakan status tiket `PPID-YYYYMMDD-XXXXXX` tanpa mengekspos data pribadi pemohon, pengunduhan berkas jawaban digital, serta resource admin Filament `InformationRequestResource` di grup Layanan (`InformationRequestTest`).

### Diperbaiki
- **Halaman PPID & Arsip Dokumen (`ppid.blade.php`, `documents/index.blade.php`)**: Menempatkan formulir permohonan dan pelacakan di atas klasifikasi informasi, menambahkan pengingat pemeriksaan `Arsip Dokumen` sebelum mengisi formulir, menambahkan baris ajakan `Ajukan Informasi` menuju `/ppid` di bawah daftar dokumen, menghapus ukuran teks arbitrer, serta menyempurnakan tampilan mode gelap.
- **Konsistensi Tombol Publik**: Menyeragamkan tombol aksi utama pada halaman `ppid`, `buku_tamu`, `pengaduan`, `layanan`, `cari`, `faq`, dan `dokumen` (`min-h-11`, `rounded-xl`, `text-sm font-bold`, `disabled:cursor-not-allowed`, dan `focus-visible:ring-offset-2`).

## [1.5.1] - 2026-12-14

### Ditambahkan
- **Daftar & Filter Status Pengaduan Publik (`/pengaduan`)**: Menambahkan tab `Daftar Pengaduan` lengkap dengan ringkasan jumlah dan filter status (`Semua`, `Menunggu`, `Diproses`, `Selesai`), pagination, serta penyembunyian identitas dan nomor tiket pelapor demi privasi (`ComplaintController`, `pengaduan.blade.php`, `ComplaintFilterTest`).

### Diperbaiki
- **Halaman Lihat Survei Kepuasan (`ServiceSurveyInfolist`)**: Memperbaiki tata letak section agar tampil lebar penuh di Filament v4 (`columns(1)` + `columnSpanFull()`), menambahkan badge `Nilai IKM`, serta pewarnaan skor 9 unsur pelayanan.
- **Form Publik & Validasi Survei (`layanan.blade.php`, `survei.blade.php`, `buku_tamu.blade.php`, `ServiceSurveyController`)**: Merapikan responsivitas tab, menyeragamkan catatan privasi, menghapus ukuran teks arbitrer, menyederhanakan copy modal pengajuan, serta mewajibkan pilihan layanan pada form survei (hanya `Saran dan Masukan` yang opsional).
- **Filter Notifikasi Error CLI (`bootstrap/app.php`)**: Mengecualikan error dari sesi CLI interaktif (`tinker` dan `php -r`) agar tidak mengirim alert `SYSTEM ERROR` palsu ke Telegram.

## [1.5.0] - 2026-12-14

### Ditambahkan
- **Survei Kepuasan Masyarakat (`/survei`)**: Menambahkan modul SKM standar 9 unsur PermenPAN-RB Nomor 14 Tahun 2017 terisolasi per `kelurahan_id`, lengkap dengan perhitungan Nilai IKM, Mutu Pelayanan, profil responden, dan resource admin Filament `ServiceSurveyResource`.
- **Widget Informasi Harian Beranda**: Menambahkan widget Cuaca BMKG (pemetaan statis kode wilayah `adm4` Kabupaten Sinjai), Gempa Terkini BMKG (`WITA`), dan Jadwal Shalat melalui endpoint asinkron `/api/widgets/public-info`.

### Diperbaiki
- **Navigasi Publik & Peta Situs (`app.blade.php`, `peta_situs.blade.php`)**: Menambahkan `aria-current="page"` pada tautan aktif desktop, menyelaraskan garis bawah aktif dropdown (`py-2`), memperbaiki label tombol tema desktop, serta menautkan `/survei` di menu Layanan dan Peta Situs.

## [1.4.10] - 2026-12-12

### Ditambahkan
- **Tombol Reset Zoom Peta (`peta.blade.php`)**: Menambahkan tombol kontrol `Reset Zoom` (`fa-expand`) di pojok kiri atas peta dan helper `fitDefaultBounds()` agar pengguna dapat kembali ke zoom batas wilayah default.

## [1.4.9] - 2026-12-12

### Diperbaiki
- **Prioritas Zoom Awal Peta (`peta.blade.php`)**: Memprioritaskan `villageBoundaryLayer` sebelum marker fasilitas pada `fitBounds` awal (serta membatasi `maxZoom: 16` pada fallback marker) agar garis batas luar kelurahan tetap terlihat saat poligon lingkungan belum tersedia.

## [1.4.8] - 2026-12-12

### Diperbaiki
- **Kontras Peta Mode Gelap (`peta.blade.php`)**: Menyesuaikan warna garis batas luar kelurahan secara dinamis (`#f8fafc` di mode gelap, `#0f172a` di mode terang) lewat `MutationObserver`, serta menambahkan tema gelap untuk kontrol zoom/layer, attribution, dan tooltip Leaflet.

## [1.4.7] - 2026-12-12

### Diperbaiki
- **Proporsi Ukuran Popup Peta (`peta.blade.php`)**: Menyesuaikan ukuran popup peta lingkungan dan fasilitas umum (`maxWidth: 260`, `min-w-44`, margin `.leaflet-popup-content` `12px 16px`, judul `text-sm`, dan teks isi `text-xs`) agar nyaman dibaca.

## [1.4.6] - 2026-12-12

### Diperbaiki
- **Penyeragaman Peta Spasial dan Perapian Popup (`peta.blade.php`)**: Menghapus kartu `Detail Wilayah` yang menduplikasi isi popup, menyatukan alur klik polygon dan klik daftar wilayah via `selectLingkungan()`, menambahkan tooltip *hover*, efek sorot, `scrollWheelZoom` pintar, auto-scroll daftar serta peta mobile, dan memperkecil ukuran popup (`maxWidth: 230`).

## [1.4.5] - 2026-12-12

### Diperbaiki
- **Outline Polygon Peta (`peta.blade.php`)**: Menyembunyikan kotak outline fokus bawaan Chrome pada polygon batas lingkungan saat diklik di halaman `/peta`.

## [1.4.4] - 2026-12-11

### Diperbaiki
- **Modal Struktur Organisasi (`officials/index.blade.php`)**: Mengaktifkan tombol bagan di layar mobile, memasang handler *drag-to-pan*, melengkapi `aria-labelledby`, menambahkan state `isExporting` pencegah klik ganda ekspor PDF, serta merapikan tata letak header modal mobile.
- **Filter FAQ & Halaman 404 (`faq.blade.php`, `404.blade.php`)**: Mengubah filter kategori `/faq` menjadi 1 baris geser horizontal di mobile dan menyederhanakan halaman 404 agar ringkas tanpa ikon Pro yang rusak.

## [1.4.3] - 2026-12-11

### Diubah
- **Pengalihan Global Form Admin (`AdminPanelProvider`)**: Menetapkan pengalihan otomatis ke halaman tabel (`index`) setelah membuat atau mengubah data di seluruh resource Filament melalui `resourceCreatePageRedirect('index')` dan `resourceEditPageRedirect('index')`.

### Diperbaiki
- **Ikon & Format Perangkat Notifikasi Telegram (`AuditLogResource`, `AppServiceProvider`, `AuditLogTest`)**: Menambahkan `AuditLogResource::deviceIcon()` agar notifikasi Telegram menampilkan ikon `📱` untuk perangkat seluler (`Android`, `iPhone`, `iPad`) dan `🖥` untuk desktop, serta memperbarui format `parseUserAgent()` menjadi `OS • Browser`.

## [1.4.2] - 2026-12-11

### Diperbaiki
- **Pemetaan Perangkat Notifikasi Login Telegram (`AuditLogResource`, `AppServiceProvider`, `AuditLogTest`)**: Menggunakan `AuditLogResource::parseUserAgent()` pada notifikasi Telegram login berhasil dan gagal agar menampilkan nama browser dan platform secara ringkas (`Browser di Platform`), termasuk deteksi `Opera`, `CriOS`, dan `FxiOS`.

## [1.4.1] - 2026-12-11

### Diperbaiki
- **Responsivitas Footer, Input Pencarian Mobile, dan Perapian Copywriting (`layouts/app.blade.php`, `faq.blade.php`, `cari.blade.php`, `kebijakan_privasi.blade.php`, `ppid.blade.php`, `FaqData`)**: Merapikan tata letak bottom bar footer pada layar mobile dan tablet (`lg:flex-row`), mencegah zoom otomatis pada input pencarian mobile (`text-base sm:text-sm`), mereset item accordion saat mengetik kata kunci, serta menyeragamkan copywriting halaman Kebijakan Privasi, Tanya Jawab, dan PPID agar lebih ringkas dan langsung ke inti.

## [1.4.0] - 2026-12-11

### Ditambahkan
- **Halaman Tanya Jawab, Peta Situs, RSS Feed, dan PPID Pelaksana (`FaqData`, `faq.blade.php`, `peta_situs.blade.php`, `feed.blade.php`, `ppid.blade.php`, `PageController`, `SearchController`, `SitemapController`, `AppServiceProvider`, `layouts/app.blade.php`, `sitemap.blade.php`, `GlobalSearchAndComplianceTest`)**: Menambahkan halaman `/faq` dengan skema `FAQPage` dan integrasi pencarian global `/cari`, halaman `/peta-situs` untuk navigasi pengunjung, endpoint `/feed` berformat RSS 2.0 per tenant, serta halaman `/ppid` untuk klasifikasi informasi publik dan alur permohonan informasi.

## [1.3.1] - 2026-12-09

### Diperbaiki
- **Penanganan Pesan Error Request Panel Admin (`AdminPanelProvider`)**: Menambahkan notifikasi error khusus per kode status HTTP (`403`, `404`, `413`, `419`, `500`, `503`, serta fallback default) agar pesan kendala saat menyimpan atau memuat data Livewire lebih informatif dan solutif.

## [1.3.0] - 2026-12-08

### Diubah
- **Standarisasi Kategori Potensi Kelurahan (`KelurahanPotential`, `KelurahanPotentialForm`, `potensi.blade.php`, migrasi `merge_umkm_potential_categories_in_kelurahan_potentials_table`)**: Menggabungkan kategori `UMKM` dan `Industri Kreatif` menjadi `UMKM & Ekonomi Kreatif`, menambahkan kategori `Perikanan & Kelautan`, serta menampilkan tab kategori secara dinamis berdasarkan data yang tersedia.
- **Penghapusan Urutan Form Layanan (`ServiceForm`)**: Menghapus kolom `sort_order` yang tidak diperlukan pada form layanan.

### Diperbaiki
- **Sinkronisasi Kepala Lingkungan Terpisah dari Pegawai Pindahan (`Lingkungan`, `OfficialTest`)**: Memastikan `syncHeadToOfficial()` hanya mencocokkan data `level = 4` dengan jabatan `Kepala Lingkungan`, sehingga tidak menimpa pegawai pindahan dari kecamatan yang kebetulan memiliki nama sama.
- **Tautan Lihat Website Multi-Tenant (`AdminPanelProvider`, `FilamentAccessTest`)**: Menyesuaikan tautan `Lihat Website` pada panel admin agar mengarah ke domain tenant kelurahan yang sedang aktif.
- **Placeholder Formulir Admin (`Login`, `PublicFacilityForm`, `EditServiceRequest`)**: Menambahkan contoh placeholder riil pada kolom kata sandi login, alamat fasilitas umum, dan alasan penolakan permohonan layanan.

## [1.2.1] - 2026-12-08

### Diperbaiki
- **Skala Tipografi Heading & Subjudul Pencarian (`home.blade.php`, `page-header.blade.php`, `cari.blade.php`)**: Menyeragamkan ukuran heading section beranda ke `text-3xl sm:text-4xl md:text-5xl`, menurunkan header `h1` halaman dalam ke `text-3xl sm:text-4xl lg:text-5xl`, serta meringkas subjudul hero halaman `/cari`.

## [1.2.0] - 2026-12-08

### Ditambahkan
- **Pencarian Global, Sinergi Program, & Estimasi Waktu Layanan (`SearchController`, `cari.blade.php`, `home.blade.php`, `layanan.blade.php`, `Service`, `ServiceForm`, `ServicesTable`, migrasi `add_estimated_time_to_services_table`, `GlobalSearchAndComplianceTest`)**: Menambahkan halaman pencarian global `/cari` beserta tautan di navigasi, section `Sinergi Program` di beranda, kolom `estimated_time` pada layanan, penegasan layanan gratis, serta tabel **Waktu Penyelesaian Layanan** di `/layanan`.

## [1.1.25] - 2026-12-08

### Diperbaiki
- **Penulisan Tellulimpoe (`KelurahanSeeder`)**: Menyeragamkan penulisan kecamatan untuk Kelurahan Mannanti menjadi `Tellulimpoe`.

## [1.1.24] - 2026-12-08

### Diperbaiki
- **Jabatan Kepala Wilayah Dinamis & Akses Sync SIMPEG (`home.blade.php`, `ListOfficials`)**: Menampilkan jabatan kepala kelurahan secara dinamis dari `Official->position` (seperti `Plt. Lurah`) di hero dan sambutan beranda, serta membatasi tombol `Sinkronkan SIMPEG` hanya untuk `super_admin`.

## [1.1.23] - 2026-12-08

### Diperbaiki
- **Penyeragaman Picker Tanggal, Status Tayang, & Pengurutan Berita (`AppServiceProvider`, `DocumentForm`, `ServiceRequestForm`, `ListServiceRequests`, `PostsTable`, `AnnouncementsTable`, `HomeController`, `PostController`, `AnnouncementController`)**: Menyeragamkan seluruh komponen `DatePicker` dan `DateTimePicker` ke picker bawaan browser (`seconds(false)` pada `DateTimePicker`), menambahkan kolom badge status tayang (`Tayang`, `Terjadwal`, `Draft`) pada tabel berita dan pengumuman, serta mengurutkan penayangan publik berdasarkan `published_at`.

## [1.1.22] - 2026-12-08

### Diperbaiki
- **Badge Jabatan & Edge Case Normalisasi SIMPEG (`officials/index.blade.php`, `SimpegService`, `SimpegSyncTest`)**: Memperbaiki badge jabatan panjang agar rapi multi-baris (`rounded-xl`, `leading-snug`, `break-words`), menangani `Hj.` menempel dan gelar ganda bertitik/spasi tanpa koma, serta menambahkan `M.Adm.KP.` dan `AP.`.

## [1.1.21] - 2026-12-08

### Diperbaiki
- **Normalisasi Nama dan Gelar SIMPEG (`SimpegService`, `SimpegSyncTest`)**: Mengubah format nama aparatur dari huruf kapital semua menjadi Title Case serta menambahkan pemetaan gelar baku `S.Ak.`, `S.AN.`, `S.Kom.I.`, `S.I.Pust.`, dan `S.Tr.P.`.

## [1.1.20] - 2026-12-08

### Diperbaiki
- **Tata Letak Direktori Lingkungan (`pages/profil.blade.php`)**: Menghapus subjudul ekstra di bawah judul section agar konsisten dengan section lain, serta menambahkan `items-start` dan grid 2 kolom saat jumlah lingkungan tepat 4 agar kartu tidak meregang tidak rata.

## [1.1.19] - 2026-12-08

### Diperbaiki
- **Responsivitas Modal, Navigasi Mobile, & Format Tanggal (`profil.blade.php`, `potensi.blade.php`, `institutions/index.blade.php`, `layanan.blade.php`, `layouts/app.blade.php`, `statistics/index.blade.php`, serta pemanggilan `translatedFormat`)**: Menyamakan section Direktori Lingkungan di `/profil`, memperbaiki responsivitas modal (`max-h-[90dvh]`, `min-h-0`, `break-words`, tombol tutup `w-11 h-11`), menghapus sorotan aktif pada tombol induk menu mobile, menghapus header ganda di luar card grafik `/statistik`, serta menambahkan `->locale('id')` pada seluruh pemformatan tanggal Indonesia.

## [1.1.18] - 2026-12-08

### Ditambahkan
- **Tab Identitas Kelurahan (`ManageSettings`)**: Menampilkan kembali tab `Identitas Kelurahan` di halaman Pengaturan lengkap dengan `afterStateUpdated` untuk wilayah turunan, timeout request `emsifa.com`, dan placeholder umum.

### Diperbaiki
- **Sambutan Lurah, Empty State, Dropdown Dokumen, & Sinkronisasi Aparatur (`home.blade.php`, `documents/index.blade.php`, `Lingkungan`, `buku_tamu.blade.php`)**: Memperbaiki fallback sambutan lurah di beranda, menghapus deskripsi empty state statistik yang mengulang judul, memperbaiki panah dropdown `/dokumen`, membatasi kueri `syncHeadToOfficial()` agar tidak menimpa aparatur lain yang bernama sama, serta menyeragamkan placeholder umum di pengaturan dan buku tamu.

## [1.1.17] - 2026-12-08

### Diubah
- **Penataan Menu & Teks Publik (`PublicFacilityResource`, `AdminPanelProvider`, `home.blade.php`, `layouts/app.blade.php`, `components/page-header.blade.php`)**: Memindahkan `Fasilitas Umum` ke grup `Master`, menyamakan deskripsi footer dengan `meta_description`, menyelaraskan styling section `Akses Layanan Cepat`, memperlebar kontainer judul hero (`max-w-5xl`), serta menyamakan `meta_description` subhalaman dengan subjudul hero.

### Diperbaiki
- **Empty State, Placeholder Sambutan, & Uji SEO (`ManageSettings`, `SEOTest`, view publik)**: Mempersingkat teks empty state statistik, menghapus subjudul empty state yang mengulang judul, mempersingkat placeholder sambutan lurah, dan menyesuaikan data uji `SEOTest` dengan `Kelurahan Bongki`.

## [1.1.16] - 2026-12-08

### Diubah
- **Meta Description Beranda (`home.blade.php`, `SEOTest`)**: Mengubah `meta_description` beranda menjadi `Portal Informasi dan Layanan Digital Kelurahan ..., Kecamatan ..., Kabupaten ....` serta memperbarui pengujian `SEOTest`.

## [1.1.15] - 2026-12-07

### Diperbaiki
- **Empty State Indikator Statistik (`statistics/index.blade.php`)**: Menampilkan `x-empty-state` (`Indikator Statistik Belum Tersedia`) ketika kategori statistik belum tersedia alih-alih merender dropdown dan sidebar kategori kosong.

## [1.1.14] - 2026-12-07

### Diubah
- **Pengaturan Pemerintahan & Identitas (`ManageSettings`)**: Menghapus tab `Identitas Kelurahan` yang redundan serta menambahkan placeholder contoh pada kolom `Isi Sambutan Lurah`.

## [1.1.13] - 2026-12-07

### Diperbaiki
- **Pengaman Kata Sandi Seeder Production (`DefaultDataSeeder`)**: Mewajibkan `SEED_ADMIN_PASSWORD` pada `.env` saat membuat akun `super_admin` baru di lingkungan `production` agar tidak menggunakan kata sandi acak yang tidak terduga.
- **Pesan Error Gagal Login (`Login`)**: Memperbarui pesan error kegagalan autentikasi menjadi `Username atau kata sandi salah.` karena key translasi `filament-panels::pages/auth/login.messages.failed` tidak tersedia di Filament v4.

## [1.1.12] - 2026-12-07

### Ditambahkan
- **Endpoint Pemindahan Aparatur dari Kecamatan (`OfficialTransferController`, `routes/api.php`, `OfficialsTable`)**: Menambahkan endpoint internal `/api/v1/internal/officials/transfer` dan `/api/v1/internal/officials/revoke` dengan autentikasi `X-Monitoring-Key` serta badge sumber `Kecamatan` pada tabel Aparatur.
- **Pengaman Klasifikasi Informasi Publik (`DocumentForm`)**: Mengisi otomatis `information_classification` saat `category` dipilih (`perencanaan` dan `laporan` ke `berkala`, lainnya ke `setiap_saat`), menetapkan default `setiap_saat`, serta menampilkan panduan dinamis di bawah kolom.

### Diperbaiki
- **Tenant Default Login Super Admin (`User`)**: Mengimplementasikan `HasDefaultTenant` agar `super_admin` diarahkan ke tenant sesuai subdomain yang dibuka alih-alih tenant pertama secara alfabetis.
- **Sinkronisasi SIMPEG (`SimpegService`)**: Mengecualikan pangkat dan golongan (`rank`) dari sinkronisasi SIMPEG, memprioritaskan jabatan definitif atas jabatan `Plt.`/`Plh.` saat NIP muncul ganda, serta menormalisasi typo jabatan (`Tehnis`, `Pengelolah`, `Kesejahtraan`, `Ketentraman`).

## [1.1.11] - 2026-12-07

### Ditambahkan
- **Sinkronisasi Otomatis Kepala Lingkungan (`Lingkungan`, `LingkunganForm`, `OfficialsTable`)**: Menyinkronkan otomatis nama Kepala Lingkungan dari modul Lingkungan ke tabel `officials` (`level = 4`, `source = 'lingkungan'`, terhubung ke Lurah di bagan SOTK) tanpa duplikasi entri manual.

### Diperbaiki
- **Perataan Bagan SOTK (`officials/index.blade.php`)**: Mengubah `.sotk-zoom-wrapper` ke `display: flex`, `.sotk-zoom-content` ke `margin: auto` dengan `transform-origin: top center`, serta memusatkan posisi gulir horizontal saat modal bagan struktur organisasi dibuka.

## [1.1.10] - 2026-12-07

### Ditambahkan
- **Standar 18 Layanan Kelurahan (`LetterTemplatePresets`, `ServiceSeeder`, `InitKelurahanCommand`)**: Menambahkan preset layanan *Surat Keterangan Riwayat Tanah* (`500.17`) dan *Surat Keterangan Belum Memiliki Rumah* (`400.9`) ke dalam katalog layanan standar kelurahan.

### Diperbaiki
- **Diksi Template Surat (`LetterTemplatePresets`)**: Mengganti sisa frasa `"pemerintah desa"` menjadi `"pemerintah kelurahan"` pada template *Surat Keterangan Domisili* dan *Surat Keterangan Tidak Mampu*.

## [1.1.9] - 2026-12-07

### Diperbaiki
- **Perapian Modul Dokumen (`Document`, `DocumentForm`, `documents/index.blade.php`)**: Menyesuaikan `CATEGORY_OPTIONS` ke kategori dokumen kelurahan (`Keputusan Lurah`, `Surat Edaran Lurah`, `Standar Pelayanan`, `Dokumen Perencanaan`, `Laporan Penyelenggaraan`, `Dokumen Lainnya`), menambahkan batas unggahan `->maxSize(10240)` (10 MB) pada form dokumen, serta menambahkan `->locale('id')` pada tanggal dan `text-base sm:text-sm` pada form filter publik.

## [1.1.8] - 2026-12-07

### Diubah
- **Penghapusan Notifikasi Perubahan Pengaturan (`AppServiceProvider`, `SettingChangeNotifier`)**: Menghapus pengiriman notifikasi Telegram `PENGATURAN DIUBAH` beserta layanan `SettingChangeNotifier` dan listener `Setting::updated`.

## [1.1.7] - 2026-12-07

### Diubah
- **Generalisasi Placeholder Formulir (`ManageSettings`, `ManageProfile`, `LingkunganForm`, `ServiceRequestForm`, `FamilyForm`, `CitizenForm`, `PublicFacilityForm`, `pengaduan.blade.php`)**: Mengganti seluruh placeholder yang menyebut nama kelurahan, kode wilayah, atau dusun tertentu (`pemdes.tompobulu`, `Samaenre`, `SMR`, `730735`, `Karawa`, `Dusun Selatan`) menjadi contoh umum.

## [1.1.6] - 2026-12-07

### Diperbaiki
- **Hapus Teks Duplikat Notifikasi Backup (`HasTelegramNotification`)**: Menghapus baris `📌 Backup Data` di bawah header `✅ BACKUP SUKSES` agar notifikasi Telegram lebih ringkas tanpa pengulangan kata backup.

## [1.1.5] - 2026-12-06

### Diperbaiki
- **Footer Default Notifikasi Telegram (`TelegramHelper`)**: Menggunakan label ringkas `CMS Kelurahan` saat notifikasi dikirim di luar konteks kelurahan tertentu.

## [1.1.4] - 2026-12-06

### Perbaikan
- **Format Bulan Notifikasi Telegram (`TelegramHelper`)**: Menggunakan `locale('id')->translatedFormat('d M Y, H:i')` pada footer notifikasi Telegram agar nama bulan tampil dalam bahasa Indonesia.

## [1.1.3] - 2026-12-05

### Perbaikan
- **Isolasi Tenant API Telemetri (`bootstrap/app.php`, `TelemetryController`)**: Menambahkan middleware `ResolveKelurahan` pada rute API sehingga endpoint `/api/v1/internal/telemetry` mengembalikan data konten, layanan, dan identitas kelurahan sesuai subdomain masing-masing.

## [1.1.2] - 2026-12-05

### Perbaikan
- **Penamaan Arsip Backup (`config/backup.php`)**: Menggunakan prefix tetap `cms-kelurahan` sebagai nama arsip backup alih-alih mengambil nama kelurahan baris pertama dari tabel `settings` saat dijalankan via CLI.

## [1.1.1] - 2026-12-05

### Perbaikan
- **Konfigurasi Backup Database Lokal (`config/backup.php`, `routes/console.php`)**: Membatasi target backup hanya untuk database ke disk `local`, menghapus jadwal mingguan `backup:run --only-files`, serta mengaktifkan notifikasi Telegram saat backup berhasil.

## [1.1.0] - 2026-12-05

### Keamanan
- **Isolasi IDOR Lintas Tenant**: Memvalidasi kecocokan `kelurahan_id` pengguna pada `ServiceRequestAttachmentController`, `ServiceRequestLetterController`, `ServiceRequestPolicy`, dan rute `/livewire/preview-file/{filename}`, serta menambahkan test regresi di `TenantIsolationTest`.
- **Isolasi Cache Layanan**: Menggunakan `TenantContext::cacheKey('services_list')` pada `ServiceRequestController::track()`.
- **Penguatan Header & Proxy**: Menghapus header CSP duplikat yang mengizinkan dev Vite dari `public/.htaccess`, menerapkan header keamanan non-CSP (`HSTS`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) pada `/admin*` dan `/livewire*` di `SecurityHeaders`, serta menambahkan konfigurasi `TRUSTED_PROXIES` di `bootstrap/app.php`.
- **Pembaruan Dependensi & Kredensial Seeder**: Memperbarui `filament/*` (`4.17.4`), `dompdf/dompdf` (`3.1.6`), `laravel/framework` (`12.75.0`), `ueberdosis/tiptap-php`, dan `symfony/*` hingga 0 advisori `composer audit`, serta menghapus kata sandi bawaan hardcoded di `DefaultDataSeeder`.
- **Sanitasi HTML Server-Side**: Menambahkan `App\Support\HtmlSanitizer` berbasis `symfony/html-sanitizer` dan menerapkannya pada seluruh tampilan publik yang merender konten `RichEditor`, serta merapikan daftar tabel pada rute `/init`.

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
