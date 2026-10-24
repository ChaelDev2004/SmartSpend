<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $submission = $this->submissions->first();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type,
            'points' => $this->points,
            'max_points' => $this->maxPoints(),
            'due_date' => $this->due_date?->format('Y-m-d H:i:s'),
            'class_id' => $this->class_id,
            'class_name' => $this->classRoom?->name,
            'submissions_count' => $this->submissions_count,
            'submission_status' => $submission ? $submission->status : null,
            'submitted_at' => $submission?->submitted_at?->format('Y-m-d H:i:s'),
            'score' => $submission?->score,
            'is_past_due' => $this->due_date ? now()->greaterThan($this->due_date) : false,
            'attachments_count' => $this->attachments ? count($this->attachments) : 0,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
