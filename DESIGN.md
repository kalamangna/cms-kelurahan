---
name: Portal Resmi Website Kelurahan (CMS Kelurahan)
description: Sistem desain antarmuka portal informasi publik, layanan mandiri warga, transparansi anggaran, dan data kependudukan kelurahan berbasis Laravel 12 dan Tailwind CSS v4.
colors:
  primary: "#3b82f6"
  primary-strong: "#2563eb"
  primary-deep: "#1d4ed8"
  primary-tint: "#eff6ff"
  canvas-light: "#f8fafc"
  surface-light: "#ffffff"
  border-light: "#e2e8f0"
  text-primary-light: "#0f172a"
  text-secondary-light: "#475569"
  text-muted-light: "#64748b"
  canvas-dark: "#020617"
  surface-dark: "#0f172a"
  border-dark: "#1e293b"
  text-primary-dark: "#f1f5f9"
  text-secondary-dark: "#cbd5e1"
  text-muted-dark: "#94a3b8"
  success: "#059669"
  warning: "#d97706"
  danger: "#e11d48"
  info: "#0284c7"
typography:
  display:
    fontFamily: "Poppins, ui-sans-serif, system-ui, sans-serif"
    fontSize: "3rem"
    fontWeight: 800
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Poppins, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "-0.02em"
  title:
    fontFamily: "Poppins, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.35
    letterSpacing: "-0.01em"
  body:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.75
  label:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 700
    lineHeight: 1.4
    letterSpacing: "0.05em"
  micro:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.6875rem"
    fontWeight: 700
    lineHeight: 1.35
    letterSpacing: "0.08em"
rounded:
  lg: "8px"
  xl: "12px"
  2xl: "16px"
  3xl: "24px"
  full: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "32px"
components:
  button-primary:
    backgroundColor: "{colors.primary-strong}"
    textColor: "{colors.surface-light}"
    typography: "{typography.label}"
    rounded: "{rounded.xl}"
    padding: "10px 20px"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.primary-deep}"
  button-secondary:
    backgroundColor: "{colors.surface-light}"
    textColor: "{colors.text-secondary-light}"
    typography: "{typography.label}"
    rounded: "{rounded.xl}"
    padding: "10px 20px"
    height: "44px"
  card-surface:
    backgroundColor: "{colors.surface-light}"
    textColor: "{colors.text-primary-light}"
    rounded: "{rounded.2xl}"
    padding: "24px"
  input-field:
    backgroundColor: "{colors.canvas-light}"
    textColor: "{colors.text-primary-light}"
    rounded: "{rounded.xl}"
    padding: "10px 16px"
    height: "44px"
  badge-status:
    backgroundColor: "{colors.primary-tint}"
    textColor: "{colors.primary-deep}"
    typography: "{typography.micro}"
    rounded: "{rounded.full}"
    padding: "4px 10px"
---

# Design System: Portal Resmi Website Kelurahan (CMS Kelurahan)

## Overview
**Creative North Star: "Layanan Kelurahan Terbuka"**
Portal kelurahan membantu warga membaca berita, memeriksa anggaran, mengunduh arsip dokumen, dan mengajukan surat tanpa hambatan. Desain memprioritaskan keterbacaan, kontras terang dan gelap yang jelas, serta sasaran sentuh nyaman di ponsel.

Seluruh token tema hidup di blok `@theme` pada `resources/css/app.css` (Tailwind v4, tanpa `tailwind.config.js`). Setiap kelurahan dapat mengganti warna aksen utama lewat pengaturan `primary_color` di panel admin; skrip tata letak menghitung skala turunan dengan `color-mix()` sehingga komponen tetap seragam di setiap kelurahan.

**Key Characteristics:**
- Mobile-first dengan breakpoint Tailwind bawaan (`sm`, `md`, `lg`, `xl`)
- Mode gelap berbasis class (`.dark` pada `<html>`) lewat `@custom-variant dark`
- Warna aksen dinamis per kelurahan dari skala `primary-*` (default `blue`)
- Kontras teks minimum WCAG AA (`4.5:1` untuk teks normal) pada tema terang maupun gelap
- Dukungan `prefers-reduced-motion: reduce` tanpa memutus umpan balik warna status

## Colors
Palet menggabungkan aksen biru sebagai warna default layanan publik dengan skala netral `slate` yang tenang dan warna semantik tegas.

### Primary
- **Blue Default** (`#3b82f6`): titik awal aksen `--color-primary-500` ketika kelurahan belum menentukan `primary_color` khusus.
- **Blue Action** (`#2563eb`): latar tombol aksi utama (`primary-600`).
- **Blue Deep** (`#1d4ed8`): kondisi hover tombol utama, tautan aktif, dan teks aksen pada latar terang (`primary-700`).
- **Blue Tint** (`#eff6ff`): latar halus pill status dan penanda aktif (`primary-50`).

### Neutral
- **Canvas Light** (`#f8fafc`): latar halaman utama tema terang (`slate-50`).
- **Surface Light** (`#ffffff`): latar kartu, header modal, dan panel formulir.
- **Border Light** (`#e2e8f0`): garis pembatas redup kartu dan input (`slate-200`).
- **Text Primary Light** (`#0f172a`): judul dan konten utama (`slate-900`).
- **Text Secondary Light** (`#475569`): paragraf artikel dan deskripsi (`slate-600`).
- **Text Muted Light** (`#64748b`): label sekunder dan metadata pada latar terang (`slate-500`, kontras ~4.76:1 di atas putih).
- **Canvas Dark** (`#020617`): latar halaman dan footer tema gelap (`slate-950`).
- **Surface Dark** (`#0f172a`): latar kartu dan panel tema gelap (`slate-900`).
- **Border Dark** (`#1e293b`): garis batas kartu pada tema gelap (`slate-800`).
- **Text Primary Dark** (`#f1f5f9`), **Text Secondary Dark** (`#cbd5e1`), **Text Muted Dark** (`#94a3b8`): pasangan warna teks untuk tema gelap.

### Semantic
- **Success** (`#059669`): status berhasil, berlangsung, dan konfirmasi pengiriman.
- **Warning** (`#d97706`): agenda tahunan, peringatan data, dan proses tertunda.
- **Danger** (`#e11d48`): validasi gagal, tombol keluar, dan status kedaluwarsa.
- **Info** (`#0284c7`): status akan datang, informasi netral, dan panduan.

### Named Rules
**The Dynamic Primary Rule.** Pakai kelas `primary-*` untuk navigasi aktif, tombol utama, dan fokus keyboard; jangan hardcode warna hex tema di dalam file Blade.
**The Static Chart & Brand Rule.** Pakai warna statis Tailwind (`emerald`, `sky`, `amber`) pada grafik data dan warna resmi pihak ketiga (`#1877F2` Facebook, `#25D366` WhatsApp, `#E1306C` Instagram, `#FF0000` YouTube) pada ikon merek agar identitas tetap stabil saat warna tema kelurahan berubah.

## Typography
**Display / Heading Font:** Poppins (`600`, `700`, `800`) dengan fallback `ui-sans-serif, system-ui, sans-serif`.
**Body / Label Font:** Inter (`400`, `500`, `600`, `700`) dengan fallback `ui-sans-serif, system-ui, sans-serif`.

Kombinasi Poppins pada judul dan Inter pada isi memberi pemisahan visual yang tegas antara kepala halaman, data tabel, dan teks bacaan panjang.

### Hierarchy
- **Display** (`800`, `3rem` / `48px`, line-height `1.15`, tracking `-0.025em`): judul hero utama di beranda dan kepala halaman besar.
- **Headline** (`800`, `2.25rem` / `36px`, line-height `1.2`, tracking `-0.02em`): judul bagian utama pada halaman publik.
- **Title** (`700`, `1.125rem` / `18px`, line-height `1.35`, tracking `-0.01em`): judul kartu berita, agenda, layanan, dan modal.
- **Body** (`400`, `1rem` / `16px`, line-height `1.75`, lebar baca `.prose` maksimal `65ch`): isi artikel, kebijakan privasi, dan penjelasan layanan. Input ponsel memakai `16px` (`text-base sm:text-sm`) untuk mencegah zoom otomatis Safari iOS.
- **Label** (`700`, `0.75rem` / `12px`, line-height `1.4`, tracking `0.05em`): tombol, tab, header tabel, dan label formulir.
- **Micro** (`700`, `0.6875rem` / `11px`, line-height `1.35`, tracking `0.08em`): batas bawah teks badge status, tanggal ringkas, dan eyebrow label huruf kapital.

## Layout
Kontainer utama memakai `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8` dengan halaman bacaan panjang dibatasi `max-w-4xl`. Jarak antar bagian memakai skala Tailwind standar (`py-12 md:py-16 lg:py-20` atau `space-y-6`).

- **Grid Responsif:** susun 1 kolom di ponsel (`grid-cols-1`), 2 kolom di tablet (`sm:grid-cols-2` atau `md:grid-cols-2`), dan 3 sampai 6 kolom di desktop (`lg:grid-cols-3`, `lg:grid-cols-6`).
- **Grid Padat:** jadwal shalat memakai `grid-cols-3 sm:grid-cols-5` agar nama waktu tetap terbaca pada layar `320px`.
- **Tabel Data:** bungkus `<table>` dengan `overflow-x-auto` agar tidak memicu scroll horizontal di tingkat halaman.

## Elevation & Depth
Antarmuka memadukan garis batas tipis (`1px solid`) dan bayangan bertingkat lembut Tailwind.
- **Shadow Vocabulary:**
  - `shadow-xs` (`0 1px 2px 0 rgb(0 0 0 / 0.05)`): kontrol filter ringan dan tombol unduh kecil.
  - `shadow-sm` (`0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1)`): kartu daftar reguler dan widget informasi publik.
  - `shadow-lg` (`0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)`): panel utama yang menumpuk di atas hero dan modal dialog.
  - `shadow-2xl`: overlay lightbox galeri dan tombol CTA hero utama.

## Shapes
Sudut membulat menciptakan rasa ramah layanan warga sambil menjaga konsistensi antar komponen:
- **8px (`rounded-lg`)**: kontrol toggle grafik dan item navigasi fokus.
- **12px (`rounded-xl`)**: tombol aksi, input formulir, dan tab filter.
- **16px (`rounded-2xl`)**: kartu agenda, kartu dokumen, dan tombol utama mobile.
- **24px (`rounded-3xl`)**: kontainer bagian besar, kartu widget informasi, dan modal.
- **Full (`rounded-full`)**: badge status, indikator kategori, dan tombol tutup lightbox.

## Components
Komponen reusable utama berada di `resources/views/components/` (`page-header`, `empty-state`, `success-modal`, `honeypot`, `public-info-widget`).

- **Buttons (Primary & Secondary):** target sentuh minimal `44px` (`min-h-11` atau `h-11`) untuk aksi utama dan mobile, sudut `12px`, transisi `200ms`. Lengkap 6 kondisi: default, hover (`primary-700`), focus (`focus-visible:ring-2 focus-visible:ring-primary-500`), active (`active:scale-95`), disabled (`disabled:opacity-50`), dan loading.
- **Cards:** sudut `16px` sampai `24px`, latar putih (`dark:bg-slate-900`), batas `1px` `slate-200/80` (`dark:border-slate-800`), padding `16px` sampai `24px` (`p-5 sm:p-8`). Beri efek angkat (`hover:shadow-xl hover:-translate-y-0.5`) hanya jika seluruh kartu dapat diklik.
- **Inputs & Selects:** tinggi minimal `44px` (`min-h-11`), ukuran teks `16px` pada layar kecil (`text-base sm:text-sm` atau `text-base sm:text-xs`), label permanen di atas kolom, pesan galat tepat di bawah kolom terkait.
- **Navigation & Accessibility:** *skip-to-content link* (`Lewati ke konten utama`) mengarah ke `#main-content`. Menu desktop memakai tombol dropdown ber-`aria-expanded`; footer mobile memakai `min-h-10 py-2`.
- **Gallery Cards (Touch-Aware Overlay):** judul dan tanggal selalu tampil di layar sentuh (`opacity-100`) dengan gradien ringan, dan muncul saat `group-hover` atau `group-focus-within` di desktop (`md:opacity-0`).
- **Empty States:** tampilkan ikon ringan, pesan yang membedakan data kosong dari hasil pencarian tidak cocok, serta tombol reset/aksi bila pengguna sedang memakai filter.

## Do's and Don'ts
### Do:
- **Do** pakai `primary-*` untuk warna tema dan `slate-*` untuk elemen netral di seluruh template Blade.
- **Do** pasang pasangan `dark:` pada setiap latar, garis batas, dan warna teks visual.
- **Do** jaga ukuran teks terbaca minimal `11px` (`text-[11px]`) untuk badge/micro-label dan `12px` (`text-xs`) untuk label utama.
- **Do** gunakan `text-slate-500 dark:text-slate-400` sebagai batas bawah warna teks sekunder agar memenuhi WCAG AA `4.5:1`.
- **Do** pasang `alt` deskriptif pada gambar informasi, `alt="" aria-hidden="true"` pada latar dekoratif, `loading="lazy"` pada gambar di luar lipatan, dan `rel="noopener noreferrer"` pada seluruh tautan `target="_blank"`.
- **Do** pakai `text-base sm:text-sm` (minimal `16px` di mobile) pada kolom input agar Safari iOS tidak melakukan zoom otomatis.

### Don't:
- **Don't** menulis warna hex hardcode untuk warna tema atau teks `.prose` (pakai `var(--color-slate-*)` dan `primary-*`).
- **Don't** memakai `text-[8px]`, `text-[9px]`, atau `text-[10px]` untuk teks terbaca.
- **Don't** memakai `text-slate-400` di atas latar putih atau `dark:text-slate-500` di atas latar `slate-900`.
- **Don't** menambahkan `focus:outline-none` tanpa pasangan `focus-visible:ring-2` atau `focus:ring-2`.
- **Don't** menyembunyikan caption atau aksi penting hanya di balik `:hover` tanpa dukungan layar sentuh dan fokus keyboard.
