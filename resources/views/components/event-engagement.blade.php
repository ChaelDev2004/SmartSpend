@props([
    'event',
    'layout' => 'full',
])

@php
    $engagement = app(\App\Services\EventEngagementService::class);
    $reposts = app(\App\Services\MemberRepostService::class);
    $viewer = auth()->user();
    $canEngage = $engagement->canEngage($viewer, $event);
    $liked = $canEngage && $engagement->likedBy($viewer, $event);
    $likesCount = $event->likes_count ?? $event->likes()->count();
    $commentsCount = $event->comments_count ?? $event->comments()->count();
    $reposted = $canEngage && $reposts->hasRepostedEvent($viewer, $event);
    $repostsCount = $event->reposts_count ?? $event->reposts()->count();
    $comments = $layout === 'full' ? $engagement->comments($event, $viewer) : collect();

    if (request()->routeIs('nonWorking.*')) {
        $likeUrl = route('nonWorking.events.like', $event);
        $commentUrl = route('nonWorking.events.comments.store', $event);
        $repostUrl = route('nonWorking.events.repost', $event);
        $deleteTemplate = route('nonWorking.events.comments.destroy', ['comment' => '__ID__']);
    } elseif (request()->routeIs('guest.*')) {
        $likeUrl = route('guest.events.like', $event);
        $commentUrl = route('guest.events.comments.store', $event);
        $repostUrl = route('guest.events.repost', $event);
        $deleteTemplate = route('guest.events.comments.destroy', ['comment' => '__ID__']);
    } else {
        $likeUrl = route('working.events.like', $event);
        $commentUrl = route('working.events.comments.store', $event);
        $repostUrl = route('working.events.repost', $event);
        $deleteTemplate = route('working.events.comments.destroy', ['comment' => '__ID__']);
    }
@endphp

<x-engagement
    :subject-id="$event->id"
    :can-engage="$canEngage"
    :liked="$liked"
    :likes-count="$likesCount"
    :comments-count="$commentsCount"
    :reposted="$reposted"
    :reposts-count="$repostsCount"
    :comments="$comments"
    :like-url="$likeUrl"
    :comment-url="$commentUrl"
    :repost-url="$repostUrl"
    :delete-template="$deleteTemplate"
    :layout="$layout"
/>
