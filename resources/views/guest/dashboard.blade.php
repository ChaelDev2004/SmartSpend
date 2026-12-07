@extends('layouts.guest')

@section('title', 'Guest Hub')

@section('content')
<div class="mb-6">
    <p class="text-xs font-bold uppercase tracking-wider text-emerald-600 mb-2">Guest feed</p>
    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Browse &amp; engage</h1>
    <p class="text-gray-500 mt-1 max-w-2xl text-sm">
        Scroll to see content, events, and documents with media, likes, and comments — no need to open each card.
    </p>
</div>

<div class="flex flex-wrap gap-2 mb-8 text-xs font-bold">
    <a href="{{ route('guest.contents.index') }}" class="rounded-full bg-emerald-50 text-emerald-700 px-3 py-1.5 hover:bg-emerald-100">{{ $stats['total_contents'] ?? 0 }} Content</a>
    <a href="{{ route('guest.events.index') }}" class="rounded-full bg-sky-50 text-sky-700 px-3 py-1.5 hover:bg-sky-100">{{ $stats['total_events'] ?? 0 }} Events</a>
    <a href="{{ route('guest.documents.index') }}" class="rounded-full bg-amber-50 text-amber-700 px-3 py-1.5 hover:bg-amber-100">{{ $stats['total_documents'] ?? 0 }} Docs</a>
    @auth
        <a href="{{ route('guest.modules.index') }}" class="rounded-full bg-violet-50 text-violet-700 px-3 py-1.5 hover:bg-violet-100">{{ $stats['total_modules'] ?? 0 }} Modules</a>
    @endauth
</div>

@if(($recentAnnouncements ?? collect())->isNotEmpty())
    <div class="mb-6 space-y-2">
        @foreach($recentAnnouncements as $announcement)
            <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 text-sm">
                <p class="font-bold text-emerald-900">{{ $announcement->title }}</p>
                @if(!empty($announcement->message))
                    <p class="text-emerald-800/80 mt-0.5">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->message), 140) }}</p>
                @endif
            </div>
        @endforeach
    </div>
@endif

@include('partials.engagement-feed', [
    'feed' => $feed,
    'feedRoutes' => [
        'content_show' => 'guest.contents.show',
        'content_label' => 'Content',
        'event_show' => 'guest.events.show',
        'document_show' => 'guest.documents.show',
        'document_view' => 'guest.documents.view',
        'document_download' => 'guest.documents.download',
        'document_unlock' => 'guest.documents.verify-password',
        'document_session_prefix' => 'guest_document_access_',
    ],
])
@endsection
