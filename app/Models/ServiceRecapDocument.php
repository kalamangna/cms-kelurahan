<?php

namespace App\Models;

use App\Traits\BelongsToKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ServiceRecapDocument extends Model
{
    use BelongsToKelurahan;

    protected $fillable = [
        'kelurahan_id',
        'module',
        'title',
        'period_label',
        'filters',
        'total_rows',
        'signed_pdf_path',
        'signed_pdf_hash',
        'verification_token',
        'signer_official_id',
        'signer_name',
        'signer_position',
        'signer_nik_masked',
        'signed_by_user_id',
        'signed_at',
        'is_mock',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'total_rows' => 'integer',
            'signed_at' => 'datetime',
            'is_mock' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $document): void {
            $path = (string) $document->signed_pdf_path;
            if ($path === '' || str_contains($path, '..')) {
                return;
            }

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        });
    }

    public function signerOfficial(): BelongsTo
    {
        return $this->belongsTo(Official::class, 'signer_official_id');
    }

    public function signedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by_user_id');
    }
}
