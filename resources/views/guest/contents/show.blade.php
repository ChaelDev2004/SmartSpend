@extends('layouts.guest')

@section('title', $content->title)

@section('content')
<a href="{{ route('guest.contents.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700 mb-6">
    <i class="fas fa-arrow-left"></i> All content
</a>

<article class="rounded-2xl border border-gray-100 bg-white shadow-sm overflow-hidden">
    <div class="px-6 sm:px-8 pt-7 pb-5 border-b border-gray-100 bg-gradient-to-br from-emerald-50 via-white to-teal-50">
        <p class="text-xs font-bold uppercase tracking-wider text-emerald-600 mb-2">{{ $content->category ?? $content->type ?? 'Post' }}</p>
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">{{ $content->title }}</h1>
        <p class="text-sm text-gray-500 mt-2">{{ optional($content->created_at)->format('M j, Y') }}</p>
    </div>
    <div class="px-6 sm:px-8 py-6 space-y-8">
        <div class="prose prose-sm max-w-none text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $content->description ?? $content->body ?? $content->content ?? '' }}</div>

        @php
            $previewFiles = \App\Support\FilePreview::items(array_merge(
                array_filter([\App\Support\FilePreview::fromStorage($content->file_path)]),
                array_filter([\App\Support\FilePreview::fromStorage($content->image_path ?? null)]),
                \App\Support\FilePreview::fromImages($content->images ?? [])
            ));
        @endphp
        @if(count($previewFiles) || ($content->video_url ?? null))
            <section>
                <x-content-viewer
                    :files="$previewFiles"
                    :video-url="$content->video_url ?? null"
                    heading="Media preview"
                />
            </section>
        @endif

        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Engagement</h2>
            <x-content-engagement :content="$content" />
        </section>
    </div>
</article>
@endsection
