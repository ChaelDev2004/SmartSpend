<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FranchiseApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'business_user_id',
        'full_name',
        'email',
        'phone',
        'address',
        'occupation',
        'employment_status',
        'current_employer',
        'current_position',
        'years_of_experience',
        'monthly_income',
        'investment_capacity',
        'business_name',
        'business_type',
        'preferred_franchise_name',
        'preferred_locations',
        'additional_locations',
        'franchise_type',
        'other_franchise_type',
        'meeting_type',
        'availability_schedule',
        'additional_notes',
        'documents',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'approved_at',
        'rejected_at',
        'provisioned_at',
        'provisioned_by',
    ];

    protected $casts = [
        'documents' => 'array',
        'monthly_income' => 'decimal:2',
        'investment_capacity' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'provisioned_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function businessUser()
    {
        return $this->belongsTo(User::class, 'business_user_id');
    }

    public function provisioner()
    {
        return $this->belongsTo(User::class, 'provisioned_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isProvisioned(): bool
    {
        return $this->business_user_id !== null && $this->provisioned_at !== null;
    }

    public function scopeAwaitingProvision($query)
    {
        return $query->where('status', 'approved')->whereNull('business_user_id');
    }

    // Status scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeUnderReview($query)
    {
        return $query->where('status', 'under_review');
    }

    // Helper methods
    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function getStatusBadgeClass()
    {
        return match($this->status) {
            'pending' => 'badge badge-warning',
            'under_review' => 'badge badge-info',
            'approved' => 'badge badge-success',
            'rejected' => 'badge badge-danger',
            'more_info_required' => 'badge badge-secondary',
            default => 'badge badge-light'
        };
    }

    public function getMeetingTypeText()
    {
        return match($this->meeting_type) {
            'f2f' => 'Face-to-Face',
            'online' => 'Online',
            default => 'Unknown'
        };
    }

    public function getEmploymentStatusText()
    {
        return match($this->employment_status) {
            'employed' => 'Employed',
            'self_employed' => 'Self Employed',
            'business_owner' => 'Business Owner',
            default => 'Unknown'
        };
    }
}
