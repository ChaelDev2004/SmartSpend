<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'body',
        'type',
        'file_path',
        'file_type',
        'video_url',
        'status',
        'created_by',
        'category',
        'view_count',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'remarks',
        'suspended_at',
        'suspended_by',
        'suspension_reason',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'suspended_at' => 'datetime',
        'view_count' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reports()
    {
        return $this->hasMany(ContentReport::class);
    }

    public function suspendedBy()
    {
        return $this->belongsTo(User::class, 'suspended_by');
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }
        public function views()
    {
        return $this->belongsToMany(User::class, 'content_views')
            ->withTimestamps()
            ->withPivot(['viewed_at', 'count']);
    }
        public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope for pending content
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for rejected content
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Scope for specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for search
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('body', 'like', "%{$search}%")
              ->orWhere('type', 'like', "%{$search}%")
              ->orWhere('category', 'like', "%{$search}%");
        });
    }

    /**
     * Scope for active content (approved and not deleted)
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'approved')->whereNull('deleted_at');
    }
    public function savedByUsers()
    {
        return $this->belongsToMany(User::class, 'saved_contents')
            ->withTimestamps()
            ->withPivot('saved_at');
    }

    public function likes()
    {
        return $this->hasMany(ContentLike::class);
    }

    public function comments()
    {
        return $this->hasMany(ContentComment::class)->latest();
    }

    public function likedByUsers()
    {
        return $this->belongsToMany(User::class, 'content_likes')->withTimestamps();
    }

    public function reposts()
    {
        return $this->hasMany(ContentRepost::class);
    }

    public function repostedByUsers()
    {
        return $this->belongsToMany(User::class, 'content_reposts')
            ->withTimestamps()
            ->withPivot('reposted_at');
    }

    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        return \App\Support\FilePreview::storageUrl($this->file_path);
    }

    public function getFirstImageAttribute(): ?string
    {
        $images = $this->images ?? null;
        if (is_string($images)) {
            $images = json_decode($images, true);
        }

        if (is_array($images)) {
            foreach ($images as $image) {
                $path = is_array($image)
                    ? ($image['path'] ?? $image['file_path'] ?? $image['url'] ?? null)
                    : $image;
                if ($path) {
                    return \App\Support\FilePreview::storageUrl($path);
                }
            }
        }

        if ($this->file_path && in_array(strtolower((string) pathinfo($this->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true)) {
            return $this->file_url;
        }

        if (($this->type ?? null) === 'image' && $this->file_path) {
            return $this->file_url;
        }

        return null;
    }

public function user()
{
    return $this->creator();
}
    // User who approved content
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // User who rejected content
    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
