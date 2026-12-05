<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Basic Information
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'role_label' => $this->getRoleLabel(),
            'status' => $this->status,
            'is_active' => $this->status === 'active',
    'role_display' => $this->role_display ?? \App\Services\ChatService::getRoleDisplayName($this->role),

            'is_online' => $this->last_login_at ? now()->diffInMinutes($this->last_login_at) < 5 : false,
            'last_active' => $this->last_login_at,
            'unread_count' => $this->unread_count ?? 0,
            'last_message' => $this->when(isset($this->last_message), $this->last_message),
            'last_message_time' => $this->when(isset($this->last_message_time), $this->last_message_time),
            'created_at' => $this->created_at,

            // Profile Images
            'profile_image' => $this->avatar_url,
            'profile_image_path' => $this->profile_image,
            'has_custom_avatar' => $this->hasCustomAvatar(),

            // Verification
            'email_verified_at' => $this->email_verified_at ? $this->email_verified_at->toISOString() : null,
            'is_email_verified' => !is_null($this->email_verified_at),

            // Profile Relationship (if loaded)
            'profile' => $this->whenLoaded('profile', function() {
                return [
                    'address' => $this->profile->address ?? null,
                    'bio' => $this->profile->bio ?? null,
                    'birth_date' => $this->profile->birth_date ?? null,
                    'gender' => $this->profile->gender ?? null,
                    'occupation' => $this->profile->occupation ?? null,
                ];
            }),

            // Statistics (if loaded)
            'stats' => $this->when(isset($this->stats), function() {
                return [
                    'contents_count' => $this->stats['contents_count'] ?? 0,
                    'events_count' => $this->stats['events_count'] ?? 0,
                    'saved_ads_count' => $this->stats['saved_ads_count'] ?? 0,
                    'event_registrations_count' => $this->stats['event_registrations_count'] ?? 0,
                    'franchise_applications_count' => $this->stats['franchise_applications_count'] ?? 0,
                ];
            }, function() {
                // Fallback if stats not loaded
                return [
                    'contents_count' => $this->whenCounted('contents', 0),
                    'events_count' => $this->whenCounted('events', 0),
                    'saved_ads_count' => $this->whenCounted('savedContents', 0),
                    'event_registrations_count' => $this->whenCounted('eventRegistrations', 0),
                    'franchise_applications_count' => $this->whenCounted('franchiseApplications', 0),
                ];
            }),

            // Franchise Application Status
            'franchise_status' => $this->whenLoaded('franchiseApplications', function() {
                $latest = $this->franchiseApplications->first();
                return $latest ? [
                    'has_applied' => true,
                    'status' => $latest->status,
                    'status_label' => $latest->getStatusLabel(),
                    'application_id' => $latest->id,
                    'submitted_at' => $latest->created_at ? $latest->created_at->toISOString() : null,
                ] : [
                    'has_applied' => false,
                    'status' => null,
                    'status_label' => null,
                ];
            }),

            'has_pending_franchise' => $this->hasPendingFranchiseApplication(),
            'has_approved_franchise' => $this->hasApprovedFranchiseApplication(),
            'can_post_mop' => $this->hasApprovedFranchiseApplication(),
            'guest_mode' => $this->isInstructorAccount() ? $this->isInGuestMode() : false,
            'can_use_guest_mode' => $this->isInstructorAccount(),

            // Timestamps
            'created_at' => $this->created_at ? $this->created_at->toISOString() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toISOString() : null,
            'created_at_formatted' => $this->created_at ? $this->created_at->format('M d, Y') : null,
            'created_at_diff' => $this->created_at ? $this->created_at->diffForHumans() : null,

            // Permissions based on role
            'permissions' => $this->getPermissions(),
        ];

    }

    /**
     * Get role label
     */
    private function getRoleLabel(): string
    {
        $roles = [
            'admin' => 'Administrator',
            'dean' => 'Dean',
            'subadmin' => 'Sub Administrator',
            'working' => 'Working User',
            'non_working' => 'Non-Working Student',
            'business' => 'Business',
            'cbma_student' => 'CBMA Student',
            'instructor_admin' => 'Instructor',
            'secretary' => 'Secretary',
        ];

        return $roles[$this->role] ?? ucfirst($this->role);
    }

    /**
     * Get user permissions based on role
     */
    private function getPermissions(): array
    {
        $basePermissions = [
            'view_dashboard' => true,
            'view_ads' => true,
            'view_events' => true,
            'update_profile' => true,
        ];

        $rolePermissions = [
            'admin' => [
                'manage_users' => true,
                'manage_ads' => true,
                'manage_events' => true,
                'manage_franchise' => true,
                'view_analytics' => true,
                'manage_settings' => true,
            ],
            'dean' => [
                'manage_users' => true,
                'manage_ads' => true,
                'manage_events' => true,
                'manage_franchise' => true,
                'view_analytics' => true,
                'manage_settings' => true,
            ],
            'subadmin' => [
                'manage_ads' => true,
                'manage_events' => true,
                'approve_content' => true,
                'view_reports' => true,
            ],
            'instructor_admin' => [
                'view_attendance' => true,
                'manage_attendance' => true,
                'view_students' => true,
                'use_guest_mode' => true,
                'apply_franchise' => $this->isInGuestMode(),
                'register_events' => $this->isInGuestMode(),
            ],
            'instructor' => [
                'view_attendance' => true,
                'manage_attendance' => true,
                'view_students' => true,
                'use_guest_mode' => true,
                'apply_franchise' => $this->isInGuestMode(),
                'register_events' => $this->isInGuestMode(),
            ],
            'secretary' => [
                'scan_instructor_attendance' => true,
                'view_instructor_attendance' => true,
            ],
            'working' => [
                'save_ads' => true,
                'register_events' => true,
                'apply_franchise' => true,
                'contact_poster' => true,
                'post_events' => false,
                'post_ads' => false,
                'post_mop_events' => false,
            ],
            'non_working' => [
                'save_ads' => true,
                'register_events' => true,
                'contact_poster' => true,
                'post_events' => false,
                'post_ads' => false,
                'post_mop_events' => false,
            ],
            'guest' => [
                'register_events' => true,
                'apply_franchise' => true,
                'post_events' => false,
                'post_ads' => false,
                'post_mop_events' => false,
            ],
            'business' => [
                'save_ads' => true,
                'register_events' => true,
                'contact_poster' => true,
                'post_events' => $this->canCreateMemberPosts(),
                'post_ads' => $this->canCreateMemberPosts(),
                'post_mop_events' => $this->hasApprovedFranchiseApplication(),
            ],
            'cbma_student' => [
                'view_attendance' => true,
                'view_grades' => true,
            ],
        ];

        return array_merge($basePermissions, $rolePermissions[$this->role] ?? []);
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @return array<string, mixed>
     */
    public function with($request): array
    {
        return [
            'success' => true,
        ];
    }
}
