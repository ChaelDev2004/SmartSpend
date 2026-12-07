<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberModule extends Model
{
    protected $fillable = [
        'title',
        'description',
        'type',
        'file_path',
        'file_type',
        'video_url',
        'viewable_by',
        'is_published',
        'created_by',
        'class_module_id',
        'view_count',
    ];

    protected $casts = [
        'viewable_by' => 'array',
        'is_published' => 'boolean',
        'view_count' => 'integer',
    ];

    /**
     * @return array<int, string>
     */
    public static function audienceRoles(): array
    {
        return User::memberRoles();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classModule(): BelongsTo
    {
        return $this->belongsTo(ClassModule::class, 'class_module_id');
    }

    /**
     * @return array<int, string>
     */
    public function targetRoles(): array
    {
        $roles = $this->viewable_by;

        if (is_string($roles)) {
            $roles = json_decode($roles, true);
        }

        if (! is_array($roles) || $roles === []) {
            return [];
        }

        return array_values(array_unique(array_map('strval', $roles)));
    }

    public function isViewableBy(?string $role): bool
    {
        $roles = $this->targetRoles();

        if (in_array('all', $roles, true)) {
            return true;
        }

        if ($role === null || $role === '') {
            return false;
        }

        return in_array($role, $roles, true);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeViewableBy($query, ?string $role)
    {
        $role = trim((string) $role);

        return $query->where(function ($q) use ($role) {
            $q->where('viewable_by', 'LIKE', '%"all"%');

            if ($role !== '') {
                $q->orWhere('viewable_by', 'LIKE', '%"'.$role.'"%');
            }
        });
    }

    public function scopeVisibleForRole($query, ?string $role)
    {
        $role = trim((string) $role);

        return $query->published()
            ->viewableBy($role)
            ->where(function ($q) use ($role) {
                $q->whereNull('class_module_id');

                if ($role === 'guest') {
                    $q->orWhereHas('classModule', fn ($classModule) => $classModule->visibleToGuests());
                }
            });
    }

    public function isVisibleForRole(?string $role): bool
    {
        if (! $this->is_published || ! $this->isViewableBy($role)) {
            return false;
        }

        if ($this->class_module_id) {
            if ($role !== 'guest') {
                return false;
            }

            $this->loadMissing('classModule');

            return (bool) $this->classModule?->isVisibleToGuests();
        }

        return true;
    }

    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        return \App\Support\FilePreview::storageUrl($this->file_path);
    }
}
