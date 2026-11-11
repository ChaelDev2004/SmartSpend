<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRegistrationService
{
    /**
     * Submit a paid-event registration with payment proof.
     *
     * @param  array{full_name:string,email:string,phone?:string|null}  $details
     */
    public function apply(Event $event, array $details, UploadedFile $proof, ?User $user = null): EventRegistration
    {
        if (! $user) {
            throw ValidationException::withMessages([
                'event' => 'Please login first to register for this event.',
            ]);
        }

        if ($event->isMop() && ! $event->showsPaymentTo($user)) {
            throw ValidationException::withMessages([
                'event' => 'Payment details for this event are not available for your account.',
            ]);
        }

        if (! $event->isPaid()) {
            throw ValidationException::withMessages([
                'event' => 'This event does not require paid registration.',
            ]);
        }

        if ($event->status !== Event::STATUS_APPROVED || $event->cancelled_at) {
            throw ValidationException::withMessages([
                'event' => 'This event is not open for registration.',
            ]);
        }

        if ($event->event_date && ! $event->hasNotEnded()) {
            throw ValidationException::withMessages([
                'event' => 'This event has already passed.',
            ]);
        }

        if ($event->paidSlotsRemaining() <= 0) {
            throw ValidationException::withMessages([
                'event' => 'All paid slots for this event are full.',
            ]);
        }

        $email = strtolower(trim($details['email']));

        $existing = EventRegistration::where('event_id', $event->id)
            ->where('email', $email)
            ->first();

        if ($existing && in_array($existing->status, [
            EventRegistration::STATUS_PENDING,
            EventRegistration::STATUS_APPROVED,
        ], true)) {
            throw ValidationException::withMessages([
                'email' => 'A registration with this email already exists for this event.',
            ]);
        }

        if ($user) {
            $userExisting = EventRegistration::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    EventRegistration::STATUS_PENDING,
                    EventRegistration::STATUS_APPROVED,
                ])
                ->exists();

            if ($userExisting) {
                throw ValidationException::withMessages([
                    'event' => 'You already have a registration for this event.',
                ]);
            }
        }

        $proofPath = $proof->store('events/payment_proofs', 'public');

        if ($existing && $existing->status === EventRegistration::STATUS_REJECTED) {
            if ($existing->proof_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($existing->proof_path);
            }

            $existing->update([
                'user_id' => $user?->id,
                'full_name' => $details['full_name'],
                'phone' => $details['phone'] ?? null,
                'proof_path' => $proofPath,
                'amount' => $event->payment_amount,
                'status' => EventRegistration::STATUS_PENDING,
                'ticket_code' => null,
                'ticket_qr_path' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'reject_reason' => null,
            ]);

            $existing->refresh();
            $this->notifySuperAdminsOfSubmission($existing);

            return $existing;
        }

        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $user?->id,
            'full_name' => $details['full_name'],
            'email' => $email,
            'phone' => $details['phone'] ?? null,
            'proof_path' => $proofPath,
            'amount' => $event->payment_amount,
            'status' => EventRegistration::STATUS_PENDING,
        ]);

        $this->notifySuperAdminsOfSubmission($registration);

        return $registration;
    }

    protected function notifySuperAdminsOfSubmission(EventRegistration $registration): void
    {
        $registration->loadMissing(['event.creator']);

        $payload = [
            'title' => 'MOP registration to review',
            'message' => $registration->full_name . ' submitted payment for "' . $registration->event->title . '".',
            'icon' => 'ticket',
            'color' => 'warning',
            'link' => route('superadmin.events.members.show', $registration->event),
            'action_url' => route('superadmin.events.members.show', $registration->event),
            'action_text' => 'Review member',
        ];

        NotificationService::notifySuperAdmins('mop_registration_pending', $payload);

        $owner = $registration->event->creator;
        if ($owner && in_array($owner->role, ['guest', 'working', 'non_working'], true)) {
            NotificationService::send($owner, 'mop_registration_pending', [
                'title' => 'Someone paid for your MOP event',
                'message' => $registration->full_name . ' submitted payment for "' . $registration->event->title . '". Super Admin will review the proof.',
                'icon' => 'ticket',
                'color' => 'success',
                'event_id' => $registration->event_id,
                'amount' => $registration->amount,
            ]);
        }
    }

    public function approve(EventRegistration $registration, User $reviewer): EventRegistration
    {
        if (! $registration->isPending()) {
            throw ValidationException::withMessages([
                'registration' => 'Only pending registrations can be approved.',
            ]);
        }

        return DB::transaction(function () use ($registration, $reviewer) {
            $registration->ticket_code = $registration->generateTicketCode();
            $registration->status = EventRegistration::STATUS_APPROVED;
            $registration->reviewed_by = $reviewer->id;
            $registration->reviewed_at = now();
            $registration->reject_reason = null;
            $registration->save();

            $registration->ticket_qr_path = $registration->generateTicketQr();
            $registration->save();

            if ($registration->user_id) {
                $event = $registration->event;
                if (! $event->attendees()->where('user_id', $registration->user_id)->exists()) {
                    $event->attendees()->attach($registration->user_id, [
                        'registered_at' => now(),
                        'status' => 'confirmed',
                    ]);
                }
            }

            if ($registration->user_id) {
                $user = User::find($registration->user_id);
                if ($user) {
                    $ticketUrl = self::ticketUrlForUser($user, $registration->event);

                    NotificationService::send($user, 'system_notification', [
                        'title' => 'Event Registration Approved',
                        'message' => "Your registration for \"{$registration->event->title}\" was approved. Ticket code: {$registration->ticket_code}. Open the notification to view your QR ticket.",
                        'event_id' => $registration->event_id,
                        'ticket_code' => $registration->ticket_code,
                        'icon' => 'check-circle',
                        'color' => 'success',
                        'action_url' => $ticketUrl,
                        'action_text' => 'View Ticket QR',
                    ]);
                }
            }

            return $registration->fresh();
        });
    }

    protected static function ticketUrlForUser(User $user, Event $event): string
    {
        $role = $user->role ?? '';

        return match (true) {
            in_array($role, ['working'], true) => route('working.events.my-ticket', $event),
            in_array($role, ['non_working', 'nonworking', 'non-working'], true) => route('nonWorking.events.my-ticket', $event),
            in_array($role, ['guest'], true) => route('guest.events.my-ticket', $event),
            default => route('guest.events.my-ticket', $event),
        };
    }

    public function reject(EventRegistration $registration, User $reviewer, ?string $reason = null): EventRegistration
    {
        if (! $registration->isPending()) {
            throw ValidationException::withMessages([
                'registration' => 'Only pending registrations can be rejected.',
            ]);
        }

        $registration->update([
            'status' => EventRegistration::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'reject_reason' => $reason,
            'ticket_code' => null,
            'ticket_qr_path' => null,
        ]);

        if ($registration->user_id) {
            $user = User::find($registration->user_id);
            if ($user) {
                NotificationService::send($user, 'system_notification', [
                    'title' => 'Event Registration Rejected',
                    'message' => "Your registration for \"{$registration->event->title}\" was rejected."
                        . ($reason ? " Reason: {$reason}" : ''),
                    'event_id' => $registration->event_id,
                    'icon' => 'times-circle',
                    'color' => 'danger',
                ]);
            }
        }

        return $registration->fresh();
    }

    public function remove(EventRegistration $registration, User $reviewer, ?string $reason = null): EventRegistration
    {
        $registration->loadMissing('event');

        if ($registration->user_id && $registration->event) {
            $registration->event->attendees()->detach($registration->user_id);
        }

        if ($registration->ticket_qr_path && \Illuminate\Support\Facades\File::exists(public_path($registration->ticket_qr_path))) {
            \Illuminate\Support\Facades\File::delete(public_path($registration->ticket_qr_path));
        }

        $registration->update([
            'status' => EventRegistration::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'reject_reason' => $reason ?: 'Removed from the event by Super Admin.',
            'ticket_code' => null,
            'ticket_qr_path' => null,
        ]);

        if ($registration->user_id) {
            $user = User::find($registration->user_id);
            if ($user) {
                NotificationService::send($user, 'system_notification', [
                    'title' => 'Removed from event',
                    'message' => 'Your place in "' . $registration->event->title . '" was removed.'
                        . ($registration->reject_reason ? ' ' . $registration->reject_reason : ''),
                    'event_id' => $registration->event_id,
                    'icon' => 'times-circle',
                    'color' => 'danger',
                ]);
            }
        }

        return $registration->fresh();
    }
}
