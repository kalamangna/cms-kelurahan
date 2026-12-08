<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class KelurahanPotential extends Model
{
    use BelongsToKelurahan;

    public const CATEGORIES = [
        'Pariwisata' => 'Pariwisata',
        'Pertanian & Perkebunan' => 'Pertanian & Perkebunan',
        'Peternakan' => 'Peternakan',
        'Perikanan & Kelautan' => 'Perikanan & Kelautan',
        'UMKM & Ekonomi Kreatif' => 'UMKM & Ekonomi Kreatif',
        'Seni & Budaya' => 'Seni & Budaya',
    ];

    /**
     * Mengembalikan kelas badge Tailwind sesuai kategori potensi.
     */
    public static function badgeClasses(?string $category): string
    {
        return match ($category) {
            'Pariwisata' => 'bg-blue-50/90 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 border-blue-100 dark:border-blue-900',
            'Pertanian & Perkebunan' => 'bg-emerald-50/90 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-100 dark:border-emerald-900',
            'Peternakan' => 'bg-amber-50/90 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border-amber-100 dark:border-amber-900',
            'Perikanan & Kelautan' => 'bg-cyan-50/90 dark:bg-cyan-950/70 text-cyan-700 dark:text-cyan-300 border-cyan-100 dark:border-cyan-900',
            'UMKM & Ekonomi Kreatif' => 'bg-orange-50/90 dark:bg-orange-950/70 text-orange-700 dark:text-orange-300 border-orange-100 dark:border-orange-900',
            default => 'bg-rose-50/90 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-100 dark:border-rose-900',
        };
    }

    protected $table = 'kelurahan_potentials';

    protected $fillable = [
        'kelurahan_id',
        'title',
        'slug',
        'category',
        'description',
        'image',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (KelurahanPotential $potential): void {
            if (empty($potential->slug)) {
                $potential->slug = Str::slug($potential->title);
            }
            if ($potential->image) {
                $potential->image = ImageHelper::convertToWebp($potential->image, 'potentials');
            }
        });

        static::updating(function (KelurahanPotential $potential): void {
            if (empty($potential->slug)) {
                $potential->slug = Str::slug($potential->title);
            }
            if ($potential->isDirty('image') && $potential->image) {
                $potential->image = ImageHelper::convertToWebp($potential->image, 'potentials');
            }
        });
    }
}
