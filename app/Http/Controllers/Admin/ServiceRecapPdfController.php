<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRecapDocument;
use App\Services\ServiceRecapPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OverflowException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceRecapPdfController extends Controller
{
    public function __construct(
        private readonly ServiceRecapPdfService $recapService,
    ) {}

    public function __invoke(Request $request, string $module): Response
    {
        abort_unless(ServiceRecapPdfService::isValidModule($module), 404);
        abort_unless($this->recapService->canAccess($module, $request->user()), 403);

        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:40'],
            'tte_status' => ['nullable', 'string', 'max:20'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'gender' => ['nullable', 'string', 'in:Laki-laki,Perempuan'],
        ]);

        try {
            $result = $this->recapService->renderPdf($module, $filters, $request->user());
        } catch (OverflowException $e) {
            return response($e->getMessage(), 422, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'no-store, private',
            ]);
        }

        return response($result['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$result['filename'].'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadSigned(Request $request, ServiceRecapDocument $recapDocument): BinaryFileResponse
    {
        abort_unless($this->recapService->canAccess($recapDocument->module, $request->user()), 403);

        $fullPath = $this->recapService->resolveSignedPdfPath($recapDocument);
        abort_if($fullPath === null, 404);

        $filters = is_array($recapDocument->filters) ? $recapDocument->filters : [];
        $filename = ServiceRecapPdfService::buildFilename(
            $recapDocument->module,
            isset($filters['start_date']) ? (string) $filters['start_date'] : null,
            isset($filters['end_date']) ? (string) $filters['end_date'] : null,
            true
        );

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
