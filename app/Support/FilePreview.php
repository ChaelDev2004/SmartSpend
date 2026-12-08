<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FilePreview
{
    public static function kind(string $name, string $mime = ''): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = strtolower($mime);

        if (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'heic', 'heif'], true)) {
            return 'image';
        }
        if ($mime === 'application/pdf' || $ext === 'pdf') {
            return 'pdf';
        }
        if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'webm', 'ogv', 'mov', 'm4v'], true)) {
            return 'video';
        }
        if (str_starts_with($mime, 'audio/') || in_array($ext, ['mp3', 'wav', 'ogg', 'aac', 'm4a', 'flac'], true)) {
            return 'audio';
        }
        if (in_array($ext, ['doc', 'docx'], true) || str_contains($mime, 'word') || str_contains($mime, 'msword')) {
            return 'word';
        }
        if (in_array($ext, ['xls', 'xlsx', 'csv'], true) || str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet') || $mime === 'text/csv') {
            return 'sheet';
        }
        if (in_array($ext, ['ppt', 'pptx'], true) || str_contains($mime, 'powerpoint') || str_contains($mime, 'presentation')) {
            return 'slides';
        }
        if ($ext === 'zip' || $mime === 'application/zip') {
            return 'archive';
        }
        if (str_starts_with($mime, 'text/') || in_array($ext, ['txt', 'json', 'xml', 'md', 'log', 'html', 'css', 'js'], true)) {
            return 'text';
        }

        return 'other';
    }

    public static function meta(string $kind): array
    {
        return match ($kind) {
            'image' => ['label' => 'Image', 'icon' => 'ri-image-line', 'fa' => 'fas fa-image'],
            'pdf' => ['label' => 'PDF', 'icon' => 'ri-file-pdf-line', 'fa' => 'fas fa-file-pdf'],
            'video' => ['label' => 'Video', 'icon' => 'ri-video-line', 'fa' => 'fas fa-video'],
            'audio' => ['label' => 'Audio', 'icon' => 'ri-music-2-line', 'fa' => 'fas fa-music'],
            'text' => ['label' => 'Text', 'icon' => 'ri-file-text-line', 'fa' => 'fas fa-file-alt'],
            'word' => ['label' => 'Word', 'icon' => 'ri-file-word-line', 'fa' => 'fas fa-file-word'],
            'sheet' => ['label' => 'Spreadsheet', 'icon' => 'ri-file-excel-line', 'fa' => 'fas fa-file-excel'],
            'slides' => ['label' => 'Slides', 'icon' => 'ri-slideshow-line', 'fa' => 'fas fa-file-powerpoint'],
            'archive' => ['label' => 'Archive', 'icon' => 'ri-folder-zip-line', 'fa' => 'fas fa-file-archive'],
            default => ['label' => 'File', 'icon' => 'ri-attachment-2', 'fa' => 'fas fa-paperclip'],
        };
    }

    public static function extensionFrom(?string ...$candidates): ?string
    {
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }

            $ext = strtolower((string) pathinfo($candidate, PATHINFO_EXTENSION));
            if ($ext !== '') {
                return $ext;
            }
        }

        return null;
    }

    /**
     * Normalize stored upload metadata for API clients (students/members).
     *
     * @param  array<string, mixed>  $file
     * @return array<string, mixed>
     */
    public static function attachmentPayload(array $file, ?string $downloadUrl = null): array
    {
        $name = (string) ($file['original_name'] ?? $file['name'] ?? 'File');
        $path = (string) ($file['path'] ?? $file['file_path'] ?? '');
        $mime = trim((string) ($file['mime_type'] ?? $file['type'] ?? ''));
        $ext = strtolower(trim((string) ($file['file_type'] ?? $file['extension'] ?? '')));
        if ($ext === '') {
            $ext = (string) (static::extensionFrom($name, $path) ?? '');
        }

        $kindSource = $name !== '' && $name !== 'File' ? $name : ($path !== '' ? $path : $name);
        $kind = static::kind($kindSource, $mime);
        $meta = static::meta($kind);

        if ($mime === '' && ($name !== '' || $path !== '')) {
            $mime = static::mime($path !== '' ? $path : $name, $mime);
        }

        $payload = [
            'id' => $file['id'] ?? null,
            'original_name' => $name,
            'file_name' => $name,
            'type' => $mime !== '' ? $mime : null,
            'mime_type' => $mime !== '' ? $mime : null,
            'file_type' => $ext !== '' ? $ext : null,
            'kind' => $kind,
            'label' => $meta['label'],
            'category' => $file['category'] ?? $kind,
            // Stored uploads keep `size` in KB; expose explicit units too.
            'size' => $file['size'] ?? null,
            'size_kb' => is_numeric($file['size'] ?? null) ? (float) $file['size'] : null,
            'size_bytes' => is_numeric($file['size'] ?? null) ? (int) round(((float) $file['size']) * 1024) : null,
        ];

        if ($downloadUrl !== null) {
            $payload['download_url'] = $downloadUrl;
        }

        if (array_key_exists('file_url', $file)) {
            $payload['file_url'] = $file['file_url'];
        }

        return $payload;
    }

    /**
     * Attachment metadata plus URLs a viewer can open or download.
     *
     * @param  array<string, mixed>  $file
     * @return array<string, mixed>
     */
    public static function attachmentWithAccess(array $file, ?string $downloadUrl = null): array
    {
        $payload = static::attachmentPayload($file, $downloadUrl);
        $path = (string) ($file['path'] ?? $file['file_path'] ?? '');
        $media = $path !== '' ? static::storageUrl($path) : '';
        $fileUrl = $media !== '' ? url($media) : $downloadUrl;
        $preview = $downloadUrl ? $downloadUrl.'?inline=1' : $fileUrl;

        $payload['file_url'] = $fileUrl;
        $payload['media_url'] = $fileUrl;
        $payload['view_url'] = $preview;
        $payload['preview_url'] = $preview;
        $payload['can_preview'] = in_array($payload['kind'] ?? '', ['image', 'pdf', 'video', 'audio', 'text'], true);

        return $payload;
    }

    public static function item(array $file): array
    {
        $name = (string) ($file['name'] ?? 'File');
        $type = (string) ($file['type'] ?? '');
        $kind = (string) ($file['kind'] ?? static::kind($name, $type));
        $meta = static::meta($kind);
        $view = (string) ($file['view'] ?? '');
        $download = (string) ($file['download'] ?? $view);

        return [
            'name' => $name,
            'type' => $type !== '' ? $type : static::mime($name, $type),
            'file_type' => static::extensionFrom($name, (string) ($file['path'] ?? '')),
            'kind' => $kind,
            'label' => $meta['label'],
            'icon' => $meta['icon'],
            'fa' => $meta['fa'],
            'view' => $view,
            'download' => $download,
        ];
    }

    public static function items(iterable $files): array
    {
        $seen = [];
        $out = [];

        foreach ($files as $file) {
            if ($file === null) {
                continue;
            }

            $item = static::item((array) $file);
            $key = $item['view'] !== '' ? $item['view'] : $item['name'];
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $item;
        }

        return $out;
    }

    public static function storageUrl(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        // Already an absolute URL — leave as-is.
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Normalize older /storage/... or storage/... links to /media/...
        if (str_starts_with($path, '/storage/')) {
            return '/media/'.ltrim(substr($path, strlen('/storage/')), '/');
        }
        if (str_starts_with($path, '/media/')) {
            return $path;
        }
        if (str_starts_with($path, 'storage/')) {
            return '/media/'.substr($path, strlen('storage/'));
        }
        if (str_starts_with($path, 'media/')) {
            return '/'.$path;
        }

        // Served by StorageFileController (does not depend on public/storage symlink).
        return '/media/'.ltrim($path, '/');
    }

    public static function storagePath(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        foreach (['/storage/', '/media/', 'storage/', 'media/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return ltrim(substr($path, strlen($prefix)), '/');
            }
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $parsed = parse_url($path, PHP_URL_PATH) ?: '';
            return static::storagePath($parsed);
        }

        return ltrim($path, '/');
    }

    public static function exists(?string $path): bool
    {
        if (str_starts_with((string) $path, 'http://') || str_starts_with((string) $path, 'https://')) {
            return true;
        }

        return static::resolvePublicPath($path) !== null;
    }

    /**
     * Resolve a public-disk relative path, trying common upload folders when
     * the DB value is a bare filename or an older folder layout.
     */
    public static function resolvePublicPath(?string $path): ?string
    {
        $relative = static::storagePath($path);
        if ($relative === '') {
            return null;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($relative)) {
            return $relative;
        }

        $base = basename($relative);
        if ($base === '' || $base === '.' || $base === '..') {
            return null;
        }

        $candidates = [
            $base,
            'contents/'.$base,
            'contents/videos/'.$base,
            'content/attachments/'.$base,
            'content/featured-images/'.$base,
            'events/'.$base,
            'events/payment_qr/'.$base,
            'documents/'.$base,
            'profiles/'.$base,
            'profile_images/'.$base,
            'chat/files/'.$base,
            'chat/uploads/'.$base,
            'submission_attachments/'.$base,
            'activity_attachments/files/'.$base,
            'activity_attachments/images/'.$base,
            'activity_submissions/files/'.$base,
            'activity_submissions/images/'.$base,
            'activity_submissions/attachments/'.$base,
        ];

        // Also try keeping the first folder segment when only the leaf moved.
        if (str_contains($relative, '/')) {
            $dir = dirname($relative);
            $candidates[] = $dir.'/'.$base;
        }

        foreach (array_unique($candidates) as $candidate) {
            if ($candidate !== $relative && $disk->exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public static function fromStorage(?string $path, ?string $name = null, ?string $type = null, ?string $view = null, ?string $download = null): ?array
    {
        $path = is_string($path) ? trim($path) : '';
        if ($path === '') {
            return null;
        }

        $url = $view ?: static::storageUrl($path);

        return static::item([
            'name' => $name ?: basename(static::storagePath($path) ?: $path),
            'type' => $type ?: '',
            'view' => $url,
            'download' => $download ?: $url,
        ]);
    }

    public static function fromImages($images): array
    {
        if (is_string($images)) {
            $images = json_decode($images, true);
        }

        $files = [];
        foreach ((is_iterable($images) ? $images : []) as $image) {
            $path = is_array($image)
                ? ($image['path'] ?? $image['file_path'] ?? $image['url'] ?? null)
                : $image;
            $item = static::fromStorage($path);
            if ($item) {
                $files[] = $item;
            }
        }

        return $files;
    }

    public static function videoEmbed(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $match)) {
            return [
                'provider' => 'youtube',
                'src' => 'https://www.youtube.com/embed/'.$match[1],
                'url' => $url,
            ];
        }

        if (preg_match('/(?:vimeo\.com\/)(\d+)/i', $url, $match)) {
            return [
                'provider' => 'vimeo',
                'src' => 'https://player.vimeo.com/video/'.$match[1],
                'url' => $url,
            ];
        }

        return [
            'provider' => 'link',
            'src' => null,
            'url' => $url,
        ];
    }

    public static function mime(string $pathOrName, ?string $hint = null): string
    {
        $hint = strtolower(trim((string) $hint));
        if (str_contains($hint, '/') && $hint !== 'application/octet-stream') {
            return $hint;
        }

        $ext = strtolower(pathinfo($pathOrName, PATHINFO_EXTENSION));
        if ($ext === '' && preg_match('/^[a-z0-9]+$/', $hint)) {
            // A bare extension such as "png" was stored as the file type.
            $ext = $hint;
        }
        $map = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
            'bmp' => 'image/bmp', 'heic' => 'image/heic',
            'pdf' => 'application/pdf',
            'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
            'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'm4a' => 'audio/mp4',
            'txt' => 'text/plain', 'csv' => 'text/csv', 'json' => 'application/json',
            'xml' => 'application/xml', 'md' => 'text/markdown',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'zip' => 'application/zip',
        ];

        if (isset($map[$ext])) {
            return $map[$ext];
        }

        if ($pathOrName && Storage::disk('public')->exists($pathOrName)) {
            return Storage::disk('public')->mimeType($pathOrName) ?: 'application/octet-stream';
        }

        return 'application/octet-stream';
    }

    public static function findAttachment($attachments, $attachmentId): ?array
    {
        $items = collect($attachments ?? []);
        $found = $items->first(function ($item) use ($attachmentId) {
            return is_array($item) && (string) ($item['id'] ?? '') === (string) $attachmentId;
        });

        if ($found) {
            return $found;
        }

        if (ctype_digit((string) $attachmentId)) {
            $item = $items->get((int) $attachmentId);
            return is_array($item) ? $item : null;
        }

        return null;
    }

    public static function respond(Request $request, string $path, string $name, ?string $mime = null, bool $inline = false)
    {
        $resolved = static::resolvePublicPath($path);
        if ($resolved === null) {
            abort(404, 'File not found.');
        }

        $mime = static::mime($name ?: $resolved, $mime);
        $safeName = str_replace(['"', "\r", "\n"], '', $name);

        if ($inline || $request->boolean('inline') || $request->query('inline')) {
            return response()->file(Storage::disk('public')->path($resolved), [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            ]);
        }

        return Storage::disk('public')->download($resolved, $safeName);
    }
}
