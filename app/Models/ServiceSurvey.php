<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceSurvey extends Model
{
    use BelongsToKelurahan;

    /**
     * 9 unsur Survei Kepuasan Masyarakat sesuai PermenPAN-RB Nomor 14 Tahun 2017.
     *
     * @var array<string, array{label: string, question: string}>
     */
    public const ELEMENTS = [
        'u1' => [
            'label' => 'Persyaratan',
            'question' => 'Kesesuaian persyaratan pelayanan dengan jenis pelayanannya',
        ],
        'u2' => [
            'label' => 'Prosedur',
            'question' => 'Kemudahan tahapan prosedur pelayanan di kantor kelurahan',
        ],
        'u3' => [
            'label' => 'Waktu Penyelesaian',
            'question' => 'Kecepatan waktu dalam memberikan pelayanan',
        ],
        'u4' => [
            'label' => 'Biaya dan Tarif',
            'question' => 'Kewajaran biaya atau tarif layanan tanpa pungutan liar',
        ],
        'u5' => [
            'label' => 'Produk Layanan',
            'question' => 'Kesesuaian hasil pelayanan dengan ketentuan yang ditetapkan',
        ],
        'u6' => [
            'label' => 'Kompetensi Pelaksana',
            'question' => 'Kemampuan dan keterampilan petugas dalam memberikan pelayanan',
        ],
        'u7' => [
            'label' => 'Perilaku Pelaksana',
            'question' => 'Kesopanan dan keramahan petugas dalam melayani warga',
        ],
        'u8' => [
            'label' => 'Penanganan Pengaduan',
            'question' => 'Kualitas penanganan saran, masukan, dan pengaduan warga',
        ],
        'u9' => [
            'label' => 'Sarana dan Prasarana',
            'question' => 'Kualitas sarana dan prasarana ruang pelayanan kelurahan',
        ],
    ];

    /**
     * Label skala penilaian 1 sampai 4.
     *
     * @var array<int, string>
     */
    public const SCALE_LABELS = [
        1 => 'Tidak Sesuai',
        2 => 'Kurang Sesuai',
        3 => 'Sesuai',
        4 => 'Sangat Sesuai',
    ];

    /**
     * Pilihan pendidikan terakhir sesuai standar SKM.
     *
     * @var array<int, string>
     */
    public const EDUCATIONS = [
        'SD',
        'SMP',
        'SMA',
        'Diploma',
        'S1',
        'S2',
        'S3',
        'Lainnya',
    ];

    /**
     * Pilihan pekerjaan responden.
     *
     * @var array<int, string>
     */
    public const OCCUPATIONS = [
        'Petani atau Nelayan',
        'Wirausaha',
        'Pegawai Swasta',
        'PNS',
        'TNI atau Polri',
        'Pelajar atau Mahasiswa',
        'Ibu Rumah Tangga',
        'Lainnya',
    ];

    protected $fillable = [
        'kelurahan_id',
        'service_id',
        'respondent_name',
        'gender',
        'age',
        'education',
        'occupation',
        'u1',
        'u2',
        'u3',
        'u4',
        'u5',
        'u6',
        'u7',
        'u8',
        'u9',
        'feedback',
        'ip_address',
    ];

    protected $casts = [
        'age' => 'integer',
        'u1' => 'integer',
        'u2' => 'integer',
        'u3' => 'integer',
        'u4' => 'integer',
        'u5' => 'integer',
        'u6' => 'integer',
        'u7' => 'integer',
        'u8' => 'integer',
        'u9' => 'integer',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Hitung rata-rata skor 9 unsur untuk satu responden (1.00 - 4.00).
     */
    public function averageScore(): float
    {
        $total = 0;
        foreach (array_keys(self::ELEMENTS) as $key) {
            $total += (int) $this->{$key};
        }

        return round($total / count(self::ELEMENTS), 2);
    }

    /**
     * Hitung nilai IKM untuk satu responden (25.00 - 100.00).
     */
    public function ikmScore(): float
    {
        return round($this->averageScore() * 25, 2);
    }

    /**
     * Konversi nilai IKM menjadi mutu pelayanan A sampai D.
     *
     * @return array{grade: string, label: string, color: string}
     */
    public static function gradeForScore(float $ikm): array
    {
        if ($ikm >= 88.31) {
            return ['grade' => 'A', 'label' => 'Sangat Baik', 'color' => 'emerald'];
        }
        if ($ikm >= 76.61) {
            return ['grade' => 'B', 'label' => 'Baik', 'color' => 'sky'];
        }
        if ($ikm >= 65.00) {
            return ['grade' => 'C', 'label' => 'Kurang Baik', 'color' => 'amber'];
        }

        return ['grade' => 'D', 'label' => 'Tidak Baik', 'color' => 'rose'];
    }
}
