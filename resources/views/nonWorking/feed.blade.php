@extends('layouts.nonworking')

@section('title', 'Feed')
@section('page-title', 'Feed')

@section('content')
<style>
.member-feed-head { max-width: 680px; margin: 0 auto 1.25rem; }
.member-feed-head p { margin: 0 0 .85rem; color: #6b7f79; font-size: .92rem; }
.member-feed-stats { display: flex; flex-wrap: wrap; gap: .5rem; }
.member-feed-stats span {
    border-radius: 999px; font-size: .75rem; font-weight: 800; padding: .35rem .8rem;
}
.member-feed-stats .is-content { background: rgba(14,124,107,.1); color: #0e7c6b; }
.member-feed-stats .is-event { background: rgba(14,116,144,.1); color: #0e7490; }
.member-feed-stats .is-doc { background: rgba(180,120,20,.12); color: #a16207; }
</style>
<div class="member-feed-head">
    <p>Content, events, and documents in one scroll. Likes and comments stay on the card.</p>
    <div class="member-feed-stats">
        <span class="is-content">{{ $stats['contents'] ?? 0 }} Content</span>
        <span class="is-event">{{ $stats['events'] ?? 0 }} Events</span>
        <span class="is-doc">{{ $stats['documents'] ?? 0 }} Docs</span>
    </div>
</div>

@include('partials.engagement-feed', [
    'feed' => $feed,
    'feedRoutes' => [
        'content_show' => 'nonWorking.content.show',
        'content_label' => 'Content',
        'event_show' => 'nonWorking.events.show',
        'document_show' => 'nonWorking.documents.public.show',
        'document_view' => 'nonWorking.documents.public.view',
        'document_download' => 'nonWorking.documents.public.download',
        'document_unlock' => 'nonWorking.documents.public.show',
        'document_session_prefix' => 'document_access_',
    ],
])
@endsection
