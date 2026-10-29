<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Event;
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
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'view_count' => 0,
        ]);

        return redirect()
            ->route('nonWorking.posts.index')
            ->with('success', 'Post published. Other users can see it now.');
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
            'status' => Event::STATUS_APPROVED,
            'posted_by' => Auth::id(),
            'posted_at' => now(),
        ]);

        return redirect()
            ->route('nonWorking.posts.index')
            ->with('success', 'Event published. Other users can see it now.');
    }
}
