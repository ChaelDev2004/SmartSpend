<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class ClassModule extends Model
{
    public const AUDIENCE_STUDENT = 'student';
    public const AUDIENCE_GUEST = 'guest';
    public const AUDIENCE_BOTH = 'both';

    protected $fillable = [
        'title',
        'description',
        'audience',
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

    /**
     * @return array<int, string>
     */
    public static function audiences(): array
    {
        return [
            self::AUDIENCE_STUDENT,
            self::AUDIENCE_GUEST,
            self::AUDIENCE_BOTH,
        ];
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(ClassModuleView::class, 'class_module_id');
    }

    public function guestPublication(): HasOne
    {
        return $this->hasOne(MemberModule::class, 'class_module_id');
    }

    public function normalizedAudience(): string
    {
        $audience = strtolower(trim((string) ($this->audience ?: self::AUDIENCE_STUDENT)));

        return in_array($audience, self::audiences(), true)
            ? $audience
            : self::AUDIENCE_STUDENT;
    }

    public function isForStudents(): bool
    {
        return in_array($this->normalizedAudience(), [self::AUDIENCE_STUDENT, self::AUDIENCE_BOTH], true);
    }

    public function isForGuests(): bool
    {
        return in_array($this->normalizedAudience(), [self::AUDIENCE_GUEST, self::AUDIENCE_BOTH], true);
    }

    public function audienceLabel(): string
    {
        return match ($this->normalizedAudience()) {
            self::AUDIENCE_GUEST => 'Guests',
            self::AUDIENCE_BOTH => 'Students & Guests',
            default => 'Students',
        };
    }

    public function scopeForStudents(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('audience', [self::AUDIENCE_STUDENT, self::AUDIENCE_BOTH])
                ->orWhereNull('audience')
                ->orWhere('audience', '');
        });
    }

    public function scopeForGuests(Builder $query): Builder
    {
        return $query->whereIn('audience', [self::AUDIENCE_GUEST, self::AUDIENCE_BOTH]);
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
