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
            ? "Pelayanan tatap muka di Kantor {$regionLabel} dibuka pada {$officeHours}."
            : "Pelayanan tatap muka di Kantor {$regionLabel} dibuka Senin sampai Jumat pukul 08.00 sampai 16.00 WITA.";

        if ($address !== '') {
            $scheduleAnswer .= " Alamat kantor berada di {$address}.";
        }

        return [
            [
                'category' => 'Layanan Administrasi',
                'question' => "Apakah pengurusan layanan administrasi di {$regionLabel} dipungut biaya?",
                'answer' => "Tidak. Seluruh layanan administrasi warga di {$regionLabel} gratis sesuai peraturan perundang-undangan.",
                'link_label' => 'Lihat Daftar Layanan',
                'link_url' => '/layanan',
            ],
            [
                'category' => 'Layanan Administrasi',
                'question' => 'Bagaimana cara mengajukan permohonan surat secara daring?',
                'answer' => 'Buka Layanan Mandiri, pilih jenis layanan, lengkapi formulir dan persyaratan, lalu kirim untuk mendapatkan nomor tiket pelacakan.',
                'link_label' => 'Buka Layanan Mandiri',
                'link_url' => '/layanan',
            ],
            [
                'category' => 'Layanan Administrasi',
                'question' => 'Bagaimana cara melacak status permohonan layanan yang sudah dikirim?',
                'answer' => 'Buka fitur Pelacakan Layanan pada halaman Layanan Mandiri, lalu masukkan nomor tiket untuk melihat progres verifikasi hingga surat siap.',
                'link_label' => 'Lacak Permohonan',
                'link_url' => '/layanan',
            ],
            [
                'category' => 'Layanan Administrasi',
                'question' => "Kapan jam operasional pelayanan Kantor {$regionLabel}?",
                'answer' => $scheduleAnswer.' Pengajuan daring tetap dapat dikirim kapan saja.',
                'link_label' => 'Lihat Kontak',
                'link_url' => '/kontak',
            ],
            [
                'category' => 'Pengaduan dan Privasi',
                'question' => 'Bagaimana cara menyampaikan pengaduan atau aspirasi masyarakat?',
                'answer' => 'Buka halaman Pengaduan, isi identitas dan uraian laporan, lalu simpan nomor tiket untuk memantau tindak lanjut.',
                'link_label' => 'Buka Pengaduan',
                'link_url' => '/pengaduan',
            ],
            [
                'category' => 'Pengaduan dan Privasi',
                'question' => 'Apakah data pribadi dan identitas pelapor dijamin kerahasiaannya?',
                'answer' => "Ya. Pengelolaan data {$regionLabel} berpedoman pada Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi dan tidak mempublikasikan data sensitif warga.",
                'link_label' => 'Baca Kebijakan Privasi',
                'link_url' => '/kebijakan-privasi',
            ],
            [
                'category' => 'Informasi dan Transparansi',
                'question' => 'Di mana warga dapat melihat dokumen regulasi, publikasi, dan data statistik?',
                'answer' => 'Akses Arsip Dokumen untuk regulasi dan PPID, Statistik untuk data kependudukan, Publikasi Data untuk laporan resmi, serta Open Data untuk dataset.',
                'link_label' => 'Buka Arsip Dokumen',
                'link_url' => '/dokumen',
            ],
            [
                'category' => 'Informasi dan Transparansi',
                'question' => 'Bagaimana cara mencari berita, pengumuman, atau informasi tertentu dengan cepat?',
                'answer' => 'Gunakan Pencarian Global lewat ikon pencarian di menu atas untuk menelusuri berita, pengumuman, layanan, dokumen, potensi, dan tanya jawab.',
                'link_label' => 'Buka Pencarian Global',
                'link_url' => '/cari',
            ],
            [
                'category' => 'Bantuan dan Kontak',
                'question' => "Bagaimana cara menghubungi petugas {$regionLabel} jika mengalami kendala?",
                'answer' => 'Hubungi telepon, WhatsApp, atau email resmi pada halaman Kontak, atau kirim pesan melalui Buku Tamu.',
                'link_label' => 'Hubungi Kami',
                'link_url' => '/kontak',
            ],
        ];
    }
}
