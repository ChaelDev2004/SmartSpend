<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ClassModule extends Model
{
    protected $fillable = [
        'title',
        'description',
        'class_id',
        'attachments',
        'view_count',
    ];

    protected $casts = [
        'attachments' => 'array',
        'view_count' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(ClassModuleView::class, 'class_module_id');
    }

    /**
     * Record a student view. Returns true when this was their first view.
     */
    public function recordView(int $userId): bool
    {
        $now = now();
        $existing = $this->views()->where('user_id', $userId)->first();

        if ($existing) {
            $existing->increment('count');
            $existing->forceFill(['last_viewed_at' => $now])->save();
            $this->increment('view_count');

            return false;
        }

        DB::transaction(function () use ($userId, $now) {
            $this->views()->create([
                'user_id' => $userId,
                'count' => 1,
                'first_viewed_at' => $now,
                'last_viewed_at' => $now,
            ]);
            $this->increment('view_count');
        });

        return true;
    }
}
