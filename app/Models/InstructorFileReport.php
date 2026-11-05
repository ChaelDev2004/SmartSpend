<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstructorFileReport extends Model
{
    public const DIRECTION_TO_SECRETARY = 'to_secretary';

    public const DIRECTION_TO_INSTRUCTOR = 'to_instructor';

    public const STATUS_PENDING = 'pending';

    public const STATUS_HANDLED = 'handled';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'instructor_id',
        'sender_id',
        'direction',
        'title',
        'message',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'status',
        'parent_id',
        'handled_by',
        'handled_at',
        'handled_note',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
        'file_size' => 'integer',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->latest();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isToSecretary(): bool
    {
        return $this->direction === self::DIRECTION_TO_SECRETARY;
    }

    public function getFileSizeFormattedAttribute(): string
    {
        $bytes = (float) $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2).' '.$units[$i];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_HANDLED => 'Handled',
            self::STATUS_CLOSED => 'Closed',
            default => 'Pending',
        };
    }
}
