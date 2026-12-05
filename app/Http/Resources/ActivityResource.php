<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $submission = $this->submissions->first();
        $due = $this->dueDatePayload();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type,
            'points' => $this->points,
            'max_points' => $this->maxPoints(),
            'due_date' => $due['due_date'],
            'due_at' => $due['due_at'],
            'due_date_display' => $due['due_date_display'],
            'timezone' => $due['timezone'],
            'class_id' => $this->class_id,
            'class_name' => $this->classRoom?->name,
            'submissions_count' => $this->submissions_count,
            'submission_status' => $submission ? $submission->status : null,
            'submitted_at' => $submission?->submitted_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'score' => $submission?->score,
            'is_past_due' => $due['is_past_due'],
            'attachments_count' => $this->attachments ? count($this->attachments) : 0,
            'created_at' => $this->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'server_time' => now()->format('Y-m-d H:i:s'),
            'server_time_iso' => now()->toIso8601String(),
        ];
    }
}
