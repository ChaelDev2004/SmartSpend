@props([
    'content',
    'layout' => 'full',
])

@php
    $engagement = app(\App\Services\ContentEngagementService::class);
    $reposts = app(\App\Services\MemberRepostService::class);
    $viewer = auth()->user();
    $canEngage = $engagement->canEngage($viewer, $content);
    $liked = $canEngage && $engagement->likedBy($viewer, $content);
    $likesCount = $content->likes_count ?? $content->likes()->count();
    $commentsCount = $content->comments_count ?? $content->comments()->count();
    $reposted = $canEngage && $reposts->hasRepostedContent($viewer, $content);
    $repostsCount = $content->reposts_count ?? $content->reposts()->count();
    $comments = $layout === 'full' ? $engagement->comments($content, $viewer) : collect();
    $likeUrl = request()->routeIs('nonWorking.*')
        ? route('nonWorking.content.like', $content)
        : (request()->routeIs('guest.*')
            ? route('guest.contents.like', $content)
            : route('working.ads.like', $content));
    $commentUrl = request()->routeIs('nonWorking.*')
        ? route('nonWorking.content.comments.store', $content)
        : (request()->routeIs('guest.*')
            ? route('guest.contents.comments.store', $content)
            : route('working.ads.comments.store', $content));
    $repostUrl = request()->routeIs('nonWorking.*')
        ? route('nonWorking.content.repost', $content)
        : (request()->routeIs('guest.*')
            ? route('guest.contents.repost', $content)
            : route('working.ads.repost', $content));
    $deleteTemplate = request()->routeIs('nonWorking.*')
        ? route('nonWorking.content.comments.destroy', ['comment' => '__ID__'])
        : (request()->routeIs('guest.*')
            ? route('guest.contents.comments.destroy', ['comment' => '__ID__'])
            : route('working.ads.comments.destroy', ['comment' => '__ID__']));
@endphp

<x-engagement
    :subject-id="$content->id"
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
