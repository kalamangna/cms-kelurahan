<?php

namespace App\Http\Controllers;

use App\Models\InformationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class InformationRequestController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'applicant_phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'applicant_email' => ['nullable', 'required_if:delivery_method,Email', 'email', 'max:255'],
            'applicant_address' => ['required', 'string', 'max:1000'],
            'information_requested' => ['required', 'string', 'max:5000'],
            'purpose' => ['required', 'string', 'max:2000'],
            'delivery_format' => ['required', Rule::in(InformationRequest::DELIVERY_FORMATS)],
            'delivery_method' => ['required', Rule::in(InformationRequest::DELIVERY_METHODS)],
            'privacy_consent' => ['accepted'],
        ], [
            'applicant_phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan minimal 8 digit angka.',
            'applicant_email.required_if' => 'Email wajib diisi jika memilih pengiriman melalui Email.',
            'applicant_email.email' => 'Format alamat email tidak valid.',
            'privacy_consent.accepted' => 'Persetujuan pemrosesan data pribadi wajib dicentang.',
        ]);

        $clean = fn (?string $value): ?string => $value !== null
            ? trim(strip_tags(preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $value)))
            : null;

        $informationRequest = InformationRequest::create([
            'applicant_name' => $clean($validated['applicant_name']),
            'applicant_phone' => preg_replace('/[^0-9+]/', '', $validated['applicant_phone']),
            'applicant_email' => $clean($validated['applicant_email'] ?? null) ?: null,
            'applicant_address' => $clean($validated['applicant_address']),
            'information_requested' => $clean($validated['information_requested']),
            'purpose' => $clean($validated['purpose']),
            'delivery_format' => $validated['delivery_format'],
            'delivery_method' => $validated['delivery_method'],
        ]);

        return redirect()->route('ppid.index')
            ->with('success', 'Permohonan Informasi Terkirim')
            ->with('ticket_number', $informationRequest->ticket_number);
    }

    public function track(Request $request)
    {
        $request->validate([
            'ticket_number' => ['required', 'string', 'max:32'],
        ]);

        $ticket = trim((string) $request->ticket_number);
        $informationRequest = InformationRequest::where('ticket_number', $ticket)->first();
        $initialTrackPayload = $informationRequest ? $this->formatTrackingPayload($informationRequest) : null;

        if ($request->wantsJson() || $request->ajax()) {
            if (! $initialTrackPayload) {
                return response()->json([
                    'found' => false,
                    'message' => 'Nomor tiket permohonan tidak ditemukan.',
                ], 404);
            }

            return response()->json($initialTrackPayload);
        }

        return view('pages.ppid', compact('informationRequest', 'initialTrackPayload'))
            ->with('searched_ticket', $ticket);
    }

    public function downloadResponse(Request $request)
    {
        $request->validate([
            'ticket_number' => ['required', 'string', 'max:32'],
        ]);

        $informationRequest = InformationRequest::where('ticket_number', trim((string) $request->ticket_number))->firstOrFail();
        $path = $informationRequest->response_file;
        $disk = $this->resolveResponseDisk($path);

        if ($disk === null) {
            abort(404, 'Berkas jawaban informasi tidak ditemukan.');
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = $informationRequest->ticket_number.($extension ? '.'.$extension : '');

        return Storage::disk($disk)->download($path, $filename, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveResponseDisk(?string $path): ?string
    {
        if (empty($path) || str_contains($path, '..')) {
            return null;
        }

        if (Storage::disk('local')->exists($path)) {
            return 'local';
        }

        // Fallback untuk berkas lama sebelum migrasi ke disk privat
        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }

        return null;
    }

    /**
     * Format data pelacakan permohonan tanpa mengekspos data pribadi pemohon.
     *
     * @return array<string, mixed>
     */
    private function formatTrackingPayload(InformationRequest $informationRequest): array
    {
        $hasResponseFile = $this->resolveResponseDisk($informationRequest->response_file) !== null;

        return [
            'found' => true,
            'ticket_number' => $informationRequest->ticket_number,
            'information_requested' => $informationRequest->information_requested,
            'delivery_format' => $informationRequest->delivery_format,
            'delivery_method' => $informationRequest->delivery_method,
            'status' => $informationRequest->status,
            'response_note' => $informationRequest->response_note,
            'has_response_file' => $hasResponseFile,
            'download_url' => $hasResponseFile
                ? route('ppid.requests.download', ['ticket_number' => $informationRequest->ticket_number])
                : null,
            'created_at' => $informationRequest->created_at->locale('id')->translatedFormat('d M Y, H:i'),
            'updated_at' => $informationRequest->updated_at->locale('id')->translatedFormat('d M Y, H:i'),
            'responded_at' => $informationRequest->responded_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'due_at' => $informationRequest->dueAt()->locale('id')->translatedFormat('d M Y'),
            'is_overdue' => $informationRequest->isOverdue(),
        ];
    }
}
