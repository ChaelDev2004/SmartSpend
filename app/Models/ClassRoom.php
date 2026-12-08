<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ClassRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'instructor_id',
        'name',
        'course_code',
        'description',
        'subject',
        'schedule',
        'room',
        'semester_ends_at',
        'academic_semester_id',
        'image_path',
        'join_code',
        'qr_code_path',
        'archived_at',
        'archived_by',
        'auto_archived',
    ];

    protected $casts = [
        'semester_ends_at' => 'date',
        'archived_at' => 'datetime',
        'auto_archived' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_archived', function (Builder $builder) {
            $builder->whereNull($builder->getModel()->getTable() . '.archived_at');
        });

        // class_modules cascade at the DB level without model events, so drop
        // their guest feed publications here or they would outlive the class.
        static::deleting(function (ClassRoom $class) {
            MemberModule::whereIn(
                'class_module_id',
                ClassModule::where('class_id', $class->id)->select('id')
            )->delete();
        });
    }

    public function scopeWithArchived(Builder $query): Builder
    {
        return $query->withoutGlobalScope('not_archived');
    }

    public function scopeOnlyArchived(Builder $query): Builder
    {
        return $query->withoutGlobalScope('not_archived')->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return !is_null($this->archived_at);
    }

    public function archive(?User $actor = null, bool $auto = false): self
    {
        if ($this->isArchived()) {
            return $this;
        }

        $this->forceFill([
            'archived_at' => now(),
            'archived_by' => $auto ? null : (($actor ?: Auth::user())?->id),
            'auto_archived' => $auto,
        ])->save();

        return $this;
    }

    public function restoreFromArchive(): self
    {
        if (!$this->isArchived()) {
            return $this;
        }

        $this->forceFill([
            'archived_at' => null,
            'archived_by' => null,
            'auto_archived' => false,
        ])->save();

        return $this;
    }

    public function semesterHasEnded(): bool
    {
        return $this->semester_ends_at
            && $this->semester_ends_at->toDateString() < now()->toDateString();
    }

    public function semesterEndsSoon(int $days = 14): bool
    {
        if (! $this->semester_ends_at || $this->semesterHasEnded()) {
            return false;
        }

        return $this->semester_ends_at->lte(now()->addDays($days)->startOfDay());
    }

    public function archivedBy()
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function academicSemester()
    {
        return $this->belongsTo(AcademicSemester::class, 'academic_semester_id');
    }

    public function students()
    {
        $columns = ['users.id', 'users.name', 'users.email'];

        if (\Schema::hasColumn('users', 'profile_image')) {
            $columns[] = 'users.profile_image';
        }
        if (\Schema::hasColumn('users', 'student_id')) {
            $columns[] = 'users.student_id';
        }

        return $this->belongsToMany(
            User::class,
            'class_student',
            'class_room_id',
            'student_id'
        )
        ->withTimestamps()
        ->select($columns);
    }

    /**
     * Reliable enrollment check (avoids belongsToMany select/contains quirks).
     */
    public function hasStudent(int|string $userId): bool
    {
        return $this->students()
            ->where('users.id', $userId)
            ->exists();
    }

    public function imageUrl(): ?string
    {
        if (!$this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http')) {
            return $this->image_path;
        }

        return asset('storage/' . ltrim($this->image_path, '/'));
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'class_id');
    }

    public function modules()
    {
        return $this->hasMany(ClassModule::class, 'class_id');
    }

    public function chatGroup()
    {
        return $this->hasOne(ChatGroup::class, 'class_room_id');
    }

    /**
     * Absolute URL students open when scanning the class QR.
     * Uses the live request host when available so QR codes are not
     * baked with APP_URL=http://127.0.0.1:8000 from local .env.
     */
    public function joinUrl(): string
    {
        $path = '/student/join/qr/' . strtoupper((string) $this->join_code);

        if (! app()->runningInConsole()) {
            $root = rtrim((string) request()->getSchemeAndHttpHost(), '/');
            if ($root !== '') {
                return $root . $path;
            }
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '' && ! str_contains($appUrl, '127.0.0.1') && ! str_contains($appUrl, 'localhost')) {
            return $appUrl . $path;
        }

        return url($path);
    }

    /**
     * Generate (or regenerate) the class join QR PNG under public/qr/classes.
     */
    public function generateJoinQr(bool $replaceExisting = true): self
    {
        $qrDirectory = public_path('qr/classes');
        if (!File::exists($qrDirectory)) {
            File::makeDirectory($qrDirectory, 0755, true);
        }

        if ($replaceExisting && $this->qr_code_path && File::exists(public_path($this->qr_code_path))) {
            File::delete(public_path($this->qr_code_path));
        }

        $qrFileName = 'qr/classes/class_' . $this->id . '.png';
        $qrFilePath = public_path($qrFileName);

        QrCode::format('png')
            ->size(400)
            ->margin(2)
            ->generate($this->joinUrl(), $qrFilePath);

        $this->qr_code_path = $qrFileName;
        $this->save();

        return $this;
    }
}
