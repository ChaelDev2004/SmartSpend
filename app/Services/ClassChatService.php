<?php

namespace App\Services;

use App\Models\ChatGroup;
use App\Models\ClassRoom;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClassChatService
{
    public static function ensureGroup(ClassRoom $class): ChatGroup
    {
        if ($class->isArchived()) {
            $existing = $class->chatGroup()->first();
            if ($existing) {
                return $existing;
            }

            throw new \RuntimeException('Cannot create a chat group for an archived class.');
        }

        $existing = $class->chatGroup()->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($class) {
            $locked = ClassRoom::withArchived()->whereKey($class->id)->lockForUpdate()->firstOrFail();

            if ($locked->isArchived()) {
                throw new \RuntimeException('Cannot create a chat group for an archived class.');
            }

            $existing = $locked->chatGroup()->first();
            if ($existing) {
                return $existing;
            }

            $group = ChatGroup::create([
                'name' => $locked->name,
                'description' => 'Class group for ' . $locked->name,
                'allowed_roles' => ['cbma_student', 'instructor_admin'],
                'created_by' => $locked->instructor_id,
                'class_room_id' => $locked->id,
            ]);

            $group->members()->attach($locked->instructor_id, ['is_admin' => true]);

            return $group;
        });
    }

    public static function addStudent(ClassRoom $class, User $student): void
    {
        if ($class->isArchived()) {
            return;
        }

        $group = self::ensureGroup($class);

        if ($group->isMember($student->id)) {
            return;
        }

        $group->members()->attach($student->id, ['is_admin' => false]);

        $addedBy = $class->instructor ?? User::find($class->instructor_id);
        if ($addedBy instanceof User) {
            ChatService::notifyAddedToGroup($addedBy, $group, [$student]);
        }
    }

    public static function removeStudent(ClassRoom $class, User $student): void
    {
        $group = $class->chatGroup;
        if (!$group) {
            return;
        }

        if (!$group->isMember($student->id)) {
            return;
        }

        $group->members()->detach($student->id);
    }

    public static function syncName(ClassRoom $class): void
    {
        $group = $class->chatGroup;
        if (!$group) {
            return;
        }

        $group->name = $class->name;
        $group->description = 'Class group for ' . $class->name;
        $group->save();
    }

    /**
     * Soft-archive keeps the class group and memberships.
     * Permanent purge is only for true class destruction.
     */
    public static function deleteForClass(ClassRoom $class): void
    {
        $group = $class->chatGroup;
        if (!$group) {
            return;
        }

        Message::where('group_id', $group->id)->delete();
        $group->members()->detach();
        $group->delete();
    }
}
