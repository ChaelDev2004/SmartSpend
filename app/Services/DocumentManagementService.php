<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentDownload;
use App\Models\DocumentView;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentManagementService
{
    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'csv',
        'txt', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif', 'odt', 'ods',
    ];

    public const MAX_FILE_KB = 51200; // 50MB

    public static function mimeRule(): string
    {
        return 'mimes:' . implode(',', self::ALLOWED_EXTENSIONS) . '|max:' . self::MAX_FILE_KB;
    }

    public static function acceptAttribute(): string
    {
        return '.' . implode(',.', self::ALLOWED_EXTENSIONS);
    }

    public static function allowedFormatsLabel(): string
    {
        return 'PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, CSV, TXT, ZIP, RAR, JPG, PNG, GIF, ODT, ODS';
    }

    public static function allowedRoles(): array
    {
        return [
            'admin',
            'super_admin',
            'sub_admin',
            'secretary',
            'instructor_admin',
            'cbma_student',
            'guest',
            'working',
            'non_working',
            'all',
        ];
    }

    public function store(array $validated, UploadedFile $file, int $uploaderId, Request $request): Document
    {
        $stored = $this->storeFile($file);

        $document = Document::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'file_path' => $stored['path'],
            'file_name' => $stored['original_name'],
            'file_type' => $stored['extension'],
            'file_size' => $stored['size'],
            'uploaded_by' => $uploaderId,
            'viewable_by' => array_values(array_unique($validated['viewable_by'])),
            'is_published' => $request->boolean('is_published', true),
            'is_featured' => $request->boolean('is_featured', false),
            'requires_login' => $request->boolean('requires_login', false),
            'password' => !empty($validated['password']) ? Hash::make($validated['password']) : null,
            'expires_at' => $validated['expires_at'] ?? null,
            'view_count' => 0,
            'download_count' => 0,
        ]);

        NotificationService::notifyDocumentUploaded($document);

        return $document;
    }

    public function update(Document $document, array $validated, Request $request, ?UploadedFile $file = null): Document
    {
        if ($file) {
            $this->deleteStoredFile($document->file_path);
            $stored = $this->storeFile($file);
            $validated['file_path'] = $stored['path'];
            $validated['file_name'] = $stored['original_name'];
            $validated['file_type'] = $stored['extension'];
            $validated['file_size'] = $stored['size'];
        }

        if ($request->boolean('remove_password')) {
            $validated['password'] = null;
        } elseif (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['viewable_by'] = array_values(array_unique($validated['viewable_by']));
        $validated['is_published'] = $request->boolean('is_published');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['requires_login'] = $request->boolean('requires_login');
        $validated['expires_at'] = $validated['expires_at'] ?? null;

        unset($validated['file'], $validated['remove_password']);

        $document->update($validated);

        return $document->fresh();
    }

    public function delete(Document $document): void
    {
        $this->deleteStoredFile($document->file_path);
        $document->delete();
    }

    public function download(Document $document, ?int $userId = null): StreamedResponse
    {
        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        $document->increment('download_count');

        DocumentDownload::create([
            'document_id' => $document->id,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    public function viewInline(Document $document, ?int $userId = null)
    {
        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        $document->increment('view_count');

        DocumentView::create([
            'document_id' => $document->id,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'txt' => 'text/plain',
            'csv' => 'text/csv',
        ];

        if (isset($contentTypes[$document->file_type])) {
            $file = Storage::disk('public')->get($document->file_path);

            return response($file, 200)
                ->header('Content-Type', $contentTypes[$document->file_type])
                ->header('Content-Disposition', 'inline; filename="' . $document->file_name . '"');
        }

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    private function storeFile(UploadedFile $file): array
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $fileName = time() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
        $path = $file->storeAs('documents', $fileName, 'public');

        return [
            'path' => $path,
            'original_name' => $originalName,
            'extension' => $extension,
            'size' => $file->getSize(),
        ];
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
