<?php

namespace App\Http\Controllers;

use App\Models\Announcement;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::where('published_at', '<=', now())
            ->latest('published_at')
            ->paginate(10);

        return view('announcements.index', compact('announcements'));
    }
}
