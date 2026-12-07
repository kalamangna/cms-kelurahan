# CMS Kelurahan Kabupaten Sinjai

Sistem informasi portal resmi dan layanan administrasi kelurahan multi-tenant berbasis Laravel 12 dan Filament v4.

## Fitur Utama

- **Arsitektur Multi-Tenant**: Satu basis kode dan satu basis data untuk banyak subdomain kelurahan dengan isolasi data, berkas, dan cache per kelurahan.
- **Profil dan Kelembagaan**: Sejarah, visi misi, karakteristik wilayah, direktori lingkungan beserta pengurus RW dan RT, aparatur kelurahan dengan bagan organisasi, lembaga, dan potensi kelurahan.
- **Informasi Publik**: Berita, pengumuman, galeri foto dan video, serta arsip dokumen dengan filter jenis, klasifikasi informasi, dan tahun.
- **Transparansi dan Statistik**: Statistik indikator per lingkungan dan tahun, Open Data, serta publikasi data.
- **Layanan Masyarakat**: Pengajuan surat mandiri dengan tanda tangan elektronik BSrE, pelacakan tiket, verifikasi QR surat, pengaduan warga, buku tamu, dan halaman kontak.
- **Peta Spasial**: Peta interaktif batas lingkungan berbasis GeoJSON dan sebaran fasilitas umum.
- **Panel Admin**: Pengelolaan konten, data kependudukan, sinkronisasi aparatur dari SIMPEG dan Kepala Lingkungan, log audit, serta pencadangan basis data.

## Prasyarat Sistem

- PHP 8.2 atau lebih baru
- Composer 2.x
- Node.js 20+ dan npm
- SQLite untuk pengembangan lokal, atau MySQL 8.0+ / MariaDB 10.6+

## Instalasi Lokal

```bash
composer setup
php artisan migrate:fresh --seed
php artisan kelurahan:init --all
composer dev
```

Pengujian otomatis:

```bash
composer test
```
