<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.pengaduan', $this->getPublicComplaintListing($request));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:5000'],
        ], [
            'phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan minimal 8 digit angka.',
        ]);

        $clean = fn (?string $v) => $v !== null ? trim(strip_tags(preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $v))) : null;

        $sanitized = [
            'name' => $clean($validated['name']),
            'phone' => preg_replace('/[^0-9+]/', '', $validated['phone']),
            'title' => $clean($validated['title']),
            'content' => $clean($validated['content']),
        ];

        $complaint = Complaint::create($sanitized);

        return redirect()->route('complaints.index')
            ->with('success', 'Pengaduan Terkirim')
            ->with('ticket_number', $complaint->ticket_number);
    }

    public function track(Request $request)
    {
        $request->validate([
            'ticket_number' => ['required', 'string', 'max:30'],
        ]);

        $complaint = Complaint::where('ticket_number', trim($request->ticket_number))->first();

        if ($request->wantsJson() || $request->ajax()) {
            if (! $complaint) {
                return response()->json(['found' => false, 'message' => 'Nomor tiket tidak ditemukan'], 404);
            }

            return response()->json([
                'found' => true,
                'ticket_number' => $complaint->ticket_number,
                'title' => $complaint->title,
                'content' => $complaint->content,
                'status' => $complaint->status,
                'response' => $complaint->response,
                'created_at' => $complaint->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                'updated_at' => $complaint->updated_at->locale('id')->translatedFormat('d M Y, H:i'),
            ]);
        }

        return view('pages.pengaduan', array_merge(
            compact('complaint'),
            $this->getPublicComplaintListing($request),
        ))->with('searched_ticket', $request->ticket_number);
    }

    /**
     * Ambil daftar pengaduan publik tanpa data pribadi pelapor serta ringkasan status.
     */
    private function getPublicComplaintListing(Request $request): array
    {
        $allowedStatuses = ['Menunggu', 'Diproses', 'Selesai'];
        $activeStatus = in_array($request->query('status'), $allowedStatuses, true)
            ? $request->query('status')
            : '';

        $countsRaw = Complaint::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'Semua' => (int) $countsRaw->sum(),
            'Menunggu' => (int) ($countsRaw['Menunggu'] ?? 0),
            'Diproses' => (int) ($countsRaw['Diproses'] ?? 0),
            'Selesai' => (int) ($countsRaw['Selesai'] ?? 0),
        ];

        $complaints = Complaint::query()
            ->select(['id', 'title', 'content', 'status', 'response', 'created_at', 'updated_at'])
            ->when($activeStatus !== '', fn ($q) => $q->where('status', $activeStatus))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return compact('complaints', 'statusCounts', 'activeStatus');
    }
}
