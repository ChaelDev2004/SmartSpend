<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'event_date', // Make sure this matches your database column
        'location',
        'created_by',
        'posted_by',
        'posted_at',
        'status',
        'purpose',
        'mop_roles',
        'image',
        'payment_enabled',
        'payment_amount',
        'paid_slots',
        'payment_method',
        'payment_account_name',
        'payment_account_number',
        'payment_qr_path',
        'cancelled_at',      // Add this
        'cancelled_by',      // Add this
        'cancel_reason',
    ];

      protected $casts = [
    'event_date' => 'datetime',
    'posted_at' => 'datetime',
    'is_featured' => 'boolean',
    'cancelled_at' => 'datetime',
    'payment_enabled' => 'boolean',
    'mop_roles' => 'array',
    'payment_amount' => 'decimal:2',
    'paid_slots' => 'integer',
];

    const STATUS_PENDING  = 'pending';
    const STATUS_APPROVED = 'approved';
    const PURPOSE_MOP = 'MOP';
    const PURPOSE_APPLICANTS = 'applicants';

    /**
     * Creator (sub admin)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * Visible to guest, working, and non-working only after Super Admin posts it.
     */
    public function scopePosted($query)
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->whereNotNull('posted_at')
            ->whereNull('cancelled_at');
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->posted_at !== null
            && $this->cancelled_at === null;
    }

    /**
     * Guest, working, and non-working feeds only include events Super Admin
     * (or a member publish) has posted.
     */
    public function scopeVisible($query)
    {
        return $query->posted();
    }

    public function isVisible(): bool
    {
        return $this->isPosted();
    }

    public function attachmentExtension(): ?string
    {
        $ext = strtolower((string) pathinfo((string) $this->image, PATHINFO_EXTENSION));

        return $ext !== '' ? $ext : null;
    }

    public function attachmentIsImage(): bool
    {
        return in_array($this->attachmentExtension(), [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg',
        ], true);
    }

    /**
     * Approved events visible to a member role:
     * - free / applicants / non-MOP → everyone
     * - MOP → only roles in mop_roles (or all if mop_roles empty/null)
     * - always include events owned by $userId when provided
     */
    public function scopeVisibleToRole($query, ?string $role, ?int $userId = null)
    {
        $normalized = match ($role) {
            'non-working' => 'non_working',
            default => $role,
        };

        return $query->visible()->where(function ($q) use ($normalized, $userId) {
            // Free / applicants / any non-MOP purpose
            $q->where(function ($inner) {
                $inner->whereNull('purpose')
                    ->orWhere('purpose', '')
                    ->orWhere('purpose', 'free')
                    ->orWhere('purpose', self::PURPOSE_APPLICANTS)
                    ->orWhere(function ($p) {
                        $p->whereNotIn('purpose', [self::PURPOSE_MOP, 'mop']);
                    });
            });

            // MOP events targeted at this role (or legacy with no mop_roles)
            if ($normalized) {
                $q->orWhere(function ($inner) use ($normalized) {
                    $inner->whereIn('purpose', [self::PURPOSE_MOP, 'mop'])
                        ->where(function ($r) use ($normalized) {
                            $r->whereJsonContains('mop_roles', $normalized)
                                ->orWhereNull('mop_roles')
                                ->orWhereRaw('JSON_LENGTH(COALESCE(mop_roles, JSON_ARRAY())) = 0');
                        });
                });
            } else {
                $q->orWhereIn('purpose', [self::PURPOSE_MOP, 'mop']);
            }

            if ($userId) {
                $q->orWhere('created_by', $userId)
                    ->orWhere('posted_by', $userId);
            }
        });
    }

    public function scopeForApplicants($query)
    {
        return $query->posted()->where('purpose', self::PURPOSE_APPLICANTS);
    }

    public function isForApplicants(): bool
    {
        return $this->isPosted() && $this->purpose === self::PURPOSE_APPLICANTS;
    }

    /**
     * event_date is a DATE column, cast to midnight. Registration and
     * "upcoming" stay open through the end of that calendar day.
     */
    public function hasNotEnded(): bool
    {
        if (! $this->event_date) {
            return false;
        }

        return now()->lte($this->event_date->copy()->endOfDay());
    }

    public function isMop(): bool
    {
        return in_array($this->purpose, [self::PURPOSE_MOP, 'mop'], true);
    }

    public function purposeLabel(): string
    {
        return match (true) {
            $this->purpose === self::PURPOSE_APPLICANTS => 'For applicants',
            $this->isMop() => 'MOP',
            default => '',
        };
    }

    public function showsPaymentTo($viewer = null): bool
    {
        if (! $this->isPaid()) {
            return false;
        }

        if ($viewer instanceof User) {
            $role = $viewer->effectiveMemberRole();
        } elseif (is_string($viewer)) {
            $role = $viewer;
        } elseif (auth()->check()) {
            $role = auth()->user()->effectiveMemberRole();
        } else {
            return false;
        }

        if (! $this->isMop()) {
            return true;
        }

        $role = str_replace('-', '_', strtolower((string) $role));
        $roles = array_map(
            fn ($item) => str_replace('-', '_', strtolower((string) $item)),
            $this->mop_roles ?? []
        );

        // Empty mop_roles matches scopeVisibleToRole: payment is open to every role.
        if ($roles === []) {
            return true;
        }

        return $role !== '' && in_array($role, $roles, true);
    }

    /**
     * Scope for upcoming events
     */
    public function scopeUpcoming($query)
    {
        return $query->where('event_date', '>=', now());
    }

    /**
     * Scope for past events
     */
    public function scopePast($query)
    {
        return $query->where('event_date', '<', now());
    }
    public function getImageUrlAttribute()
    {
        if (! $this->image) {
            return null;
        }

        return \App\Support\FilePreview::storageUrl($this->image);
    }

    /**
     * Check if event has image
     */
    public function getHasImageAttribute()
    {
        return !empty($this->image);
    }
  public function attendees()
{
    return $this->belongsToMany(User::class, 'event_user')
                ->withPivot('registered_at', 'status', 'checked_in_at')
                ->withTimestamps();
}

    public function likes()
    {
        return $this->hasMany(EventLike::class);
    }

    public function comments()
    {
        return $this->hasMany(EventComment::class)->latest();
    }

    public function reposts()
    {
        return $this->hasMany(EventRepost::class);
    }

    public function repostedByUsers()
    {
        return $this->belongsToMany(User::class, 'event_reposts')
            ->withTimestamps()
            ->withPivot('reposted_at');
    }

    public function reports()
    {
        return $this->hasMany(EventReport::class);
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function isPaid(): bool
    {
        return (bool) $this->payment_enabled && $this->payment_amount !== null && (float) $this->payment_amount > 0;
    }

    public function occupiedPaidSlots(): int
    {
        return $this->registrations()
            ->whereIn('status', [
                EventRegistration::STATUS_PENDING,
                EventRegistration::STATUS_APPROVED,
            ])
            ->count();
    }

    public function paidSlotsRemaining(): int
    {
        if (! $this->isPaid()) {
            return 0;
        }

        $slots = (int) ($this->paid_slots ?: 0);

        return max(0, $slots - $this->occupiedPaidSlots());
    }

    public function getPaymentQrUrlAttribute(): ?string
    {
        if (! $this->payment_qr_path) {
            return null;
        }

        return \App\Support\FilePreview::storageUrl($this->payment_qr_path);
    }

    public function isEngageable(): bool
    {
        if (! empty($this->cancelled_at)) {
            return false;
        }

        return in_array($this->status, [self::STATUS_APPROVED, 'approved'], true);
    }

}
