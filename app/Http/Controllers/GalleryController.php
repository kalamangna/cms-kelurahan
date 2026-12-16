<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $activeType = in_array($request->query('type'), ['foto', 'video'], true)
            ? $request->query('type')
            : '';

        $galleries = Gallery::query()
            ->when($activeType !== '', fn ($query) => $query->where('type', $activeType))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('galleries.index', compact('galleries', 'activeType'));
    }
}
