<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberModuleResource extends JsonResource
{
    public function toArray($request): array
    {
        $fileUrl = $this->file_url;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type,
            'viewable_by' => $this->targetRoles(),
            'audience_labels' => collect($this->targetRoles())
                ->map(fn ($role) => $role === 'all' ? 'All' : User::formatRoleLabel($role))
                ->values()
                ->all(),
            'is_published' => (bool) $this->is_published,
            'file_url' => $fileUrl,
            'file_type' => $this->file_type
                ?: ($fileUrl ? strtolower((string) pathinfo((string) $this->file_path, PATHINFO_EXTENSION)) : null),
            'file_name' => $this->file_path ? basename((string) $this->file_path) : null,
            'video_url' => $this->type === 'video'
                ? ($this->video_url ?: $fileUrl)
                : null,
            'image_url' => $this->type === 'image' ? $fileUrl : null,
            'view_count' => (int) ($this->view_count ?? 0),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => optional($this->creator)->name),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
            'created_at_formatted' => optional($this->created_at)->format('M d, Y'),
            'created_at_diff' => optional($this->created_at)->diffForHumans(),
        ];
    }
}
