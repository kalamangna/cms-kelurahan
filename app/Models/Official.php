<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Services\TenantContext;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Official extends Model
{
    use BelongsToKelurahan, SoftDeletes;

    protected $fillable = [
        'kelurahan_id',
        'parent_id',
        'name',
        'nip',
        'nik',
        'position',
        'rank',
        'eselon',
        'is_plt',
        'source',
        'simpeg_jabatan_id',
        'synced_at',
        'photo',
        'level',
        'order',
    ];

    protected $hidden = [
        'nik',
    ];

    protected $casts = [
        'nik' => 'encrypted',
        'is_plt' => 'boolean',
        'synced_at' => 'datetime',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Official::class, 'parent_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Official::class, 'parent_id')->orderBy('order', 'asc');
    }

    protected static function booted(): void
    {
        static::saving(function (Official $official): void {
            if ($official->isDirty('photo') && $official->photo) {
                $official->photo = ImageHelper::convertToWebp($official->photo, 'officials', 80, 500);
            }
        });

        $forgetCache = fn () => Cache::forget(app(TenantContext::class)->cacheKey('home_village_head'));
        static::saved($forgetCache);
        static::deleted($forgetCache);
    }
}
