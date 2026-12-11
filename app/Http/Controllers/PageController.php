<?php

namespace App\Http\Controllers;

use App\Models\Citizen;
use App\Models\KelurahanPotential;
use App\Models\Lingkungan;
use App\Models\Service;
use App\Services\TenantContext;
use App\Support\FaqData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;

class PageController extends Controller
{
    public function profil()
    {
        $tenant = app(TenantContext::class);

        $totalLingkungan = Cache::remember($tenant->cacheKey('profil_total_lingkungan'), 3600, function () {
            return Lingkungan::count();
        });

        $totalPenduduk = Cache::remember($tenant->cacheKey('profil_total_penduduk'), 3600, function () {
            return Citizen::where('status', 'Aktif')->count();
        });

        $totalRt = Cache::remember($tenant->cacheKey('profil_total_rt'), 3600, function () {
            return (int) Lingkungan::sum('total_rt');
        });

        $totalRw = Cache::remember($tenant->cacheKey('profil_total_rw'), 3600, function () {
            return (int) Lingkungan::sum('total_rw');
        });

        $lingkungans = Cache::remember($tenant->cacheKey('profil_lingkungans_directory'), 3600, function () {
            return Lingkungan::orderBy('name')->get();
        });

        return view('pages.profil', compact('totalLingkungan', 'totalPenduduk', 'totalRt', 'totalRw', 'lingkungans'));
    }

    public function layanan()
    {
        $tenant = app(TenantContext::class);

        $services = Cache::remember($tenant->cacheKey('services_list'), 3600, function () {
            return Service::with('requirementItems')->active()->ordered()->get();
        });

        return view('pages.layanan', compact('services'));
    }

    public function kontak()
    {
        return view('pages.kontak');
    }

    public function privacyPolicy()
    {
        return view('pages.kebijakan_privasi');
    }

    public function faq()
    {
        $siteSettings = View::shared('site_settings', []);
        $faqs = FaqData::all(is_array($siteSettings) ? $siteSettings : []);

        return view('pages.faq', compact('faqs'));
    }

    public function sitemap()
    {
        return view('pages.peta_situs');
    }

    public function ppid()
    {
        return view('pages.ppid');
    }

    public function potensi()
    {
        $tenant = app(TenantContext::class);

        $potentials = Cache::remember($tenant->cacheKey('potentials_list'), 3600, function () {
            return KelurahanPotential::where('is_active', true)->latest()->get();
        });

        return view('pages.potensi', compact('potentials'));
    }
}
