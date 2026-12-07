<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Api\MemberModuleApiController;
use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Http\Resources\FranchiseApplicationResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use App\Services\FranchiseApplyRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class InstructorGuestModeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:instructor,instructor_admin']);
    }

    public function status(): JsonResponse
    {
        $user = Auth::user();

        return response()->json([
            'success' => true,
            'data' => $this->guestModePayload($user),
        ]);
    }

    public function enter(): JsonResponse
    {
        $user = Auth::user();

        if (! $user?->isInstructorAccount()) {
            return response()->json([
                'success' => false,
                'message' => 'Only instructors can switch into guest mode.',
            ], 403);
        }

        $user->enterGuestMode();

        return response()->json([
            'success' => true,
            'message' => 'Guest mode on. Browse events and apply for franchise like a guest.',
            'data' => $this->guestModePayload($user->fresh()),
        ]);
    }

    public function exit(): JsonResponse
    {
        $user = Auth::user();
        $user?->exitGuestMode();

        return response()->json([
            'success' => true,
            'message' => 'Returned to instructor mode.',
            'data' => $this->guestModePayload($user?->fresh() ?? $user),
        ]);
    }

    public function modules(Request $request): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        return app(MemberModuleApiController::class)->index($request);
    }

    public function showModule($module): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        $memberModule = \App\Models\MemberModule::findOrFail($module);

        return app(MemberModuleApiController::class)->show($memberModule);
    }

    public function downloadModuleAttachment(Request $request, $module, string $attachmentId)
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        $memberModule = \App\Models\MemberModule::findOrFail($module);

        return app(MemberModuleApiController::class)->downloadAttachment($request, $memberModule, $attachmentId);
    }

    /**
     * Guest-mode event feed (same visibility as guest).
     */
    public function events(Request $request): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        $user = Auth::user();
        $query = Event::visibleToRole('guest', $user->id)
            ->with(['creator.profile'])
            ->withCount('reposts')
            ->latest();

        if ($request->get('filter') === 'upcoming') {
            $query->whereDate('event_date', '>=', now()->toDateString());
        } elseif ($request->get('filter') === 'past') {
            $query->whereDate('event_date', '<', now()->toDateString());
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $events = $query->paginate((int) $request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => EventResource::collection($events->getCollection())->resolve(),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ]);
    }

    public function showEvent($event): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        $event = $event instanceof Event ? $event : Event::visible()->findOrFail($event);

        if (! $event->isVisible()) {
            return response()->json(['success' => false, 'message' => 'Event not found.'], 404);
        }

        $event->loadMissing(['creator.profile']);
        $user = Auth::user();

        $registration = EventRegistration::where('event_id', $event->id)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('email', strtolower((string) $user->email));
            })
            ->latest()
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'event' => new EventResource($event),
                'registration' => $registration,
                'paid_slots_remaining' => $event->showsPaymentTo($user) ? $event->paidSlotsRemaining() : null,
                'can_request_franchise' => $event->isForApplicants(),
            ],
        ]);
    }

    public function applyPaidEvent(Request $request, $event, EventRegistrationService $service): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        $event = $event instanceof Event ? $event : Event::findOrFail($event);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'proof' => 'required|file|mimes:jpg,jpeg,png,gif,webp,pdf|max:2048',
        ]);

        try {
            $registration = $service->apply(
                $event,
                [
                    'full_name' => $validated['full_name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                ],
                $request->file('proof'),
                Auth::user()
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Unable to submit registration.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registration submitted. Awaiting review.',
            'data' => $registration,
        ], 201);
    }

    public function franchiseStatus(): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        $user = Auth::user();
        $applications = $user->franchiseApplications()->latest()->get();
        $latestApplication = $applications->first();
        $postedEvents = Event::forApplicants()->latest('event_date')->get(['id', 'title', 'event_date', 'location', 'purpose']);
        $requests = $user->franchiseApplyRequests()->get()->keyBy('event_id');

        return response()->json([
            'success' => true,
            'data' => [
                'applications' => FranchiseApplicationResource::collection($applications),
                'latest_application' => $latestApplication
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
                'can_apply' => $user->hasApprovedFranchiseApplyRequest()
                    && ! $user->hasPendingFranchiseApplication()
                    && ! $user->ownsApprovedFranchiseApplication(),
            ],
        ]);
    }

    public function requestFranchise(Event $event, FranchiseApplyRequestService $applyRequests): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        try {
            $result = $applyRequests->request($event, Auth::user());
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Unable to submit apply request.',
            ], 422);
        }

        $message = $result['already_approved']
            ? 'Your apply request is already approved. You can submit the franchise application.'
            : ($result['already_pending']
                ? 'Your apply request is already waiting for Super Admin.'
                : 'Apply request sent. You can submit the application after Super Admin approves it.');

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'id' => $result['request']->id,
                'event_id' => $result['request']->event_id,
                'status' => $result['request']->status,
            ],
        ], $result['created'] ? 201 : 200);
    }

    public function applyFranchise(Request $request): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        return app(\App\Http\Controllers\Api\FranchiseApplicationController::class)->apply($request);
    }

    public function cancelFranchise($id): JsonResponse
    {
        if ($deny = $this->requireGuestMode()) {
            return $deny;
        }

        return app(\App\Http\Controllers\Api\FranchiseApplicationController::class)->cancel($id);
    }

    private function requireGuestMode(): ?JsonResponse
    {
        $user = Auth::user();

        if (! $user?->isInGuestMode()) {
            return response()->json([
                'success' => false,
                'message' => 'Enter guest mode first. POST /api/instructor/guest-mode/enter',
            ], 403);
        }

        return null;
    }

    private function guestModePayload($user): array
    {
        return [
            'guest_mode' => (bool) $user?->isInGuestMode(),
            'role' => $user?->role,
            'effective_member_role' => $user?->effectiveMemberRole(),
            'can_apply_franchise' => (bool) $user?->isInGuestMode(),
            'franchise_open' => Event::forApplicants()->exists(),
            'endpoints' => [
                'modules' => url('/api/instructor/guest/modules'),
                'events' => url('/api/instructor/guest/events'),
                'franchise_status' => url('/api/instructor/guest/franchise/status'),
                'franchise_request' => url('/api/instructor/guest/franchise/events/{event}/request'),
                'franchise_apply' => url('/api/instructor/guest/franchise/apply'),
                'guest_api_events' => url('/api/guest/events'),
                'guest_api_franchise' => url('/api/guest/franchise/status'),
            ],
        ];
    }
}
