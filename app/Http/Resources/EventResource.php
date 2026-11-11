<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $showPayment = $this->showsPaymentTo($request->user());

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'venue' => $this->venue,
            'event_date' => $this->event_date ? $this->event_date->toISOString() : null,
            'event_date_formatted' => $this->event_date ? $this->event_date->format('M d, Y') : null,
            'event_time' => $this->event_time,
            'event_datetime' => $this->event_date && $this->event_time
                ? $this->event_date->format('Y-m-d') . ' ' . $this->event_time
                : null,
            'end_date' => $this->end_date ? $this->end_date->toISOString() : null,
            'end_time' => $this->end_time,
            'status' => $this->status,
            'status_badge' => $this->getStatusBadge(),
            'max_attendees' => $this->max_attendees,
            'current_attendees' => $this->when(isset($this->attendees_count), $this->attendees_count, 0),
            'is_full' => $this->max_attendees ? ($this->attendees_count >= $this->max_attendees) : false,
            'image_url' => $this->attachmentIsImage() ? $this->image_url : null,
            'file_url' => $this->image
                ? \App\Support\FilePreview::storageUrl($this->image)
                : null,
            'file_type' => $this->attachmentExtension(),
            'file_name' => $this->image ? basename((string) $this->image) : null,
            'banner_url' => $this->banner_url ?? null,
            'view_count' => $this->view_count ?? 0,
            'reposts_count' => (int) ($this->reposts_count ?? ($this->relationLoaded('reposts') ? $this->reposts->count() : 0)),
            'is_reposted' => (bool) ($this->is_reposted ?? (
                $request->user() && $this->relationLoaded('repostedByUsers')
                    ? $this->repostedByUsers->contains('id', $request->user()->id)
                    : false
            )),
            'reposted_at' => $this->when(
                isset($this->pivot) && isset($this->pivot->reposted_at),
                fn () => optional($this->pivot->reposted_at)->toISOString()
                    ?? (is_string($this->pivot->reposted_at) ? $this->pivot->reposted_at : null)
            ),
            'is_repost' => isset($this->pivot) && isset($this->pivot->reposted_at),

            'purpose' => $this->isMop() ? Event::PURPOSE_MOP : $this->purpose,
            'purpose_label' => $this->purposeLabel(),
            'is_for_applicants' => $this->isForApplicants(),
            'requires_apply_request' => $this->isForApplicants(),
            'mop_roles' => $this->mop_roles ?? [],
            'payment_enabled' => $showPayment,
            'is_paid' => $showPayment,
            'payment_amount' => $showPayment && $this->payment_amount !== null ? (float) $this->payment_amount : null,
            'paid_slots' => $showPayment ? $this->paid_slots : null,
            'paid_slots_remaining' => $this->when($showPayment, fn () => $this->paidSlotsRemaining()),
            'payment_method' => $showPayment ? $this->payment_method : null,
            'payment_account_name' => $showPayment ? $this->payment_account_name : null,
            'payment_account_number' => $showPayment ? $this->payment_account_number : null,
            'payment_qr_url' => $showPayment ? $this->payment_qr_url : null,

            // Event timing
            'is_upcoming' => $this->hasNotEnded(),
            'is_past' => $this->event_date ? ! $this->hasNotEnded() : false,
            'is_today' => $this->event_date ? $this->event_date->isToday() : false,
            'days_until' => $this->event_date ? $this->event_date->diffInDays(now()) : null,

            // Creator / who posted (includes profile when eager-loaded)
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => optional($this->creator)->name),
            'posted_by' => $this->when(
                $this->relationLoaded('creator') && $this->creator,
                fn () => (new PosterResource($this->creator))->resolve()
            ),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? new UserResource($this->creator) : null),
            'poster' => $this->whenLoaded('poster', fn () => $this->poster ? new UserResource($this->poster) : null),

            // Registration info for current user
            'is_registered' => $this->when($request->user(), function() use ($request) {
                return $this->relationLoaded('attendees')
                    ? $this->attendees->contains($request->user()->id)
                    : false;
            }),

            'my_registration' => $this->when(
                $request->user() && $this->relationLoaded('registrations'),
                function () use ($request) {
                    $reg = $this->registrations
                        ->where('user_id', $request->user()->id)
                        ->sortByDesc('id')
                        ->first()
                        ?? $this->registrations
                            ->filter(fn ($r) => strtolower((string) $r->email) === strtolower((string) $request->user()->email))
                            ->sortByDesc('id')
                            ->first();

                    return $reg ? new EventRegistrationResource($reg) : null;
                }
            ),

            'can_register' => $this->when($request->user(), function () use ($request) {
                if ($this->status !== 'approved' || $this->cancelled_at || ! $this->hasNotEnded()) {
                    return false;
                }
                if ($this->isMop() && ! $this->showsPaymentTo($request->user())) {
                    return false;
                }
                if ($this->isPaid()) {
                    // Null slot cap means unlimited. Zero remaining only applies when a cap is set.
                    if ($this->paid_slots === null) {
                        return true;
                    }

                    return $this->paidSlotsRemaining() > 0;
                }
                return ! $this->max_attendees || $this->attendees_count < $this->max_attendees;
            }),

            'requires_payment' => $showPayment,

            // Timestamps
            'created_at' => $this->created_at ? $this->created_at->toISOString() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toISOString() : null,
            'created_at_formatted' => $this->created_at ? $this->created_at->format('M d, Y') : null,

            // Additional metadata
            'meta' => [
                'registration_deadline' => $this->registration_deadline ? $this->registration_deadline->toISOString() : null,
                'contact_email' => $this->contact_email,
                'contact_phone' => $this->contact_phone,
                'website' => $this->website,
                'tags' => $this->tags ? json_decode($this->tags, true) : [],
            ],
        ];
    }

    /**
     * Get status badge styling
     */
    private function getStatusBadge()
    {
        $badges = [
            'approved' => ['color' => 'success', 'text' => 'Approved'],
            'pending' => ['color' => 'warning', 'text' => 'Pending'],
            'rejected' => ['color' => 'danger', 'text' => 'Rejected'],
            'cancelled' => ['color' => 'secondary', 'text' => 'Cancelled'],
            'completed' => ['color' => 'info', 'text' => 'Completed'],
        ];

        $status = $this->status ?? 'pending';

        return [
            'status' => $status,
            'color' => $badges[$status]['color'] ?? 'secondary',
            'text' => $badges[$status]['text'] ?? ucfirst($status),
        ];
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function with($request)
    {
        return [
            'success' => true,
        ];
    }
}
