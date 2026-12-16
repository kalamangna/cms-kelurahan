# CMS Kelurahan Kabupaten Sinjai

Sistem informasi portal resmi multi-tenant untuk seluruh kelurahan di Kabupaten Sinjai berbasis Laravel 12 dan Filament v4.

## Prasyarat Sistem

- PHP 8.2 atau lebih baru
- Composer 2
- Node.js 20 atau lebih baru dan npm
- SQLite untuk pengembangan lokal atau MySQL 8.0 maupun MariaDB 10.6 untuk produksi

## Langkah Instalasi

```bash
composer setup
php artisan migrate:fresh --seed
```

## Perintah Operasional Utama

```bash
# Jalankan server pengembangan lokal dan Vite secara bersamaan
composer dev

# Jalankan pengujian otomatis
composer test

# Kompilasi aset produksi
npm run build
```

## Konfigurasi Lingkungan Penting

| Variabel | Fungsi | Nilai Default |
| :--- | :--- | :--- |
| `SEED_ADMIN_USERNAME` | Username akun admin bawaan saat seeding | `—` |
| `SEED_ADMIN_PASSWORD` | Kata sandi akun admin bawaan saat seeding | `—` |
| `ADMIN_IDLE_TIMEOUT` | Batas waktu tidak aktif panel admin dalam menit | `30` |
| `BSRE_BASE_URL` | Alamat layanan tanda tangan elektronik BSrE | `https://tte.sinjaikab.go.id/bridge` |
| `BSRE_MOCK` | Mode simulasi BSrE untuk pengujian lokal | `false` |
| `MONITORING_API_KEY` | Kunci autentikasi endpoint telemetri WebMon | `—` |
