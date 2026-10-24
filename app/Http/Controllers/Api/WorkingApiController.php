<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Event;
use App\Models\User;
use App\Models\FranchiseApplication;
use App\Models\FranchiseApplyRequest;
use App\Models\Category;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\NotificationService;
use App\Http\Resources\ContentResource;
use App\Http\Resources\EventResource;
use App\Http\Resources\EventRegistrationResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\FranchiseApplicationResource;
use App\Http\Resources\NotificationResource;
use App\Models\EventRegistration;

class WorkingApiController extends Controller
{
    public function __construct()
    {
        // Auth + role are applied on the route group (auth:sanctum, role:working).
        // Do not re-apply auth:api here — it breaks Bearer-token API clients.
    }

    /**
     * GET /api/working/dashboard
     * Get working user dashboard data
     */
    public function dashboard()
    {
        $user = Auth::user();

        // Get upcoming events
        $upcomingEvents = Event::visible()
            ->latest('event_date')
            ->take(5)
            ->get();

        // Get recent ads
        $recentAds = Content::where('status', 'approved')
            ->latest()
            ->take(6)
            ->get();

        // Get active FAQs
        $faqs = Faq::where('is_active', true)
            ->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get statistics
        $stats = [
            'total_ads' => Content::where('status', 'approved')->count(),
            'total_events' => Event::visible()->count(),
            'total_users' => User::count(),
            'new_this_week' => Content::where('status', 'approved')
                ->where('created_at', '>=', now()->subWeek())
                ->count(),
        ];

        // Get notifications
        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $unreadCount = $user->unreadNotifications()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'upcoming_events' => EventResource::collection($upcomingEvents),
                'recent_ads' => ContentResource::collection($recentAds),
                'faqs' => $faqs,
                'stats' => $stats,
                'notifications' => NotificationResource::collection($notifications),
                'unread_count' => $unreadCount,
                'user' => new UserResource($user)
            ]
        ]);
    }

    /**
     * GET /api/working/ads
     * Get all ads with filters
     */
    public function adsIndex(Request $request)
    {
        $query = Content::where('status', 'approved')
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as is_liked' => function ($query) {
                $query->where('user_id', Auth::id());
            }])
            ->latest();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Filter by category (string column on contents)
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        } elseif ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $perPage = $request->get('per_page', 20);
        $ads = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => ContentResource::collection($ads->getCollection())->resolve(),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total()
            ]
        ]);
    }

    /**
     * GET /api/working/ads/{id}
     * Get single ad details
     */
    public function showAd($id)
    {
        $ad = Content::where('status', 'approved')
            ->withCount(['likes', 'comments'])
            ->with(['creator', 'comments.user'])
            ->findOrFail($id);

        // Track view
        $this->trackAdView($ad);

        // Get related ads
        $relatedAds = Content::where('status', 'approved')
            ->where('id', '!=', $ad->id)
            ->where(function($query) use ($ad) {
                if ($ad->type) {
                    $query->where('type', $ad->type);
                }
                if ($ad->category) {
                    $query->orWhere('category', $ad->category);
                }
            })
            ->latest()
            ->take(4)
            ->get();

        // Check if saved
        $isSaved = Auth::user()->savedContents()
            ->where('content_id', $ad->id)
            ->exists();

        $isLiked = Auth::user()->likedContents()
            ->where('content_id', $ad->id)
            ->exists();

        return response()->json([
            'success' => true,
            'data' => [
                'ad' => new ContentResource($ad),
                'related_ads' => ContentResource::collection($relatedAds),
                'is_saved' => $isSaved,
                'is_liked' => $isLiked,
                'likes_count' => $ad->likes_count ?? 0,
                'comments_count' => $ad->comments_count ?? 0,
                'comments' => app(\App\Services\ContentEngagementService::class)->comments($ad, Auth::user())->values(),
            ]
        ]);
    }

    /**
     * GET /api/working/events
     * Get all events
     */
    public function eventsIndex(Request $request)
    {
        $query = Event::visible()->latest();

        // Filter upcoming/past (compare by calendar date so same-day events stay visible)
        if ($request->has('filter')) {
            if ($request->filter === 'upcoming') {
                $query->whereDate('event_date', '>=', now()->toDateString());
            } elseif ($request->filter === 'past') {
                $query->whereDate('event_date', '<', now()->toDateString());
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

        $perPage = $request->get('per_page', 15);
        $events = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => EventResource::collection($events->getCollection())->resolve(),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total()
            ]
        ]);
    }

    /**
     * GET /api/working/events/{id}
     * Get single event details
     */
    public function showEvent($id)
    {
        $event = Event::visible()->findOrFail($id);

        $canAttend = $this->canUserAttendEvent(Auth::user(), $event);
        $isRegistered = $event->attendees()->where('user_id', Auth::id())->exists();

        $paidRegistration = EventRegistration::where('event_id', $event->id)
            ->where(function ($q) {
                $q->where('user_id', Auth::id())
                    ->orWhere('email', strtolower((string) Auth::user()->email));
            })
            ->latest()
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'event' => new EventResource($event),
                'can_attend' => $canAttend,
                'is_registered' => $isRegistered || ($paidRegistration && $paidRegistration->isApproved()),
                'requires_payment' => $event->showsPaymentTo(Auth::user()),
                'paid_slots_remaining' => $event->showsPaymentTo(Auth::user()) ? $event->paidSlotsRemaining() : null,
                'registration' => $paidRegistration
                    ? new EventRegistrationResource($paidRegistration)
                    : null,
                'current_attendees' => $event->attendees()->count(),
            ]
        ]);
    }

    /**
     * POST /api/working/events/{id}/register
     * Register for an event
     */
    public function registerEvent(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = Auth::user();

        if ($event->purpose === Event::PURPOSE_MOP && ! $event->showsPaymentTo($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Payment details for this event are not available for your account.',
            ], 403);
        }

        if ($event->isPaid()) {
            return response()->json([
                'success' => false,
                'message' => 'This event requires payment. Use POST /api/working/events/{id}/apply with payment proof.',
                'requires_payment' => true,
            ], 422);
        }

        // Validation
        if ($event->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'This event is not available for registration.'
            ], 422);
        }

        if ($event->event_date < now()) {
            return response()->json([
                'success' => false,
                'message' => 'This event has already passed.'
            ], 422);
        }

        // Check max attendees
        if ($event->max_attendees) {
            $currentAttendees = $event->attendees()->count();
            if ($currentAttendees >= $event->max_attendees) {
                return response()->json([
                    'success' => false,
                    'message' => 'This event is fully booked.'
                ], 422);
            }
        }

        // Check if already registered
        if ($event->attendees()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'You are already registered for this event.'
            ], 422);
        }

        // Register user
        $event->attendees()->attach($user->id, [
            'registered_at' => now(),
            'status' => 'confirmed'
        ]);

        // Send notifications
        $this->sendEventRegistrationNotifications($event, $user);

        return response()->json([
            'success' => true,
            'message' => 'Successfully registered for the event!',
            'data' => [
                'event' => new EventResource($event),
                'registration_id' => $event->attendees()->where('user_id', $user->id)->first()->pivot->id
            ]
        ]);
    }

    /**
     * GET /api/working/events/my-events
     * Get user's registered events
     */
    public function myEvents()
    {
        $user = Auth::user();

        $upcomingRegistrations = collect();
        $pastRegistrations = collect();

        try {
            $upcomingRegistrations = Event::visible()
                ->whereDate('event_date', '>=', now()->toDateString())
                ->whereHas('attendees', function($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->orderBy('event_date', 'asc')
                ->get();

            $pastRegistrations = Event::visible()
                ->whereDate('event_date', '<', now()->toDateString())
                ->whereHas('attendees', function($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->orderByDesc('event_date')
                ->get();

        } catch (\Exception $e) {
            Log::error('Error loading my events: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'data' => [
                'upcoming' => EventResource::collection($upcomingRegistrations),
                'past' => EventResource::collection($pastRegistrations)
            ]
        ]);
    }

    /**
     * GET /api/working/ads/saved
     * Get user's saved ads
     */
    public function savedAds(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $savedAds = Auth::user()->savedContents()
            ->where('status', 'approved')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => ContentResource::collection($savedAds),
            'meta' => [
                'current_page' => $savedAds->currentPage(),
                'last_page' => $savedAds->lastPage(),
                'per_page' => $savedAds->perPage(),
                'total' => $savedAds->total()
            ]
        ]);
    }

    /**
     * POST /api/working/ads/{id}/toggle-save
     * Save or unsave an ad
     */
    public function toggleSaveAd($id)
    {
        $ad = Content::where('status', 'approved')->findOrFail($id);
        $user = Auth::user();

        $isSaved = $user->savedContents()->where('content_id', $ad->id)->exists();

        if ($isSaved) {
            $user->savedContents()->detach($ad->id);
            $message = 'Ad removed from saved items.';
            $saved = false;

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

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'saved' => $saved,
                'total_saved' => $user->savedContents()->count()
            ]
        ]);
    }

    /**
     * POST /api/working/ads/{id}/contact
     * Contact ad poster
     */
    public function contactAdPoster(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email'
        ]);

        $ad = Content::where('status', 'approved')->findOrFail($id);
        $adOwner = $ad->user;

        if ($adOwner) {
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

        return response()->json([
            'success' => true,
            'message' => 'Your message has been sent to the ad poster.'
        ]);
    }

    /**
     * GET /api/working/profile
     * Get user profile
     */
    public function profile()
    {
        $user = Auth::user()->load('profile');

        return response()->json([
            'success' => true,
            'data' => new UserResource($user)
        ]);
    }

    /**
     * PUT /api/working/profile
     * Update user profile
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

            $user->notify('profile_updated', [
                'message' => 'Your profile was updated successfully',
                'icon' => 'check-circle',
                'color' => 'success',
                'title' => 'Profile Updated'
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => new UserResource($user->fresh()->load('profile'))
        ]);
    }

    /**
     * GET /api/working/ads/category/{categoryId}
     * Get ads by category
     */
    public function adsByCategory($categoryId, Request $request)
    {
        $category = Category::findOrFail($categoryId);

        $perPage = $request->get('per_page', 20);
        $ads = Content::where('status', 'approved')
            ->where('category_id', $categoryId)
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'category' => $category,
                'ads' => ContentResource::collection($ads)
            ],
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total()
            ]
        ]);
    }

    /**
     * POST /api/working/ads/{id}/report
     * Report an ad
     */
    public function reportAd(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|in:spam,offensive,fraud,other',
            'details' => 'nullable|string|max:500'
        ]);

        $ad = Content::where('status', 'approved')->findOrFail($id);

        // Log the report
        Log::info('Ad reported', [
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

        // Notify the reporter
        Auth::user()->notify('report_submitted', [
            'message' => 'Thank you for reporting this ad. We will review it shortly.',
            'content_id' => $ad->id,
            'content_title' => $ad->title,
            'icon' => 'check-circle',
            'color' => 'success',
            'title' => 'Report Submitted'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your report. We will review it shortly.'
        ]);
    }

    /**
     * POST /api/working/franchise/apply
     * Submit franchise application
     */
    public function submitFranchiseApplication(Request $request)
    {
        $user = Auth::user();

        if (! Event::forApplicants()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Franchise applications open after Super Admin posts an event.'
            ], 403);
        }

        if (! $user->hasApprovedFranchiseApplyRequest()) {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin must approve your apply request before you can submit the application.'
            ], 403);
        }

        if ($user->hasPendingFranchiseApplication()) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending franchise application.'
            ], 422);
        }

        if ($user->hasApprovedFranchiseApplication()) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an approved franchise application.'
            ], 422);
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

        // Send notifications
        $this->sendFranchiseApplicationNotifications($application, $user);

        return response()->json([
            'success' => true,
            'message' => 'Franchise application submitted successfully! We will review it and get back to you soon.',
            'data' => new FranchiseApplicationResource($application)
        ]);
    }

    public function requestFranchiseApply(Event $event)
    {
        $user = Auth::user();

        if (! $event->isForApplicants()) {
            return response()->json([
                'success' => false,
                'message' => 'That event is not open for apply requests.',
            ], 404);
        }

        $existing = FranchiseApplyRequest::where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        if ($existing?->isApproved()) {
            return response()->json([
                'success' => true,
                'message' => 'Your apply request is already approved.',
                'data' => ['status' => 'approved'],
            ]);
        }

        if ($existing && $existing->status === 'pending') {
            return response()->json([
                'success' => true,
                'message' => 'Your apply request is already waiting for Super Admin.',
                'data' => ['status' => 'pending'],
            ]);
        }

        FranchiseApplyRequest::updateOrCreate(
            ['user_id' => $user->id, 'event_id' => $event->id],
            ['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'admin_notes' => null]
        );

        NotificationService::notifySuperAdmins('apply_request_pending', [
            'title' => 'New apply request',
            'message' => $user->name . ' requested to apply for "' . $event->title . '".',
            'icon' => 'store',
            'color' => 'info',
            'link' => route('superadmin.franchise.requests'),
            'action_url' => route('superadmin.franchise.requests'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Apply request sent. You can submit the application after Super Admin approves it.',
            'data' => ['status' => 'pending'],
        ]);
    }

    /**
     * GET /api/working/franchise/status
     * Get franchise application status
     */
    public function franchiseApplicationStatus()
    {
        $user = Auth::user();

        $applications = $user->franchiseApplications()
            ->latest()
            ->get();

        $latestApplication = $applications->first();
        $postedEvents = Event::forApplicants()->latest('event_date')->get(['id', 'title', 'event_date', 'location', 'purpose']);
        $requests = $user->franchiseApplyRequests()->get()->keyBy('event_id');
        $applicationsOpen = $postedEvents->isNotEmpty();

        return response()->json([
            'success' => true,
            'data' => [
                'applications' => $applicationsOpen
                    ? FranchiseApplicationResource::collection($applications)
                    : [],
                'latest_application' => $applicationsOpen && $latestApplication
                    ? new FranchiseApplicationResource($latestApplication)
                    : null,
                'posted_events' => $postedEvents->map(function ($event) use ($requests) {
                    return [
                        'id' => $event->id,
                        'title' => $event->title,
                        'event_date' => $event->event_date,
                        'location' => $event->location,
                        'apply_request_status' => $requests->get($event->id)?->status,
                    ];
                })->values(),
                'can_apply' => $user->hasApprovedFranchiseApplyRequest() && (
                    ! $latestApplication
                    || (! $latestApplication->isPending() && ! $latestApplication->isApproved())
                ),
            ]
        ]);
    }

    /**
     * DELETE /api/working/franchise/{id}
     * Cancel franchise application
     */
    public function cancelFranchiseApplication($id)
    {
        $application = FranchiseApplication::findOrFail($id);

        if ($application->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        if (!$application->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'You can only cancel pending applications.'
            ], 422);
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

        return response()->json([
            'success' => true,
            'message' => 'Franchise application cancelled successfully.'
        ]);
    }

    /**
     * GET /api/working/notifications
     * Get user notifications
     */
    public function getNotifications(Request $request)
    {
        $perPage = $request->get('per_page', 20);

        $notifications = Auth::user()->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $unreadCount = Auth::user()->unreadNotifications()->count();

        return response()->json([
            'success' => true,
            'data' => NotificationResource::collection($notifications),
            'unread_count' => $unreadCount,
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total()
            ]
        ]);
    }

    /**
     * POST /api/working/notifications/{id}/read
     * Mark notification as read
     */
    public function markNotificationRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.'
        ]);
    }

    /**
     * POST /api/working/notifications/read-all
     * Mark all notifications as read
     */
    public function markAllNotificationsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.'
        ]);
    }

    /**
     * GET /api/working/stats
     * Get user statistics
     */
    public function getUserStats()
    {
        $user = Auth::user();

        $stats = [
            'total_views' => $user->contentViews()->count(),
            'total_saved_ads' => $user->savedContents()->count(),
            'total_event_registrations' => $user->eventRegistrations()->count(),
            'upcoming_events' => $user->eventRegistrations()
                ->whereHas('event', function($q) {
                    $q->where('event_date', '>=', now());
                })
                ->count(),
            'franchise_applications' => $user->franchiseApplications()->count(),
            'pending_franchise' => $user->franchiseApplications()
                ->where('status', 'pending')
                ->count()
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    // ==================== Private Helper Methods ====================

    private function trackAdView(Content $ad)
    {
        $user = Auth::user();

        try {
            DB::table('content_views')->updateOrInsert(
                ['user_id' => $user->id, 'content_id' => $ad->id],
                [
                    'viewed_at' => now(),
                    'count' => DB::raw('COALESCE((SELECT count FROM content_views WHERE user_id = ' . $user->id . ' AND content_id = ' . $ad->id . '), 0) + 1'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $ad->increment('view_count');
        } catch (\Exception $e) {
            Log::error('Error tracking view: ' . $e->getMessage());
            $ad->increment('view_count');
        }
    }

    private function canUserAttendEvent(User $user, Event $event)
    {
        return $event->status === 'approved'
            && $event->event_date >= now()
            && (!$event->max_attendees || $event->attendees()->count() < $event->max_attendees);
    }

    private function sendEventRegistrationNotifications(Event $event, User $user)
    {
        // Notify the user who registered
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

        // Notify the event creator
        if ($event->created_by && $event->created_by != $user->id) {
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
                    'link' => route('subadmin.events.show', $event->id),
                    'icon' => 'user-plus',
                    'color' => 'info',
                    'title' => 'New Event Registration'
                ]);
            }
        }

        // Notify admins
        NotificationService::notifyAdmins('new_event_registration', [
            'message' => 'New registration for event: ' . $event->title,
            'event_id' => $event->id,
            'event_title' => $event->title,
            'user_name' => $user->name,
            'registered_at' => now()->toDateTimeString(),
            'link' => NotificationService::eventShowUrl($event) ?? route('subadmin.events.show', $event->id),
        ]);
    }

    private function sendFranchiseApplicationNotifications(FranchiseApplication $application, User $user)
    {
        // Notify user
        $user->notify('franchise_application_submitted', [
            'message' => 'Your franchise application has been submitted successfully. We will review it and get back to you soon.',
            'application_id' => $application->id,
            'business_name' => $application->business_name,
            'submitted_at' => now()->toDateTimeString(),
            'link' => route('working.franchise.status'),
            'icon' => 'send',
            'color' => 'success',
            'title' => 'Application Submitted'
        ]);

        // Notify admins
        NotificationService::notifyAdmins('new_franchise_application', [
            'message' => 'New franchise application received from: ' . $user->name,
            'application_id' => $application->id,
            'applicant_name' => $user->name,
            'applicant_email' => $user->email,
            'business_name' => $application->business_name,
            'link' => route('admin.franchise.show', $application->id),
            'icon' => 'briefcase',
            'color' => 'info',
            'title' => 'New Franchise Application'
        ]);
    }
}
