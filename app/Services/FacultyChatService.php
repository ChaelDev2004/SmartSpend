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

    /**
     * Roles allowed in the All Faculty group chat.
     * Students are intentionally excluded.
     *
     * @return array<int, string>
     */
    public static function allowedRoles(): array
    {
        return array_values(array_unique(array_merge(
            ['admin', 'super_admin', 'sub_admin', 'secretary'],
            User::instructorRoles()
        )));
    }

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

        return in_array((string) $user->role, self::allowedRoles(), true);
    }

    public static function ensureForUser(User $user): ?ChatGroup
    {
        if (! Schema::hasColumn('chat_groups', 'system_key')) {
            return null;
        }

        // Always prune ineligible members (e.g. students) when anyone loads chat.
        $existing = ChatGroup::query()
            ->where('system_key', self::SYSTEM_KEY)
            ->first();

        if ($existing) {
            self::refreshMeta($existing);
            self::syncMembership($existing);
        }

        if (! self::isFaculty($user)) {
            return null;
        }

        $group = $existing ?: self::ensureGroup($user);
        if (! $existing) {
            self::syncMembership($group);
        }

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
            $roles = self::allowedRoles();

            $group = ChatGroup::create([
                'name' => self::GROUP_NAME,
                'description' => 'Campus-wide chat for faculty (admins, sub admins, instructors, and secretaries).',
                'allowed_roles' => $roles,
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
        $roles = self::allowedRoles();

        $desired = User::query()
            ->when(method_exists(User::class, 'scopeNotArchived'), fn ($q) => $q->notArchived())
            ->where('is_active', true)
            ->whereIn('role', $roles)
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
        $roles = self::allowedRoles();
        $dirty = false;

        if ($group->name !== self::GROUP_NAME) {
            $group->name = self::GROUP_NAME;
            $dirty = true;
        }

        $desiredDescription = 'Campus-wide chat for faculty (admins, sub admins, instructors, and secretaries).';
        if ((string) ($group->description ?? '') !== $desiredDescription) {
            $group->description = $desiredDescription;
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
            ->whereIn('role', self::allowedRoles())
            ->orderBy('id')
            ->value('id');

        if ($anyFaculty) {
            return (int) $anyFaculty;
        }

        throw new \RuntimeException('Cannot create All Faculty chat: no eligible user found.');
    }
}
