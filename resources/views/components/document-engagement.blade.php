@props([
    'document',
    'layout' => 'full',
])

@php
    $engagement = app(\App\Services\DocumentEngagementService::class);
    $viewer = auth()->user();
    $canEngage = $engagement->canEngage($viewer, $document);
    $liked = $canEngage && $engagement->likedBy($viewer, $document);
    $likesCount = $document->likes_count ?? $document->likes()->count();
    $commentsCount = $document->comments_count ?? $document->comments()->count();
    $comments = $layout === 'full' ? $engagement->comments($document, $viewer) : collect();

    if (request()->routeIs('guest.*')) {
        $likeUrl = route('guest.documents.like', $document);
        $commentUrl = route('guest.documents.comments.store', $document);
        $deleteTemplate = route('guest.documents.comments.destroy', ['comment' => '__ID__']);
    } else {
        $likeUrl = route('documents.like', $document);
        $commentUrl = route('documents.comments.store', $document);
        $deleteTemplate = route('documents.comments.destroy', ['comment' => '__ID__']);
    }
@endphp

<x-engagement
    :subject-id="$document->id"
    :can-engage="$canEngage"
    :liked="$liked"
    :likes-count="$likesCount"
    :comments-count="$commentsCount"
    :comments="$comments"
    :like-url="$likeUrl"
    :comment-url="$commentUrl"
    :delete-template="$deleteTemplate"
    :layout="$layout"
/>
