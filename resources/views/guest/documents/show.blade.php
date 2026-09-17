@extends('layouts.guest')

@section('title', $document->title)

@section('content')
<a href="{{ route('guest.documents.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700 mb-6">
    <i class="fas fa-arrow-left"></i> All documents
</a>

@if(session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm font-semibold px-4 py-3">{{ session('success') }}</div>
@endif

<article class="rounded-3xl border border-gray-100 bg-white shadow-sm overflow-hidden">
    <div class="px-6 sm:px-8 pt-7 pb-6 border-b border-gray-100 bg-gradient-to-br from-amber-50 via-white to-orange-50">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="rounded-full bg-amber-100 text-amber-700 text-xs font-bold px-3 py-1">{{ $document->category ?? 'Document' }}</span>
            @if(!empty($document->file_type))
                <span class="rounded-full bg-white text-gray-600 text-xs font-semibold px-3 py-1 ring-1 ring-gray-200 uppercase">{{ $document->file_type }}</span>
            @endif
            @if($document->password)
                <span class="rounded-full bg-rose-50 text-rose-600 text-xs font-bold px-3 py-1"><i class="fas fa-lock mr-1"></i>Protected</span>
            @endif
        </div>
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">{{ $document->title }}</h1>
        @if(!empty($document->description))
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">{{ Str::limit(strip_tags($document->description), 200) }}</p>
        @endif
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('guest.documents.view', $document) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold px-4 py-2.5 shadow-sm transition">
                <i class="fas fa-eye"></i> View file
            </a>
            <a href="{{ route('guest.documents.download', $document) }}"
               class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-sm font-bold px-4 py-2.5 transition">
                <i class="fas fa-download"></i> Download
            </a>
        </div>
    </div>

    <div class="px-6 sm:px-8 py-6 space-y-8">
        @if(!empty($document->file_path))
            <section>
                <x-content-viewer
                    :files="[\App\Support\FilePreview::fromStorage(
                        $document->file_path,
                        $document->file_name,
                        $document->file_type,
                        route('guest.documents.view', $document),
                        route('guest.documents.download', $document)
                    )]"
                    heading="Document preview"
                />
            </section>
        @endif

        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Engagement</h2>
            <x-document-engagement :document="$document" />
        </section>

        @if(($relatedDocuments ?? collect())->isNotEmpty())
            <section>
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Related</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($relatedDocuments as $related)
                        <a href="{{ route('guest.documents.show', $related) }}"
                           class="rounded-xl border border-gray-100 hover:border-emerald-200 hover:bg-emerald-50/40 px-4 py-3 transition">
                            <p class="font-bold text-sm text-gray-900">{{ $related->title }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $related->category ?? 'Document' }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection
