<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EventRegistrationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'user_id' => $this->user_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'amount' => $this->amount !== null ? (float) $this->amount : null,
            'status' => $this->status,
            'proof_url' => $this->proof_url,
            'ticket_code' => $this->ticket_code,
            'ticket_qr_url' => $this->ticket_qr_url,
            'reject_reason' => $this->reject_reason,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'event' => new EventResource($this->whenLoaded('event')),
            'reviewer' => new UserResource($this->whenLoaded('reviewer')),
        ];
    }
}
