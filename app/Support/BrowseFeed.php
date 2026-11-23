<?php

namespace App\Support;

use App\Models\Content;
use App\Models\Document;
use App\Models\Event;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class BrowseFeed
{
    /**
     * Mixed chronological feed of approved content, events, and documents.
     *
     * @param  array<int, string>  $documentRoles  Roles allowed in documents.viewable_by
     */
    public static function build(array $documentRoles = ['all'], int $perType = 20, int $limit = 40, ?string $contentRole = null): Collection
    {
        $contents = static::contents($perType, $contentRole)->map(function ($item) {
            $item->feed_type = 'content';
            $item->feed_at = $item->created_at;

            return $item;
        });

        $documents = static::documents($documentRoles, $perType)->map(function ($item) {
            $item->feed_type = 'document';
            $item->feed_at = $item->created_at;

            return $item;
        });

        $events = static::events($perType)->map(function ($item) {
            $item->feed_type = 'event';
            $item->feed_at = $item->created_at ?? $item->event_date;

            return $item;
        });

        return $contents
            ->concat($documents)
            ->concat($events)
            ->sortByDesc(fn ($item) => optional($item->feed_at)->timestamp ?? 0)
            ->values()
            ->take($limit);
    }

    protected static function contents(int $limit, ?string $contentRole = null): Collection
    {
        $query = Content::query()
            ->where('status', 'approved')
            ->withCount(['likes', 'comments']);

        if (Schema::hasColumn('contents', 'expires_at')) {
            $query->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
        }

        if ($contentRole && Schema::hasColumn('contents', 'viewable_by')) {
            $query->viewableBy($contentRole);
        }

        return $query->latest()->take($limit)->get();
    }

    protected static function events(int $limit): Collection
    {
        return Event::visible()
            ->with('creator')
            ->withCount(['likes', 'comments'])
            ->latest('created_at')
            ->take($limit)
            ->get();
    }

    /**
     * @param  array<int, string>  $roles
     */
    protected static function documents(array $roles, int $limit): Collection
    {
        $roles = array_values(array_unique(array_filter($roles)));
        if ($roles === []) {
            $roles = ['all'];
        }

        $query = Document::query()
            ->where('is_published', true)
            ->withCount(['likes', 'comments'])
            ->where(function ($q) use ($roles) {
                foreach ($roles as $role) {
                    $q->orWhere('viewable_by', 'LIKE', '%"'.$role.'"%')
                        ->orWhere('viewable_by', 'LIKE', '%'.$role.'%');
                }
            });

        if (Schema::hasColumn('documents', 'expires_at')) {
            $query->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
        }

        return $query->latest()->take($limit)->get();
    }
}
