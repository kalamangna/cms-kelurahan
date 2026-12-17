<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Citizen;
use App\Models\Family;
use App\Models\Gallery;
use App\Models\Lingkungan;
use App\Models\Official;
use App\Models\PopupInfographic;
use App\Models\Post;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        // Konsolidasi seluruh data beranda ke satu payload cache agar warm request hanya 1 query cache
        $ttl = 3600;
        $currentYear = date('Y');

        $cacheKey = app(TenantContext::class)->cacheKey("home_page_data_{$currentYear}");

        $data = Cache::remember($cacheKey, $ttl, function () {
            $allPosts = Post::with('category:id,name,slug')
                ->where('published_at', '<=', now())
                ->latest('published_at')
                ->take(4)
                ->get();

            $announcements = Announcement::where('published_at', '<=', now())
                ->latest('published_at')
                ->take(5)
                ->get();

            $upcomingAgendas = Agenda::published()
                ->whereRaw('COALESCE(end_date, start_date) >= ?', [now()->toDateString()])
                ->orderBy('start_date')
                ->orderBy('start_time')
                ->take(4)
                ->get();

            $villageHead = Official::where('level', 1)
                ->orderBy('order')
                ->first();

            $lingkunganAgg = Lingkungan::selectRaw('COUNT(*) as total_lingkungan, COALESCE(SUM(total_rt), 0) as total_rt, COALESCE(SUM(total_rw), 0) as total_rw')
                ->first();

            $totalKeluarga = Family::count();

            $citizenAgg = Citizen::where('status', 'Aktif')
                ->selectRaw("COUNT(*) as total, COALESCE(SUM(CASE WHEN gender = 'Laki-laki' THEN 1 ELSE 0 END), 0) as laki_laki, COALESCE(SUM(CASE WHEN gender = 'Perempuan' THEN 1 ELSE 0 END), 0) as perempuan")
                ->first();

            $jobData = Citizen::select('job_status as name', DB::raw('count(*) as total'))
                ->where('status', 'Aktif')
                ->whereNotNull('job_status')
                ->where('job_status', '!=', '')
                ->groupBy('job_status')
                ->get();

            $eduData = Citizen::select('education as name', DB::raw('count(*) as total'))
                ->where('status', 'Aktif')
                ->whereNotNull('education')
                ->where('education', '!=', '')
                ->groupBy('education')
                ->get();

            $galleries = Gallery::latest()->take(8)->get();

            $popups = PopupInfographic::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->get(['image', 'title'])
                ->toArray();

            return [
                'featuredPost' => $allPosts->first(),
                'recentPosts' => $allPosts->skip(1)->values(),
                'announcements' => $announcements,
                'upcomingAgendas' => $upcomingAgendas,
                'villageHead' => $villageHead,
                'totalPenduduk' => (int) ($citizenAgg->total ?? 0),
                'totalKeluarga' => (int) $totalKeluarga,
                'totalLingkungan' => (int) ($lingkunganAgg->total_lingkungan ?? 0),
                'totalRT' => (int) ($lingkunganAgg->total_rt ?? 0),
                'totalRW' => (int) ($lingkunganAgg->total_rw ?? 0),
                'jobData' => $jobData,
                'eduData' => $eduData,
                'galleries' => $galleries,
                'popups' => $popups,
                'lakiLakiCount' => (int) ($citizenAgg->laki_laki ?? 0),
                'perempuanCount' => (int) ($citizenAgg->perempuan ?? 0),
            ];
        });

        return view('home', $data);
    }
}
