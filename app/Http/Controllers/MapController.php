<?php

namespace App\Http\Controllers;

use App\Models\Lingkungan;
use App\Models\PublicFacility;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Cache;

class MapController extends Controller
{
    public function index()
    {
        $tenant = app(TenantContext::class);

        $lingkungans = Cache::remember($tenant->cacheKey('map_lingkungans'), 3600, function () {
            return Lingkungan::withCount([
                'citizens' => function ($query) {
                    $query->where('status', 'Aktif');
                },
                'families',
            ])->get();
        });

        $facilities = Cache::remember($tenant->cacheKey('map_facilities'), 3600, function () {
            return PublicFacility::all();
        });

        return view('pages.peta', compact('lingkungans', 'facilities'));
    }
}
