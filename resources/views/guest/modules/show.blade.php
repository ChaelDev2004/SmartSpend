@extends('layouts.guest')

@section('title', $module->title)

@section('content')
<a href="{{ route('guest.modules.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700 mb-6">
    ← Back to modules
</a>

<div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
    <p class="text-xs font-bold uppercase tracking-wider text-violet-600 mb-2">
        {{ $module->class_module_id ? 'Instructor module' : 'Module' }}
    </p>
    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">{{ $module->title }}</h1>
    @if($module->creator)
        <p class="text-sm text-gray-500 mt-2">Shared by {{ $module->creator->name }}</p>
    @endif

    @if($module->description)
        <div class="mt-5 text-gray-700 whitespace-pre-wrap leading-relaxed">{{ $module->description }}</div>
    @endif

    @if($attachments->isNotEmpty())
        <h2 class="mt-8 mb-3 text-sm font-extrabold uppercase tracking-wider text-gray-500">Attachments</h2>
        <div class="space-y-3">
            @foreach($attachments as $file)
                @php
                    $fileName = $file['original_name'] ?? 'File';
                    $kind = \App\Support\FilePreview::kind($fileName, $file['type'] ?? $file['mime_type'] ?? '');
                    $label = \App\Support\FilePreview::meta($kind)['label'];
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 px-4 py-3">
                    <div>
                        <p class="font-bold text-gray-900">{{ $fileName }}</p>
                        <p class="text-xs text-gray-500">{{ $label }}</p>
                    </div>
                    <div class="flex gap-3 text-sm font-bold">
                        <a class="text-emerald-700 hover:text-emerald-800" target="_blank" rel="noopener"
                           href="{{ route('guest.modules.download-attachment', [$module, $file['id']]) }}?inline=1">View</a>
                        <a class="text-emerald-700 hover:text-emerald-800"
                           href="{{ route('guest.modules.download-attachment', [$module, $file['id']]) }}">Download</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
