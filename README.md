# CMS Kelurahan Kabupaten Sinjai

Sistem informasi portal resmi dan layanan administrasi kelurahan multi-tenant berbasis Laravel 12 dan Filament v4 untuk 13 kelurahan di Kabupaten Sinjai. Seluruh subdomain kelurahan dijalankan dari satu basis kode dan satu basis data dengan isolasi data, berkas, dan cache per kelurahan.

## Prasyarat Sistem

- PHP 8.2 atau lebih baru (ekstensi `mbstring`, `openssl`, `pdo_mysql` atau `pdo_sqlite`, `gd`, `zip`, `curl`)
- Composer 2.x
- Node.js 20+ dan npm
- MySQL 8.0+ atau MariaDB 10.6+ (produksi) atau SQLite (pengembangan lokal)

## Instalasi Lokal

```bash
composer setup
php artisan migrate:fresh --seed
php artisan kelurahan:init --all
```

Jalankan server pengembangan:

```bash
composer dev
```

## Perintah Operasional Utama

- `php artisan kelurahan:init --all` — Menyiapkan pengaturan dasar, kategori berita, dan 16 layanan standar untuk seluruh kelurahan aktif.
- `php artisan kelurahan:init <slug>` — Menyiapkan satu kelurahan tertentu (contoh: `php artisan kelurahan:init samaenre`).
- `php artisan simpeg:sync` — Sinkronisasi manual data pegawai ASN kelurahan dari API SIMPEG (atau gunakan tombol **Sinkronkan SIMPEG** pada menu Perangkat Kelurahan).
- `php artisan backup:run --only-db` — Mencadangkan basis data.
- `php artisan queue:work --stop-when-empty` — Memproses antrean pekerjaan.

## Konfigurasi Lingkungan Penting

Salin `.env.example` ke `.env` dan sesuaikan variabel berikut pada lingkungan produksi:

- `APP_ENV=production` dan `APP_DEBUG=false`
- `SESSION_DOMAIN=null` (wajib agar cookie sesi login terpisah per subdomain kelurahan)
- `BSRE_BASE_URL=https://tte.sinjaikab.go.id/bridge`, `BSRE_USERNAME`, `BSRE_PASSWORD`, `BSRE_MOCK=false`
- `SIMPEG_BASE_URL=https://apps.sinjaikab.go.id/api/pegawai`

Panduan konfigurasi VirtualHost Apache untuk 13 subdomain tersedia di [docs/DEPLOYMENT_APACHE.md](docs/DEPLOYMENT_APACHE.md).
