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
        'cancelled_at',      // Add this
        'cancelled_by',      // Add this
        'cancel_reason',
    ];

      protected $casts = [
    'event_date' => 'datetime',
    'is_featured' => 'boolean',
    'cancelled_at' => 'datetime',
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

    public function isEngageable(): bool
    {
        if (! empty($this->cancelled_at)) {
            return false;
        }

        return in_array($this->status, [self::STATUS_APPROVED, 'approved'], true);
    }

}
