@php
    use App\Support\FilePreview;

    $previewFiles = [];
    $seenPaths = [];

    $pushFile = function (array $item, ?string $path = null) use (&$previewFiles, &$seenPaths) {
        $pathKey = $path ? ltrim(str_replace('\\', '/', $path), '/') : null;
        if ($pathKey && isset($seenPaths[$pathKey])) {
            return;
        }
        if ($pathKey) {
            $seenPaths[$pathKey] = true;
        }
        $previewFiles[] = $item;
    };

    if ($submission->file_path) {
        $pushFile(FilePreview::item([
            'name' => $submission->original_filename ?: basename($submission->file_path),
            'type' => $submission->file_type ?? '',
            'view' => route('instructor.activities.download-submission', $submission->id, false).'?inline=1',
            'download' => route('instructor.activities.download-submission', $submission->id, false),
        ]), $submission->file_path);
    }

    if ($submission->image_path) {
        $pushFile(FilePreview::item([
            'name' => basename($submission->image_path),
            'type' => 'image/jpeg',
            'kind' => 'image',
            'view' => route('instructor.activities.download-submission', $submission->id, false).'?inline=1&part=image',
            'download' => route('instructor.activities.download-submission', $submission->id, false).'?part=image',
        ]), $submission->image_path);
    }

    foreach ((is_array($submission->attachments) ? $submission->attachments : []) as $index => $attachment) {
        if (!is_array($attachment)) {
            continue;
        }

        $path = $attachment['path'] ?? null;
        if (!$path) {
            continue;
        }

        $id = (string) ($attachment['id'] ?? $index);
        $name = $attachment['original_name'] ?? ('Attachment '.($index + 1));
        $type = $attachment['type'] ?? '';
        $downloadUrl = route('instructor.activities.download-submission-attachment', [
            $activity->id,
            $submission->id,
            $id,
        ], false);

        $pushFile(FilePreview::item([
            'name' => $name,
            'type' => $type,
            'view' => $downloadUrl.'?inline=1',
            'download' => $downloadUrl,
        ]), $path);
    }

    $previewFiles = FilePreview::items($previewFiles);
    $imageFiles = collect($previewFiles)->filter(fn ($f) => ($f['kind'] ?? '') === 'image')->values();
@endphp

@if(count($previewFiles))
    <div class="ia-label" style="margin-top:14px;">Submitted files</div>
    <x-content-viewer
        :files="$previewFiles"
        heading=""
        layout="stage"
        class="instructor-submission-preview"
    />

    @if($imageFiles->count() > 1)
        <div class="isp-thumbs" aria-label="Image previews">
            @foreach($imageFiles as $file)
                <a class="isp-thumb" href="{{ $file['view'] }}" target="_blank" rel="noopener" title="{{ $file['name'] }}">
                    <img src="{{ $file['view'] }}" alt="{{ $file['name'] }}" loading="lazy">
                    <span>{{ $file['name'] }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @once
    <style>
        .instructor-submission-preview { margin-top: 10px; }
        .instructor-submission-preview .cv-head { display: none; }
        .isp-thumbs {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 10px;
            margin-top: 12px;
        }
        .isp-thumb {
            position: relative;
            display: block;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--line, #e2e8f0);
            background: #0b1714;
            aspect-ratio: 1;
            text-decoration: none;
            color: #fff;
        }
        .isp-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .isp-thumb span {
            position: absolute;
            left: 0; right: 0; bottom: 0;
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 700;
            background: linear-gradient(transparent, rgba(0,0,0,.72));
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .isp-thumb:hover { outline: 2px solid var(--accent, #0e7c6b); outline-offset: 2px; }
    </style>
    @endonce
@else
    <div class="ia-label" style="margin-top:14px;">Submitted files</div>
    <div class="ia-work" style="color:var(--muted);">No files were attached to this submission.</div>
@endif
