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
    return [
        'id' => $this->id,
        'title' => $this->title,
        'description' => $this->description,
        'type' => $this->type,

        'category' => $this->category,
        'category_id' => $this->category_id,
        'category_name' => optional($this->category)->name,

        'status' => $this->status,
        'price' => $this->price,
        'contact_info' => $this->contact_info,

        // ✅ FIXED IMAGE URL
        'image_url' => $this->file_path
            ? \App\Support\FilePreview::storageUrl($this->file_path)
            : null,

        // ✅ VIDEO URL (if type = video)
        'video_url' => $this->type === 'video' && $this->file_path
            ? \App\Support\FilePreview::storageUrl($this->file_path)
            : null,

        // ✅ MULTIPLE IMAGES SUPPORT
        'images' => $this->images
            ? array_map(fn($img) => \App\Support\FilePreview::storageUrl($img), (array) $this->images)
            : [],

        'view_count' => $this->view_count,

        'likes_count' => $this->likes_count ?? $this->likes()->count(),
        'comments_count' => $this->comments_count ?? $this->comments()->count(),
        'is_liked' => (bool) ($this->is_liked ?? (
            $request->user()
                ? $this->likes()->where('user_id', $request->user()->id)->exists()
                : false
        )),

        'created_at' => optional($this->created_at)->toISOString(),
        'updated_at' => optional($this->updated_at)->toISOString(),

        'created_at_formatted' => optional($this->created_at)->format('M d, Y'),
        'created_at_diff' => optional($this->created_at)->diffForHumans(),

        // Relationships
        'creator' => new UserResource($this->whenLoaded('creator')),
        'user' => new UserResource($this->whenLoaded('user')),

        // Stats
        'stats' => [
            'view_count' => $this->view_count ?? 0,
            'save_count' => $this->saved_count ?? 0,
            'likes_count' => $this->likes_count ?? $this->likes()->count(),
            'comments_count' => $this->comments_count ?? $this->comments()->count(),
        ],

        // Flags
        'is_saved' => $request->user()
    ? optional($this->savedBy)->contains($request->user()->id) ?? false
    : false,

        'is_owner' => $request->user()
            ? $this->user_id === $request->user()->id
            : false,
    ];
}

    /**
     * Add extra data
     */
    public function with($request)
    {
        return [
            'success' => true,
        ];
    }
}
