<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Institution extends Model
{
    use BelongsToKelurahan, HasFactory;

    protected $fillable = [
        'kelurahan_id', 'name',
        'slug',
        'logo',
        'description',
        'management',
    ];

    protected $casts = [
        'management' => 'array',
    ];

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($institution) {
            if (empty($institution->slug)) {
                $institution->slug = Str::slug($institution->name);
            }
            if ($institution->logo) {
                $institution->logo = ImageHelper::convertToWebp($institution->logo, 'institutions');
            }
        });

        static::updating(function ($institution) {
            if ($institution->isDirty('name') && empty($institution->slug)) {
                $institution->slug = Str::slug($institution->name);
            }
            if ($institution->isDirty('logo') && $institution->logo) {
                $institution->logo = ImageHelper::convertToWebp($institution->logo, 'institutions');
            }
        });
    }
}
