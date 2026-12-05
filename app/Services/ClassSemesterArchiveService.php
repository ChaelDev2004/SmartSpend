<?php

namespace App\Services;

use App\Models\AcademicSemester;
use App\Models\ClassRoom;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ClassSemesterArchiveService
{
    /**
     * Archive active classes whose semester has ended.
     * Uses class.semester_ends_at and/or linked academic_semesters.ends_on.
     * Classes remain restorable from the archive.
     *
     * @return Collection<int, ClassRoom>
     */
    public function archiveEndedSemesters(?int $instructorId = null): Collection
    {
        $this->syncEndsFromAcademicSemesters($instructorId);

        $today = now()->toDateString();

        $query = ClassRoom::query()
            ->where(function ($q) use ($today) {
                $q->where(function ($inner) use ($today) {
                    $inner->whereNotNull('semester_ends_at')
                        ->whereDate('semester_ends_at', '<', $today);
                });

                if (Schema::hasColumn('class_rooms', 'academic_semester_id')) {
                    $q->orWhereHas('academicSemester', function ($semester) use ($today) {
                        $semester->whereNotNull('ends_on')
                            ->whereDate('ends_on', '<', $today);
                    });
                }
            });

        if ($instructorId) {
            $query->where('instructor_id', $instructorId);
        }

        $classes = $query->get();
        $archived = collect();

        foreach ($classes as $class) {
            if ($class->isArchived()) {
                continue;
            }

            $class->archive(null, true);
            $archived->push($class);
        }

        return $archived;
    }

    /**
     * Keep class.semester_ends_at aligned with the academic semester calendar.
     */
    public function syncEndsFromAcademicSemesters(?int $instructorId = null): void
    {
        if (! Schema::hasColumn('class_rooms', 'academic_semester_id')
            || ! Schema::hasColumn('class_rooms', 'semester_ends_at')) {
            return;
        }

        $semesters = AcademicSemester::query()
            ->whereNotNull('ends_on')
            ->get(['id', 'ends_on']);

        foreach ($semesters as $semester) {
            $update = ClassRoom::query()
                ->where('academic_semester_id', $semester->id)
                ->where(function ($q) use ($semester) {
                    $q->whereNull('semester_ends_at')
                        ->orWhereDate('semester_ends_at', '!=', $semester->ends_on->toDateString());
                });

            if ($instructorId) {
                $update->where('instructor_id', $instructorId);
            }

            $update->update([
                'semester_ends_at' => $semester->ends_on->toDateString(),
            ]);
        }
    }

    /**
     * After a semester date/status change, sync + archive ended classes for that semester.
     *
     * @return Collection<int, ClassRoom>
     */
    public function syncAndArchiveForSemester(AcademicSemester $semester): Collection
    {
        if (Schema::hasColumn('class_rooms', 'semester_ends_at') && $semester->ends_on) {
            ClassRoom::query()
                ->where('academic_semester_id', $semester->id)
                ->update([
                    'semester_ends_at' => $semester->ends_on->toDateString(),
                ]);
        }

        if (! $semester->isPast()) {
            return collect();
        }

        $classes = ClassRoom::query()
            ->where('academic_semester_id', $semester->id)
            ->get();

        $archived = collect();

        foreach ($classes as $class) {
            if ($class->isArchived()) {
                continue;
            }

            $class->archive(null, true);
            $archived->push($class);
        }

        return $archived;
    }
}
