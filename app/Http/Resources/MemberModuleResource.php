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
        $viewerId = $request->user()?->id;
        $isMine = $viewerId !== null && (int) $this->created_by === (int) $viewerId;

        return [
            'id' => $this->id,
            // The id guest routes take: /api/member/modules/{guest_feed_id}.
            'guest_feed_id' => $this->id,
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
            'thumbnail' => $this->thumbnail($attachments),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => optional($this->creator)->name),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'initials' => $this->creator->initials,
                'avatar_url' => $this->creator->hasCustomAvatar() ? url($this->creator->avatar_url) : null,
            ] : null),
            'is_mine' => $isMine,
            'posted_by_label' => $isMine
                ? 'Posted by you'
                : ($this->relationLoaded('creator') && $this->creator ? $this->creator->name : 'Instructor'),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
            'created_at_formatted' => optional($this->created_at)->format('M d, Y'),
            'created_at_diff' => optional($this->created_at)->diffForHumans(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    /**
     * Thumbnail for a module card: first image attachment, else a YouTube
     * still, else a file tile (kind + extension) the client draws itself.
     *
     * @param  array<int, array<string, mixed>>  $attachments
     * @return array<string, mixed>
     */
    private function thumbnail(array $attachments): array
    {
        $image = collect($attachments)->firstWhere('kind', 'image');
        if ($image) {
            return [
                'type' => 'image',
                'url' => $image['file_url'] ?? null,
                'preview_url' => $image['preview_url'] ?? null,
                'is_video' => false,
            ];
        }

        $video = FilePreview::videoEmbed($this->video_url);
        if (($video['provider'] ?? null) === 'youtube') {
            $id = basename((string) $video['src']);

            return [
                'type' => 'image',
                'url' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
                'preview_url' => null,
                'is_video' => true,
            ];
        }

        $primary = $attachments[0] ?? null;
        if ($primary) {
            return [
                'type' => 'file',
                'kind' => $primary['kind'] ?? 'other',
                'extension' => strtoupper((string) ($primary['file_type'] ?? '')) ?: null,
                'file_name' => $primary['original_name'] ?? null,
            ];
        }

        return ['type' => 'none'];
    }

    /**
     * API path prefix that served this request, e.g. "guest", "member" or
     * "instructor/guest", so attachment links point back at the same feed.
     */
    private function routePrefix($request): string
    {
        $uri = (string) ($request->route()?->uri() ?? '');
        $uri = preg_replace('#^api/#', '', $uri);
        $pos = strpos($uri, '/modules');

        if ($pos !== false && $pos > 0) {
            return trim(substr($uri, 0, $pos), '/');
        }

        $segment = trim((string) $request->segment(2), '/');

        return $segment !== '' ? $segment : 'member';
    }

    private function attachmentList($request): array
    {
        $prefix = $this->routePrefix($request);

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
