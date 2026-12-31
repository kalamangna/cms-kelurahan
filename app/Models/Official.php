<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Services\TenantContext;
use App\Traits\Auditable;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Official extends Model
{
    use Auditable, BelongsToKelurahan, SoftDeletes;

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

    /**
     * Mengembalikan NIP 18 digit terformat baku BKN (8-6-1-3) untuk tampilan publik.
     */
    public function getFormattedNipAttribute(): ?string
    {
        $raw = (string) ($this->nip ?? '');
        $digits = preg_replace('/\D/', '', $raw);

        if (strlen($digits) === 18) {
            return substr($digits, 0, 8).' '.substr($digits, 8, 6).' '.substr($digits, 14, 1).' '.substr($digits, 15, 3);
        }

        return $raw !== '' ? $raw : null;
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
