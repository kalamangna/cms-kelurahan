<?php

namespace App\Support;

class FaqData
{
    /**
     * Daftar pertanyaan umum statis yang kontekstual terhadap pengaturan kelurahan.
     *
     * @param  array<string, mixed>  $siteSettings
     * @return array<int, array{category: string, question: string, answer: string, link_label?: string, link_url?: string}>
     */
    public static function all(array $siteSettings = []): array
    {
        $kelurahanName = trim((string) ($siteSettings['village_name'] ?? ''));
        $regionLabel = $kelurahanName !== '' ? "Kelurahan {$kelurahanName}" : 'Kelurahan';
        $officeHours = trim((string) ($siteSettings['office_hours'] ?? ''));
        $address = trim((string) ($siteSettings['village_address'] ?? ($siteSettings['address'] ?? '')));

        $scheduleAnswer = $officeHours !== ''
            ? "Pelayanan tatap muka di Kantor {$regionLabel} dibuka pada jam kerja {$officeHours}."
            : "Pelayanan tatap muka di Kantor {$regionLabel} dibuka setiap hari Senin sampai Jumat pukul 08.00 sampai 16.00 WITA.";

        if ($address !== '') {
            $scheduleAnswer .= " Lokasi kantor berada di {$address}.";
        }

        return [
            [
                'category' => 'Layanan Administrasi',
                'question' => "Apakah pengurusan layanan administrasi di {$regionLabel} dipungut biaya?",
                'answer' => "Tidak. Seluruh layanan administrasi warga di {$regionLabel} tidak dipungut biaya atau gratis sesuai ketentuan peraturan perundang-undangan.",
                'link_label' => 'Lihat Daftar Layanan',
                'link_url' => '/layanan',
            ],
            [
                'category' => 'Layanan Administrasi',
                'question' => 'Bagaimana cara mengajukan permohonan surat secara daring?',
                'answer' => 'Buka halaman Layanan Mandiri, pilih jenis surat atau layanan yang dibutuhkan, lengkapi formulir beserta dokumen persyaratan, lalu kirim pengajuan untuk memperoleh nomor tiket pelacakan.',
                'link_label' => 'Buka Layanan Mandiri',
                'link_url' => '/layanan',
            ],
            [
                'category' => 'Layanan Administrasi',
                'question' => 'Bagaimana cara melacak status permohonan layanan yang sudah dikirim?',
                'answer' => 'Gunakan fitur Pelacakan Layanan pada halaman Layanan Mandiri dengan memasukkan nomor tiket permohonan untuk melihat status verifikasi hingga surat siap diunduh atau diambil.',
                'link_label' => 'Lacak Permohonan',
                'link_url' => '/layanan',
            ],
            [
                'category' => 'Layanan Administrasi',
                'question' => "Kapan jam operasional pelayanan Kantor {$regionLabel}?",
                'answer' => $scheduleAnswer.' Pengajuan formulir daring tetap dapat dikirim kapan saja melalui portal.',
                'link_label' => 'Lihat Informasi Kontak',
                'link_url' => '/kontak',
            ],
            [
                'category' => 'Pengaduan dan Privasi',
                'question' => 'Bagaimana cara menyampaikan pengaduan atau aspirasi masyarakat?',
                'answer' => 'Kunjungi halaman Pengaduan, isi identitas serta uraian laporan dengan jelas, lalu simpan nomor tiket yang diberikan sistem untuk memantau tindak lanjut petugas.',
                'link_label' => 'Buka Kanal Pengaduan',
                'link_url' => '/pengaduan',
            ],
            [
                'category' => 'Pengaduan dan Privasi',
                'question' => 'Apakah data pribadi dan identitas pelapor dijamin kerahasiaannya?',
                'answer' => "Ya. Pengelolaan portal {$regionLabel} berpedoman pada Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi dan tidak mempublikasikan data sensitif warga secara terbuka.",
                'link_label' => 'Baca Kebijakan Privasi',
                'link_url' => '/kebijakan-privasi',
            ],
            [
                'category' => 'Informasi dan Transparansi',
                'question' => 'Di mana warga dapat melihat dokumen regulasi, publikasi, dan data statistik?',
                'answer' => 'Warga dapat mengakses Arsip Dokumen untuk regulasi dan dokumen PPID, Statistik untuk data kependudukan, Publikasi Data untuk laporan resmi, serta Dataset untuk data terbuka.',
                'link_label' => 'Buka Arsip Dokumen',
                'link_url' => '/dokumen',
            ],
            [
                'category' => 'Informasi dan Transparansi',
                'question' => 'Bagaimana cara mencari berita, pengumuman, atau informasi tertentu dengan cepat?',
                'answer' => 'Gunakan fitur Pencarian Global melalui ikon kaca pembesar di menu atas untuk menelusuri berita, pengumuman, layanan, dokumen, potensi kelurahan, serta tanya jawab.',
                'link_label' => 'Buka Pencarian Global',
                'link_url' => '/cari',
            ],
            [
                'category' => 'Bantuan dan Kontak',
                'question' => "Bagaimana cara menghubungi petugas {$regionLabel} jika mengalami kendala?",
                'answer' => 'Anda dapat menghubungi nomor telepon, WhatsApp, atau alamat email resmi yang tercantum pada halaman Kontak, atau mengisi pesan pada halaman Buku Tamu.',
                'link_label' => 'Hubungi Kami',
                'link_url' => '/kontak',
            ],
        ];
    }
}
