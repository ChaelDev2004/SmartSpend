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
    public const DRAFT_TITLE = 'Untitled Module';

    protected $fillable = [
        'title',
        'description',
        'audience',
        'class_id',
        'instructor_id',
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

    /**
     * Choices the instructor sees when picking who can open the module.
     *
     * @return array<int, array{value: string, label: string, hint: string}>
     */
    public static function audienceOptions(): array
    {
        return [
            [
                'value' => self::AUDIENCE_STUDENT,
                'label' => 'Students',
                'hint' => 'Enrolled class students only',
            ],
            [
                'value' => self::AUDIENCE_GUEST,
                'label' => 'Guests',
                'hint' => 'Guest accounts in the modules feed',
            ],
            [
                'value' => self::AUDIENCE_BOTH,
                'label' => 'Students & Guests',
                'hint' => 'Enrolled students and guests',
            ],
        ];
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    protected static function booted(): void
    {
        // A deleted module must never linger in the guest feed.
        static::deleting(function (ClassModule $module) {
            MemberModule::where('class_module_id', $module->id)->delete();
        });
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * Guest modules can be authored without a class (class_id = null).
     */
    public function hasClass(): bool
    {
        return $this->class_id !== null;
    }

    /**
     * Author of the module: the stored instructor, else the class owner.
     */
    public function ownerId(): ?int
    {
        if ($this->instructor_id) {
            return (int) $this->instructor_id;
        }

        $this->loadMissing('classRoom');
        $owner = optional($this->classRoom)->instructor_id;

        return $owner ? (int) $owner : null;
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && $this->ownerId() === (int) $userId;
    }

    public function scopeClassless(Builder $query): Builder
    {
        return $query->whereNull('class_id');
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
     * Instant-create drafts stay hidden until the instructor saves a real title.
     */
    public function isReadyForViewers(): bool
    {
        $title = trim((string) $this->title);

        return $title !== '' && strcasecmp($title, self::DRAFT_TITLE) !== 0;
    }

    public function isVisibleToStudents(): bool
    {
        return $this->isForStudents() && $this->isReadyForViewers();
    }

    public function isVisibleToGuests(): bool
    {
        return $this->isForGuests() && $this->isReadyForViewers();
    }

    public function scopeReadyForViewers(Builder $query): Builder
    {
        return $query->whereNotNull('title')
            ->where('title', '!=', '')
            ->where('title', '!=', self::DRAFT_TITLE);
    }

    public function scopeVisibleToStudents(Builder $query): Builder
    {
        return $query->forStudents()->readyForViewers();
    }

    public function scopeVisibleToGuests(Builder $query): Builder
    {
        return $query->forGuests()->readyForViewers();
    }

    /**
     * Publish this class module into the guest modules feed, or remove it.
     */
    public function syncGuestPublication(?int $createdBy = null): void
    {
        if (! $this->isVisibleToGuests()) {
            MemberModule::where('class_module_id', $this->id)->delete();

            return;
        }

        $type = 'text';
        $filePath = null;
        $fileType = null;
        $first = collect($this->attachments ?? [])->first();
        if ($first && ! empty($first['path'])) {
            $type = (($first['category'] ?? '') === 'image') ? 'image' : 'file';
            $filePath = $first['path'];
            $fileType = pathinfo((string) $first['path'], PATHINFO_EXTENSION) ?: null;
        }

        $this->loadMissing('classRoom');

        MemberModule::updateOrCreate(
            ['class_module_id' => $this->id],
            [
                'title' => $this->title,
                'description' => $this->description,
                'type' => $type,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'video_url' => null,
                'viewable_by' => ['guest'],
                'is_published' => true,
                'created_by' => $createdBy ?? auth()->id() ?? $this->ownerId(),
            ]
        );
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
