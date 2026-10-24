@extends('layouts.nonworking')

@section('title', 'My Posts')
@section('page-title', 'My Posts')
@section('page-description', 'Events and content you submit stay pending until Super Admin approves them')

@section('content')
<div style="display:flex;flex-wrap:wrap;gap:0.75rem;margin-bottom:1.25rem;">
    <a href="{{ route('nonWorking.posts.content.create') }}" class="btn btn-primary">Post content</a>
    <a href="{{ route('nonWorking.posts.events.create') }}" class="btn btn-outline">Post event</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<section class="wfs-card" style="margin-bottom:1.25rem;border:1px solid var(--border);border-radius:12px;background:#fff;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Content</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($contents as $content)
            <p style="margin:0 0 0.7rem;"><strong>{{ $content->title }}</strong> · {{ ucfirst($content->status) }}</p>
        @empty
            <p style="margin:0;">You have not posted content yet.</p>
        @endforelse
    </div>
</section>

<section style="border:1px solid var(--border);border-radius:12px;background:#fff;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Events</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($events as $event)
            <p style="margin:0 0 0.7rem;">
                <strong>{{ $event->title }}</strong>
                · {{ $event->posted_at ? 'Posted' : ucfirst($event->status) }}
            </p>
        @empty
            <p style="margin:0;">You have not posted an event yet.</p>
        @endforelse
    </div>
</section>
@endsection
