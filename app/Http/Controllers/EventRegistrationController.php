<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class EventRegistrationController extends Controller
{
    public function apply(Request $request, Event $event, EventRegistrationService $service)
    {
        if (! Auth::check()) {
            return redirect()
                ->guest(route('login'))
                ->with('error', 'Please login first to register for this event.');
        }

        $role = Auth::user()?->role;
        if (in_array($role, ['guest', 'working', 'non_working'], true) && ! $event->isVisible()) {
            abort(404, 'This event is not open for applications.');
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'proof' => 'required|file|mimes:jpg,jpeg,png,gif,webp,pdf|max:2048',
        ]);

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

        $audience = $this->resolveAudience($request);
        $layout = $this->layoutFor($audience);
        $backUrl = $this->eventShowUrl($audience, $event);

        return view('events.registration-pending', [
            'layout' => $layout,
            'event' => $event,
            'registration' => $registration,
            'backUrl' => $backUrl,
            'ticketUrl' => URL::temporarySignedRoute(
                $this->ticketRouteName($audience),
                now()->addDays(30),
                ['registration' => $registration->id]
            ),
        ]);
    }

    public function ticket(Request $request, EventRegistration $registration)
    {
        if (! $request->hasValidSignature() && ! $this->canViewRegistration($registration)) {
            abort(403, 'Invalid or expired ticket link.');
        }

        if (! $registration->isApproved()) {
            abort(404, 'Ticket is not available yet.');
        }

        $audience = $this->resolveAudience($request);
        $event = $registration->event;

        return view('events.ticket', [
            'layout' => $this->layoutFor($audience),
            'event' => $event,
            'registration' => $registration,
            'backUrl' => $this->eventShowUrl($audience, $event),
        ]);
    }

    public function myTicket(Request $request, Event $event)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $registration = EventRegistration::where('event_id', $event->id)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('email', strtolower($user->email));
            })
            ->where('status', EventRegistration::STATUS_APPROVED)
            ->latest()
            ->firstOrFail();

        $audience = $this->resolveAudience($request);

        return view('events.ticket', [
            'layout' => $this->layoutFor($audience),
            'event' => $event,
            'registration' => $registration,
            'backUrl' => $this->eventShowUrl($audience, $event),
        ]);
    }

    protected function canViewRegistration(EventRegistration $registration): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($registration->user_id && (int) $registration->user_id === (int) $user->id) {
            return true;
        }

        return strtolower((string) $user->email) === strtolower((string) $registration->email);
    }

    protected function resolveAudience(Request $request): string
    {
        $name = optional($request->route())->getName() ?? '';

        if (str_starts_with($name, 'working.')) {
            return 'working';
        }
        if (str_starts_with($name, 'nonWorking.')) {
            return 'nonWorking';
        }
        if (str_starts_with($name, 'guest.')) {
            return 'guest';
        }

        $user = Auth::user();
        if ($user) {
            return match ($user->role ?? null) {
                'working' => 'working',
                'non_working', 'nonworking' => 'nonWorking',
                default => 'guest',
            };
        }

        return 'guest';
    }

    protected function layoutFor(string $audience): string
    {
        return match ($audience) {
            'working' => 'layouts.working',
            'nonWorking' => 'layouts.nonworking',
            default => 'layouts.guest',
        };
    }

    protected function eventShowUrl(string $audience, Event $event): string
    {
        return match ($audience) {
            'working' => route('working.events.show', $event),
            'nonWorking' => route('nonWorking.events.show', $event),
            default => route('guest.events.show', $event),
        };
    }

    protected function ticketRouteName(string $audience): string
    {
        return match ($audience) {
            'working' => 'working.events.ticket',
            'nonWorking' => 'nonWorking.events.ticket',
            default => 'guest.events.ticket',
        };
    }
}
