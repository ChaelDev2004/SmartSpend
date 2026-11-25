<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'category',
        'viewable_by',
        'is_published',
        'is_featured',
        'download_count',
        'uploaded_by',
        // New fields (make sure they're in your migration)
        'requires_login',
        'password',
        'expires_at',
        'view_count',
    ];

    protected $casts = [
        'viewable_by' => 'array',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'requires_login' => 'boolean',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the uploader of the document.
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function likes()
    {
        return $this->hasMany(DocumentLike::class);
    }

    public function comments()
    {
        return $this->hasMany(DocumentComment::class)->latest();
    }

    /**
     * Roles that may view this document (always an array).
     */
    public function viewableRoles(): array
    {
        $viewableBy = $this->viewable_by;

        if (is_string($viewableBy)) {
            $viewableBy = json_decode($viewableBy, true);
        }

        return is_array($viewableBy) ? $viewableBy : [];
    }

    /**
     * Check if a role can view this document.
     * ONLY ONE VERSION OF THIS METHOD SHOULD EXIST
     */
    public function isViewableBy($role)
    {
        $viewableBy = $this->viewableRoles();

        // If it's null or empty, return false
        if (empty($viewableBy)) {
            return false;
        }

        if (in_array('all', $viewableBy)) {
            return true;
        }

        return count(array_intersect(
            User::expandRoles([$role]),
            User::expandRoles($viewableBy)
        )) > 0;
    }

    /**
     * Get file size in a human-readable format.
     */
    public function getFileSizeFormattedAttribute()
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get file icon based on file type.
     */
    public function getFileIconAttribute()
    {
        $icons = [
            'pdf' => 'far fa-file-pdf text-danger',
            'doc' => 'far fa-file-word text-primary',
            'docx' => 'far fa-file-word text-primary',
            'ppt' => 'far fa-file-powerpoint text-warning',
            'pptx' => 'far fa-file-powerpoint text-warning',
            'xls' => 'far fa-file-excel text-success',
            'xlsx' => 'far fa-file-excel text-success',
            'csv' => 'far fa-file-excel text-success',
            'ods' => 'far fa-file-excel text-success',
            'odt' => 'far fa-file-word text-primary',
            'txt' => 'far fa-file-alt text-secondary',
            'zip' => 'far fa-file-archive text-muted',
            'rar' => 'far fa-file-archive text-muted',
            'jpg' => 'far fa-file-image text-info',
            'jpeg' => 'far fa-file-image text-info',
            'png' => 'far fa-file-image text-info',
            'gif' => 'far fa-file-image text-info',
        ];

        return $icons[$this->file_type] ?? 'far fa-file text-secondary';
    }

    /**
     * Get all allowed roles.
     */
    public static function getAllowedRoles()
    {
        return [
            'admin',
            'dean',
            'cbma_student',
            'instructor_admin',
            'super_admin',
            'secretary',
            'guest',
            'working',
            'non_working',
            'sub_admin',
            'all'
        ];
    }

    /**
     * Check if the document is expired.
     */
    public function getIsExpiredAttribute()
    {
        return $this->expires_at && $this->expires_at < now();
    }

    /**
     * Check if the document requires a password.
     */
    public function getRequiresPasswordAttribute()
    {
        return !empty($this->password);
    }

    /**
     * Scope a query to only include published documents.
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /**
     * Scope a query to only include featured documents.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to only include documents viewable by a specific role.
     */
    public function scopeViewableBy($query, $role)
    {
        return $query->where(function($q) use ($role) {
            $q->where('viewable_by', 'LIKE', '%"all"%')
              ->orWhere('viewable_by', 'LIKE', '%"' . $role . '"%');
        });
    }

    /**
     * Search documents by keyword.
     */
    public function scopeSearch($query, $keyword)
    {
        return $query->where(function($q) use ($keyword) {
            $q->where('title', 'like', "%{$keyword}%")
              ->orWhere('description', 'like', "%{$keyword}%")
              ->orWhere('category', 'like', "%{$keyword}%");
        });
    }
}
