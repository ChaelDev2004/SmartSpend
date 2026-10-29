@extends('layouts.nonworking')

@section('title', $member->name)
@section('page-title', $member->name)
@section('page-description', 'Member profile')

@section('content')
<section style="border:1px solid var(--border);border-radius:12px;background:#fff;padding:1.25rem;margin-bottom:1.25rem;">
    <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:center;">
        @if($member->profile_image)
            <img src="{{ asset('storage/' . $member->profile_image) }}" alt="{{ $member->name }}"
                 style="width:72px;height:72px;border-radius:50%;object-fit:cover;">
        @else
            <div style="width:72px;height:72px;border-radius:50%;background:#e8eef5;display:flex;align-items:center;justify-content:center;font-weight:700;">
                {{ strtoupper(substr($member->name, 0, 1)) }}
            </div>
        @endif
        <div>
            <h2 style="margin:0 0 0.25rem;">{{ $member->name }}</h2>
            <p style="margin:0;color:#64748b;">
                {{ method_exists($member, 'getRoleLabel') ? $member->getRoleLabel() : ucfirst(str_replace('_', ' ', $member->role)) }}
                · Member since {{ optional($member->created_at)->format('M Y') }}
            </p>
            @if(optional($member->profile)->bio)
                <p style="margin:0.75rem 0 0;max-width:40rem;">{{ $member->profile->bio }}</p>
            @endif
        </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:1.5rem;margin-top:1rem;">
        <div><strong>{{ $stats['contents_count'] }}</strong> posts</div>
        <div><strong>{{ $stats['events_count'] }}</strong> events</div>
        <div><strong>{{ $stats['reposted_contents_count'] ?? 0 }}</strong> content reposts</div>
        <div><strong>{{ $stats['reposted_events_count'] ?? 0 }}</strong> event reposts</div>
    </div>
</section>

<section style="border:1px solid var(--border);border-radius:12px;background:#fff;margin-bottom:1.25rem;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Recent content</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($contents as $content)
            <p style="margin:0 0 0.7rem;">
                <a href="{{ route('nonWorking.content.show', $content) }}">{{ $content->title }}</a>
            </p>
        @empty
            <p style="margin:0;">No published content yet.</p>
        @endforelse
    </div>
</section>

<section style="border:1px solid var(--border);border-radius:12px;background:#fff;margin-bottom:1.25rem;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Recent events</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($events as $event)
            <p style="margin:0 0 0.7rem;">
                <a href="{{ route('nonWorking.events.show', $event) }}">{{ $event->title }}</a>
            </p>
        @empty
            <p style="margin:0;">No published events yet.</p>
        @endforelse
    </div>
</section>

<section style="border:1px solid var(--border);border-radius:12px;background:#fff;margin-bottom:1.25rem;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Reposted content</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($repostedContents as $content)
            <p style="margin:0 0 0.7rem;">
                <span style="color:#64748b;font-size:.85rem;">Reposted · originally by {{ $content->creator->name ?? 'Unknown' }}</span><br>
                <a href="{{ route('nonWorking.content.show', $content) }}">{{ $content->title }}</a>
            </p>
        @empty
            <p style="margin:0;">No reposted content yet.</p>
        @endforelse
    </div>
</section>

<section style="border:1px solid var(--border);border-radius:12px;background:#fff;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);"><h3 style="margin:0;">Reposted events</h3></div>
    <div style="padding:1rem 1.25rem;">
        @forelse($repostedEvents as $event)
            <p style="margin:0 0 0.7rem;">
                <span style="color:#64748b;font-size:.85rem;">Reposted · originally by {{ $event->creator->name ?? 'Unknown' }}</span><br>
                <a href="{{ route('nonWorking.events.show', $event) }}">{{ $event->title }}</a>
            </p>
        @empty
            <p style="margin:0;">No reposted events yet.</p>
        @endforelse
    </div>
</section>
@endsection
