<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Cache;

class InstitutionController extends Controller
{
    public function index()
    {
        $cacheKey = app(TenantContext::class)->cacheKey('institutions_list');

        $institutions = Cache::remember($cacheKey, 3600, function () {
            return Institution::orderBy('name', 'asc')->get();
        });

        return view('institutions.index', compact('institutions'));
    }
}
