<?php
// app/Http/Resources/MessageResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray($request)
    {
        $type = (string) ($this->type ?? 'text');
        $rawPath = $this->file_path ? (string) $this->file_path : null;
        $isExternalLink = $type === 'link' || $this->isExternalUrl($rawPath);
        $fileUrl = $this->resolveFileUrl($rawPath, $isExternalLink);
        $linkUrl = $type === 'link'
            ? ($isExternalLink ? $rawPath : $fileUrl)
            : $this->firstUrlInText((string) ($this->message ?? ''));

        return [
            'id' => $this->id,
            'sender_id' => $this->sender_id,
            'receiver_id' => $this->receiver_id,
            'group_id' => $this->group_id,
            'message' => $this->message,
            'type' => $type,
            'file_path' => $fileUrl,
            'file_name' => $this->file_name ?: ($rawPath && !$isExternalLink ? basename($rawPath) : null),
            'file_size' => $this->file_size,
            'image_url' => $type === 'image' ? $fileUrl : null,
            'link' => $linkUrl,
            'link_url' => $linkUrl,
            'is_image' => $type === 'image',
            'is_link' => $type === 'link' || (bool) $linkUrl,
            'is_read' => (bool) $this->is_read,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'sender' => $this->whenLoaded('sender', function () {
                return [
                    'id' => $this->sender->id,
                    'name' => $this->sender->name,
                    'role' => $this->sender->role,
                    'role_display' => \App\Services\ChatService::getRoleDisplayName($this->sender->role),
                    'profile_image' => $this->sender->avatar_url
                ];
            }),
            'receiver' => $this->whenLoaded('receiver', function () {
                return [
                    'id' => $this->receiver->id,
                    'name' => $this->receiver->name
                ];
            }),
            'group' => $this->whenLoaded('group', function () {
                return [
                    'id' => $this->group->id,
                    'name' => $this->group->name
                ];
            })
        ];
    }

    private function resolveFileUrl(?string $path, bool $isExternalLink): ?string
    {
        if (!$path) {
            return null;
        }

        if ($isExternalLink || $this->isExternalUrl($path)) {
            return $path;
        }

        return \App\Support\FilePreview::storageUrl($path);
    }

    private function isExternalUrl(?string $value): bool
    {
        if (!$value) {
            return false;
        }

        return (bool) preg_match('#^https?://#i', $value);
    }

    private function firstUrlInText(string $text): ?string
    {
        if ($text === '') {
            return null;
        }

        if (preg_match('#https?://[^\s<>"\']+#i', $text, $matches)) {
            return rtrim($matches[0], '.,);]');
        }

        return null;
    }
}
