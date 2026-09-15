<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'content',
        'type',
        'target_audience',
        'is_active',
        'is_pinned',
        'start_date',
        'end_date',
        'created_by'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_pinned' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Get the creator of the announcement
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope for active announcements
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('start_date')
                  ->orWhere('start_date', '<=', now());
            })
            ->where(function($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Scope for pinned announcements
     */
    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Scope for specific role
     */
    public function scopeForRole($query, $role)
    {
        return $query->where(function($q) use ($role) {
            $q->where('target_audience', 'all')
              ->orWhere('target_audience', $role);
        });
    }

    /**
     * Check if announcement is currently valid
     */
    public function isValid()
    {
        $now = Carbon::now();

        $afterStart = !$this->start_date || $this->start_date <= $now;
        $beforeEnd = !$this->end_date || $this->end_date >= $now;

        return $this->is_active && $afterStart && $beforeEnd;
    }

    /**
     * Get badge color based on type
     */
    public function getBadgeColorAttribute()
    {
        return [
            'info' => 'primary',
            'warning' => 'warning',
            'success' => 'success',
            'danger' => 'danger',
        ][$this->type] ?? 'secondary';
    }

    /**
     * Get icon based on type
     */
    public function getIconAttribute()
    {
        return [
            'info' => 'fa-info-circle',
            'warning' => 'fa-exclamation-triangle',
            'success' => 'fa-check-circle',
            'danger' => 'fa-exclamation-circle',
        ][$this->type] ?? 'fa-bell';
    }
}
