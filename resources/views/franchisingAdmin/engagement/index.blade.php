@extends('layouts.franchising-admin')

@section('title', 'Engagement')
@section('icon', 'heart')
@section('subtitle', 'Likes and comments across content, events, and documents')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <span class="text-sm font-medium text-gray-500">Engagement</span>
    </li>
@endsection

@section('content')
@php
    $tabs = [
        'contents' => ['label' => 'Content', 'icon' => 'fa-file-alt', 'count' => $stats['contents']['items']],
        'events' => ['label' => 'Events', 'icon' => 'fa-calendar-alt', 'count' => $stats['events']['items']],
        'documents' => ['label' => 'Documents', 'icon' => 'fa-folder-open', 'count' => $stats['documents']['items']],
    ];
@endphp

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    @foreach(['contents' => 'Content', 'events' => 'Events', 'documents' => 'Documents'] as $key => $label)
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400">{{ $label }}</p>
            <div class="mt-3 flex items-end justify-between gap-3">
                <div>
                    <p class="text-2xl font-extrabold text-gray-900">{{ $stats[$key]['items'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">items</p>
                </div>
                <div class="text-right text-xs font-semibold space-y-1">
                    <p class="text-rose-500"><i class="fas fa-heart mr-1"></i>{{ $stats[$key]['likes'] }} likes</p>
                    <p class="text-sky-500"><i class="fas fa-comment mr-1"></i>{{ $stats[$key]['comments'] }} comments</p>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-4 sm:px-6 pt-4 border-b border-gray-100 flex flex-wrap gap-2">
        @foreach($tabs as $key => $meta)
            <a href="{{ route('franchising.engagement.index', ['tab' => $key]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-bold rounded-t-xl border-b-2 -mb-px transition
               {{ $tab === $key ? 'border-emerald-500 text-emerald-700 bg-emerald-50/50' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                <i class="fas {{ $meta['icon'] }}"></i>
                {{ $meta['label'] }}
                <span class="text-[11px] rounded-full bg-gray-100 text-gray-600 px-2 py-0.5">{{ $meta['count'] }}</span>
            </a>
        @endforeach
    </div>

    <div class="overflow-x-auto">
        @if($tab === 'contents')
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50/80">
                    <tr class="text-left text-xs font-bold uppercase tracking-wider text-gray-400">
                        <th class="px-6 py-3">Content</th>
                        <th class="px-6 py-3">Author</th>
                        <th class="px-6 py-3">Engagement</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($contents as $content)
                        <tr class="hover:bg-gray-50/70">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-900">{{ Str::limit($content->title, 48) }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ optional($content->created_at)->diffForHumans() }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $content->user->name ?? 'Unknown' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-600"><i class="fas fa-heart text-[10px]"></i>{{ $content->likes_count }}</span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-600"><i class="fas fa-comment text-[10px]"></i>{{ $content->comments_count }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm capitalize text-gray-600">{{ $content->status }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('franchising.engagement.contents.show', $content) }}" class="text-sm font-bold text-emerald-600 hover:text-emerald-700">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-gray-400">No content yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">{{ $contents->links() }}</div>
        @elseif($tab === 'events')
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50/80">
                    <tr class="text-left text-xs font-bold uppercase tracking-wider text-gray-400">
                        <th class="px-6 py-3">Event</th>
                        <th class="px-6 py-3">Host</th>
                        <th class="px-6 py-3">Engagement</th>
                        <th class="px-6 py-3">When</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($events as $event)
                        <tr class="hover:bg-gray-50/70">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-900">{{ Str::limit($event->title, 48) }}</p>
                                <p class="text-xs text-gray-400 mt-0.5 capitalize">{{ $event->status }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $event->creator->name ?? 'Unknown' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-600"><i class="fas fa-heart text-[10px]"></i>{{ $event->likes_count }}</span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-600"><i class="fas fa-comment text-[10px]"></i>{{ $event->comments_count }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ optional($event->event_date)->format('M j, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('franchising.engagement.events.show', $event) }}" class="text-sm font-bold text-emerald-600 hover:text-emerald-700">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-gray-400">No events yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">{{ $events->links() }}</div>
        @else
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50/80">
                    <tr class="text-left text-xs font-bold uppercase tracking-wider text-gray-400">
                        <th class="px-6 py-3">Document</th>
                        <th class="px-6 py-3">Uploader</th>
                        <th class="px-6 py-3">Engagement</th>
                        <th class="px-6 py-3">Type</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($documents as $document)
                        <tr class="hover:bg-gray-50/70">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-900">{{ Str::limit($document->title, 48) }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ optional($document->created_at)->diffForHumans() }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $document->uploader->name ?? 'Unknown' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-600"><i class="fas fa-heart text-[10px]"></i>{{ $document->likes_count }}</span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-600"><i class="fas fa-comment text-[10px]"></i>{{ $document->comments_count }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm uppercase text-gray-600">{{ $document->file_type }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('franchising.engagement.documents.show', $document) }}" class="text-sm font-bold text-emerald-600 hover:text-emerald-700">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-gray-400">No documents yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">{{ $documents->links() }}</div>
        @endif
    </div>
</div>
@endsection
