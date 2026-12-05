@extends('layouts.guest')

@section('title', 'Events')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Events</h1>
    <p class="text-gray-500 mt-1">Browse approved events and join the conversation.</p>
</div>

<form method="GET" class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-3">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search events…"
           class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 outline-none">
    <select name="filter" class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm outline-none text-gray-900">
        <option value="">All dates</option>
        <option value="upcoming" @selected(request('filter') === 'upcoming')>Upcoming</option>
        <option value="past" @selected(request('filter') === 'past')>Past</option>
    </select>
    <button class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-4 py-2.5">Filter</button>
</form>

@if($events->isEmpty())
    <div class="rounded-2xl border border-dashed border-gray-200 bg-white p-12 text-center text-gray-500">
        No events found.
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($events as $event)
            <a href="{{ route('guest.events.show', $event) }}"
               class="group rounded-2xl border border-gray-100 bg-white shadow-sm hover:shadow-md hover:border-emerald-100 transition-all overflow-hidden">
                @if($event->attachmentIsImage())
                    <div class="aspect-[16/9] bg-gray-100 overflow-hidden">
                        <img src="{{ $event->image_url }}"
                             alt="{{ $event->title }}"
                             class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform"
                             loading="lazy">
                    </div>
                @elseif($event->attachmentExtension())
                    <div class="aspect-[16/9] bg-emerald-50 flex items-center justify-center">
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-100">{{ $event->attachmentExtension() }}</span>
                    </div>
                @endif
                <div class="p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                        {{ optional($event->event_date)->format('M j, Y') }}
                    </span>
                    <div class="flex items-center gap-2 text-xs font-semibold text-gray-400">
                        <span><i class="fas fa-heart text-rose-400"></i> {{ $event->likes_count }}</span>
                        <span><i class="fas fa-comment text-sky-400"></i> {{ $event->comments_count }}</span>
                    </div>
                </div>
                <h2 class="text-lg font-extrabold text-gray-900 group-hover:text-emerald-700 leading-snug">{{ $event->title }}</h2>
                <p class="text-sm text-gray-500 mt-2 line-clamp-2">{{ Str::limit(strip_tags($event->description), 110) }}</p>
                <p class="text-xs text-gray-400 mt-3"><i class="fas fa-map-marker-alt mr-1"></i>{{ $event->location ?? 'Online' }}</p>
                <p class="text-xs text-gray-400 mt-1">Hosted by {{ $event->creator->name ?? 'Organizer' }}</p>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-8">{{ $events->links() }}</div>
@endif
@endsection
