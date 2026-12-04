<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;

class LetterSequence extends Model
{
    use BelongsToKelurahan;

    protected $fillable = [
        'kelurahan_id', 'year',
        'last_number',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_number' => 'integer',
        ];
    }
}
