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
        $isLate = $submission ? $submission->isLate($this->resource) : false;
        $displayStatus = $submission
            ? $submission->statusLabel($this->resource)
            : $this->studentOpenStatus();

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
            'has_due_date' => $due['has_due_date'],
            'timezone' => $due['timezone'],
            'is_past_due' => $due['is_past_due'],
            'class_id' => $this->class_id,
            'class_name' => $this->classRoom?->name,
            'submissions_count' => $this->submissions_count,
            'submission_status' => $submission ? $submission->displayStatus($this->resource) : null,
            'display_status' => $displayStatus,
            'status_label' => $displayStatus,
            'is_late' => $isLate,
            'can_submit' => ! $submission || $submission->status === 'draft',
            'submitted_at' => $submission?->submitted_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'score' => $submission?->score,
            'attachments_count' => $this->attachments ? count($this->attachments) : 0,
            'created_at' => $this->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'server_time' => $due['server_time'],
            'server_time_iso' => $due['server_time_iso'],
        ];
    }
}
