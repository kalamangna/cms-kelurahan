<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;

class GuestBook extends Model
{
    use BelongsToKelurahan;

    protected $fillable = ['kelurahan_id', 'name', 'institution_address', 'phone', 'purpose'];
}
