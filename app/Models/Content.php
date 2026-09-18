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
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'view_count' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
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
