@extends('layouts.guest')

@section('title', 'Content')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Content</h1>
    <p class="text-gray-500 mt-1">Browse approved posts. Like and comment to engage.</p>
</div>

<form method="GET" class="mb-6 flex flex-wrap gap-3">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search content…"
           class="flex-1 min-w-[180px] rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100">
    <button class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-4 py-2.5">Search</button>
</form>

@if(($contents ?? collect())->isEmpty())
    <div class="rounded-2xl border border-dashed border-gray-200 bg-white p-12 text-center text-gray-500">No content found.</div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($contents as $content)
            <a href="{{ route('guest.contents.show', $content) }}"
               class="group rounded-2xl border border-gray-100 bg-white shadow-sm hover:shadow-md hover:border-emerald-100 transition-all overflow-hidden">
                @if($content->first_image)
                    <div class="aspect-[16/9] bg-gray-100 overflow-hidden">
                        <img src="{{ $content->first_image }}"
                             alt="{{ $content->title }}"
                             class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform"
                             loading="lazy">
                    </div>
                @endif
                <div class="p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-600 mb-2">{{ $content->category ?? $content->type ?? 'Post' }}</p>
                <h2 class="text-lg font-extrabold text-gray-900 group-hover:text-emerald-700 leading-snug">{{ $content->title }}</h2>
                <p class="text-sm text-gray-500 mt-2 line-clamp-2">{{ Str::limit(strip_tags($content->description ?? $content->body ?? ''), 110) }}</p>
                <p class="text-xs text-gray-400 mt-3">Posted by {{ $content->creator->name ?? 'Unknown' }}</p>
                </div>
            </a>
        @endforeach
    </div>
    @if(method_exists($contents, 'links'))
        <div class="mt-8">{{ $contents->links() }}</div>
    @endif
@endif
@endsection
