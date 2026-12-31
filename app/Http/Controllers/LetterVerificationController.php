<?php

namespace App\Http\Controllers;

use App\Models\ServiceRecapDocument;
use App\Models\ServiceRequest;
use Illuminate\View\View;

class LetterVerificationController extends Controller
{
    public function show(string $token): View
    {
        $cleanToken = trim($token);

        $serviceRequest = ServiceRequest::with('service')
            ->where('verification_token', $cleanToken)
            ->whereIn('tte_status', [ServiceRequest::TTE_SIGNED, ServiceRequest::TTE_REVOKED])
            ->first();

        if ($serviceRequest) {
            return view('pages.verifikasi-surat', [
                'serviceRequest' => $serviceRequest,
                'recapDocument' => null,
            ]);
        }

        $recapDocument = ServiceRecapDocument::where('verification_token', $cleanToken)->firstOrFail();

        return view('pages.verifikasi-surat', [
            'serviceRequest' => null,
            'recapDocument' => $recapDocument,
        ]);
    }
}
