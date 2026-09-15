@php
    $previewFiles = \App\Support\FilePreview::items(array_filter([
        $submission->file_path ? \App\Support\FilePreview::item([
            'name' => $submission->original_filename ?: basename($submission->file_path),
            'type' => $submission->file_type ?? '',
            'view' => route('instructor.activities.download-submission', $submission->id).'?inline=1',
            'download' => route('instructor.activities.download-submission', $submission->id),
        ]) : null,
        $submission->image_path ? \App\Support\FilePreview::item([
            'name' => basename($submission->image_path),
            'type' => 'image/jpeg',
            'kind' => 'image',
            'view' => route('instructor.activities.download-submission', $submission->id).'?inline=1&part=image',
            'download' => route('instructor.activities.download-submission', $submission->id).'?part=image',
        ]) : null,
    ]));

    foreach ((is_array($submission->attachments) ? $submission->attachments : []) as $index => $attachment) {
        $id = $attachment['id'] ?? $index;
        $previewFiles[] = \App\Support\FilePreview::item([
            'name' => $attachment['original_name'] ?? ('Attachment '.($index + 1)),
            'type' => $attachment['type'] ?? '',
            'view' => route('instructor.activities.download-submission-attachment', [$activity->id, $submission->id, $id]).'?inline=1',
            'download' => route('instructor.activities.download-submission-attachment', [$activity->id, $submission->id, $id]),
        ]);
    }
@endphp

<x-content-viewer :files="$previewFiles" heading="Files" layout="list" />
