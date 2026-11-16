<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassRoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $chatGroup = $this->relationLoaded('chatGroup')
            ? $this->chatGroup
            : $this->chatGroup()->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'join_code' => $this->join_code,
            'students_count' => $this->whenCounted('students'),
            'activities_count' => $this->whenCounted('activities'),
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at,
            'chat_group_id' => $chatGroup?->id,
            'chat_group' => $chatGroup ? [
                'id' => $chatGroup->id,
                'name' => $chatGroup->name,
                'description' => $chatGroup->description,
            ] : null,
            'instructor' => $this->whenLoaded('instructor', function() {
                return [
                    'id' => $this->instructor->id,
                    'name' => $this->instructor->name,
                    'email' => $this->instructor->email,
                    'profile_image' => $this->instructor->profile_image
                        ? asset('storage/' . $this->instructor->profile_image)
                        : null,
                ];
            }),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
