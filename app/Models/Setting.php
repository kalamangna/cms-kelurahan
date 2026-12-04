<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToKelurahan;

    protected $fillable = ['kelurahan_id', 'key', 'value'];
}
