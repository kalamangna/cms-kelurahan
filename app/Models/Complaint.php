<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    use Auditable;
    use BelongsToKelurahan;

    protected $fillable = ['kelurahan_id', 'ticket_number', 'name', 'phone', 'title', 'content', 'status', 'response'];

    protected static function booted()
    {
        static::creating(function ($complaint) {
            $date = now()->format('Ymd');
            $random = strtoupper(bin2hex(random_bytes(3)));
            $complaint->ticket_number = 'ADV-'.$date.'-'.$random;
            if (empty($complaint->status)) {
                $complaint->status = 'Menunggu';
            }
        });
    }
}
