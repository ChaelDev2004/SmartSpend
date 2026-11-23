<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\FranchiseApplication;
use App\Models\FranchiseApplyRequest;
use Illuminate\Support\Facades\Storage;
use App\Services\FranchiseApplyRequestService;
use App\Services\NotificationService; // Add this

class WorkingController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:working'])->except([
            'showFranchiseApplicationForm',
            'submitFranchiseApplication',
            'franchiseApplicationStatus',
            'cancelFranchiseApplication',
            'requestFranchiseApply',
        ]);
    }

    /**
     * Working User Dashboard
     */
   public function index()
{
    // Approved franchise applications no longer change role; stay on working dashboard.

    // Get ALL events (both upcoming and past)
    $upcomingEvents = Event::visible()
        ->with(['creator.profile'])
        ->latest('event_date')
        ->take(5)
        ->get();

    $recentAds = Content::where('status', 'approved')
        ->with(['creator.profile'])
        ->latest()
        ->take(6)
        ->get();

    // Get active FAQs
    $faqs = \App\Models\Faq::where('is_active', true)
        ->orderBy('order', 'asc')
        ->orderBy('created_at', 'desc')
        ->get();

    $stats = [
        'total_ads' => Content::where('status', 'approved')->count(),
        'total_events' => Event::visible()->count(),
        'total_users' => User::count(),
        'new_this_week' => Content::where('status', 'approved')
            ->where('created_at', '>=', now()->subWeek())
            ->count(),
    ];

    $notifications = Auth::user()->notifications()
        ->orderBy('created_at', 'desc')
        ->limit(10)
        ->get();

    $unreadCount = Auth::user()->unreadNotifications()->count();
    $franchiseOpen = Event::forApplicants()->exists();

    return view('working.pages.index', compact(
        'upcomingEvents',
        'recentAds',
        'stats',
        'faqs',
        'notifications',
        'unreadCount',
        'franchiseOpen'
    ));
}

    public function dashboard()
    {
        // Get all approved content/ads for working users
        $approvedContents = Content::where('status', 'approved')
            ->with(['creator.profile'])
            ->latest()
            ->paginate(12);

        // Upcoming events
        $upcomingEvents = Event::visible()
            ->with(['creator.profile'])
            ->whereDate('event_date', '>=', now()->toDateString())
            ->latest()
            ->take(5)
            ->get();

        // Recent ads viewed by user (if you have view tracking)
        $recentlyViewed = Auth::user()->viewedContents()
            ->with('content')
            ->latest()
            ->take(5)
            ->get();

        // Statistics
        $totalAds = Content::where('status', 'approved')->count();
        $totalEvents = Event::visible()
            ->whereDate('event_date', '>=', now()->toDateString())
            ->count();

        $notifications = Auth::user()->notifications()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $unreadCount = Auth::user()->unreadNotifications()->count();

        return view('working.dashboard', compact(
            'approvedContents',
            'upcomingEvents',
            'recentlyViewed',
            'totalAds',
            'totalEvents',
            'notifications',
            'unreadCount'
        ));
    }

    /**
     * Top-nav browse feed (content, events, documents).
     */
    public function feed()
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'working';
        $feed = \App\Support\BrowseFeed::build(\App\Models\User::memberDocumentRoles(), 20, 40, $viewerRole);

        $stats = [
            'contents' => Content::where('status', 'approved')->count(),
            'events' => Event::visible()->count(),
            'documents' => \App\Models\Document::where('is_published', true)->count(),
        ];

        $browseNav = [
            'brand' => 'SmartSpend Working',
            'feed' => route('working.feed'),
            'dashboard' => route('working.dashboard'),
            'links' => [
                ['label' => 'Feed', 'url' => route('working.feed'), 'active' => true],
                ['label' => 'Content', 'url' => route('working.ads.index'), 'active' => false],
                ['label' => 'Events', 'url' => route('working.events.index'), 'active' => false],
                ['label' => 'Saved', 'url' => route('working.ads.saved'), 'active' => false],
            ],
        ];

        return view('working.feed', compact('feed', 'stats', 'browseNav'));
    }

    /**
     * Show all ads/content
     */
   public function adsIndex(Request $request)
{
    $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'working';
    $query = Content::where('status', 'approved')
        ->viewableBy($viewerRole)
        ->with(['creator.profile'])
        ->withCount(['likes', 'comments'])
        ->withExists(['likes as is_liked' => function ($query) {
            $query->where('user_id', Auth::id());
        }])
        ->latest();

    // Search functionality - use 'body' instead of 'description'
    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('body', 'like', "%{$search}%")  // Changed from 'description' to 'body'
              ->orWhere('type', 'like', "%{$search}%");
        });
    }

    // Filter by type
    if ($request->has('type') && $request->type !== 'all') {
        $query->where('type', $request->type);
    }

    // Filter by category - note: your table uses 'category' not 'category_id'
    if ($request->has('category')) {
        $query->where('category', $request->category);
    }

    $ads = $query->paginate(20);

    return view('working.ads.index', compact('ads'));
}
    /**
     * View single ad with details
     */
    public function showAd(Content $ad)
{
    $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'working';

    // Check if ad is approved
    if ($ad->status !== 'approved' || ! $ad->isViewableBy($viewerRole)) {
        abort(404, 'This content is not available.');
    }

    $ad->load(['creator.profile', 'comments.user']);
    $ad->loadCount(['likes', 'comments']);

    // Track view
    $this->trackSingleAdView($ad);

    // Get related ads based on type or category
    $relatedAds = Content::where('status', 'approved')
        ->viewableBy($viewerRole)
        ->with(['creator.profile'])
        ->where('id', '!=', $ad->id)
        ->where(function($query) use ($ad) {
            if ($ad->type) {
                $query->where('type', $ad->type);
            }
            if ($ad->category) {  // Changed from 'category' column check
                $query->orWhere('category', $ad->category);  // Using 'category' not 'category_id'
            }
        })
        ->latest()
        ->take(4)
        ->get();

    // Get user's saved status for this ad
    $isSaved = false;
    try {
        $isSaved = Auth::user()->savedContents()
            ->where('content_id', $ad->id)
            ->exists();
    } catch (\Exception $e) {
        \Log::warning('Saved contents relationship not found');
    }

    return view('working.ads.show', compact('ad', 'relatedAds', 'isSaved'));
}
    /**
     * Show all events
     */
    public function eventsIndex(Request $request)
    {
        $query = Event::visible()->with(['creator.profile'])->latest();

        // Filter upcoming/past
        if ($request->has('filter')) {
            if ($request->filter === 'upcoming') {
                $query->where('event_date', '>=', now());
            } elseif ($request->filter === 'past') {
                $query->where('event_date', '<', now());
            }
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $events = $query->paginate(15);

        return view('working.events.index', compact('events'));
    }

    /**
     * View single event
     */
    public function showEvent(Event $event)
    {
        if (! $event->isVisible()) {
            abort(404, 'This event is not available.');
        }

        $event->load(['creator.profile', 'attendees']);

        $user = Auth::user();
        $canAttend = $this->canUserAttendEvent($user, $event);

        $paidRegistration = null;
        if ($user) {
            $paidRegistration = \App\Models\EventRegistration::where('event_id', $event->id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->orWhere('email', strtolower((string) $user->email));
                })
                ->latest()
                ->first();
        }

        $applyRequest = null;
        $franchiseRoutes = null;
        if ($user && $event->isForApplicants()) {
            $applyRequest = FranchiseApplyRequest::where('user_id', $user->id)
                ->where('event_id', $event->id)
                ->first();
            $franchiseRoutes = $this->franchiseRoutes($user);
        }

        return view('working.events.show', compact('event', 'canAttend', 'paidRegistration', 'applyRequest', 'franchiseRoutes'));
    }

    /**
     * Register for event
     */
    public function registerEvent(Request $request, Event $event, FranchiseApplyRequestService $applyRequests)
    {
        if (! Auth::check()) {
            return redirect()
                ->guest(route('login'))
                ->with('error', 'Please login first to register for this event.');
        }

        if ($event->isForApplicants()) {
            return $this->requestFranchiseApply($event, $applyRequests);
        }

        if ($event->isMop() && ! $event->showsPaymentTo(Auth::user())) {
            return back()->with('error', 'Payment details for this event are not available for your account.');
        }

        if ($event->isPaid()) {
            return back()->with('error', 'This event requires payment. Please submit your payment proof on the event page.');
        }

        // Validation
        if ($event->status !== 'approved') {
            return back()->with('error', 'This event is not available for registration.');
        }

        if ($event->event_date && ! $event->hasNotEnded()) {
            return back()->with('error', 'This event has already passed.');
        }

        // Check max attendees
        if ($event->max_attendees) {
            $currentAttendees = $event->attendees()->count();
            if ($currentAttendees >= $event->max_attendees) {
                return back()->with('error', 'This event is fully booked.');
            }
        }

        // Check if already registered
        if ($event->attendees()->where('user_id', Auth::id())->exists()) {
            return back()->with('warning', 'You are already registered for this event.');
        }

        // Register user
        $event->attendees()->attach(Auth::id(), [
            'registered_at' => now(),
            'status' => 'confirmed'
        ]);

        // ========== SEND NOTIFICATIONS ==========

        // 1. Notify the user who registered
        $user = Auth::user();
        $user->notify('event_registration', [
            'message' => 'You have successfully registered for: ' . $event->title,
            'event_id' => $event->id,
            'event_title' => $event->title,
            'event_date' => $event->event_date->format('M d, Y'),
            'event_time' => $event->event_time ?? 'TBA',
            'event_location' => $event->location,
            'registered_at' => now()->toDateTimeString(),
            'link' => route('working.events.show', $event->id),
            'icon' => 'calendar-check',
            'color' => 'success',
            'title' => 'Event Registration Confirmed'
        ]);

        // 2. Notify the event creator (if different from registrant)
        if ($event->created_by && $event->created_by != Auth::id()) {
            $creator = User::find($event->created_by);
            if ($creator) {
                $creator->notify('event_registration_notification', [
                    'message' => $user->name . ' has registered for your event: ' . $event->title,
                    'event_id' => $event->id,
                    'event_title' => $event->title,
                    'registrant_name' => $user->name,
                    'registrant_email' => $user->email,
                    'registered_at' => now()->toDateTimeString(),
                    'total_registrations' => $event->attendees()->count(),
                    'link' => NotificationService::eventShowUrl($event, $creator),
                    'icon' => 'user-plus',
                    'color' => 'info',
                    'title' => 'New Event Registration'
                ]);
            }
        }

        // 3. Notify admins about new registration (optional)
        NotificationService::notifyAdmins('new_event_registration', [
            'message' => 'New registration for event: ' . $event->title,
            'event_id' => $event->id,
            'event_title' => $event->title,
            'user_name' => $user->name,
            'registered_at' => now()->toDateTimeString(),
            'link' => fn (User $recipient) => NotificationService::eventShowUrl($event, $recipient),
        ]);

        return back()->with('success', 'Successfully registered for the event!');
    }

    /**
     * User's registered events
     */
    public function myEvents()
    {
        $user = Auth::user();

        // Initialize empty collections
        $upcomingRegistrations = collect();
        $pastRegistrations = collect();

        try {
            // Check if the user has eventRegistrations method
            if (method_exists($user, 'eventRegistrations')) {
                // Method 1: Direct query through relationship
                $upcomingRegistrations = $user->eventRegistrations()
                    ->whereHas('event', function($query) {
                        $query->whereDate('event_date', '>=', now()->toDateString())
                              ->where('status', 'approved')
                              ->whereNull('cancelled_at');
                    })
                    ->with('event')
                    ->orderBy('event_date')
                    ->get();

                $pastRegistrations = $user->eventRegistrations()
                    ->whereHas('event', function($query) {
                        $query->whereDate('event_date', '<', now()->toDateString())
                              ->where('status', 'approved')
                              ->whereNull('cancelled_at');
                    })
                    ->with('event')
                    ->orderByDesc('event_date')
                    ->get();

            } else {
                // Method 2: Manual query if relationship doesn't exist
                $upcomingRegistrations = Event::visible()
                    ->whereDate('event_date', '>=', now()->toDateString())
                    ->whereHas('attendees', function($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->get();

                $pastRegistrations = Event::visible()
                    ->whereDate('event_date', '<', now()->toDateString())
                    ->whereHas('attendees', function($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->get();
            }

        } catch (\Exception $e) {
            \Log::error('Error loading my events: ' . $e->getMessage());
        }

        return view('working.events.my-events', [
            'upcomingRegistrations' => $upcomingRegistrations,
            'pastRegistrations' => $pastRegistrations
        ]);
    }

    /**
     * User's saved/favorite ads
     */
    public function savedAds()
    {
        $user = Auth::user();

        $savedAds = $user->savedContents()
            ->where('status', 'approved')
            ->latest()
            ->paginate(15);

        return view('working.ads.saved', compact('savedAds'));
    }

    /**
     * Save/Unsave ad
     */
    public function toggleSaveAd(Request $request, Content $ad)
    {
        $user = Auth::user();

        if ($user->savedContents()->where('content_id', $ad->id)->exists()) {
            $user->savedContents()->detach($ad->id);
            $message = 'Ad removed from saved items.';
            $saved = false;

            // Send notification
            $user->notify('ad_removed', [
                'message' => 'Ad removed from saved items: ' . $ad->title,
                'content_id' => $ad->id,
                'content_title' => $ad->title,
                'icon' => 'bookmark-slash',
                'color' => 'warning',
                'title' => 'Ad Removed'
            ]);
        } else {
            $user->savedContents()->attach($ad->id, ['saved_at' => now()]);
            $message = 'Ad saved successfully!';
            $saved = true;

            // Send notification
            $user->notify('ad_saved', [
                'message' => 'Ad saved successfully: ' . $ad->title,
                'content_id' => $ad->id,
                'content_title' => $ad->title,
                'link' => route('working.ads.show', $ad->id),
                'icon' => 'bookmark-check',
                'color' => 'success',
                'title' => 'Ad Saved'
            ]);
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'saved' => $saved,
                'count' => $user->savedContents()->count()
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Contact ad poster
     */
    public function contactAdPoster(Request $request, Content $ad)
{
    $request->validate([
        'message' => 'required|string|max:1000',
        'phone' => 'nullable|string|max:20',
        'email' => 'nullable|email'
    ]);

    // Get ad owner - use 'created_by' instead of 'user_id'
    $adOwner = User::find($ad->created_by);

    if ($adOwner) {
        // Send notification to ad owner
        $adOwner->notify('ad_contact', [
            'message' => 'Someone is interested in your ad: ' . $ad->title,
            'content_id' => $ad->id,
            'content_title' => $ad->title,
            'contact_message' => $request->message,
            'contact_phone' => $request->phone,
            'contact_email' => $request->email ?? Auth::user()->email,
            'contact_name' => Auth::user()->name,
            'link' => route('subadmin.ads.show', $ad->id),
            'icon' => 'envelope',
            'color' => 'info',
            'title' => 'New Interest in Your Ad'
        ]);
    }

    return back()->with('success', 'Your message has been sent to the ad poster.');
}
    /**
     * User profile for working role
     */
    public function profile()
    {
        $user = Auth::user();
        $user->load('profile');

        return view('working.profile', compact('user'));
    }

    /**
     * Notification history for the working user.
     */
    public function notifications()
    {
        $notifications = Auth::user()->notifications()
            ->latest()
            ->paginate(20)
            ->through(function ($notification) {
                $data = is_array($notification->data)
                    ? $notification->data
                    : (json_decode($notification->data ?? '', true) ?? []);

                $notification->message = $data['message'] ?? '';

                return $notification;
            });

        return view('working.notifications.index', compact('notifications'));
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'bio' => 'nullable|string|max:1000'
        ]);

        // Update user
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        // Update or create profile
        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'address' => $validated['address'] ?? null,
                'bio' => $validated['bio'] ?? null
            ]
        );

        // Handle profile image
        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $imagePath = $request->file('profile_image')->store('profiles', 'public');
            $user->update(['profile_image' => $imagePath]);

            // Send notification about profile update
            $user->notify('profile_updated', [
                'message' => 'Your profile was updated successfully',
                'icon' => 'check-circle',
                'color' => 'success',
                'title' => 'Profile Updated'
            ]);
        }

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Track ad view
     */
    private function trackSingleAdView(Content $ad)
    {
        $user = Auth::user();

        try {
            if (method_exists($ad, 'views')) {
                $ad->views()->updateOrCreate(
                    ['user_id' => $user->id, 'content_id' => $ad->id],
                    ['viewed_at' => now(), 'count' => \DB::raw('count + 1')]
                );
            } else {
                \DB::table('content_views')->updateOrInsert(
                    ['user_id' => $user->id, 'content_id' => $ad->id],
                    [
                        'viewed_at' => now(),
                        'count' => \DB::raw('COALESCE((SELECT count FROM content_views WHERE user_id = ' . $user->id . ' AND content_id = ' . $ad->id . '), 0) + 1'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $ad->increment('view_count');

        } catch (\Exception $e) {
            \Log::error('Error tracking view: ' . $e->getMessage());
            $ad->increment('view_count');
        }
    }

    private function trackAdView($ads)
    {
        $user = Auth::user();
        $now = now();

        foreach ($ads as $ad) {
            $ad->views()->updateOrCreate(
                ['user_id' => $user->id, 'content_id' => $ad->id],
                ['viewed_at' => $now, 'count' => \DB::raw('count + 1')]
            );
        }
    }

    /**
     * Check if user can attend event
     */
    private function canUserAttendEvent(User $user, Event $event)
    {
        return $event->status === 'approved'
            && $event->hasNotEnded()
            && (!$event->max_attendees || $event->attendees()->count() < $event->max_attendees);
    }

    /**
     * Search ads with filters
     */
    public function searchAds(Request $request)
    {
        return $this->adsIndex($request);
    }

    /**
     * Get ads by category
     */
public function adsByCategory($category)
{
    $ads = Content::where('status', 'approved')
        ->with(['creator.profile'])
        ->where('category', $category)  // Using 'category' column directly
        ->latest()
        ->paginate(20);

    return view('working.ads.category', compact('ads', 'category'));
}

    /**
     * Download ad/event details
     */
  public function downloadAdDetails(Content $ad)
{
    if ($ad->status !== 'approved') {
        abort(404);
    }

    return response()->streamDownload(function () use ($ad) {
        echo "Ad Details\n";
        echo "===========\n\n";
        echo "Title: {$ad->title}\n";
        echo "Type: {$ad->type}\n";
        echo "Description: {$ad->body}\n";  // Changed from 'description' to 'body'
        echo "Posted: {$ad->created_at->format('Y-m-d')}\n";
        echo "Category: {$ad->category}\n";
        // contact_info doesn't exist in your table, so remove or comment
        // echo "Contact: {$ad->contact_info}\n";
    }, "ad-{$ad->id}-details.txt");
}
    /**
     * Report an ad
     */
    public function reportAd(Request $request, Content $ad)
    {
        $request->validate([
            'reason' => 'required|in:spam,offensive,fraud,other',
            'details' => 'nullable|string|max:500'
        ]);

        // Log the report
        \Log::info('Ad reported', [
            'ad_id' => $ad->id,
            'ad_title' => $ad->title,
            'reporter_id' => Auth::id(),
            'reason' => $request->reason,
            'details' => $request->details,
            'reported_at' => now()->toDateTimeString()
        ]);

        // Notify admins about the report
        NotificationService::notifyAdmins('ad_reported', [
            'message' => 'Ad reported: ' . $ad->title,
            'content_id' => $ad->id,
            'content_title' => $ad->title,
            'reporter_name' => Auth::user()->name,
            'reason' => $request->reason,
            'details' => $request->details,
            'link' => route('admin.ads.show', $ad->id),
            'icon' => 'flag',
            'color' => 'danger',
            'title' => 'Ad Reported'
        ]);

        // Notify the reporter that their report was received
        Auth::user()->notify('report_submitted', [
            'message' => 'Thank you for reporting this ad. We will review it shortly.',
            'content_id' => $ad->id,
            'content_title' => $ad->title,
            'icon' => 'check-circle',
            'color' => 'success',
            'title' => 'Report Submitted'
        ]);

        return back()->with('success', 'Thank you for your report. We will review it shortly.');
    }

    /**
     * Show franchise application form
     */
    public function showFranchiseApplicationForm()
    {
        $user = Auth::user();
        $routes = $this->franchiseRoutes($user);

        if (! Event::forApplicants()->exists()) {
            return redirect()->route($routes['status'])
                ->with('info', 'Franchise applications open after Super Admin posts an event for applicants.');
        }

        if (! $user->hasApprovedFranchiseApplyRequest()) {
            return redirect()->route($routes['status'])
                ->with('info', 'Request to apply first. The application opens after Super Admin approves that request.');
        }

        if ($user->hasPendingFranchiseApplication()) {
            return redirect()->route($routes['status'])
                ->with('info', 'You already have a pending franchise application.');
        }

        if ($user->ownsApprovedFranchiseApplication()) {
            return redirect()->route($routes['status'])
                ->with('success', 'Your franchise application has already been approved!');
        }

        return view('working.franchise.apply', [
            'layout' => $routes['layout'],
            'franchiseRoutes' => $routes,
        ]);
    }

    /**
     * Submit franchise application
     */
   /**
 * Submit franchise application
 */
public function submitFranchiseApplication(Request $request)
{
    $user = Auth::user();
    $routes = $this->franchiseRoutes($user);

    if (! Event::forApplicants()->exists()) {
        return redirect()->route($routes['status'])
            ->with('error', 'Franchise applications open after Super Admin posts an event for applicants.');
    }

    if (! $user->hasApprovedFranchiseApplyRequest()) {
        return redirect()->route($routes['status'])
            ->with('error', 'Super Admin must approve your apply request before you can submit the application.');
    }

    if ($user->hasPendingFranchiseApplication()) {
        return redirect()->route($routes['status'])
            ->with('error', 'You already have a pending franchise application.');
    }

    // Validation rules
    $validated = $request->validate([
        'full_name' => 'required|string|max:255',
        'email' => 'required|email|max:255',
        'phone' => 'required|string|max:20',
        'address' => 'required|string|max:500',
        'occupation' => 'required|string|max:255',
        'employment_status' => 'required|in:employed,self_employed,business_owner',
        'current_employer' => 'nullable|string|max:255',
        'current_position' => 'nullable|string|max:255',
        'years_of_experience' => 'nullable|integer|min:0|max:50',
        'monthly_income' => 'nullable|numeric|min:0',
        'investment_capacity' => 'required|numeric|min:0',
        'business_name' => 'required|string|max:255',
        'business_type' => 'required|in:new,existing',
        'preferred_franchise_name' => 'required|string|max:255',
        'preferred_locations' => 'required|string',
        'additional_locations' => 'nullable|string',
        'franchise_type' => 'required|in:food,retail,service,education,other',
        'other_franchise_type' => 'nullable|string|max:255',
        'meeting_type' => 'required|in:f2f,online',
        'availability_schedule' => 'required|string',
        'additional_notes' => 'nullable|string',
        'resume' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        'business_plan' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        'financial_statement' => 'nullable|file|mimes:pdf|max:5120',
        'id_proof' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
    ]);

    // Handle file uploads
    $documents = [];

    if ($request->hasFile('resume')) {
        $documents['resume'] = $request->file('resume')->store('franchise_docs/resumes', 'public');
    }

    if ($request->hasFile('business_plan')) {
        $documents['business_plan'] = $request->file('business_plan')->store('franchise_docs/business_plans', 'public');
    }

    if ($request->hasFile('financial_statement')) {
        $documents['financial_statement'] = $request->file('financial_statement')->store('franchise_docs/financials', 'public');
    }

    if ($request->hasFile('id_proof')) {
        $documents['id_proof'] = $request->file('id_proof')->store('franchise_docs/id_proofs', 'public');
    }

    // Create franchise application
    $application = FranchiseApplication::create([
        'user_id' => $user->id,
        'full_name' => $validated['full_name'],
        'email' => $validated['email'],
        'phone' => $validated['phone'],
        'address' => $validated['address'],
        'occupation' => $validated['occupation'],
        'employment_status' => $validated['employment_status'],
        'current_employer' => $validated['current_employer'] ?? null,
        'current_position' => $validated['current_position'] ?? null,
        'years_of_experience' => $validated['years_of_experience'] ?? null,
        'monthly_income' => $validated['monthly_income'] ?? null,
        'investment_capacity' => $validated['investment_capacity'],
        'business_name' => $validated['business_name'],
        'business_type' => $validated['business_type'],
        'preferred_franchise_name' => $validated['preferred_franchise_name'],
        'preferred_locations' => $validated['preferred_locations'],
        'additional_locations' => $validated['additional_locations'] ?? null,
        'franchise_type' => $validated['franchise_type'],
        'other_franchise_type' => $validated['other_franchise_type'] ?? null,
        'meeting_type' => $validated['meeting_type'],
        'availability_schedule' => $validated['availability_schedule'],
        'additional_notes' => $validated['additional_notes'] ?? null,
        'documents' => $documents,
        'status' => 'pending',
    ]);

    // Notify user that application was submitted
    $user->notify('franchise_application_submitted', [
        'message' => 'Your franchise application has been submitted successfully. We will review it and get back to you soon.',
        'application_id' => $application->id,
        'business_name' => $application->business_name,
        'submitted_at' => now()->toDateTimeString(),
        'link' => route($routes['status']),
        'icon' => 'send',
        'color' => 'success',
        'title' => 'Application Submitted'
    ]);

    // Notify admins about new application with error handling
    try {
        // Check if the route exists before using it
        $adminRoute = null;

        if (app('router')->hasRoute('admin.franchise.show')) {
            $adminRoute = route('admin.franchise.show', $application->id);
        } else {
            // Fallback URL if route doesn't exist
            $adminRoute = url("/admin/franchise/{$application->id}");
            \Log::warning('Route admin.franchise.show not defined, using fallback URL: ' . $adminRoute);
        }

        NotificationService::notifyAdmins('new_franchise_application', [
            'message' => 'New franchise application received from: ' . $user->name,
            'application_id' => $application->id,
            'applicant_name' => $user->name,
            'applicant_email' => $user->email,
            'business_name' => $application->business_name,
            'link' => $adminRoute,
            'icon' => 'briefcase',
            'color' => 'info',
            'title' => 'New Franchise Application'
        ]);
    } catch (\Exception $e) {
        // Log error but don't fail the application submission
        \Log::error('Failed to send admin notification for franchise application: ' . $e->getMessage());
    }

    return redirect()->route($routes['status'])
        ->with('success', 'Franchise application submitted successfully! We will review it and get back to you soon.');
}

    /**
     * Show franchise application status
     */
    public function franchiseApplicationStatus()
    {
        $user = Auth::user();
        $routes = $this->franchiseRoutes($user);

        $applications = $user->franchiseApplications()
            ->latest()
            ->get();

        $latestApplication = $applications->first();
        $postedEvents = Event::forApplicants()->with(['creator.profile'])->latest('event_date')->get();
        $applyRequests = $user->franchiseApplyRequests()->get()->keyBy('event_id');
        $canApply = $user->hasApprovedFranchiseApplyRequest()
            && ! $user->hasPendingFranchiseApplication()
            && ! $user->ownsApprovedFranchiseApplication();

        return view('working.franchise.status', [
            'applications' => $applications,
            'latestApplication' => $latestApplication,
            'postedEvents' => $postedEvents,
            'applyRequests' => $applyRequests,
            'canApply' => $canApply,
            'layout' => $routes['layout'],
            'franchiseRoutes' => $routes,
        ]);
    }

    public function requestFranchiseApply(Event $event, FranchiseApplyRequestService $applyRequests)
    {
        $user = Auth::user();
        $routes = $this->franchiseRoutes($user);

        try {
            $result = $applyRequests->request($event, $user);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route($routes['status'])
                ->with('error', collect($e->errors())->flatten()->first() ?? 'Unable to submit apply request.');
        }

        if ($result['already_approved']) {
            return redirect()->route($routes['apply'])
                ->with('success', 'Your apply request is approved. You can submit the application.');
        }

        if ($result['already_pending']) {
            return redirect()->route($routes['status'])
                ->with('info', 'Your apply request is already waiting for Super Admin.');
        }

        return redirect()->route($routes['status'])
            ->with('success', 'Apply request sent. You can submit the application after Super Admin approves it.');
    }

    /**
     * Cancel franchise application
     */
    public function cancelFranchiseApplication(FranchiseApplication $application)
    {
        if ($application->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        if (!$application->isPending()) {
            return back()->with('error', 'You can only cancel pending applications.');
        }

        // Delete uploaded documents
        if ($application->documents) {
            foreach ($application->documents as $documentPath) {
                Storage::disk('public')->delete($documentPath);
            }
        }

        $application->delete();

        // Notify user about cancellation
        Auth::user()->notify('application_cancelled', [
            'message' => 'Your franchise application has been cancelled.',
            'business_name' => $application->business_name,
            'cancelled_at' => now()->toDateTimeString(),
            'icon' => 'x-circle',
            'color' => 'warning',
            'title' => 'Application Cancelled'
        ]);

        return redirect()->route($this->franchiseRoutes(Auth::user())['status'])
            ->with('success', 'Franchise application cancelled successfully.');
    }

    /**
     * @return array{status: string, apply: string, submit: string, cancel: string, home: string, layout: string}
     */
    private function franchiseRoutes(User $user): array
    {
        if ($user->isInGuestMode() || $user->role === 'guest') {
            return [
                'status' => 'guest.franchise.status',
                'apply' => 'guest.franchise.apply',
                'submit' => 'guest.franchise.submit',
                'request' => 'guest.franchise.request',
                'cancel' => 'guest.franchise.cancel',
                'home' => 'guest.dashboard',
                'layout' => 'layouts.guest',
            ];
        }

        return match ($user->role) {
            'working' => [
                'status' => 'working.franchise.status',
                'apply' => 'working.franchise.apply',
                'submit' => 'working.franchise.submit',
                'request' => 'working.franchise.request',
                'cancel' => 'working.franchise.cancel',
                'home' => 'nonWorking.dashboard',
                'layout' => 'layouts.nonworking',
            ],
            default => [
                'status' => 'nonWorking.franchise.status',
                'apply' => 'nonWorking.franchise.apply',
                'submit' => 'nonWorking.franchise.submit',
                'request' => 'nonWorking.franchise.request',
                'cancel' => 'nonWorking.franchise.cancel',
                'home' => 'nonWorking.dashboard',
                'layout' => 'layouts.nonworking',
            ],
        };
    }
}
