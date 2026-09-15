<?php
// app/Models/Attendee.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendee extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'user_id',
        'name',
        'email',
        'phone',
        'status',
        'checked_in_at'
    ];

    protected $casts = [
        'checked_in_at' => 'datetime'
    ];

    /**
     * Get the event that the attendee is registered for
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the user that owns this attendee record
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for confirmed attendees
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope for checked-in attendees
     */
    public function scopeCheckedIn($query)
    {
        return $query->whereNotNull('checked_in_at');
    }

    /**
     * Check if attendee is checked in
     */
    public function isCheckedIn()
    {
        return !is_null($this->checked_in_at);
    }
}
