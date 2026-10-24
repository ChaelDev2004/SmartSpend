<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Event;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberSubmissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:guest,working,non_working']);
    }

    public function index()
    {
        $user = Auth::user();

        return view('member.posts.index', [
            'contents' => Content::where('created_by', $user->id)->latest()->get(),
            'events' => Event::where('created_by', $user->id)->latest()->get(),
        ]);
    }

    public function createContent()
    {
        return view('member.posts.content');
    }

    public function storeContent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
        ]);

        $content = Content::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? 'general',
            'created_by' => Auth::id(),
            'status' => 'pending',
            'view_count' => 0,
        ]);

        NotificationService::notifySuperAdmins('content_pending', [
            'title' => 'Content waiting for approval',
            'message' => Auth::user()->name . ' posted content "' . $content->title . '". It stays hidden until you approve it.',
            'icon' => 'file-lines',
            'color' => 'warning',
            'link' => route('superadmin.content.pending'),
            'action_url' => route('superadmin.content.pending'),
            'action_text' => 'Review content',
        ]);

        return redirect()
            ->route('nonWorking.posts.index')
            ->with('success', 'Content submitted. It stays pending until Super Admin approves it.');
    }

    public function createEvent()
    {
        return view('member.posts.event');
    }

    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => 'required|date|after_or_equal:today',
            'location' => 'nullable|string|max:255',
        ]);

        $event = Event::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? null,
            'created_by' => Auth::id(),
            'status' => 'pending',
            'posted_by' => null,
            'posted_at' => null,
        ]);

        NotificationService::notifySuperAdmins('event_pending_post', [
            'title' => 'Event waiting to be posted',
            'message' => Auth::user()->name . ' posted event "' . $event->title . '". It stays hidden until you post it.',
            'icon' => 'calendar',
            'color' => 'warning',
            'link' => route('superadmin.events.post'),
            'action_url' => route('superadmin.events.post'),
            'action_text' => 'Review event',
        ]);

        return redirect()
            ->route('nonWorking.posts.index')
            ->with('success', 'Event submitted. Guest, working, and non-working users can see it only after Super Admin posts it.');
    }
}
