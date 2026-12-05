<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Event;
use App\Models\User;
use App\Services\MemberEventMopService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MemberSubmissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:guest,working,non_working,business']);
    }

    public function index()
    {
        $user = Auth::user();

        return view('member.posts.index', [
            'contents' => Content::where('created_by', $user->id)->latest()->get(),
            'events' => Event::where('created_by', $user->id)->latest()->get(),
            'canPost' => $user->canCreateMemberPosts(),
            'canPostMop' => $user->hasApprovedFranchiseApplication(),
            'postsPrefix' => $this->postsPrefix(),
        ]);
    }

    public function createContent()
    {
        if (! Auth::user()->canCreateMemberPosts()) {
            return redirect()
                ->route($this->postsPrefix() . '.index')
                ->with('error', 'Posting unlocks after Super Admin approves your franchise application.');
        }

        return view('member.posts.content', [
            'postsPrefix' => $this->postsPrefix(),
        ]);
    }

    public function storeContent(Request $request)
    {
        $this->assertCanPost();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
        ]);

        Content::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? 'general',
            'viewable_by' => ['all'],
            'created_by' => Auth::id(),
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'view_count' => 0,
        ]);

        return redirect()
            ->route($this->postsPrefix() . '.index')
            ->with('success', 'Post published. Other users can see it now.');
    }

    public function editContent(Content $content)
    {
        $this->assertOwner($content->created_by);
        $this->assertCanPost();

        return view('member.posts.content', [
            'content' => $content,
            'postsPrefix' => $this->postsPrefix(),
        ]);
    }

    public function updateContent(Request $request, Content $content)
    {
        $this->assertOwner($content->created_by);
        $this->assertCanPost();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
        ]);

        $content->update([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? $content->category ?? 'general',
        ]);

        return redirect()
            ->route($this->postsPrefix() . '.index')
            ->with('success', 'Post updated.');
    }

    public function destroyContent(Content $content)
    {
        $this->assertOwner($content->created_by);

        if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
            Storage::disk('public')->delete($content->file_path);
        }

        $content->delete();

        return redirect()
            ->route($this->postsPrefix() . '.index')
            ->with('success', 'Post deleted.');
    }

    public function createEvent()
    {
        if (! Auth::user()->canCreateMemberPosts()) {
            return redirect()
                ->route($this->postsPrefix() . '.index')
                ->with('error', 'Posting unlocks after Super Admin approves your franchise application.');
        }

        return view('member.posts.event', [
            'canPostMop' => Auth::user()->hasApprovedFranchiseApplication(),
            'postsPrefix' => $this->postsPrefix(),
        ]);
    }

    public function storeEvent(Request $request, MemberEventMopService $mop)
    {
        $this->assertCanPost();
        $payload = $mop->resolve($request, Auth::user());

        $event = Event::create(array_merge($payload, [
            'created_by' => Auth::id(),
            'status' => Event::STATUS_PENDING,
            'posted_by' => null,
            'posted_at' => null,
        ]));

        NotificationService::notifyEventCreated($event, Auth::user());

        return redirect()
            ->route($this->postsPrefix() . '.index')
            ->with('success', $event->isMop()
                ? 'MOP event submitted for Super Admin approval. It will appear after it is posted.'
                : 'Event submitted for Super Admin approval. It will appear after it is posted.');
    }

    public function editEvent(Event $event)
    {
        $this->assertOwner($event->created_by);
        $this->assertCanPost();

        return view('member.posts.event', [
            'event' => $event,
            'canPostMop' => Auth::user()->hasApprovedFranchiseApplication() || $event->isMop(),
            'postsPrefix' => $this->postsPrefix(),
        ]);
    }

    public function updateEvent(Request $request, Event $event, MemberEventMopService $mop)
    {
        $this->assertOwner($event->created_by);
        $this->assertCanPost();

        $payload = $mop->resolve($request, Auth::user(), $event, false);
        $event->update($payload);

        return redirect()
            ->route($this->postsPrefix() . '.index')
            ->with('success', $event->fresh()->isMop()
                ? 'MOP event updated.'
                : 'Event updated.');
    }

    public function destroyEvent(Event $event)
    {
        $this->assertOwner($event->created_by);

        if ($event->image && Storage::disk('public')->exists($event->image)) {
            Storage::disk('public')->delete($event->image);
        }
        if ($event->payment_qr_path && Storage::disk('public')->exists($event->payment_qr_path)) {
            Storage::disk('public')->delete($event->payment_qr_path);
        }

        $event->delete();

        return redirect()
            ->route($this->postsPrefix() . '.index')
            ->with('success', 'Event deleted.');
    }

    public function showMember(User $user)
    {
        if ($user->status !== 'active') {
            abort(404, 'Profile not available.');
        }

        $user->load('profile');

        return view('member.profile.show', [
            'member' => $user,
            'contents' => Content::with(['creator.profile'])
                ->where('created_by', $user->id)
                ->where('status', 'approved')
                ->latest()
                ->take(6)
                ->get(),
            'events' => Event::with(['creator.profile'])
                ->where('created_by', $user->id)
                ->visible()
                ->latest('event_date')
                ->take(6)
                ->get(),
            'repostedContents' => $user->repostedContents()
                ->with(['creator.profile'])
                ->where('status', 'approved')
                ->orderByPivot('reposted_at', 'desc')
                ->take(6)
                ->get(),
            'repostedEvents' => $user->repostedEvents()
                ->with(['creator.profile'])
                ->visible()
                ->orderByPivot('reposted_at', 'desc')
                ->take(6)
                ->get(),
            'stats' => [
                'contents_count' => Content::where('created_by', $user->id)->where('status', 'approved')->count(),
                'events_count' => Event::where('created_by', $user->id)->visible()->count(),
                'reposted_contents_count' => $user->contentReposts()->count(),
                'reposted_events_count' => $user->eventReposts()->count(),
            ],
        ]);
    }

    private function postsPrefix(): string
    {
        $user = Auth::user();

        if ($user?->isInGuestMode() || $user?->role === 'guest') {
            return 'guest.posts';
        }

        return match ($user->role ?? '') {
            'working' => 'working.posts',
            default => 'nonWorking.posts',
        };
    }

    private function assertOwner($createdBy): void
    {
        if ((int) $createdBy !== (int) Auth::id()) {
            abort(403, 'You can only manage your own posts.');
        }
    }

    private function assertCanPost(): void
    {
        if (! Auth::user()->canCreateMemberPosts()) {
            abort(403, 'Posting unlocks after Super Admin approves your franchise application.');
        }
    }
}
