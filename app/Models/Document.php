<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use BelongsToKelurahan, HasSlug, SoftDeletes;

    private const FILE_STYLE_MAP = [
        'pdf' => ['icon' => 'fa-file-pdf', 'bg' => 'bg-red-50 dark:bg-red-500/10', 'text' => 'text-red-600 dark:text-red-400'],
        'doc' => ['icon' => 'fa-file-word', 'bg' => 'bg-blue-50 dark:bg-blue-500/10', 'text' => 'text-blue-600 dark:text-blue-400'],
        'docx' => ['icon' => 'fa-file-word', 'bg' => 'bg-blue-50 dark:bg-blue-500/10', 'text' => 'text-blue-600 dark:text-blue-400'],
        'xls' => ['icon' => 'fa-file-excel', 'bg' => 'bg-emerald-50 dark:bg-emerald-500/10', 'text' => 'text-emerald-600 dark:text-emerald-400'],
        'xlsx' => ['icon' => 'fa-file-excel', 'bg' => 'bg-emerald-50 dark:bg-emerald-500/10', 'text' => 'text-emerald-600 dark:text-emerald-400'],
        'ppt' => ['icon' => 'fa-file-powerpoint', 'bg' => 'bg-orange-50 dark:bg-orange-500/10', 'text' => 'text-orange-600 dark:text-orange-400'],
        'pptx' => ['icon' => 'fa-file-powerpoint', 'bg' => 'bg-orange-50 dark:bg-orange-500/10', 'text' => 'text-orange-600 dark:text-orange-400'],
        'zip' => ['icon' => 'fa-file-zipper', 'bg' => 'bg-amber-50 dark:bg-amber-500/10', 'text' => 'text-amber-600 dark:text-amber-400'],
    ];

    private const CLASSIFICATION_BADGE_MAP = [
        'berkala' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-500/20',
        'serta_merta' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-500/20',
        'setiap_saat' => 'bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-200/80 dark:border-sky-500/20',
    ];

    public const CATEGORY_OPTIONS = [
        'sk_lurah' => 'Keputusan Lurah',
        'se_lurah' => 'Surat Edaran Lurah',
        'standar_pelayanan' => 'Standar Pelayanan',
        'perencanaan' => 'Dokumen Perencanaan',
        'laporan' => 'Laporan Penyelenggaraan',
        'lainnya' => 'Dokumen Lainnya',
    ];

    public const INFORMATION_CLASSIFICATION_OPTIONS = [
        'berkala' => 'Informasi Berkala',
        'serta_merta' => 'Informasi Serta-Merta',
        'setiap_saat' => 'Informasi Setiap Saat',
    ];

    protected $fillable = [
        'kelurahan_id', 'title',
        'slug',
        'file',
        'description',
        'category',
        'information_classification',
        'document_number',
        'year',
        'published_date',
    ];

    protected $casts = [
        'year' => 'integer',
        'published_date' => 'date',
    ];

    public function getCategoryLabelAttribute(): ?string
    {
        return self::CATEGORY_OPTIONS[$this->category] ?? null;
    }

    public function getInformationClassificationLabelAttribute(): ?string
    {
        return self::INFORMATION_CLASSIFICATION_OPTIONS[$this->information_classification] ?? null;
    }

    public function getFileExtensionAttribute(): string
    {
        return $this->file ? strtolower(pathinfo($this->file, PATHINFO_EXTENSION)) : 'file';
    }

    public function getFileStyleAttribute(): array
    {
        return self::FILE_STYLE_MAP[$this->file_extension] ?? [
            'icon' => 'fa-file-lines',
            'bg' => 'bg-slate-100 dark:bg-slate-800',
            'text' => 'text-slate-600 dark:text-slate-400',
        ];
    }

    public function getClassificationBadgeClassAttribute(): ?string
    {
        return self::CLASSIFICATION_BADGE_MAP[$this->information_classification] ?? null;
    }

    public function getFormattedFileSizeAttribute(): ?string
    {
        if (! $this->file) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($this->file)) {
            return null;
        }

        $bytes = (int) $disk->size($this->file);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}
