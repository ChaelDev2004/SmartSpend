<?php

namespace App\Services;

use App\Models\ChatGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FacultyChatService
{
    public const SYSTEM_KEY = 'all_faculty';
    public const GROUP_NAME = 'All Faculty';

    public static function isFaculty(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (method_exists($user, 'isArchived') && $user->isArchived()) {
            return false;
        }

        if (! empty($user->archived_at)) {
            return false;
        }

        return in_array($user->role, User::facultyRoles(), true);
    }

    public static function ensureForUser(User $user): ?ChatGroup
    {
        if (! self::isFaculty($user)) {
            return null;
        }

        if (! Schema::hasColumn('chat_groups', 'system_key')) {
            return null;
        }

        $group = self::ensureGroup($user);
        self::syncMembership($group);

        return $group;
    }

    public static function ensureGroup(?User $actor = null): ChatGroup
    {
        $existing = ChatGroup::query()
            ->where('system_key', self::SYSTEM_KEY)
            ->first();

        if ($existing) {
            self::refreshMeta($existing);

            return $existing;
        }

        return DB::transaction(function () use ($actor) {
            $locked = ChatGroup::query()
                ->where('system_key', self::SYSTEM_KEY)
                ->lockForUpdate()
                ->first();

            if ($locked) {
                self::refreshMeta($locked);

                return $locked;
            }

            $creatorId = self::resolveCreatorId($actor);

            $group = ChatGroup::create([
                'name' => self::GROUP_NAME,
                'description' => 'Campus-wide chat for all faculty (instructors, students, sub admins, and secretaries).',
                'allowed_roles' => User::facultyRoles(),
                'created_by' => $creatorId,
                'class_room_id' => null,
                'system_key' => self::SYSTEM_KEY,
            ]);

            $group->members()->attach($creatorId, [
                'is_admin' => true,
            ]);

            self::syncMembership($group);

            return $group->fresh(['members', 'creator']);
        });
    }

    public static function syncMembership(ChatGroup $group): void
    {
        $desired = User::query()
            ->when(method_exists(User::class, 'scopeNotArchived'), fn ($q) => $q->notArchived())
            ->where('is_active', true)
            ->whereIn('role', User::facultyRoles())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $current = $group->members()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id);

        $toAdd = $desired->diff($current)->values();
        $toRemove = $current->diff($desired)->values();

        if ($toAdd->isNotEmpty()) {
            $adminRoles = ['super_admin', 'admin', 'sub_admin'];
            $rows = [];
            $now = now();

            $roleById = User::whereIn('id', $toAdd)->pluck('role', 'id');

            foreach ($toAdd as $userId) {
                $role = (string) ($roleById[$userId] ?? '');
                $rows[$userId] = [
                    'is_admin' => in_array($role, $adminRoles, true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $group->members()->attach($rows);
        }

        if ($toRemove->isNotEmpty()) {
            $group->members()->detach($toRemove->all());
        }
    }

    private static function refreshMeta(ChatGroup $group): void
    {
        $roles = User::facultyRoles();
        $dirty = false;

        if ($group->name !== self::GROUP_NAME) {
            $group->name = self::GROUP_NAME;
            $dirty = true;
        }

        $currentRoles = ChatService::normalizeRoles((array) ($group->allowed_roles ?? []));
        $desiredRoles = ChatService::normalizeRoles($roles);

        sort($currentRoles);
        sort($desiredRoles);

        if ($currentRoles !== $desiredRoles) {
            $group->allowed_roles = $roles;
            $dirty = true;
        }

        if ($dirty) {
            $group->save();
        }
    }

    private static function resolveCreatorId(?User $actor): int
    {
        if ($actor && self::isFaculty($actor)) {
            return (int) $actor->id;
        }

        $adminId = User::query()
            ->when(method_exists(User::class, 'scopeNotArchived'), fn ($q) => $q->notArchived())
            ->whereIn('role', ['super_admin', 'admin', 'sub_admin'])
            ->orderBy('id')
            ->value('id');

        if ($adminId) {
            return (int) $adminId;
        }

        $anyFaculty = User::query()
            ->when(method_exists(User::class, 'scopeNotArchived'), fn ($q) => $q->notArchived())
            ->where('is_active', true)
            ->whereIn('role', User::facultyRoles())
            ->orderBy('id')
            ->value('id');

        if ($anyFaculty) {
            return (int) $anyFaculty;
        }

        throw new \RuntimeException('Cannot create All Faculty chat: no eligible user found.');
    }
}
