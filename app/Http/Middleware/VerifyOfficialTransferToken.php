<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyOfficialTransferToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $dedicatedToken = (string) config('services.official_transfer.token');
        // shortcut: fallback ke MONITORING_API_KEY selama transisi, hapus setelah OFFICIAL_TRANSFER_TOKEN terpasang di server
        $configuredToken = $dedicatedToken !== '' ? $dedicatedToken : (string) config('services.monitoring.token');

        if ($configuredToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Official transfer token is not configured on this server.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $token = $dedicatedToken !== ''
            ? ($request->bearerToken() ?? $request->header('X-Official-Transfer-Key'))
            : ($request->bearerToken() ?? $request->header('X-Official-Transfer-Key') ?? $request->header('X-Monitoring-Key'));

        if (! $token || ! hash_equals($configuredToken, (string) $token)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid official transfer token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
