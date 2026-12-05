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
            'course_code' => $this->course_code,
            'join_code' => $this->join_code,
            'qr_code_url' => $this->qr_code_path ? asset($this->qr_code_path) : null,
            'students_count' => $this->when(isset($this->students_count), $this->students_count),
            'modules_count' => $this->when(isset($this->modules_count), $this->modules_count),
            'activities_count' => $this->when(isset($this->activities_count), $this->activities_count),
            'academic_semester_id' => $this->academic_semester_id,
            'academic_semester' => $this->whenLoaded('academicSemester', function () {
                return [
                    'id' => $this->academicSemester->id,
                    'name' => $this->academicSemester->name,
                    'code' => $this->academicSemester->code,
                    'starts_on' => optional($this->academicSemester->starts_on)?->toDateString(),
                    'ends_on' => optional($this->academicSemester->ends_on)?->toDateString(),
                    'academic_year' => $this->academicSemester->relationLoaded('academicYear') || $this->academicSemester->academicYear
                        ? [
                            'id' => $this->academicSemester->academicYear?->id,
                            'name' => $this->academicSemester->academicYear?->name,
                        ]
                        : null,
                ];
            }),
            'semester_ends_at' => optional($this->semester_ends_at)?->toDateString(),
            'semester_ending_soon' => $this->semesterEndsSoon(),
            'auto_archived' => (bool) $this->auto_archived,
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at,
            'chat_group_id' => $chatGroup?->id,
            'chat_group' => $chatGroup ? [
                'id' => $chatGroup->id,
                'name' => $chatGroup->name,
                'description' => $chatGroup->description,
            ] : null,
            'export_url' => url("/api/instructor/classes/{$this->id}/export"),
            'export_csv_url' => url("/api/instructor/classes/{$this->id}/export?format=csv"),
            'export_json_url' => url("/api/instructor/classes/{$this->id}/export?format=json"),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
