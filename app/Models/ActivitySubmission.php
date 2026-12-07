<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivitySubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'user_id',
        'comment', // Changed from content
        'file_path',
        'original_filename',
        'file_type',
        'file_size',
        'image_path',
        'attachments',
        'status',
        'is_late',
        'instructor_feedback',
        'score',
        'submitted_at',
        'graded_at'
    ];

    protected $casts = [
        'attachments' => 'array',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'score' => 'decimal:2',
        'is_late' => 'boolean',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Submission belongs to a user (student)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Whether this turn-in was submitted after the activity due date.
     */
    public function isLate(?Activity $activity = null): bool
    {
        if (in_array($this->status, ['draft', null, ''], true)) {
            return false;
        }

        if ((bool) $this->is_late) {
            return true;
        }

        $activity = $activity
            ?: ($this->relationLoaded('activity') ? $this->activity : null);

        if (! $activity?->due_date || ! $this->submitted_at) {
            return false;
        }

        return \Carbon\Carbon::parse($this->submitted_at)->greaterThan($activity->due_date);
    }

    /**
     * Student/instructor-facing status key. Late turn-ins report "late"
     * until they are graded ("graded_late").
     */
    public function displayStatus(?Activity $activity = null): string
    {
        $status = $this->status ?: 'submitted';

        if ($status === 'draft') {
            return 'draft';
        }

        if ($this->isLate($activity)) {
            return $status === 'graded' ? 'graded_late' : 'late';
        }

        return $status;
    }

    /**
     * Human label such as "Late" or "Graded · Late".
     */
    public function statusLabel(?Activity $activity = null): string
    {
        return match ($this->displayStatus($activity)) {
            'late' => 'Late',
            'graded_late' => 'Graded · Late',
            'graded' => 'Graded',
            'submitted' => 'Submitted',
            'reviewing' => 'Under Review',
            'draft' => 'Draft',
            default => ucfirst(str_replace('_', ' ', $this->displayStatus($activity))),
        };
    }

    /**
     * Mark lateness from the activity deadline at the given moment (defaults to now).
     * Drafts are never marked late until they are actually submitted.
     */
    public function markLateness(?Activity $activity = null, $at = null): self
    {
        if ($this->status === 'draft') {
            $this->is_late = false;

            return $this;
        }

        $activity = $activity ?: $this->activity;
        $at = $at ? \Carbon\Carbon::parse($at) : now();

        $this->is_late = $activity && $activity->due_date
            ? $at->greaterThan($activity->due_date)
            : false;

        return $this;
    }
}
