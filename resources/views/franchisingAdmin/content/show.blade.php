@extends('layouts.franchising-admin')

@section('title', 'Review · ' . $content->title)
@section('icon', 'file-alt')
@section('subtitle', 'Review submission, engagement, and moderation')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <a href="{{ route('franchisingAdmin.content.index') }}" class="text-sm font-medium text-gray-500 hover:text-green-600">Content</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <span class="text-sm font-medium text-gray-500">Review</span>
    </li>
@endsection

@section('header-actions')
    <a href="{{ route('franchisingAdmin.content.index') }}"
       class="inline-flex items-center px-4 py-2 border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 rounded-xl transition-all text-sm font-semibold">
        <i class="fas fa-arrow-left mr-2 text-gray-400"></i>
        Back to list
    </a>
@endsection

@section('content')
@php
    $statusStyles = [
        'pending' => ['chip' => 'bg-amber-50 text-amber-700 ring-amber-200', 'dot' => 'bg-amber-400', 'label' => 'Pending review'],
        'approved' => ['chip' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'dot' => 'bg-emerald-500', 'label' => 'Approved'],
        'rejected' => ['chip' => 'bg-rose-50 text-rose-700 ring-rose-200', 'dot' => 'bg-rose-500', 'label' => 'Rejected'],
    ];
    $status = $statusStyles[$content->status] ?? ['chip' => 'bg-gray-50 text-gray-600 ring-gray-200', 'dot' => 'bg-gray-400', 'label' => ucfirst($content->status)];
    $likesCount = $summary['likes_count'] ?? $likers->count();
    $commentsCount = $summary['comments_count'] ?? $comments->count();
@endphp

<style>
    .fa-review-enter { animation: faReviewIn .45s cubic-bezier(.22,1,.36,1) both; }
    .fa-review-enter-delay-1 { animation-delay: .06s; }
    .fa-review-enter-delay-2 { animation-delay: .12s; }
    .fa-review-enter-delay-3 { animation-delay: .18s; }
    @keyframes faReviewIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: none; }
    }
    .fa-engage-row { transition: background .15s ease, transform .15s ease; }
    .fa-engage-row:hover { background: #f8faf9; }
    .fa-content-body { line-height: 1.7; color: #374151; }
    .fa-content-body img { max-width: 100%; border-radius: 12px; }
    .fa-content-body p { margin-bottom: .75rem; }
</style>

@if(session('success'))
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-emerald-800 fa-review-enter" role="alert">
        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
            <i class="fas fa-check text-sm"></i>
        </span>
        <div class="flex-1 pt-1 text-sm font-medium">{{ session('success') }}</div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 p-1" aria-label="Dismiss">
            <i class="fas fa-times"></i>
        </button>
    </div>
@endif

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    {{-- Main column --}}
    <div class="xl:col-span-8 space-y-6">
        {{-- Hero / details --}}
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden fa-review-enter">
            <div class="relative px-6 pt-6 pb-5 sm:px-8">
                <div class="absolute inset-x-0 top-0 h-24 bg-gradient-to-br from-emerald-50 via-white to-teal-50 pointer-events-none"></div>
                <div class="relative flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $status['chip'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $status['dot'] }}"></span>
                                {{ $status['label'] }}
                            </span>
                            @if($content->type)
                                <span class="inline-flex items-center rounded-full bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-600 ring-1 ring-inset ring-gray-200">
                                    {{ ucfirst($content->type) }}
                                </span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900 leading-tight">
                            {{ $content->title }}
                        </h1>
                    </div>
                </div>

                <div class="relative mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="rounded-xl bg-gray-50/80 border border-gray-100 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1">Author</p>
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-emerald-100 to-teal-100 flex items-center justify-center text-emerald-700 text-xs font-extrabold shrink-0">
                                {{ strtoupper(substr($content->user->name ?? 'U', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ $content->user->name ?? 'Unknown' }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $content->user->email ?? '' }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-xl bg-gray-50/80 border border-gray-100 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1">Submitted</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $content->created_at->format('M j, Y') }}</p>
                        <p class="text-xs text-gray-500">{{ $content->created_at->format('g:i A') }}</p>
                    </div>
                    <div class="rounded-xl bg-rose-50/60 border border-rose-100 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-rose-400 mb-1">Likes</p>
                        <p class="text-2xl font-extrabold text-rose-600 leading-none">{{ $likesCount }}</p>
                    </div>
                    <div class="rounded-xl bg-sky-50/60 border border-sky-100 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-sky-400 mb-1">Comments</p>
                        <p class="text-2xl font-extrabold text-sky-600 leading-none">{{ $commentsCount }}</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 px-6 sm:px-8 py-6">
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-4">Content body</h2>
                <div class="fa-content-body rounded-2xl border border-gray-100 bg-[#fbfcfc] p-5 sm:p-6">
                    {!! $content->body ?? $content->content !!}
                </div>

                @php
                    $previewFiles = \App\Support\FilePreview::items(array_merge(
                        array_filter([\App\Support\FilePreview::fromStorage($content->file_path)]),
                        array_filter([\App\Support\FilePreview::fromStorage($content->image_path ?? null)]),
                        \App\Support\FilePreview::fromImages($content->images ?? [])
                    ));
                @endphp
                @if(count($previewFiles) || ($content->video_url ?? null))
                    <div class="mt-6">
                        <x-content-viewer :files="$previewFiles" :video-url="$content->video_url ?? null" heading="Attached media" />
                    </div>
                @endif
            </div>
        </section>

        {{-- Likes panel --}}
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden fa-review-enter fa-review-enter-delay-1">
            <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
                        <i class="fas fa-heart"></i>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Who liked this</h2>
                        <p class="text-xs text-gray-500">People who engaged with this submission</p>
                    </div>
                </div>
                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-600">
                    {{ $likers->count() }}
                </span>
            </div>

            @if($likers->isEmpty())
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-50 text-gray-300">
                        <i class="far fa-heart text-xl"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-700">No likes yet</p>
                    <p class="text-xs text-gray-400 mt-1">Likes will show up here once people engage.</p>
                </div>
            @else
                <ul class="divide-y divide-gray-50 max-h-[420px] overflow-y-auto">
                    @foreach($likers as $like)
                        <li class="fa-engage-row flex items-center justify-between gap-3 px-5 sm:px-6 py-3.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-10 w-10 rounded-xl overflow-hidden bg-gradient-to-br from-rose-50 to-orange-50 flex items-center justify-center text-rose-600 text-xs font-extrabold shrink-0 ring-1 ring-rose-100/80">
                                    @if(!empty($like['user']['avatar_url']))
                                        <img src="{{ $like['user']['avatar_url'] }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        {{ $like['user']['initials'] }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 truncate">{{ $like['user']['name'] }}</p>
                                    <p class="text-xs text-gray-500 truncate">
                                        {{ $like['user']['email'] ?? '' }}
                                        @if(!empty($like['user']['role']))
                                            <span class="text-gray-300">·</span> {{ $like['user']['role'] }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if(!empty($like['created_at_human']))
                                    <span class="hidden sm:inline text-[11px] font-medium text-gray-400">{{ $like['created_at_human'] }}</span>
                                @endif
                                <form action="{{ route('franchising.content.likes.destroy', $like['id']) }}" method="POST"
                                      onsubmit="return confirm('Remove this like?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-transparent text-gray-400 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-100 transition-all"
                                            title="Remove like">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Comments panel --}}
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden fa-review-enter fa-review-enter-delay-2">
            <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-500">
                        <i class="fas fa-comments"></i>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Comments</h2>
                        <p class="text-xs text-gray-500">Moderate public discussion on this content</p>
                    </div>
                </div>
                <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-600">
                    {{ $comments->count() }}
                </span>
            </div>

            @if($comments->isEmpty())
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-50 text-gray-300">
                        <i class="far fa-comment text-xl"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-700">No comments yet</p>
                    <p class="text-xs text-gray-400 mt-1">When people comment, you can review and remove them here.</p>
                </div>
            @else
                <ul class="divide-y divide-gray-50 max-h-[560px] overflow-y-auto">
                    @foreach($comments as $comment)
                        <li class="fa-engage-row px-5 sm:px-6 py-4">
                            <div class="flex items-start gap-3">
                                <div class="h-10 w-10 rounded-xl overflow-hidden bg-gradient-to-br from-sky-50 to-emerald-50 flex items-center justify-center text-sky-700 text-xs font-extrabold shrink-0 ring-1 ring-sky-100/80">
                                    @if(!empty($comment['user']['avatar_url']))
                                        <img src="{{ $comment['user']['avatar_url'] }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        {{ $comment['user']['initials'] }}
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-gray-900 truncate">{{ $comment['user']['name'] }}</p>
                                            <p class="text-xs text-gray-500 truncate">
                                                {{ $comment['user']['email'] ?? '' }}
                                                @if(!empty($comment['user']['role']))
                                                    <span class="text-gray-300">·</span> {{ $comment['user']['role'] }}
                                                @endif
                                                @if(!empty($comment['created_at_human']))
                                                    <span class="text-gray-300">·</span> {{ $comment['created_at_human'] }}
                                                @endif
                                            </p>
                                        </div>
                                        @if(!empty($comment['can_delete']))
                                            <form action="{{ route('franchising.content.comments.destroy', $comment['id']) }}" method="POST"
                                                  onsubmit="return confirm('Delete this comment?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 rounded-xl border border-transparent px-2.5 py-1.5 text-xs font-bold text-gray-400 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-100 transition-all">
                                                    <i class="fas fa-trash-alt"></i>
                                                    <span class="hidden sm:inline">Delete</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                    <div class="mt-2.5 rounded-xl bg-gray-50 border border-gray-100 px-3.5 py-3 text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">
                                        {{ $comment['body'] }}
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Sidebar --}}
    <aside class="xl:col-span-4 space-y-6 fa-review-enter fa-review-enter-delay-3">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden sticky top-24">
            <div class="px-5 py-4 border-b border-gray-100 bg-gradient-to-r from-emerald-50/80 to-white">
                <h2 class="text-sm font-extrabold text-gray-900 tracking-tight">Review actions</h2>
                <p class="text-xs text-gray-500 mt-0.5">Approve, reject, or return to the queue</p>
            </div>
            <div class="p-5 space-y-3">
                <a href="{{ route('franchisingAdmin.content.edit', $content) }}"
                   class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-sm px-4 py-3 transition-all">
                    <i class="fas fa-edit"></i>
                    Edit content / ad
                </a>
                <form action="{{ route('franchisingAdmin.content.destroy', $content) }}" method="POST"
                      onsubmit="return confirm('Delete this content permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-sm px-4 py-3 transition-all">
                        <i class="fas fa-trash"></i>
                        Delete content / ad
                    </button>
                </form>

                @if($content->status === 'pending')
                    <form action="{{ route('franchising.content.approve', $content) }}" method="POST"
                          onsubmit="return confirm('Approve this content?');">
                        @csrf
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-4 py-3 shadow-sm shadow-emerald-200 transition-all">
                            <i class="fas fa-check"></i>
                            Approve content
                        </button>
                    </form>

                    <form action="{{ route('franchising.content.reject', $content) }}" method="POST" class="space-y-2"
                          onsubmit="return confirm('Reject this content?');">
                        @csrf
                        <label for="rejection_reason" class="block text-xs font-bold uppercase tracking-wider text-gray-400">
                            Rejection reason
                        </label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="3" required maxlength="500"
                                  placeholder="Explain why this is being rejected…"
                                  class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-rose-300 focus:bg-white focus:ring-2 focus:ring-rose-100 outline-none transition"></textarea>
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm px-4 py-3 shadow-sm shadow-rose-200 transition-all">
                            <i class="fas fa-times"></i>
                            Reject content
                        </button>
                    </form>
                @elseif($content->status === 'approved')
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3.5">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                <i class="fas fa-check"></i>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-emerald-800">Already approved</p>
                                <p class="text-xs text-emerald-700/80 mt-0.5">{{ $content->updated_at->format('M j, Y') }}</p>
                            </div>
                        </div>
                    </div>
                @elseif($content->status === 'rejected')
                    <div class="rounded-xl border border-rose-100 bg-rose-50 px-4 py-3.5">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-8 w-8 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                                <i class="fas fa-times"></i>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-rose-800">Rejected</p>
                                <p class="text-xs text-rose-700/80 mt-0.5">{{ $content->updated_at->format('M j, Y') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <a href="{{ route('franchisingAdmin.content.index') }}"
                   class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold text-sm px-4 py-2.5 transition-all">
                    <i class="fas fa-list text-gray-400"></i>
                    All submissions
                </a>
            </div>

            <div class="border-t border-gray-100 px-5 py-4 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-rose-50/70 border border-rose-100 px-3 py-3 text-center">
                    <p class="text-2xl font-extrabold text-rose-600">{{ $likesCount }}</p>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-400 mt-0.5">Likes</p>
                </div>
                <div class="rounded-xl bg-sky-50/70 border border-sky-100 px-3 py-3 text-center">
                    <p class="text-2xl font-extrabold text-sky-600">{{ $commentsCount }}</p>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-sky-400 mt-0.5">Comments</p>
                </div>
            </div>
        </div>
    </aside>
</div>
@endsection
