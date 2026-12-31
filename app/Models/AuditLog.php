<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use BelongsToKelurahan;
    use Prunable;

    public const RETENTION_DAYS = 180;

    public const MODEL_LABELS = [
        'Agenda' => 'Agenda',
        'Announcement' => 'Pengumuman',
        'Citizen' => 'Penduduk',
        'Complaint' => 'Pengaduan',
        'Family' => 'Kartu Keluarga',
        'InformationRequest' => 'Permohonan Informasi',
        'Official' => 'Aparatur',
        'Post' => 'Berita',
        'Service' => 'Layanan',
        'ServiceRequest' => 'Permohonan Layanan',
        'Setting' => 'Pengaturan',
        'User' => 'Pengguna',
    ];

    public const FIELD_LABELS = [
        'status' => 'status',
        'admin_response' => 'tanggapan admin',
        'letter_number' => 'nomor surat',
        'letter_date' => 'tanggal surat',
        'draft_pdf_path' => 'berkas draf PDF',
        'signed_pdf_path' => 'berkas surat TTE',
        'tte_status' => 'status TTE',
        'signer_official_id' => 'pejabat penanda tangan',
        'signer_name' => 'nama penanda tangan',
        'signer_position' => 'jabatan penanda tangan',
        'signer_nip' => 'NIP penanda tangan',
        'signer_rank' => 'pangkat penanda tangan',
        'signed_at' => 'waktu tanda tangan',
        'signed_by_user_id' => 'petugas TTE',
        'title' => 'judul',
        'name' => 'nama',
        'content' => 'isi',
        'description' => 'keterangan',
        'category_id' => 'kategori',
        'published_at' => 'tanggal terbit',
        'is_published' => 'status tayang',
        'is_active' => 'status aktif',
        'start_date' => 'tanggal mulai',
        'end_date' => 'tanggal selesai',
        'location' => 'lokasi',
        'position' => 'jabatan',
        'value' => 'nilai',
        'year' => 'tahun',
        'role' => 'peran',
        'username' => 'nama pengguna',
    ];

    protected $fillable = [
        'kelurahan_id', 'user_id',
        'user_name',
        'event',
        'auditable_type',
        'auditable_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    public static function modelLabel(?string $type): string
    {
        if (! $type) {
            return '-';
        }

        $base = class_basename($type);

        return self::MODEL_LABELS[$base] ?? $base;
    }

    public static function fieldLabel(string $key): string
    {
        return self::FIELD_LABELS[$key] ?? str_replace('_', ' ', $key);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
