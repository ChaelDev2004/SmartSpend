@extends('layouts.guest')

@section('title', 'Documents')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Documents</h1>
    <p class="text-gray-500 mt-1">Browse published documents. Like and comment when signed in.</p>
</div>

<form method="GET" class="mb-6 flex flex-wrap gap-3">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search documents…"
           class="flex-1 min-w-[180px] rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100">
    <button class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-4 py-2.5">Search</button>
</form>

@php $docs = $documents ?? collect(); @endphp
@if($docs->isEmpty())
    <div class="rounded-2xl border border-dashed border-gray-200 bg-white p-12 text-center text-gray-500">No documents found.</div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($docs as $document)
            <a href="{{ route('guest.documents.show', $document) }}"
               class="group rounded-2xl border border-gray-100 bg-white p-5 shadow-sm hover:shadow-md hover:border-emerald-100 transition-all">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-600 mb-2">{{ $document->category ?? ($document->file_type ?? 'File') }}</p>
                <h2 class="text-lg font-extrabold text-gray-900 group-hover:text-emerald-700 leading-snug">{{ $document->title }}</h2>
                <p class="text-sm text-gray-500 mt-2 line-clamp-2">{{ Str::limit(strip_tags($document->description ?? ''), 110) }}</p>
            </a>
        @endforeach
    </div>
    @if(method_exists($docs, 'links'))
        <div class="mt-8">{{ $docs->links() }}</div>
    @endif
@endif
@endsection
