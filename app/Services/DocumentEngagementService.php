<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentComment;
use App\Models\DocumentLike;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DocumentEngagementService
{
    public function canView(?User $user, Document $document): bool
    {
        if (! $user) {
            return false;
        }

        if (! $document->is_published && ! in_array($user->role, ['franchising_admin', 'sub_admin', 'super_admin', 'admin'], true)) {
            return false;
        }

        if ($document->is_expired ?? false) {
            return false;
        }

        if (in_array($user->role, ['franchising_admin', 'sub_admin', 'super_admin', 'admin'], true)) {
            return true;
        }

        return $document->isViewableBy($user->role);
    }

    public function canEngage(?User $user, Document $document): bool
    {
        return $this->canView($user, $document);
    }

    public function canModerate(?User $user): bool
    {
        return $user && $user->role === 'franchising_admin';
    }

    public function canDeleteComment(?User $user, DocumentComment $comment): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->canModerate($user)) {
            return true;
        }

        $document = $comment->relationLoaded('document') ? $comment->document : $comment->document()->first();
        if (! $document) {
            return false;
        }

        if ((int) $document->uploaded_by === (int) $user->id) {
            return true;
        }

        return $this->canEngage($user, $document) && (int) $comment->user_id === (int) $user->id;
    }

    public function canDeleteLike(?User $user, DocumentLike $like): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->canModerate($user)) {
            return true;
        }

        return (int) $like->user_id === (int) $user->id;
    }

    public function destroyLike(User $user, DocumentLike $like): array
    {
        if (! $like->relationLoaded('document')) {
            $like->load('document');
        }

        if (! $this->canDeleteLike($user, $like)) {
            abort(403, 'You cannot remove this like.');
        }

        $document = $like->document;
        $like->delete();

        return $this->summary($document, $user);
    }

    public function likers(Document $document): Collection
    {
        $likes = $document->relationLoaded('likes')
            ? $document->likes
            : $document->likes()->with('user')->latest()->get();

        return $likes->map(function (DocumentLike $like) {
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

    public function likedBy(?User $user, Document $document): bool
    {
        if (! $user) {
            return false;
        }

        if ($document->relationLoaded('likes')) {
            return $document->likes->contains('user_id', $user->id);
        }

        return $document->likes()->where('user_id', $user->id)->exists();
    }

    public function ensureCanEngage(?User $user, Document $document): void
    {
        if (! $this->canEngage($user, $document)) {
            abort(403, 'Only people who can view this document can like or comment.');
        }
    }

    public function toggleLike(User $user, Document $document): array
    {
        $this->ensureCanEngage($user, $document);

        $existing = DocumentLike::query()
            ->where('document_id', $document->id)
            ->where('user_id', $user->id)
            ->first();

        $liked = false;
        if ($existing) {
            $existing->delete();
        } else {
            DocumentLike::query()->create([
                'document_id' => $document->id,
                'user_id' => $user->id,
            ]);
            $liked = true;

            if ((int) $document->uploaded_by !== (int) $user->id && $document->uploaded_by) {
                NotificationService::send($document->uploaded_by, 'document_liked', [
                    'title' => 'New like on your document',
                    'message' => $user->name.' liked "'.$document->title.'"',
                    'icon' => 'heart',
                    'color' => 'danger',
                    'action_text' => 'View document',
                    'action_url' => route('documents.show', $document),
                ]);
            }
        }

        return $this->summary($document, $user, $liked);
    }

    public function storeComment(User $user, Document $document, string $body): array
    {
        $this->ensureCanEngage($user, $document);

        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => 'Write a comment first.',
            ]);
        }

        $comment = DocumentComment::query()->create([
            'document_id' => $document->id,
            'user_id' => $user->id,
            'body' => $body,
        ]);
        $comment->setRelation('user', $user);
        $comment->setRelation('document', $document);

        if ((int) $document->uploaded_by !== (int) $user->id && $document->uploaded_by) {
            NotificationService::send($document->uploaded_by, 'document_commented', [
                'title' => 'New comment on your document',
                'message' => $user->name.' commented on "'.$document->title.'"',
                'icon' => 'comment',
                'color' => 'info',
                'action_text' => 'View comments',
                'action_url' => route('documents.show', $document),
            ]);
        }

        return [
            'comment' => $this->commentPayload($comment, $user),
            'summary' => $this->summary($document->fresh(), $user),
        ];
    }

    public function destroyComment(User $user, DocumentComment $comment): array
    {
        if (! $comment->relationLoaded('document')) {
            $comment->load('document');
        }

        if (! $this->canDeleteComment($user, $comment)) {
            abort(403, 'You cannot delete this comment.');
        }

        $document = $comment->document;
        $comment->delete();

        return $this->summary($document, $user);
    }

    public function comments(Document $document, ?User $user = null): Collection
    {
        $comments = $document->relationLoaded('comments')
            ? $document->comments
            : $document->comments()->with('user')->latest()->get();

        return $comments->map(fn (DocumentComment $comment) => $this->commentPayload($comment, $user));
    }

    public function summary(Document $document, ?User $user = null, ?bool $liked = null): array
    {
        return [
            'likes_count' => $document->likes()->count(),
            'comments_count' => $document->comments()->count(),
            'liked' => $liked ?? $this->likedBy($user, $document),
            'can_engage' => $this->canEngage($user, $document),
        ];
    }

    public function commentPayload(DocumentComment $comment, ?User $viewer = null): array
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
