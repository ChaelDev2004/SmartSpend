<?php
// app/Http/Resources/MessageResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'sender_id' => $this->sender_id,
            'receiver_id' => $this->receiver_id,
            'group_id' => $this->group_id,
            'message' => $this->message,
            'type' => $this->type,
            'file_path' => $this->file_path ? \App\Support\FilePreview::storageUrl($this->file_path) : null,
            'file_name' => $this->file_name ?: ($this->file_path ? basename($this->file_path) : null),
            'file_size' => $this->file_size,
            'is_read' => (bool) $this->is_read,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'sender' => $this->whenLoaded('sender', function() {
                return [
                    'id' => $this->sender->id,
                    'name' => $this->sender->name,
                    'role' => $this->sender->role,
                    'role_display' => \App\Services\ChatService::getRoleDisplayName($this->sender->role),
                    'profile_image' => $this->sender->avatar_url
                ];
            }),
            'receiver' => $this->whenLoaded('receiver', function() {
                return [
                    'id' => $this->receiver->id,
                    'name' => $this->receiver->name
                ];
            }),
            'group' => $this->whenLoaded('group', function() {
                return [
                    'id' => $this->group->id,
                    'name' => $this->group->name
                ];
            })
        ];
    }
}
