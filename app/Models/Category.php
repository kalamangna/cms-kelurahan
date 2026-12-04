<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use BelongsToKelurahan, HasSlug, SoftDeletes;

    protected $fillable = ['kelurahan_id', 'name', 'slug'];

    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
