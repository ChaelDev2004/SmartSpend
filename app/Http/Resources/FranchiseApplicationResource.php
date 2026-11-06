<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FranchiseApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,

            // Personal Information
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'occupation' => $this->occupation,
            'employment_status' => $this->employment_status,
            'employment_status_label' => $this->getEmploymentStatusLabel(),
            'current_employer' => $this->current_employer,
            'current_position' => $this->current_position,
            'years_of_experience' => $this->years_of_experience,
            'monthly_income' => $this->monthly_income,
            'monthly_income_formatted' => $this->monthly_income ? '₱' . number_format($this->monthly_income, 2) : null,
            'investment_capacity' => $this->investment_capacity,
            'investment_capacity_formatted' => $this->investment_capacity ? '₱' . number_format($this->investment_capacity, 2) : null,

            // Business Information
            'business_name' => $this->business_name,
            'business_type' => $this->business_type,
            'business_type_label' => $this->getBusinessTypeLabel(),
            'preferred_franchise_name' => $this->preferred_franchise_name,
            'preferred_locations' => $this->preferred_locations,
            'additional_locations' => $this->additional_locations,
            'franchise_type' => $this->franchise_type,
            'franchise_type_label' => $this->getFranchiseTypeLabel(),
            'other_franchise_type' => $this->other_franchise_type,

            // Meeting Preferences
            'meeting_type' => $this->meeting_type,
            'meeting_type_label' => $this->getMeetingTypeLabel(),
            'availability_schedule' => $this->availability_schedule,
            'additional_notes' => $this->additional_notes,

            // Documents
            'documents' => $this->getDocumentUrls(),
            'has_resume' => isset($this->documents['resume']),
            'has_business_plan' => isset($this->documents['business_plan']),
            'has_financial_statement' => isset($this->documents['financial_statement']),
            'has_id_proof' => isset($this->documents['id_proof']),

            // Status
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'status_color' => $this->getStatusColor(),
            'status_badge' => $this->getStatusBadge(),
            'is_pending' => $this->isPending(),
            'is_approved' => $this->isApproved(),
            'is_rejected' => $this->isRejected(),
            'is_provisioned' => $this->isProvisioned(),
            'business_user_id' => $this->business_user_id,
            'provisioned_at' => $this->provisioned_at ? $this->provisioned_at->toISOString() : null,
            'approved_at' => $this->approved_at ? $this->approved_at->toISOString() : null,

            // Admin Feedback
            'admin_notes' => $this->admin_notes,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at ? $this->reviewed_at->toISOString() : null,
            'reviewed_at_formatted' => $this->reviewed_at ? $this->reviewed_at->format('M d, Y') : null,

            // User relationship
            'user' => new UserResource($this->whenLoaded('user')),

            // Timestamps
            'created_at' => $this->created_at ? $this->created_at->toISOString() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toISOString() : null,
            'submitted_at' => $this->created_at ? $this->created_at->format('M d, Y') : null,
            'submitted_at_diff' => $this->created_at ? $this->created_at->diffForHumans() : null,

            // Processing time
            'processing_days' => $this->reviewed_at && $this->created_at
                ? $this->created_at->diffInDays($this->reviewed_at)
                : null,
        ];
    }

    /**
     * Get employment status label
     */
    private function getEmploymentStatusLabel()
    {
        $statuses = [
            'employed' => 'Employed',
            'self_employed' => 'Self-Employed',
            'business_owner' => 'Business Owner',
        ];

        return $statuses[$this->employment_status] ?? ucfirst($this->employment_status);
    }

    /**
     * Get business type label
     */
    private function getBusinessTypeLabel()
    {
        $types = [
            'new' => 'New Business',
            'existing' => 'Existing Business',
        ];

        return $types[$this->business_type] ?? ucfirst($this->business_type);
    }

    /**
     * Get franchise type label
     */
    private function getFranchiseTypeLabel()
    {
        $types = [
            'food' => 'Food & Beverage',
            'retail' => 'Retail',
            'service' => 'Service',
            'education' => 'Education',
            'other' => 'Other',
        ];

        return $types[$this->franchise_type] ?? ucfirst($this->franchise_type);
    }

    /**
     * Get meeting type label
     */
    private function getMeetingTypeLabel()
    {
        $types = [
            'f2f' => 'Face to Face',
            'online' => 'Online',
        ];

        return $types[$this->meeting_type] ?? ucfirst($this->meeting_type);
    }

    /**
     * Get status label
     */
    private function getStatusLabel()
    {
        $statuses = [
            'pending' => 'Pending Review',
            'under_review' => 'Under Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'interview_scheduled' => 'Interview Scheduled',
            'interview_completed' => 'Interview Completed',
            'documents_required' => 'Additional Documents Required',
        ];

        return $statuses[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Get status color
     */
    private function getStatusColor()
    {
        $colors = [
            'pending' => 'warning',
            'under_review' => 'info',
            'approved' => 'success',
            'rejected' => 'danger',
            'interview_scheduled' => 'primary',
            'interview_completed' => 'secondary',
            'documents_required' => 'warning',
        ];

        return $colors[$this->status] ?? 'secondary';
    }

    /**
     * Get status badge
     */
    private function getStatusBadge()
    {
        return [
            'status' => $this->status,
            'label' => $this->getStatusLabel(),
            'color' => $this->getStatusColor(),
        ];
    }

    /**
     * Get document URLs
     */
    private function getDocumentUrls()
    {
        if (!$this->documents) {
            return [];
        }

        $documents = is_array($this->documents) ? $this->documents : json_decode($this->documents, true);
        $urls = [];

        foreach ($documents as $key => $path) {
            if ($path) {
                $urls[$key] = asset('storage/' . $path);
                $urls[$key . '_filename'] = basename($path);
            }
        }

        return $urls;
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function with($request)
    {
        return [
            'success' => true,
        ];
    }
}
