<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentComment;
use App\Models\ContentLike;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ContentEngagementService
{
    public const VIEWER_ROLES = ['working', 'non_working', 'guest', 'business'];

    public function canView(?User $user, Content $content): bool
    {
        if (!$user || $content->status !== 'approved') {
            return false;
        }

        return in_array($user->role, self::VIEWER_ROLES, true) || $user->isInGuestMode();
    }

    public function canEngage(?User $user, Content $content): bool
    {
        return $this->canView($user, $content);
    }

    public function canModerate(?User $user): bool
    {
        return $user && $user->role === 'dean';
    }

    public function canDeleteComment(?User $user, ContentComment $comment): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->canModerate($user)) {
            return true;
        }

        $content = $comment->relationLoaded('content') ? $comment->content : $comment->content()->first();
        if (!$content) {
            return false;
        }

        if ((int) $content->created_by === (int) $user->id) {
            return true;
        }

        return $this->canEngage($user, $content) && (int) $comment->user_id === (int) $user->id;
    }

    public function canDeleteLike(?User $user, ContentLike $like): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->canModerate($user)) {
            return true;
        }

        return (int) $like->user_id === (int) $user->id;
    }

    public function destroyLike(User $user, ContentLike $like): array
    {
        if (!$like->relationLoaded('content')) {
            $like->load('content');
        }

        if (!$this->canDeleteLike($user, $like)) {
            abort(403, 'You cannot remove this like.');
        }

        $content = $like->content;
        $like->delete();

        return $this->summary($content, $user);
    }

    public function likers(Content $content): Collection
    {
        $likes = $content->relationLoaded('likes')
            ? $content->likes
            : $content->likes()->with('user')->latest()->get();

        return $likes->map(function (ContentLike $like) {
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

    public function likedBy(?User $user, Content $content): bool
    {
        if (!$user) {
            return false;
        }

        if ($content->relationLoaded('likes')) {
            return $content->likes->contains('user_id', $user->id);
        }

        return $content->likes()->where('user_id', $user->id)->exists();
    }

    public function ensureCanEngage(?User $user, Content $content): void
    {
        if (!$this->canEngage($user, $content)) {
            abort(403, 'Only people who can view this ad can like or comment.');
        }
    }

    public function toggleLike(User $user, Content $content): array
    {
        $this->ensureCanEngage($user, $content);

        $existing = ContentLike::query()
            ->where('content_id', $content->id)
            ->where('user_id', $user->id)
            ->first();

        $liked = false;
        if ($existing) {
            $existing->delete();
        } else {
            ContentLike::query()->create([
                'content_id' => $content->id,
                'user_id' => $user->id,
            ]);
            $liked = true;

            if ((int) $content->created_by !== (int) $user->id && $content->created_by) {
                NotificationService::send($content->created_by, 'content_liked', [
                    'title' => 'New like on your ad',
                    'message' => $user->name.' liked "'.$content->title.'"',
                    'icon' => 'heart',
                    'color' => 'danger',
                    'action_text' => 'View ad',
                    'action_url' => fn (User $recipient) => NotificationService::contentShowUrl($content, $recipient),
                ]);
            }
        }

        return $this->summary($content, $user, $liked);
    }

    public function storeComment(User $user, Content $content, string $body): array
    {
        $this->ensureCanEngage($user, $content);

        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => 'Write a comment first.',
            ]);
        }

        $comment = ContentComment::query()->create([
            'content_id' => $content->id,
            'user_id' => $user->id,
            'body' => $body,
        ]);
        $comment->setRelation('user', $user);
        $comment->setRelation('content', $content);

        if ((int) $content->created_by !== (int) $user->id && $content->created_by) {
            NotificationService::send($content->created_by, 'content_commented', [
                'title' => 'New comment on your ad',
                'message' => $user->name.' commented on "'.$content->title.'"',
                'icon' => 'comment',
                'color' => 'info',
                'action_text' => 'View comments',
                'action_url' => fn (User $recipient) => NotificationService::contentShowUrl($content, $recipient),
            ]);
        }

        return [
            'comment' => $this->commentPayload($comment, $user),
            'summary' => $this->summary($content->fresh(), $user),
        ];
    }

    public function destroyComment(User $user, ContentComment $comment): array
    {
        if (!$comment->relationLoaded('content')) {
            $comment->load('content');
        }

        if (!$this->canDeleteComment($user, $comment)) {
            abort(403, 'You cannot delete this comment.');
        }

        $content = $comment->content;
        $comment->delete();

        return $this->summary($content, $user);
    }

    public function comments(Content $content, ?User $user = null): Collection
    {
        $comments = $content->relationLoaded('comments')
            ? $content->comments
            : $content->comments()->with('user')->latest()->get();

        return $comments->map(fn (ContentComment $comment) => $this->commentPayload($comment, $user));
    }

    public function summary(Content $content, ?User $user = null, ?bool $liked = null): array
    {
        return [
            'likes_count' => $content->likes()->count(),
            'comments_count' => $content->comments()->count(),
            'liked' => $liked ?? $this->likedBy($user, $content),
            'can_engage' => $this->canEngage($user, $content),
        ];
    }

    public function commentPayload(ContentComment $comment, ?User $viewer = null): array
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
