<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Auditable;
    use BelongsToKelurahan;

    protected $fillable = ['kelurahan_id', 'key', 'value'];
}
