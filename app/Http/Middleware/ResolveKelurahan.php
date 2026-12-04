<?php

namespace App\Http\Middleware;

use App\Models\Kelurahan;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class ResolveKelurahan
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantContext = app(TenantContext::class);

        try {
            if (! Schema::hasTable('kelurahans')) {
                return $next($request);
            }
        } catch (\Throwable $e) {
            return $next($request);
        }

        $host = strtolower($request->getHost());

        $kelurahan = Kelurahan::query()
            ->where('domain', $host)
            ->where('is_active', true)
            ->first();

        if (! $kelurahan && app()->environment('local', 'testing')) {
            $slugHeader = trim((string) $request->header('X-Kelurahan-Slug', ''));
            if ($slugHeader !== '') {
                $kelurahan = Kelurahan::query()
                    ->where('slug', $slugHeader)
                    ->where('is_active', true)
                    ->first();
            }

            if (! $kelurahan) {
                $kelurahan = Kelurahan::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();
            }
        }

        if (! $kelurahan) {
            if ($request->is('admin*') || $request->is('livewire*') || $request->is('up')) {
                return $next($request);
            }

            abort(404);
        }

        $tenantContext->set($kelurahan);

        return $next($request);
    }
}
