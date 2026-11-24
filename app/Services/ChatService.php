<?php
// app/Services/ChatService.php

namespace App\Services;

use App\Models\User;
use App\Models\ChatGroup;
use App\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChatService
{
    const ALL_ROLES = [
        'admin',
        'dean',
        'cbma_student',
        'instructor',
        'instructor_admin',
        'super_admin',
        'secretary',
        'guest',
        'working',
        'non_working',
        'business',
        'sub_admin',
    ];

    const ROLE_ALIASES = [
        'student' => 'cbma_student',
        'instructor' => 'instructor_admin',
    ];

    public static function canonicalRole(?string $role): string
    {
        $role = trim((string) $role);

        return self::ROLE_ALIASES[$role] ?? $role;
    }

    public static function isInstructorRole(User|string|null $userOrRole): bool
    {
        if ($userOrRole instanceof User) {
            return $userOrRole->isInstructorAccount()
                || self::canonicalRole($userOrRole->role) === 'instructor_admin';
        }

        $role = trim((string) $userOrRole);

        return in_array($role, User::instructorRoles(), true)
            || self::canonicalRole($role) === 'instructor_admin';
    }

    public static function normalizeRoles(array $roles): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($role) => self::canonicalRole(is_string($role) ? $role : (string) $role),
            $roles
        ))));
    }

    /**
     * Check if sender can message receiver based on roles
     */
    public static function canMessage(User $sender, User $receiver): bool
    {
        if ((int) $sender->id === (int) $receiver->id) {
            return false;
        }

        // Existing conversations can always continue, even if role rules later change.
        if (self::hasPrivateThread((int) $sender->id, (int) $receiver->id)) {
            return true;
        }

        $senderRole = self::canonicalRole($sender->role);
        $receiverRole = self::canonicalRole($receiver->role);

        // Super Admin and Sub Admin can message everyone
        if (in_array($senderRole, ['super_admin', 'sub_admin'])) {
            return true;
        }

        // Admin and Dean (same access) can message all
        if (in_array($senderRole, User::adminEquivalentRoles(), true)) {
            return true;
        }

        // Specific role-based permissions
        switch ($senderRole) {
            case 'guest':
                return in_array($receiverRole, ['sub_admin', 'super_admin']);

            case 'working':
            case 'non_working':
                return in_array($receiverRole, [
                    'sub_admin',
                    'super_admin',
                    'working',
                    'non_working',
                ]);

            case 'cbma_student':
                return in_array($receiverRole, ['instructor_admin', 'sub_admin', 'super_admin', 'admin', 'dean']);

            case 'instructor_admin':
                // Can message Superadmin, dean/admin, sub admin, secretary, peers, and own CBMA students
                if (!in_array($receiverRole, [
                    'super_admin',
                    'admin',
                    'dean',
                    'instructor_admin',
                    'cbma_student',
                    'student',
                    'sub_admin',
                    'secretary',
                ], true)) {
                    return false;
                }

                if (in_array($receiverRole, ['cbma_student', 'student'], true)) {
                    return self::instructorStudentIds($sender)->contains($receiver->id);
                }

                return true;

            case 'secretary':
                return in_array($receiverRole, [
                    'super_admin',
                    'admin',
                    'sub_admin',
                    'instructor_admin',
                    'secretary',
                ], true);

            default:
                return false;
        }
    }

    /**
     * Get roles that can be messaged by a specific role
     */
    public static function getAllowedReceivers(string $senderRole): array
    {
        switch (self::canonicalRole($senderRole)) {
            case 'super_admin':
            case 'sub_admin':
            case 'admin':
            case 'dean':
                return self::ALL_ROLES;

            case 'guest':
                return ['sub_admin', 'super_admin'];

            case 'working':
            case 'non_working':
                return ['sub_admin', 'super_admin', 'working', 'non_working'];

            case 'cbma_student':
                return ['instructor_admin', 'sub_admin', 'super_admin', 'admin', 'dean'];

            case 'instructor_admin':
                return ['super_admin', 'admin', 'dean', 'instructor_admin', 'cbma_student', 'sub_admin', 'secretary'];

            case 'secretary':
                return ['super_admin', 'admin', 'sub_admin', 'instructor_admin', 'secretary'];

            default:
                return [];
        }
    }

    public static function hasPrivateThread(int $userId, int $otherId): bool
    {
        if ($userId === $otherId) {
            return false;
        }

        return Message::query()
            ->whereNull('group_id')
            ->where(function ($query) use ($userId, $otherId) {
                $query->where(function ($q) use ($userId, $otherId) {
                    $q->where('sender_id', $userId)->where('receiver_id', $otherId);
                })->orWhere(function ($q) use ($userId, $otherId) {
                    $q->where('sender_id', $otherId)->where('receiver_id', $userId);
                });
            })
            ->exists();
    }

    public static function threadPartnerIds(int $userId): Collection
    {
        $sent = Message::query()
            ->whereNull('group_id')
            ->where('sender_id', $userId)
            ->distinct()
            ->pluck('receiver_id');

        $received = Message::query()
            ->whereNull('group_id')
            ->where('receiver_id', $userId)
            ->distinct()
            ->pluck('sender_id');

        return $sent->merge($received)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn ($id) => $id === (int) $userId)
            ->values();
    }

    /**
     * Super Admin / Sub Admin / Dean can see every active account.
     */
    public static function canMessageAllRoles(User|string|null $userOrRole): bool
    {
        $role = $userOrRole instanceof User
            ? self::canonicalRole($userOrRole->role)
            : self::canonicalRole($userOrRole);

        return in_array($role, array_merge(
            ['super_admin', 'sub_admin'],
            User::adminEquivalentRoles()
        ), true);
    }

    /**
     * People this user can start a chat with, plus anyone they already talk to.
     */
    public static function contactsFor(User $user): Collection
    {
        $allowedRoles = User::expandRoles(self::getAllowedReceivers($user->role));
        $threadIds = self::threadPartnerIds((int) $user->id);
        $canMessageAll = self::canMessageAllRoles($user);

        $contacts = User::query()
            ->notArchived()
            ->where('id', '!=', $user->id)
            ->where(function ($query) use ($allowedRoles, $threadIds, $canMessageAll) {
                $query->where(function ($allowed) use ($allowedRoles, $canMessageAll) {
                    $allowed->where('is_active', true);
                    if ($canMessageAll) {
                        return;
                    }
                    if (!empty($allowedRoles)) {
                        $allowed->whereIn('role', $allowedRoles);
                    } else {
                        $allowed->whereRaw('0 = 1');
                    }
                });

                if ($threadIds->isNotEmpty()) {
                    $query->orWhereIn('id', $threadIds->all());
                }
            })
            ->get(['id', 'name', 'email', 'role', 'profile_image', 'last_login_at', 'is_active']);

        if (self::isInstructorRole($user)) {
            $studentIds = self::instructorStudentIds($user);
            $contacts = $contacts->filter(function ($contact) use ($studentIds, $threadIds) {
                if (!in_array($contact->role, ['cbma_student', 'student'], true)) {
                    return true;
                }

                return $studentIds->contains($contact->id)
                    || $threadIds->contains((int) $contact->id);
            })->values();
        }

        $unreadCounts = Message::query()
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->whereNull('group_id')
            ->selectRaw('sender_id, COUNT(*) as count')
            ->groupBy('sender_id')
            ->pluck('count', 'sender_id');

        $lastByPartner = collect();
        if ($contacts->isNotEmpty()) {
            $contactIds = $contacts->pluck('id');
            $latestIds = Message::query()
                ->selectRaw('MAX(id) as id')
                ->whereNull('group_id')
                ->where(function ($query) use ($user, $contactIds) {
                    $query->where(function ($q) use ($user, $contactIds) {
                        $q->where('sender_id', $user->id)->whereIn('receiver_id', $contactIds);
                    })->orWhere(function ($q) use ($user, $contactIds) {
                        $q->where('receiver_id', $user->id)->whereIn('sender_id', $contactIds);
                    });
                })
                ->groupByRaw('CASE WHEN sender_id = ' . ((int) $user->id) . ' THEN receiver_id ELSE sender_id END')
                ->pluck('id');

            $lastByPartner = Message::query()
                ->whereIn('id', $latestIds)
                ->get()
                ->keyBy(function ($message) use ($user) {
                    return (int) $message->sender_id === (int) $user->id
                        ? (int) $message->receiver_id
                        : (int) $message->sender_id;
                });
        }

        foreach ($contacts as $contact) {
            $last = $lastByPartner->get((int) $contact->id);
            $contact->unread_count = $unreadCounts[$contact->id] ?? 0;
            $contact->last_message = $last;
            $contact->last_message_time = $last?->created_at;
            $contact->is_online = $contact->last_login_at && $contact->last_login_at->gt(now()->subMinutes(5));
            $contact->role_display = self::getRoleDisplayName($contact->role);
        }

        return $contacts
            ->sortByDesc(fn ($contact) => optional($contact->last_message_time)->timestamp ?? 0)
            ->values();
    }

    /**
     * Contacts payload safe for JSON / frontend lists.
     */
    public static function contactsForApi(User $user): Collection
    {
        return self::contactsFor($user)->map(function ($contact) {
            $last = $contact->last_message;
            $preview = null;
            if (is_object($last)) {
                $preview = $last->message ?: ($last->file_path ? 'Sent an attachment' : null);
            } elseif (is_string($last)) {
                $preview = $last;
            }

            $contact->last_message = $preview;
            $contact->last_message_time = $contact->last_message_time
                ? $contact->last_message_time->toIso8601String()
                : null;

            return $contact;
        })->values();
    }

    /**
     * Compact user payload for group-member pickers.
     */
    public static function mapUserForApi($user): array
    {
        $role = self::canonicalRole((string) ($user->role ?? ''));
        $profile = $user->profile_image ?? null;
        $avatar = null;

        if (isset($user->avatar_url) && $user->avatar_url) {
            $avatar = $user->avatar_url;
        } elseif ($profile) {
            $avatar = str_starts_with((string) $profile, 'http')
                ? $profile
                : asset('storage/' . ltrim((string) $profile, '/'));
        }

        return [
            'id' => (int) $user->id,
            'name' => $user->name,
            'email' => $user->email ?? null,
            'role' => $role,
            'role_display' => self::getRoleDisplayName($role),
            'profile_image' => $avatar,
        ];
    }

    public static function groupsFor(User $user): Collection
    {
        try {
            FacultyChatService::ensureForUser($user);
        } catch (\Throwable $e) {
            \Log::warning('Faculty chat ensure failed: ' . $e->getMessage());
        }

        $groups = ChatGroup::whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            // Hide groups tied to archived classes; keep non-class groups.
            ->where(function ($query) {
                $query->whereNull('class_room_id')
                    ->orWhereHas('classRoom');
            })
            ->with(['members', 'creator'])
            ->get();

        $groupUnreadCounts = Message::query()
            ->whereIn('group_id', $groups->pluck('id'))
            ->where('is_read', false)
            ->where('sender_id', '!=', $user->id)
            ->selectRaw('group_id, COUNT(*) as count')
            ->groupBy('group_id')
            ->pluck('count', 'group_id');

        $latestGroupIds = Message::query()
            ->selectRaw('MAX(id) as id')
            ->whereIn('group_id', $groups->pluck('id'))
            ->groupBy('group_id')
            ->pluck('id');

        $lastByGroup = Message::query()
            ->whereIn('id', $latestGroupIds)
            ->get()
            ->keyBy('group_id');

        foreach ($groups as $group) {
            $last = $lastByGroup->get($group->id);
            $group->unread_count = $groupUnreadCounts[$group->id] ?? 0;
            $group->members_count = $group->members->count();
            $group->member_count = $group->members_count;
            $group->last_message = $last?->message;
            $group->last_message_time = $last?->created_at;
        }

        return $groups;
    }

    /**
     * Check if user can create/join group chat
     */
    public static function canAccessGroup(User $user, array $allowedRoles): bool
    {
        if (empty($allowedRoles)) {
            return true;
        }

        return in_array(
            self::canonicalRole($user->role),
            self::normalizeRoles($allowedRoles),
            true
        );
    }

    /**
     * Get readable role name
     */
    public static function getRoleDisplayName(string $role): string
    {
        return User::formatRoleLabel($role);
    }

    /**
     * Get available roles for dropdown
     */
    public static function getRolesForDropdown(): array
    {
        return array_combine(
            self::ALL_ROLES,
            array_map(function($role) {
                return self::getRoleDisplayName($role);
            }, self::ALL_ROLES)
        );
    }

    /**
     * Best chat page URL for a user role.
     */
    public static function chatUrlForUser(User $user, $openUserId = null): string
    {
        try {
            $url = match (self::canonicalRole($user->role)) {
                'super_admin' => route('superadmin.chat.index'),
                'sub_admin' => route('subadmin.chat'),
                'instructor_admin' => route('instructor.chat'),
                'secretary' => route('secretary.chat'),
                'working' => route('working.chat'),
                'cbma_student' => route('student.chat'),
                'non_working' => route('nonWorking.chat'),
                default => url('/dashboard'),
            };
        } catch (\Throwable $e) {
            $url = url('/dashboard');
        }

        if ($openUserId) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'user=' . urlencode((string) $openUserId);
        }

        return $url;
    }

    /**
     * Notify users they were added to a chat group.
     *
     * @param  iterable<int|\App\Models\User>  $members
     */
    public static function notifyAddedToGroup(User $addedBy, ChatGroup $group, iterable $members): void
    {
        $groupName = $group->name ?? 'a group';

        foreach ($members as $member) {
            if (is_numeric($member)) {
                $member = User::find($member);
            }

            if (!$member instanceof User) {
                continue;
            }

            if ((int) $member->id === (int) $addedBy->id) {
                continue;
            }

            $chatUrl = self::chatUrlForUser($member);

            NotificationService::send($member, 'added_to_group', [
                'title' => 'Added to group chat',
                'message' => $addedBy->name . ' added you to "' . $groupName . '".',
                'icon' => 'users',
                'color' => 'success',
                'action_url' => $chatUrl,
                'action_text' => 'Open chat',
                'link' => $chatUrl,
                'group_id' => $group->id,
                'group_name' => $groupName,
                'added_by_id' => $addedBy->id,
                'added_by_name' => $addedBy->name,
                'metadata' => [
                    'group_id' => $group->id,
                    'group_name' => $groupName,
                ],
            ]);
        }
    }

    /**
     * Check if user can create group
     */
    public static function canCreateGroup(User $user): bool
    {
        if (self::isInstructorRole($user)) {
            return true;
        }

        $allowedRoles = User::expandRoles(['super_admin', 'sub_admin', 'admin', 'instructor_admin']);

        return in_array(self::canonicalRole($user->role), $allowedRoles, true);
    }

    /**
     * Roles the authenticated user may include when creating a group.
     */
    public static function creatableGroupRoles(User $user): array
    {
        if (!self::canCreateGroup($user)) {
            return [];
        }

        if (self::isInstructorRole($user)) {
            return ['cbma_student', 'instructor_admin'];
        }

        return self::getAllowedReceivers(self::canonicalRole($user->role));
    }

    /**
     * Chat capability snapshot for the authenticated user (API).
     */
    public static function permissionsFor(User $user): array
    {
        $role = self::canonicalRole($user->role);
        $canCreate = self::canCreateGroup($user);

        return [
            'user_id' => $user->id,
            'role' => $role,
            'role_display' => self::getRoleDisplayName($role),
            'can_create_group' => $canCreate,
            'can_add_group_members' => $canCreate,
            'messageable_roles' => self::getAllowedReceivers($role),
            'creatable_group_roles' => self::creatableGroupRoles($user),
            'available_roles' => collect(self::getRolesForDropdown())
                ->map(fn ($label, $value) => [
                    'value' => $value,
                    'label' => $label,
                ])->values()->all(),
        ];
    }

    /**
     * Users the creator may invite into a group chat.
     *
     * @param  array<int, string>  $allowedRoles  optional filter by group allowed_roles
     * @param  int|null  $excludeGroupId  skip users already in this group
     */
    public static function eligibleGroupMembers(User $creator, array $allowedRoles = [], ?int $excludeGroupId = null): Collection
    {
        if (!self::canCreateGroup($creator)) {
            return collect();
        }

        $allowedRoles = self::normalizeRoles($allowedRoles);

        if (self::isInstructorRole($creator)) {
            $users = self::instructorStudents($creator);
        } else {
            $users = self::contactsFor($creator);
        }

        $existingMemberIds = collect();
        if ($excludeGroupId) {
            $existingMemberIds = DB::table('chat_group_members')
                ->where('chat_group_id', $excludeGroupId)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id);
        }

        return $users
            ->filter(function ($user) use ($creator, $allowedRoles, $existingMemberIds) {
                if ((int) $user->id === (int) $creator->id) {
                    return false;
                }

                if ($existingMemberIds->contains((int) $user->id)) {
                    return false;
                }

                if (!empty($allowedRoles)) {
                    $memberRole = self::canonicalRole($user->role);
                    if (!in_array($memberRole, $allowedRoles, true) && !in_array((string) $user->role, $allowedRoles, true)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(function ($user) {
                return (object) self::mapUserForApi($user);
            })
            ->values();
    }

    /**
     * Filter member IDs the creator is allowed to add.
     *
     * @param  array<int, int|string>  $memberIds
     * @param  array<int, string>  $allowedRoles
     * @return \Illuminate\Support\Collection<int, int>
     */
    public static function filterAddableMemberIds(User $creator, array $memberIds, array $allowedRoles = []): Collection
    {
        $memberIds = collect($memberIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn ($id) => $id === (int) $creator->id)
            ->values();

        if ($memberIds->isEmpty()) {
            return collect();
        }

        $eligibleIds = self::eligibleGroupMembers($creator, $allowedRoles)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        return $memberIds->intersect($eligibleIds)->values();
    }

    /**
     * Ensure group allowed_roles always includes the creator + invited member roles
     * so everyone added can see and message in the group.
     *
     * @param  array<int, string>  $allowedRoles
     * @param  iterable<int|\App\Models\User>  $members
     * @return array<int, string>
     */
    public static function resolveGroupAllowedRoles(User $creator, array $allowedRoles, iterable $members = []): array
    {
        $roles = self::normalizeRoles($allowedRoles);
        $roles[] = self::canonicalRole($creator->role);

        foreach ($members as $member) {
            if (is_numeric($member)) {
                $member = User::find($member);
            }
            if ($member instanceof User) {
                $roles[] = self::canonicalRole($member->role);
            }
        }

        if (self::isInstructorRole($creator)) {
            $roles = array_values(array_intersect(
                self::normalizeRoles($roles),
                ['cbma_student', 'student', 'instructor', 'instructor_admin']
            ));
            // Keep canonical student + instructor roles for messaging checks
            $roles = self::normalizeRoles(array_merge($roles, ['cbma_student', 'instructor_admin']));
        }

        return self::normalizeRoles($roles);
    }

    /**
     * Student IDs enrolled in classes taught by this instructor.
     */
    public static function instructorStudentIds(User $instructor): \Illuminate\Support\Collection
    {
        if (! self::isInstructorRole($instructor)) {
            return collect();
        }

        $classIds = \App\Models\ClassRoom::where('instructor_id', $instructor->id)->pluck('id');

        if ($classIds->isEmpty()) {
            return collect();
        }

        return \Illuminate\Support\Facades\DB::table('class_student')
            ->whereIn('class_room_id', $classIds)
            ->pluck('student_id')
            ->unique()
            ->values();
    }

    /**
     * Students belonging to an instructor's classes (for group creation).
     */
    public static function instructorStudents(User $instructor)
    {
        $ids = self::instructorStudentIds($instructor);

        if ($ids->isEmpty()) {
            return User::query()->whereRaw('1 = 0')->get();
        }

        return User::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->whereIn('role', ['cbma_student', 'student'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'profile_image']);
    }

    /**
     * Validate group creation permissions
     */
    public static function validateGroupCreation(User $creator, array $selectedRoles): bool
    {
        // Creator must be allowed to create groups
        if (!self::canCreateGroup($creator)) {
            return false;
        }

        // Instructors may only create student class groups
        if (self::isInstructorRole($creator)) {
            foreach ($selectedRoles as $role) {
                if (! in_array(self::canonicalRole($role), ['cbma_student', 'instructor_admin'], true)
                    && ! in_array($role, ['cbma_student', 'student', 'instructor', 'instructor_admin'], true)
                ) {
                    return false;
                }
            }
            return true;
        }

        // Check if creator can include all selected roles
        foreach ($selectedRoles as $role) {
            if (!in_array($role, self::getAllowedReceivers($creator->role))) {
                return false;
            }
        }

        return true;
    }
}
