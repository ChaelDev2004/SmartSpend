<?php

namespace App\Services;

use App\Models\ClassRoom;
use App\Models\User;

class StudentAutoEnrollService
{
    /**
     * Enroll a newly created student into the newest non-archived class.
     * Returns the class if enrolled (or already enrolled), null if none available.
     */
    public static function enrollInNewestActiveClass(User $student): ?ClassRoom
    {
        if ($student->role !== 'cbma_student') {
            return null;
        }

        $class = ClassRoom::query()
            ->latest('created_at')
            ->orderByDesc('id')
            ->first();

        if (!$class) {
            return null;
        }

        if (!$class->students()->where('users.id', $student->id)->exists()) {
            $class->students()->attach($student->id);
            ClassChatService::addStudent($class, $student);
        }

        return $class;
    }
}
