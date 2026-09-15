<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserAnnouncementController extends Controller
{
    /**
     * Display announcements for the authenticated user
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get announcements that are:
        // 1. Active
        // 2. Not expired (if end_date is set)
        // 3. Target audience matches user's role OR 'all'
        $query = Announcement::where('is_active', true)
            ->where(function($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', now());
            });

        // Filter by target audience
        if ($user) {
            $query->where(function($q) use ($user) {
                $q->where('target_audience', 'all')
                  ->orWhere('target_audience', $user->role);
            });
        } else {
            // For guests, show only 'all' or 'guest' announcements
            $query->where(function($q) {
                $q->where('target_audience', 'all')
                  ->orWhere('target_audience', 'guest');
            });
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Filter by type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Filter by pinned status
        if ($request->has('filter')) {
            if ($request->filter === 'pinned') {
                $query->where('is_pinned', true);
            } elseif ($request->filter === 'active') {
                $query->where('is_active', true);
            }
        }

        // Order by pinned first, then by creation date
        $announcements = $query->with('creator')
            ->orderBy('is_pinned', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        return view('user.announcements.index', compact('announcements'));
    }

    /**
     * Show single announcement
     */
    public function show(Announcement $announcement)
    {
        $user = Auth::user();

        // Check if user can view this announcement
        if (!$announcement->is_active) {
            abort(404);
        }

        if ($announcement->end_date && $announcement->end_date < now()) {
            abort(404);
        }

        if ($announcement->target_audience !== 'all') {
            if (!$user || $announcement->target_audience !== $user->role) {
                abort(403, 'You do not have permission to view this announcement.');
            }
        }

        $announcement->loadMissing('creator');

        return view('user.announcements.show', compact('announcement'));
    }
}
