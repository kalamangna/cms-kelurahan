<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToKelurahan;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Agenda extends Model
{
    use Auditable, BelongsToKelurahan, HasSlug, SoftDeletes;

    protected $fillable = [
        'kelurahan_id',
        'title',
        'slug',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'location',
        'organizer',
        'description',
        'is_annual',
        'is_published',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_annual' => 'boolean',
        'is_published' => 'boolean',
    ];

    /**
     * Scope hanya agenda yang berstatus tayang.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Mengembalikan tanggal selesai efektif (fallback ke tanggal mulai).
     */
    public function getEffectiveEndDateAttribute(): Carbon
    {
        return $this->end_date ?? $this->start_date;
    }

    /**
     * Format rentang tanggal dan jam dalam Bahasa Indonesia.
     */
    public function formattedSchedule(): string
    {
        $start = $this->start_date->locale('id')->translatedFormat('d M Y');
        $end = $this->end_date?->locale('id')->translatedFormat('d M Y');

        $dateText = ($end && ! $this->start_date->isSameDay($this->end_date))
            ? "{$start} – {$end}"
            : $start;

        if ($this->start_time) {
            $startTime = substr((string) $this->start_time, 0, 5);
            $endTime = $this->end_time ? substr((string) $this->end_time, 0, 5) : null;
            $timeText = $endTime ? "{$startTime} – {$endTime} WITA" : "{$startTime} WITA";

            return "{$dateText} • {$timeText}";
        }

        return $dateText;
    }

    /**
     * Menghasilkan tautan tambah acara ke Google Calendar.
     */
    public function getGoogleCalendarUrlAttribute(): string
    {
        $tz = config('app.timezone', 'Asia/Makassar');

        if ($this->start_time) {
            $startDt = Carbon::parse($this->start_date->format('Y-m-d').' '.$this->start_time, $tz);
            $endDateStr = $this->effective_end_date->format('Y-m-d');
            $endTimeStr = $this->end_time ?: $startDt->copy()->addHour()->format('H:i:s');
            $endDt = Carbon::parse($endDateStr.' '.$endTimeStr, $tz);

            $dates = $startDt->utc()->format('Ymd\THis\Z').'/'.$endDt->utc()->format('Ymd\THis\Z');
        } else {
            // Acara seharian: tanggal akhir Google Calendar bersifat eksklusif (+1 hari)
            $startStr = $this->start_date->format('Ymd');
            $endStr = $this->effective_end_date->copy()->addDay()->format('Ymd');
            $dates = "{$startStr}/{$endStr}";
        }

        $details = trim(implode("\n\n", array_filter([
            $this->organizer ? "Penyelenggara: {$this->organizer}" : null,
            $this->description ? strip_tags($this->description) : null,
        ])));

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->title,
            'dates' => $dates,
            'details' => $details,
            'location' => (string) ($this->location ?? ''),
        ]);
    }

    /**
     * Menghasilkan tautan bagikan agenda ke WhatsApp.
     */
    public function getWhatsappShareUrlAttribute(): string
    {
        $lines = [
            "*Agenda Kelurahan: {$this->title}*",
            'Jadwal: '.$this->formattedSchedule(),
        ];

        if ($this->location) {
            $lines[] = "Lokasi: {$this->location}";
        }

        if ($this->organizer) {
            $lines[] = "Penyelenggara: {$this->organizer}";
        }

        $lines[] = url('/agenda');

        return 'https://api.whatsapp.com/send?text='.rawurlencode(implode("\n", $lines));
    }
}
