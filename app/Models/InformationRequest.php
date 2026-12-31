<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToKelurahan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class InformationRequest extends Model
{
    use Auditable;
    use BelongsToKelurahan;

    /**
     * Batas waktu tanggapan awal permohonan informasi publik (UU KIP Pasal 22).
     */
    public const SLA_BUSINESS_DAYS = 10;

    public const STATUSES = [
        'Menunggu',
        'Diproses',
        'Selesai',
        'Ditolak',
    ];

    public const DELIVERY_FORMATS = [
        'Digital',
        'Cetak',
    ];

    public const DELIVERY_METHODS = [
        'Email',
        'WhatsApp',
        'Ambil di Kantor Lurah',
    ];

    protected $fillable = [
        'kelurahan_id',
        'ticket_number',
        'applicant_name',
        'applicant_phone',
        'applicant_email',
        'applicant_address',
        'information_requested',
        'purpose',
        'delivery_format',
        'delivery_method',
        'status',
        'response_note',
        'response_file',
        'responded_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            if (empty($request->ticket_number)) {
                $date = now()->format('Ymd');
                do {
                    $random = strtoupper(bin2hex(random_bytes(3)));
                    $ticket = 'PPID-'.$date.'-'.$random;
                } while (self::withoutGlobalScopes()->where('ticket_number', $ticket)->exists());

                $request->ticket_number = $ticket;
            }

            if (empty($request->status)) {
                $request->status = 'Menunggu';
            }
        });

        static::updating(function (self $request): void {
            if ($request->isDirty('status') && in_array($request->status, ['Selesai', 'Ditolak'], true) && empty($request->responded_at)) {
                $request->responded_at = now();
            }
        });

        static::deleting(function (self $request): void {
            $path = $request->response_file;
            if (empty($path) || str_contains($path, '..')) {
                return;
            }

            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }
        });
    }

    public function dueAt(): CarbonImmutable
    {
        $base = $this->created_at ? CarbonImmutable::instance($this->created_at) : CarbonImmutable::now();

        return $base->addWeekdays(self::SLA_BUSINESS_DAYS);
    }

    public function isOverdue(): bool
    {
        if (! in_array($this->status, ['Menunggu', 'Diproses'], true)) {
            return false;
        }

        return now()->gt($this->dueAt());
    }
}
