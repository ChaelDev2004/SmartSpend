<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventRegistrationResource;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EventRegistrationController extends Controller
{
    public function __construct(private EventRegistrationService $service)
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * List approved events (for guest / non-working clients).
     */
    public function eventsIndex(Request $request)
    {
        $user = Auth::user();
        $role = $user?->effectiveMemberRole() ?? $user?->role;

        $query = Event::visibleToRole($role, Auth::id())
            ->with(['creator.profile'])
            ->withCount('reposts')
            ->withExists(['reposts as is_reposted' => function ($query) {
                $query->where('user_id', Auth::id());
            }])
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

        // Resolve to a plain array (same as WorkingApiController) so mobile
        // clients always receive data: [ {...}, ... ] instead of a nested
        // Resource/paginator object that can decode as {}.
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

    public function showEvent($event)
    {
        $event = $event instanceof Event
            ? $event
            : Event::visible()->findOrFail($event);

        if (! $event->isVisible()) {
            abort(404);
        }

        $event->loadMissing(['creator.profile']);

        $registration = $this->currentUserRegistration($event);

        return response()->json([
            'success' => true,
            'data' => [
                'event' => new EventResource($event),
                'registration' => $registration
                    ? new EventRegistrationResource($registration)
                    : null,
                'paid_slots_remaining' => $event->showsPaymentTo(Auth::user()) ? $event->paidSlotsRemaining() : null,
            ],
        ]);
    }

    /**
     * POST multipart: full_name, email, phone?, proof (file)
     */
    public function apply(Request $request, $event)
    {
        if (! Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please login first to register for this event.',
            ], 401);
        }

        $event = $event instanceof Event ? $event : Event::findOrFail($event);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'proof' => 'required|file|mimes:jpg,jpeg,png,gif,webp,pdf|max:2048',
        ]);

        try {
            $registration = $this->service->apply(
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
            'message' => 'Registration submitted. Awaiting franchising admin review.',
            'data' => new EventRegistrationResource($registration),
        ], 201);
    }

    public function myTicket($event)
    {
        $event = $event instanceof Event ? $event : Event::findOrFail($event);
        $user = Auth::user();

        $registration = EventRegistration::where('event_id', $event->id)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('email', strtolower((string) $user->email));
            })
            ->where('status', EventRegistration::STATUS_APPROVED)
            ->latest()
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => new EventRegistrationResource($registration->load('event')),
        ]);
    }

    public function myRegistrations(Request $request)
    {
        $user = Auth::user();

        $registrations = EventRegistration::with('event')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('email', strtolower((string) $user->email));
            })
            ->latest()
            ->paginate((int) $request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => EventRegistrationResource::collection($registrations),
            'meta' => [
                'current_page' => $registrations->currentPage(),
                'last_page' => $registrations->lastPage(),
                'per_page' => $registrations->perPage(),
                'total' => $registrations->total(),
            ],
        ]);
    }

    protected function currentUserRegistration(Event $event): ?EventRegistration
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return EventRegistration::where('event_id', $event->id)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('email', strtolower((string) $user->email));
            })
            ->latest()
            ->first();
    }
}
