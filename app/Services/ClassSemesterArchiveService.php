<?php

namespace App\Services;

use App\Models\ClassRoom;
use Illuminate\Support\Collection;

class ClassSemesterArchiveService
{
    /**
     * Archive active classes whose semester end date has passed.
     * Classes remain restorable from the archive.
     *
     * @return Collection<int, ClassRoom>
     */
    public function archiveEndedSemesters(?int $instructorId = null): Collection
    {
        $query = ClassRoom::query()
            ->whereNotNull('semester_ends_at')
            ->whereDate('semester_ends_at', '<', now()->toDateString());

        if ($instructorId) {
            $query->where('instructor_id', $instructorId);
        }

        $classes = $query->get();
        $archived = collect();

        foreach ($classes as $class) {
            if ($class->isArchived()) {
                continue;
            }

            $class->forceFill([
                'archived_at' => now(),
                'archived_by' => null,
                'auto_archived' => true,
            ])->save();

            $archived->push($class);
        }

        return $archived;
    }
}
