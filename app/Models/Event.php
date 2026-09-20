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
        'status',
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
    'is_featured' => 'boolean',
    'cancelled_at' => 'datetime',
    'payment_enabled' => 'boolean',
    'payment_amount' => 'decimal:2',
    'paid_slots' => 'integer',
];

    const STATUS_PENDING  = 'pending';
    const STATUS_APPROVED = 'approved';

    /**
     * Creator (sub admin)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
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
        if ($this->image && \App\Support\FilePreview::exists($this->image)) {
            return \App\Support\FilePreview::storageUrl($this->image);
        }

        return null;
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

        if (\App\Support\FilePreview::exists($this->payment_qr_path)) {
            return \App\Support\FilePreview::storageUrl($this->payment_qr_path);
        }

        return asset('storage/' . ltrim($this->payment_qr_path, '/'));
    }

    public function isEngageable(): bool
    {
        if (! empty($this->cancelled_at)) {
            return false;
        }

        return in_array($this->status, [self::STATUS_APPROVED, 'approved'], true);
    }

}
