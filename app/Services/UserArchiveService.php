<?php

namespace App\Services;

use App\Models\ArchiveSetting;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UserArchiveService
{
    /**
     * Archive an inactive user (soft-remove from management lists).
     */
    public static function archive(User $user, ?User $actor = null): array
    {
        $actor = $actor ?: Auth::user();

        if ($actor && (int) $user->id === (int) $actor->id) {
            return ['ok' => false, 'message' => 'You cannot archive your own account.'];
        }

        if ($user->role === 'super_admin' && (!$actor || $actor->role !== 'super_admin')) {
            return ['ok' => false, 'message' => 'Only super admins can archive other super admins.'];
        }

        if ($user->archived_at) {
            return ['ok' => false, 'message' => 'User is already archived.'];
        }

        // Only inactive users can be archived
        $isInactive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
        if (!$isInactive) {
            return ['ok' => false, 'message' => 'Only inactive users can be archived. Deactivate the user first.'];
        }

        $user->update([
            'archived_at' => now(),
            'archived_by' => $actor?->id,
            'is_active' => false,
            'status' => 'inactive',
        ]);

        return ['ok' => true, 'message' => "{$user->name} has been moved to archive."];
    }

    /**
     * Restore archived user back to user management and activate.
     */
    public static function restore(User $user, bool $activate = true): User
    {
        $user->update([
            'archived_at' => null,
            'archived_by' => null,
            'is_active' => $activate,
            'status' => $activate ? 'active' : 'inactive',
        ]);

        return $user->fresh();
    }

    /**
     * Permanently delete a user and related records.
     */
    public static function permanentlyDelete(User $user): void
    {
        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        try {
            Message::where('sender_id', $user->id)->orWhere('receiver_id', $user->id)->delete();
        } catch (\Throwable $e) {
            Log::warning('Archive purge message cleanup failed: ' . $e->getMessage());
        }

        try {
            if (method_exists($user, 'chatGroups')) {
                $user->chatGroups()->detach();
            }
        } catch (\Throwable $e) {
            Log::warning('Archive purge chat cleanup failed: ' . $e->getMessage());
        }

        try {
            $user->notifications()->delete();
        } catch (\Throwable $e) {
            // ignore
        }

        $user->delete();
    }

    /**
     * Purge users archived longer than configured days.
     */
    public static function purgeExpired(): int
    {
        $days = ArchiveSetting::purgeAfterDays();
        $cutoff = now()->subDays($days);

        $users = User::query()
            ->whereNotNull('archived_at')
            ->where('archived_at', '<=', $cutoff)
            ->get();

        $count = 0;
        foreach ($users as $user) {
            try {
                self::permanentlyDelete($user);
                $count++;
            } catch (\Throwable $e) {
                Log::error('Failed to purge archived user ' . $user->id . ': ' . $e->getMessage());
            }
        }

        return $count;
    }
}
