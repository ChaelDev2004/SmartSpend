<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ClassResource extends JsonResource
{
    public function toArray($request)
    {
        $chatGroup = $this->relationLoaded('chatGroup')
            ? $this->chatGroup
            : $this->chatGroup()->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'join_code' => $this->join_code,
            'qr_code_url' => $this->qr_code_path ? asset($this->qr_code_path) : null,
            'students_count' => $this->when(isset($this->students_count), $this->students_count),
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at,
            'chat_group_id' => $chatGroup?->id,
            'chat_group' => $chatGroup ? [
                'id' => $chatGroup->id,
                'name' => $chatGroup->name,
                'description' => $chatGroup->description,
            ] : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
