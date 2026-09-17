@extends('layouts.franchising-admin')

@section('title', 'Document engagement · ' . $document->title)
@section('icon', 'folder-open')
@section('subtitle', 'Moderate likes and comments on this document')

@section('header-actions')
    <a href="{{ route('franchising.engagement.index', ['tab' => 'documents']) }}"
       class="inline-flex items-center px-4 py-2 border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 rounded-xl text-sm font-semibold">
        <i class="fas fa-arrow-left mr-2 text-gray-400"></i> Engagement hub
    </a>
@endsection

@section('content')
@php
    $likesCount = $summary['likes_count'] ?? $likers->count();
    $commentsCount = $summary['comments_count'] ?? $comments->count();
@endphp

@if(session('success'))
    <div class="mb-6 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
@endif

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <div class="xl:col-span-8 space-y-6">
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 sm:px-8 pt-6 pb-5 bg-gradient-to-br from-sky-50 via-white to-emerald-50">
                <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-100 uppercase">{{ $document->file_type }}</span>
                <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900">{{ $document->title }}</h1>
                <p class="text-sm text-gray-500 mt-2">
                    Uploaded by {{ $document->uploader->name ?? 'Unknown' }}
                    · {{ optional($document->created_at)->format('M j, Y') }}
                </p>
                <div class="mt-4 grid grid-cols-2 gap-3 max-w-sm">
                    <div class="rounded-xl bg-rose-50 border border-rose-100 px-4 py-3">
                        <p class="text-2xl font-extrabold text-rose-600">{{ $likesCount }}</p>
                        <p class="text-[11px] font-bold uppercase text-rose-400">Likes</p>
                    </div>
                    <div class="rounded-xl bg-sky-50 border border-sky-100 px-4 py-3">
                        <p class="text-2xl font-extrabold text-sky-600">{{ $commentsCount }}</p>
                        <p class="text-[11px] font-bold uppercase text-sky-400">Comments</p>
                    </div>
                </div>
            </div>
            @if($document->description)
                <div class="px-6 sm:px-8 py-5 border-t border-gray-100">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Description</h2>
                    <p class="text-sm text-gray-700 whitespace-pre-wrap leading-relaxed">{{ $document->description }}</p>
                </div>
            @endif
        </section>

        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-900"><i class="fas fa-heart text-rose-500 mr-2"></i>Who liked</h2>
                <span class="text-xs font-bold rounded-full bg-rose-50 text-rose-600 px-2.5 py-1">{{ $likers->count() }}</span>
            </div>
            @forelse($likers as $like)
                <div class="flex items-center justify-between gap-3 px-6 py-3.5 border-b border-gray-50 last:border-0">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $like['user']['name'] }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ $like['user']['email'] }} · {{ $like['user']['role'] }} · {{ $like['created_at_human'] }}</p>
                    </div>
                    <form action="{{ route('franchising.documents.likes.destroy', $like['id']) }}" method="POST" onsubmit="return confirm('Remove this like?');">
                        @csrf @method('DELETE')
                        <button class="h-9 w-9 rounded-xl text-gray-400 hover:text-rose-600 hover:bg-rose-50"><i class="fas fa-trash-alt text-xs"></i></button>
                    </form>
                </div>
            @empty
                <p class="px-6 py-10 text-center text-sm text-gray-400">No likes yet.</p>
            @endforelse
        </section>

        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-900"><i class="fas fa-comments text-sky-500 mr-2"></i>Comments</h2>
                <span class="text-xs font-bold rounded-full bg-sky-50 text-sky-600 px-2.5 py-1">{{ $comments->count() }}</span>
            </div>
            @forelse($comments as $comment)
                <div class="px-6 py-4 border-b border-gray-50 last:border-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-gray-900">{{ $comment['user']['name'] }}</p>
                            <p class="text-xs text-gray-500 mb-2">{{ $comment['user']['email'] }} · {{ $comment['created_at_human'] }}</p>
                            <div class="rounded-xl bg-gray-50 border border-gray-100 px-3.5 py-3 text-sm text-gray-700 whitespace-pre-wrap">{{ $comment['body'] }}</div>
                        </div>
                        @if($comment['can_delete'] ?? false)
                            <form action="{{ route('franchising.documents.comments.destroy', $comment['id']) }}" method="POST" onsubmit="return confirm('Delete this comment?');">
                                @csrf @method('DELETE')
                                <button class="text-xs font-bold text-gray-400 hover:text-rose-600">Delete</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-6 py-10 text-center text-sm text-gray-400">No comments yet.</p>
            @endforelse
        </section>
    </div>

    <aside class="xl:col-span-4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sticky top-24 space-y-3">
            <h2 class="text-sm font-extrabold text-gray-900">Quick links</h2>
            <a href="{{ route('documents.show', $document) }}" class="block w-full text-center rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Open document</a>
            <a href="{{ route('franchising.engagement.index', ['tab' => 'documents']) }}" class="block w-full text-center rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 text-sm font-bold">Back to hub</a>
        </div>
    </aside>
</div>
@endsection
