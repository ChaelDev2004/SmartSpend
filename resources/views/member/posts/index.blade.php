@php
    $postsPrefix = $postsPrefix ?? 'nonWorking.posts';
    $canPost = $canPost ?? false;
    $canPostMop = $canPostMop ?? false;
    $layout = match(auth()->user()->role ?? 'non_working') {
        'working' => 'layouts.working',
        'guest' => 'layouts.guest',
        default => 'layouts.nonworking',
    };
@endphp

@extends($layout)

@section('title', 'My Posts')
@section('page-title', 'My Posts')
@section('page-description', $canPost
    ? 'Publish content and free or MOP events to earn'
    : 'Posting unlocks after your franchise application is approved')

@section('content')
@if($canPost)
<div style="display:flex;flex-wrap:wrap;gap:0.75rem;margin-bottom:1.25rem;">
    <a href="{{ route($postsPrefix . '.content.create') }}" class="btn btn-primary">Post content</a>
    <a href="{{ route($postsPrefix . '.events.create') }}" class="btn btn-outline">Post event</a>
</div>
@endif

@if($canPostMop)
    <p style="margin:0 0 1rem;color:#1a6b8a;">Franchise approved — you can post content and MOP events with your GCash/Maya details to earn.</p>
@else
    <p style="margin:0 0 1rem;color:#5a736e;">Content and event posting unlock after Super Admin approves your franchise application as a business account.</p>
@endif

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<section class="wfs-card" style="margin-bottom:1.25rem;border:1px solid var(--border);border-radius:12px;background:#fff;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Content</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($contents as $content)
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.75rem;margin:0 0 0.85rem;">
                <p style="margin:0;"><strong>{{ $content->title }}</strong> · {{ ucfirst($content->status) }}</p>
                <div style="display:flex;gap:0.5rem;">
                    @if($canPost)
                        <a href="{{ route($postsPrefix . '.content.edit', $content) }}" class="btn btn-sm btn-outline">Edit</a>
                    @endif
                    <form method="POST" action="{{ route($postsPrefix . '.content.destroy', $content) }}" onsubmit="return confirm('Delete this post?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="margin:0;">You have not posted content yet.</p>
        @endforelse
    </div>
</section>

<section style="border:1px solid var(--border);border-radius:12px;background:#fff;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Events</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($events as $event)
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.75rem;margin:0 0 0.85rem;">
                <p style="margin:0;">
                    <strong>{{ $event->title }}</strong>
                    · {{ $event->posted_at ? 'Posted' : ucfirst($event->status) }}
                    @if($event->isMop())
                        · MOP ₱{{ number_format((float) $event->payment_amount, 2) }}
                    @endif
                </p>
                <div style="display:flex;gap:0.5rem;">
                    @if($canPost)
                        <a href="{{ route($postsPrefix . '.events.edit', $event) }}" class="btn btn-sm btn-outline">Edit</a>
                    @endif
                    <form method="POST" action="{{ route($postsPrefix . '.events.destroy', $event) }}" onsubmit="return confirm('Delete this event?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="margin:0;">You have not posted an event yet.</p>
        @endforelse
    </div>
</section>
@endsection
