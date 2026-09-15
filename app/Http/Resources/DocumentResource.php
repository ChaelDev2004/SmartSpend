<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'file_type' => $this->file_type,
            'file_name' => $this->file_name,
            'file_size' => $this->file_size,
            'is_featured' => $this->is_featured,
            'is_published' => $this->is_published,
            'view_count' => $this->view_count,
            'download_count' => $this->download_count,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'expires_at' => $this->expires_at,
            'requires_password' => !is_null($this->password),
            'urls' => [
                'show' => route('guest.documents.show', $this->id),
                'download' => route('documents.download', $this->id),
                'view' => route('guest.documents.view', $this->id),
            ],
        ];
    }
}
