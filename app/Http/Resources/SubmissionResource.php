<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['activity', 'activity.classRoom']);

        return [
            'id' => $this->id,
            'activity_id' => $this->activity_id,
            'activity_title' => $this->activity?->title,
            'class_id' => $this->activity?->class_id,
            'class_name' => $this->activity?->classRoom?->name,
            'comment' => $this->comment,
            'status' => $this->status,
            'is_late' => $this->isLate(),
            'display_status' => $this->statusLabel(),
            'status_label' => $this->statusLabel(),
            'score' => $this->score,
            'feedback' => $this->instructor_feedback,
            'submitted_at' => $this->submitted_at?->format('Y-m-d H:i:s'),
            'graded_at' => $this->graded_at?->format('Y-m-d H:i:s'),
            'attachments' => $this->attachments,
            'file_url' => $this->file_path ? asset('storage/' . $this->file_path) : null,
            'original_filename' => $this->original_filename,
            'file_type' => $this->file_type,
            'file_size' => $this->file_size,
        ];
    }
}
