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
    @php $poster = $card['poster']; @endphp
    <div class="mt-4 flex items-center gap-3">
        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-emerald-50 text-xs font-extrabold text-emerald-700">
            @if($poster['avatar'])
                <img src="{{ $poster['avatar'] }}" alt="" class="h-full w-full object-cover">
            @else
                {{ $poster['initials'] }}
            @endif
        </span>
        <div class="min-w-0 leading-tight">
            <p class="text-sm font-semibold text-gray-900 truncate">
                @if($card['is_mine'])
                    Posted by <span class="font-extrabold text-emerald-700">you</span>
                @else
                    {{ $poster['name'] }}
                @endif
            </p>
            <p class="mt-0.5 text-xs text-gray-500">
                {{ $module->created_at?->format('M j, Y') }}
                · {{ number_format((int) $module->view_count) }} {{ \Illuminate\Support\Str::plural('view', (int) $module->view_count) }}
            </p>
        </div>
    </div>

    @if($module->description)
        <div class="mt-5 text-gray-700 whitespace-pre-wrap leading-relaxed">{{ $module->description }}</div>
    @endif

    @if($attachments->isNotEmpty())
        @php
            $previewFiles = $attachments->reject(fn ($file) => !empty($file['missing']))->map(function ($file, $index) use ($module) {
                $url = route('guest.modules.download-attachment', [$module, $file['id'] ?? $index], false);

                return \App\Support\FilePreview::item([
                    'name' => $file['original_name'] ?? 'File',
                    'type' => $file['mime_type'] ?? $file['type'] ?? '',
                    'view' => $url.'?inline=1',
                    'download' => $url,
                ]);
            })->values()->all();
        @endphp

        @if(count($previewFiles))
            <div class="mt-8">
                <x-content-viewer :files="$previewFiles" heading="File viewer" layout="stage" />
            </div>
        @endif

        <h2 class="mt-8 mb-3 text-sm font-extrabold uppercase tracking-wider text-gray-500">Attachments</h2>
        <div class="space-y-3">
            @foreach($attachments as $file)
                @php
                    $fileName = $file['original_name'] ?? 'File';
                    $kind = \App\Support\FilePreview::kind($fileName, $file['type'] ?? $file['mime_type'] ?? '');
                    $label = \App\Support\FilePreview::meta($kind)['label'];
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-gray-900 break-all">{{ $fileName }}</p>
                        <p class="text-xs text-gray-500">{{ $label }}</p>
                    </div>
                    <div class="flex shrink-0 gap-3 text-sm font-bold">
                        @if(!empty($file['missing']))
                            <span class="text-xs font-bold text-rose-600">Unavailable</span>
                        @else
                            <a class="text-emerald-700 hover:text-emerald-800" target="_blank" rel="noopener"
                               href="{{ route('guest.modules.download-attachment', [$module, $file['id']]) }}?inline=1">View</a>
                            <a class="text-emerald-700 hover:text-emerald-800"
                               href="{{ route('guest.modules.download-attachment', [$module, $file['id']]) }}">Download</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
