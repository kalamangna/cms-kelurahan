<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class AgendaController extends Controller
{
    /**
     * Menampilkan halaman kalender kegiatan dan daftar agenda kelurahan.
     */
    public function index(Request $request)
    {
        $today = now()->toDateString();

        $agendaModels = Agenda::published()
            ->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $agendas = $agendaModels->map(function (Agenda $agenda) use ($today): array {
            $startStr = $agenda->start_date->format('Y-m-d');
            $endStr = $agenda->effective_end_date->format('Y-m-d');

            $status = match (true) {
                $startStr <= $today && $endStr >= $today => 'Berlangsung',
                $startStr > $today => 'Akan Datang',
                default => 'Selesai',
            };

            return [
                'id' => $agenda->id,
                'title' => $agenda->title,
                'slug' => $agenda->slug,
                'status' => $status,
                'start_date' => $startStr,
                'end_date' => $endStr,
                'schedule' => $agenda->formattedSchedule(),
                'location' => $agenda->location,
                'organizer' => $agenda->organizer,
                'description' => $agenda->description,
                'is_annual' => (bool) $agenda->is_annual,
                'google_calendar_url' => $agenda->google_calendar_url,
                'ics_url' => route('agendas.ics', $agenda->slug),
                'whatsapp_url' => $agenda->whatsapp_share_url,
            ];
        })->values();

        $upcomingCount = $agendaModels->filter(
            fn (Agenda $a): bool => $a->effective_end_date->format('Y-m-d') >= $today
        )->count();

        $annualCount = $agendaModels->where('is_annual', true)->count();

        return view('agendas.index', [
            'agendas' => $agendas,
            'upcomingCount' => $upcomingCount,
            'annualCount' => $annualCount,
            'initialTab' => in_array($request->query('tab'), ['kalender', 'daftar', 'tahunan'], true)
                ? $request->query('tab')
                : 'kalender',
        ]);
    }

    /**
     * Mengunduh berkas kalender iCalendar (.ics) untuk agenda tertentu.
     */
    public function ics(Agenda $agenda): Response
    {
        abort_unless($agenda->is_published, 404);

        $tz = config('app.timezone', 'Asia/Makassar');
        $uid = $agenda->slug.'@'.parse_url(config('app.url', 'http://localhost'), PHP_URL_HOST);
        $dtStamp = now()->utc()->format('Ymd\THis\Z');

        if ($agenda->start_time) {
            $startDt = Carbon::parse($agenda->start_date->format('Y-m-d').' '.$agenda->start_time, $tz);
            $endTimeStr = $agenda->end_time ?: $startDt->copy()->addHour()->format('H:i:s');
            $endDt = Carbon::parse($agenda->effective_end_date->format('Y-m-d').' '.$endTimeStr, $tz);

            $dtStartLine = 'DTSTART:'.$startDt->utc()->format('Ymd\THis\Z');
            $dtEndLine = 'DTEND:'.$endDt->utc()->format('Ymd\THis\Z');
        } else {
            $dtStartLine = 'DTSTART;VALUE=DATE:'.$agenda->start_date->format('Ymd');
            $dtEndLine = 'DTEND;VALUE=DATE:'.$agenda->effective_end_date->copy()->addDay()->format('Ymd');
        }

        $escape = fn (string $text): string => str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'],
            $text
        );

        $descriptionParts = array_filter([
            $agenda->organizer ? 'Penyelenggara: '.$agenda->organizer : null,
            $agenda->description ? strip_tags($agenda->description) : null,
        ]);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CMS Kelurahan//Agenda Kegiatan//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.$dtStamp,
            $dtStartLine,
            $dtEndLine,
            'SUMMARY:'.$escape($agenda->title),
            'DESCRIPTION:'.$escape(implode("\n", $descriptionParts)),
            'LOCATION:'.$escape((string) ($agenda->location ?? '')),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="agenda-'.$agenda->slug.'.ics"',
        ]);
    }
}
