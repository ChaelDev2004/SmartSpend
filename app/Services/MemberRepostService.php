<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentRepost;
use App\Models\Event;
use App\Models\EventRepost;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class MemberRepostService
{
    public const MEMBER_ROLES = ['guest', 'working', 'non_working', 'business'];

    public function canRepostContent(?User $user, Content $content): bool
    {
        if (! $user || (! in_array($user->role, self::MEMBER_ROLES, true) && ! $user->isInGuestMode())) {
            return false;
        }

        return $content->status === 'approved';
    }

    public function canRepostEvent(?User $user, Event $event): bool
    {
        if (! $user || (! in_array($user->role, self::MEMBER_ROLES, true) && ! $user->isInGuestMode())) {
            return false;
        }

        return $event->isVisible();
    }

    public function hasRepostedContent(User $user, Content $content): bool
    {
        return ContentRepost::query()
            ->where('user_id', $user->id)
            ->where('content_id', $content->id)
            ->exists();
    }

    public function hasRepostedEvent(User $user, Event $event): bool
    {
        return EventRepost::query()
            ->where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->exists();
    }

    public function toggleContent(User $user, Content $content): array
    {
        if (! $this->canRepostContent($user, $content)) {
            throw ValidationException::withMessages([
                'content' => ['This content cannot be reposted.'],
            ]);
        }

        $existing = ContentRepost::query()
            ->where('user_id', $user->id)
            ->where('content_id', $content->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $reposted = false;
        } else {
            ContentRepost::create([
                'user_id' => $user->id,
                'content_id' => $content->id,
                'reposted_at' => now(),
            ]);
            $reposted = true;
        }

        return [
            'reposted' => $reposted,
            'reposts_count' => ContentRepost::where('content_id', $content->id)->count(),
            'content_id' => $content->id,
        ];
    }

    public function toggleEvent(User $user, Event $event): array
    {
        if (! $this->canRepostEvent($user, $event)) {
            throw ValidationException::withMessages([
                'event' => ['This event cannot be reposted.'],
            ]);
        }

        $existing = EventRepost::query()
            ->where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $reposted = false;
        } else {
            EventRepost::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'reposted_at' => now(),
            ]);
            $reposted = true;
        }

        return [
            'reposted' => $reposted,
            'reposts_count' => EventRepost::where('event_id', $event->id)->count(),
            'event_id' => $event->id,
        ];
    }
}
