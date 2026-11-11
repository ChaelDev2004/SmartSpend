<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventComment;
use App\Models\EventLike;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class EventEngagementService
{
    public const VIEWER_ROLES = ['working', 'non_working', 'guest', 'business'];

    public function canView(?User $user, Event $event): bool
    {
        if (! $user || ! $event->isEngageable()) {
            return false;
        }

        return in_array($user->role, self::VIEWER_ROLES, true) || $user->isInGuestMode();
    }

    public function canEngage(?User $user, Event $event): bool
    {
        return $this->canView($user, $event);
    }

    public function canModerate(?User $user): bool
    {
        return $user && $user->role === 'dean';
    }

    public function canDeleteComment(?User $user, EventComment $comment): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->canModerate($user)) {
            return true;
        }

        $event = $comment->relationLoaded('event') ? $comment->event : $comment->event()->first();
        if (! $event) {
            return false;
        }

        if ((int) $event->created_by === (int) $user->id) {
            return true;
        }

        return $this->canEngage($user, $event) && (int) $comment->user_id === (int) $user->id;
    }

    public function canDeleteLike(?User $user, EventLike $like): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->canModerate($user)) {
            return true;
        }

        return (int) $like->user_id === (int) $user->id;
    }

    public function destroyLike(User $user, EventLike $like): array
    {
        if (! $like->relationLoaded('event')) {
            $like->load('event');
        }

        if (! $this->canDeleteLike($user, $like)) {
            abort(403, 'You cannot remove this like.');
        }

        $event = $like->event;
        $like->delete();

        return $this->summary($event, $user);
    }

    public function likers(Event $event): Collection
    {
        $likes = $event->relationLoaded('likes')
            ? $event->likes
            : $event->likes()->with('user')->latest()->get();

        return $likes->map(function (EventLike $like) {
            $author = $like->user;

            return [
                'id' => $like->id,
                'created_at' => optional($like->created_at)?->toIso8601String(),
                'created_at_human' => optional($like->created_at)?->diffForHumans(),
                'user' => [
                    'id' => $author?->id,
                    'name' => $author?->name ?? 'Member',
                    'email' => $author?->email,
                    'role' => $author?->role_label ?? User::formatRoleLabel($author?->role),
                    'avatar_url' => $author?->avatar_url,
                    'initials' => $author?->initials ?? 'M',
                ],
            ];
        });
    }

    public function likedBy(?User $user, Event $event): bool
    {
        if (! $user) {
            return false;
        }

        if ($event->relationLoaded('likes')) {
            return $event->likes->contains('user_id', $user->id);
        }

        return $event->likes()->where('user_id', $user->id)->exists();
    }

    public function ensureCanEngage(?User $user, Event $event): void
    {
        if (! $this->canEngage($user, $event)) {
            abort(403, 'Only people who can view this event can like or comment.');
        }
    }

    public function toggleLike(User $user, Event $event): array
    {
        $this->ensureCanEngage($user, $event);

        $existing = EventLike::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        $liked = false;
        if ($existing) {
            $existing->delete();
        } else {
            EventLike::query()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);
            $liked = true;

            if ((int) $event->created_by !== (int) $user->id && $event->created_by) {
                NotificationService::send($event->created_by, 'event_liked', [
                    'title' => 'New like on your event',
                    'message' => $user->name.' liked "'.$event->title.'"',
                    'icon' => 'heart',
                    'color' => 'danger',
                    'action_text' => 'View event',
                    'action_url' => route('franchisingAdmin.events.show', $event),
                ]);
            }
        }

        return $this->summary($event, $user, $liked);
    }

    public function storeComment(User $user, Event $event, string $body): array
    {
        $this->ensureCanEngage($user, $event);

        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => 'Write a comment first.',
            ]);
        }

        $comment = EventComment::query()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'body' => $body,
        ]);
        $comment->setRelation('user', $user);
        $comment->setRelation('event', $event);

        if ((int) $event->created_by !== (int) $user->id && $event->created_by) {
            NotificationService::send($event->created_by, 'event_commented', [
                'title' => 'New comment on your event',
                'message' => $user->name.' commented on "'.$event->title.'"',
                'icon' => 'comment',
                'color' => 'info',
                'action_text' => 'View comments',
                'action_url' => route('franchisingAdmin.events.show', $event),
            ]);
        }

        return [
            'comment' => $this->commentPayload($comment, $user),
            'summary' => $this->summary($event->fresh(), $user),
        ];
    }

    public function destroyComment(User $user, EventComment $comment): array
    {
        if (! $comment->relationLoaded('event')) {
            $comment->load('event');
        }

        if (! $this->canDeleteComment($user, $comment)) {
            abort(403, 'You cannot delete this comment.');
        }

        $event = $comment->event;
        $comment->delete();

        return $this->summary($event, $user);
    }

    public function comments(Event $event, ?User $user = null): Collection
    {
        $comments = $event->relationLoaded('comments')
            ? $event->comments
            : $event->comments()->with('user')->latest()->get();

        return $comments->map(fn (EventComment $comment) => $this->commentPayload($comment, $user));
    }

    public function summary(Event $event, ?User $user = null, ?bool $liked = null): array
    {
        return [
            'likes_count' => $event->likes()->count(),
            'comments_count' => $event->comments()->count(),
            'liked' => $liked ?? $this->likedBy($user, $event),
            'can_engage' => $this->canEngage($user, $event),
        ];
    }

    public function commentPayload(EventComment $comment, ?User $viewer = null): array
    {
        $author = $comment->user;

        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'created_at' => optional($comment->created_at)?->toIso8601String(),
            'created_at_human' => optional($comment->created_at)?->diffForHumans(),
            'can_delete' => $this->canDeleteComment($viewer, $comment),
            'user' => [
                'id' => $author?->id,
                'name' => $author?->name ?? 'Member',
                'email' => $author?->email,
                'role' => $author?->role_label ?? User::formatRoleLabel($author?->role),
                'avatar_url' => $author?->avatar_url,
                'initials' => $author?->initials ?? 'M',
            ],
        ];
    }
}
