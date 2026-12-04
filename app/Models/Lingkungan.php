<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lingkungan extends Model
{
    use BelongsToKelurahan;

    protected $table = 'lingkungans';

    protected $fillable = [
        'kelurahan_id',
        'name',
        'head_name',
        'head_phone',
        'geojson',
        'total_rt',
        'total_rw',
        'rt_rw_directory',
        'show_public_contacts',
    ];

    protected $casts = [
        'rt_rw_directory' => 'array',
        'show_public_contacts' => 'boolean',
    ];

    public function citizens(): HasMany
    {
        return $this->hasMany(Citizen::class);
    }

    public function families(): HasMany
    {
        return $this->hasMany(Family::class);
    }
}
