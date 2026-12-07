<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Support\FilePreview;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberModuleResource extends JsonResource
{
    public function toArray($request): array
    {
        $fileUrl = $this->file_url;
        $fileType = strtolower((string) ($this->file_type
            ?: ($this->file_path ? pathinfo((string) $this->file_path, PATHINFO_EXTENSION) : '')));
        $fileType = $fileType !== '' ? $fileType : null;
        $attachments = $this->attachmentList($request);

        return [
            'id' => $this->id,
            'class_module_id' => $this->class_module_id,
            'from_instructor' => (bool) $this->class_module_id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type,
            'viewable_by' => $this->targetRoles(),
            'audience_labels' => collect($this->targetRoles())
                ->map(fn ($role) => $role === 'all' ? 'All' : User::formatRoleLabel($role))
                ->values()
                ->all(),
            'is_published' => (bool) $this->is_published,
            'file_url' => $fileUrl ?: ($attachments[0]['file_url'] ?? null),
            'file_type' => $fileType,
            'file_name' => $this->file_path ? basename((string) $this->file_path) : ($attachments[0]['original_name'] ?? null),
            'mime_type' => $this->file_path
                ? FilePreview::mime((string) $this->file_path, '')
                : ($attachments[0]['mime_type'] ?? null),
            'kind' => $this->type ?: ($this->file_path
                ? FilePreview::kind((string) $this->file_path, '')
                : ($attachments[0]['kind'] ?? null)),
            'video_url' => $this->type === 'video'
                ? ($this->video_url ?: $fileUrl)
                : null,
            'image_url' => $this->type === 'image' ? ($fileUrl ?: ($attachments[0]['file_url'] ?? null)) : null,
            'attachments' => $attachments,
            'attachments_count' => count($attachments),
            'has_attachments' => count($attachments) > 0,
            'view_count' => (int) ($this->view_count ?? 0),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => optional($this->creator)->name),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
            'created_at_formatted' => optional($this->created_at)->format('M d, Y'),
            'created_at_diff' => optional($this->created_at)->diffForHumans(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function attachmentList($request): array
    {
        $prefix = trim((string) $request->segment(2), '/');
        if ($prefix === '') {
            $prefix = 'member';
        }

        $classModule = $this->classModule;
        if ($classModule && is_array($classModule->attachments) && $classModule->attachments !== []) {
            return collect($classModule->attachments)->map(function ($file) use ($prefix) {
                $file = (array) $file;
                $downloadUrl = isset($file['id'])
                    ? url("/api/{$prefix}/modules/{$this->id}/attachments/{$file['id']}/download")
                    : null;

                return FilePreview::attachmentWithAccess($file, $downloadUrl);
            })->values()->all();
        }

        if (! $this->file_path) {
            return [];
        }

        $downloadUrl = url("/api/{$prefix}/modules/{$this->id}/attachments/file/download");

        return [
            FilePreview::attachmentWithAccess([
                'id' => 'file',
                'original_name' => basename((string) $this->file_path),
                'path' => $this->file_path,
                'file_type' => $this->file_type,
            ], $downloadUrl),
        ];
    }
}
