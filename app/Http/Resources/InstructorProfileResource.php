<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstructorProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'department' => $this->department,
            'employee_id' => $this->employee_id,
            'specialization' => $this->specialization,
            'phone' => $this->phone,
            'bio' => $this->bio,
            'city' => $this->city,
            'province' => $this->province,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
