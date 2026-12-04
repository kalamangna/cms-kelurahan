<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;

class PublicFacility extends Model
{
    use BelongsToKelurahan;

    protected $fillable = ['kelurahan_id', 'name', 'type', 'latitude', 'longitude', 'address', 'description'];
}
