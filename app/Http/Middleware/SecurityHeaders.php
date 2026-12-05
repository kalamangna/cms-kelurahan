<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Pastikan berkas pratinjau Livewire dikirim sebagai inline agar browser merender tag <img>
        if ($request->is('livewire/preview-file/*')) {
            if ($response->headers->has('Content-Disposition')) {
                $disposition = str_replace('attachment', 'inline', (string) $response->headers->get('Content-Disposition'));
                $response->headers->set('Content-Disposition', $disposition);
            }

            return $response;
        }

        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Jangan terapkan CSP ketat pada Filament Admin Panel agar tidak mengganggu Livewire/Alpine bawaan Filament
        if ($request->is('admin*') || $request->is('livewire*')) {
            return $response;
        }

        // Terapkan Content Security Policy (CSP) modern; sumber dev Vite hanya diizinkan pada lingkungan lokal
        $isLocal = app()->isLocal();
        $scriptSrc = $isLocal ? "'self' 'unsafe-inline' 'unsafe-eval' http://*:5173 https:" : "'self' 'unsafe-inline' 'unsafe-eval' https:";
        $styleSrc = $isLocal ? "'self' 'unsafe-inline' http://*:5173 https:" : "'self' 'unsafe-inline' https:";
        $connectSrc = $isLocal ? "'self' https: http: ws://*:5173 wss://*:5173" : "'self' https:";

        $csp = "default-src 'self'; ".
               "script-src {$scriptSrc}; ".
               "worker-src 'self' blob:; ".
               "style-src {$styleSrc}; ".
               "font-src 'self' data: https:; ".
               "img-src 'self' data: blob: https:; ".
               "frame-src 'self' https:; ".
               "connect-src {$connectSrc}; ".
               "object-src 'none'; ".
               "base-uri 'self';";

        $response->headers->set('Content-Security-Policy', $csp, true);

        return $response;
    }
}
