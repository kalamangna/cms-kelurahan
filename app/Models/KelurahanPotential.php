<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class KelurahanPotential extends Model
{
    use BelongsToKelurahan;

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
