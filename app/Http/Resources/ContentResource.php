<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ContentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request)
    {
        $category = $this->category;
        $categoryName = null;
        if (is_object($category) && isset($category->name)) {
            $categoryName = $category->name;
        } elseif (is_string($category) && $category !== '') {
            $categoryName = $category;
        }

        $fileUrl = $this->file_path
            ? \App\Support\FilePreview::storageUrl($this->file_path)
            : null;
        $fileType = strtolower((string) ($this->file_type
            ?: ($this->file_path ? pathinfo((string) $this->file_path, PATHINFO_EXTENSION) : '')));
        $fileType = $fileType !== '' ? $fileType : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->body ?? $this->description,
            'body' => $this->body,
            'type' => $this->type,

            'category' => is_string($category) ? $category : ($categoryName ?? 'general'),
            'category_id' => $this->category_id ?? null,
            'category_name' => $categoryName,

            'status' => $this->status,
            'viewable_by' => $this->audienceRoles(),
            'price' => $this->price ?? null,
            'contact_info' => $this->contact_info ?? null,

            'image_url' => $this->type === 'image' ? $fileUrl : ($this->first_image ?: null),
            'file_url' => $fileUrl,
            'file_type' => $fileType,
            'file_name' => $this->file_path ? basename((string) $this->file_path) : null,
            'mime_type' => $this->file_path
                ? \App\Support\FilePreview::mime((string) $this->file_path, '')
                : null,
            'kind' => $this->type ?: ($this->file_path
                ? \App\Support\FilePreview::kind((string) $this->file_path, '')
                : null),
            'video_url' => $this->type === 'video'
                ? ($this->video_url ?: $fileUrl)
                : null,

            'images' => !empty($this->images)
                ? array_map(
                    fn ($img) => \App\Support\FilePreview::storageUrl($img),
                    (array) $this->images
                )
                : ($fileUrl && $this->type === 'image' ? [$fileUrl] : []),

            'view_count' => $this->view_count ?? 0,
            'likes_count' => $this->likes_count ?? 0,
            'comments_count' => $this->comments_count ?? 0,
            'reposts_count' => (int) ($this->reposts_count ?? ($this->relationLoaded('reposts') ? $this->reposts->count() : 0)),
            'is_liked' => (bool) ($this->is_liked ?? false),
            'is_reposted' => (bool) ($this->is_reposted ?? (
                $request->user() && $this->relationLoaded('repostedByUsers')
                    ? $this->repostedByUsers->contains('id', $request->user()->id)
                    : false
            )),
            'reposted_at' => $this->when(
                isset($this->pivot) && isset($this->pivot->reposted_at),
                fn () => optional($this->pivot->reposted_at)->toISOString()
                    ?? (is_string($this->pivot->reposted_at) ? $this->pivot->reposted_at : null)
            ),
            'is_repost' => isset($this->pivot) && isset($this->pivot->reposted_at),

            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
            'created_at_formatted' => optional($this->created_at)->format('M d, Y'),
            'created_at_diff' => optional($this->created_at)->diffForHumans(),

            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn () => optional($this->creator)->name),
            'posted_by' => $this->when(
                $this->relationLoaded('creator') && $this->creator,
                fn () => (new PosterResource($this->creator))->resolve()
            ),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? new UserResource($this->creator) : null),
            'user' => $this->whenLoaded('user', fn () => $this->user ? new UserResource($this->user) : null),

            'stats' => [
                'view_count' => $this->view_count ?? 0,
                'save_count' => $this->saved_count ?? 0,
                'likes_count' => $this->likes_count ?? 0,
                'comments_count' => $this->comments_count ?? 0,
                'reposts_count' => $this->reposts_count ?? 0,
            ],

            'is_saved' => $request->user()
                ? ($this->relationLoaded('savedByUsers')
                    ? $this->savedByUsers->contains('id', $request->user()->id)
                    : $this->savedByUsers()->where('users.id', $request->user()->id)->exists())
                : false,

            'is_owner' => $request->user()
                ? (int) $this->created_by === (int) $request->user()->id
                : false,
        ];
    }
}
