<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\KelurahanPotential;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Menampilkan hasil pencarian global lintas berita, pengumuman, layanan, dokumen, dan potensi kelurahan.
     */
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $results = [
            'posts' => collect(),
            'services' => collect(),
            'documents' => collect(),
            'announcements' => collect(),
            'potentials' => collect(),
        ];

        if ($query !== '') {
            $like = '%'.$query.'%';

            $results['posts'] = Post::with('category:id,name,slug')
                ->where('published_at', '<=', now())
                ->where(function ($q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('content', 'like', $like);
                })
                ->latest('published_at')
                ->take(8)
                ->get();

            $results['services'] = Service::where('is_active', true)
                ->where(function ($q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('requirements', 'like', $like);
                })
                ->orderBy('sort_order')
                ->orderBy('title')
                ->take(8)
                ->get();

            $results['documents'] = Document::where(function ($q) use ($like): void {
                $q->where('title', 'like', $like)
                    ->orWhere('category', 'like', $like);
            })
                ->latest('published_date')
                ->latest()
                ->take(8)
                ->get();

            $results['announcements'] = Announcement::where('published_at', '<=', now())
                ->where(function ($q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('content', 'like', $like);
                })
                ->latest('published_at')
                ->take(6)
                ->get();

            $results['potentials'] = KelurahanPotential::where(function ($q) use ($like): void {
                $q->where('title', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
                ->latest()
                ->take(6)
                ->get();
        }

        $totalResults = collect($results)->sum(fn ($items) => $items->count());

        return view('pages.cari', compact('query', 'results', 'totalResults'));
    }
}
