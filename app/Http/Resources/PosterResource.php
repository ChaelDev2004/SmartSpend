<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public poster summary for content/events (guest / working / non-working).
 */
class PosterResource extends JsonResource
{
    public function toArray($request): array
    {
        $profile = $this->relationLoaded('profile') ? $this->profile : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role,
            'role_label' => method_exists($this->resource, 'getRoleLabel')
                ? $this->resource->getRoleLabel()
                : $this->role,
            'profile_image' => $this->profile_image
                ? asset('storage/' . $this->profile_image)
                : null,
            'member_since' => optional($this->created_at)->format('M Y'),
            'member_since_iso' => optional($this->created_at)->toISOString(),
            'profile' => [
                'bio' => $profile->bio ?? null,
                'occupation' => $profile->occupation ?? null,
                'address' => $profile->address ?? null,
            ],
        ];
    }
}
