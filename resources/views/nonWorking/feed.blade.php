@extends('layouts.browse')

@section('title', 'Feed')

@section('content')
<div style="margin-bottom:1.25rem;">
    <p style="margin:0 0 .35rem;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#0e7c6b;">Member feed</p>
    <h1 style="margin:0;font-size:1.85rem;font-weight:800;letter-spacing:-.03em;">Browse &amp; engage</h1>
    <p style="margin:.4rem 0 0;color:#6b7f79;font-size:.92rem;max-width:36rem;">
        Scroll to see content, events, and documents with media, likes, and comments.
    </p>
</div>

<div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem;">
    <span style="border-radius:999px;background:#e7f5f1;color:#0e7c6b;font-size:.75rem;font-weight:800;padding:.35rem .8rem;">{{ $stats['contents'] ?? 0 }} Content</span>
    <span style="border-radius:999px;background:#e0f2fe;color:#0369a1;font-size:.75rem;font-weight:800;padding:.35rem .8rem;">{{ $stats['events'] ?? 0 }} Events</span>
    <span style="border-radius:999px;background:#fef3c7;color:#a16207;font-size:.75rem;font-weight:800;padding:.35rem .8rem;">{{ $stats['documents'] ?? 0 }} Docs</span>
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
