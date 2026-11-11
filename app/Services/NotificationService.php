<?php

namespace App\Services;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class NotificationService
{
    /**
     * Send notification to user(s)
     *
     * @param array|User|int $users
     * @param string $type
     * @param array $data
     * @return void
     */
    public static function send($users, string $type, array $data = []): void
    {
        try {
            // Convert single user to array
            if (!$users instanceof \Illuminate\Support\Collection && !is_array($users)) {
                $users = [$users];
            }

            foreach ($users as $user) {
                if ($user instanceof User) {
                    self::createNotification($user, $type, $data);
                } elseif (is_numeric($user)) {
                    // If user ID is provided, find the user
                    $userModel = User::find($user);
                    if ($userModel) {
                        self::createNotification($userModel, $type, $data);
                    }
                }
            }

            Log::info("Notification sent", [
                'type' => $type,
                'recipient_count' => is_countable($users) ? count($users) : 1
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to send notification: " . $e->getMessage(), [
                'type' => $type,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Create a notification record
     *
     * @param User $user
     * @param string $type
     * @param array $data
     * @return Notification
     */
    private static function createNotification(User $user, string $type, array $data): Notification
    {
        foreach (['action_url', 'link'] as $urlKey) {
            if (isset($data[$urlKey]) && $data[$urlKey] instanceof \Closure) {
                $data[$urlKey] = $data[$urlKey]($user);
            }
        }

        $notificationData = array_merge([
            'title' => $data['title'] ?? self::getDefaultTitle($type),
            'message' => $data['message'] ?? '',
            'icon' => 'bell',
            'color' => 'primary',
            'action_url' => null,
            'action_text' => 'View Details',
            'link' => $data['action_url'] ?? $data['link'] ?? null,
            'metadata' => [],
        ], $data);

        if (empty($notificationData['link']) && !empty($notificationData['action_url'])) {
            $notificationData['link'] = $notificationData['action_url'];
        }

        return $user->notify($type, $notificationData);
    }

    public static function adminRoles(): array
    {
        return ['admin', 'dean', 'sub_admin', 'super_admin'];
    }

    /**
     * Event show pages are role-prefixed. There is no global events.show route.
     */
    public static function eventShowUrl($event, ?User $user = null): ?string
    {
        $id = is_object($event) ? $event->id : $event;

        $byRole = [
            'sub_admin' => ['subadmin.events.show'],
            'working' => ['working.events.show'],
            'non_working' => ['nonWorking.events.show'],
            'dean' => ['franchisingAdmin.events.show'],
            'super_admin' => ['superadmin.events.show'],
            'admin' => ['superadmin.events.show'],
            'guest' => ['guest.events.show'],
        ];

        $fallbacks = [
            'superadmin.events.show',
            'subadmin.events.show',
            'franchisingAdmin.events.show',
            'working.events.show',
            'nonWorking.events.show',
            'guest.events.show',
        ];

        return self::firstNamedRouteUrl($byRole[$user?->role] ?? [], $fallbacks, $id);
    }

    public static function contentShowUrl($content, ?User $user = null): ?string
    {
        $id = is_object($content) ? $content->id : $content;

        $byRole = [
            'working' => ['working.ads.show'],
            'non_working' => ['nonWorking.content.show'],
            'sub_admin' => ['subadmin.content.show'],
            'dean' => ['franchisingAdmin.contents.show', 'franchising.content.show'],
            'super_admin' => ['superadmin.content.show'],
            'admin' => ['superadmin.content.show'],
            'guest' => ['guest.contents.show'],
        ];

        $fallbacks = [
            'superadmin.content.show',
            'working.ads.show',
            'franchisingAdmin.contents.show',
            'franchising.content.show',
            'subadmin.content.show',
            'nonWorking.content.show',
            'guest.contents.show',
        ];

        return self::firstNamedRouteUrl($byRole[$user?->role] ?? [], $fallbacks, $id);
    }

    public static function contentEditUrl($content, ?User $user = null): ?string
    {
        $id = is_object($content) ? $content->id : $content;

        $byRole = [
            'sub_admin' => ['subadmin.content.edit'],
            'dean' => ['franchising.content.edit', 'franchisingAdmin.content.edit'],
            'working' => ['working.ads.show'],
            'non_working' => ['nonWorking.content.show'],
        ];

        return self::firstNamedRouteUrl(
            $byRole[$user?->role] ?? [],
            ['subadmin.content.edit', 'working.ads.show'],
            $id
        ) ?? self::contentShowUrl($content, $user);
    }

    private static function firstNamedRouteUrl(array $preferred, array $fallbacks, mixed $params = []): ?string
    {
        $candidates = array_values(array_unique(array_merge($preferred, $fallbacks)));

        foreach ($candidates as $name) {
            $url = self::namedRouteUrl($name, $params);
            if ($url) {
                return $url;
            }
        }

        return null;
    }

    private static function namedRouteUrl(string $name, mixed $params = []): ?string
    {
        if (!Route::has($name)) {
            return null;
        }

        try {
            return route($name, $params);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Get default title for notification type
     *
     * @param string $type
     * @return string
     */
    private static function getDefaultTitle(string $type): string
    {
        $titles = [
            'content_approved' => 'Content Approved',
            'content_rejected' => 'Content Rejected',
            'user_account_created' => 'Account Created',
            'franchise_application_approved' => 'Franchise Application Approved',
            'franchise_application_rejected' => 'Franchise Application Rejected',
            'franchise_application_pending' => 'Franchise Application Pending',
            'event_created' => 'New Event Created',
            'event_cancelled' => 'Event Cancelled',
            'document_uploaded' => 'Document Uploaded',
            'instructor_file_report_submitted' => 'Instructor File Report',
            'instructor_file_report_handled' => 'File Report Handled',
            'instructor_file_report_returned' => 'File Received From Secretary',
            'attendance_recorded' => 'New Attendance Logged',
            'staff_logged_in' => 'Staff Signed In',
            'announcement_published' => 'New Announcement',
            'faq_published' => 'New FAQ Published',
            'system_notification' => 'System Update',
            'user_activated' => 'Account Activated',
            'user_deactivated' => 'Account Deactivated',
            'added_to_group' => 'Added to Group Chat',
            'new_message' => 'New Message',
            'content_liked' => 'New Like',
            'content_commented' => 'New Comment',
        ];

        return $titles[$type] ?? 'Notification';
    }

    /**
     * Send notification to all admins and sub_admins
     *
     * @param string $type
     * @param array $data
     * @return void
     */
    public static function notifyAdmins(string $type, array $data = []): void
    {
        $admins = User::whereIn('role', self::adminRoles())->get();
        self::send($admins, $type, $data);
    }

    /**
     * Send notification to specific role
     *
     * @param string|array $role
     * @param string $type
     * @param array $data
     * @return void
     */
    public static function notifyRole($role, string $type, array $data = [], ?int $exceptUserId = null): void
    {
        $roles = is_array($role) ? $role : [$role];
        $users = User::query()
            ->whereIn('role', $roles)
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->get();
        self::send($users, $type, $data);
    }

    public static function notifySecretaries(string $type, array $data = [], ?int $exceptUserId = null): void
    {
        self::notifyRole('secretary', $type, $data, $exceptUserId);
    }

    public static function notifySecretariesAttendanceRecorded(User $staff, $attendance): void
    {
        $time = $attendance->time
            ? \Carbon\Carbon::parse($attendance->time)->format('g:i A')
            : now()->format('g:i A');

        $roleLabel = User::formatRoleLabel($staff->role);

        self::notifySecretaries('attendance_recorded', [
            'title' => 'New attendance logged',
            'message' => "{$staff->name} ({$roleLabel}) checked in at {$time}.",
            'icon' => 'clipboard-check',
            'color' => 'success',
            'attendance_id' => $attendance->id,
            'staff_id' => $staff->id,
            'staff_name' => $staff->name,
            'action_url' => self::namedRouteUrl('secretary.attendance.logs', ['date' => optional($attendance->date)->toDateString() ?? today()->toDateString()]),
            'action_text' => 'View logs',
        ], $staff->id);
    }

    public static function notifySecretariesStaffLoggedIn(User $user): void
    {
        if (! in_array($user->role, ['instructor_admin', 'instructor', 'secretary', 'sub_admin'], true)) {
            return;
        }

        // Avoid noisy self-alerts when a secretary signs in.
        $except = $user->role === 'secretary' ? $user->id : null;
        $roleLabel = User::formatRoleLabel($user->role);

        self::notifySecretaries('staff_logged_in', [
            'title' => 'Staff signed in',
            'message' => "{$user->name} ({$roleLabel}) just logged in.",
            'icon' => 'log-in',
            'color' => 'info',
            'staff_id' => $user->id,
            'staff_name' => $user->name,
            'action_url' => self::namedRouteUrl('secretary.dashboard'),
            'action_text' => 'Open dashboard',
        ], $except);
    }

    public static function notifySuperAdmins(string $type, array $data = []): void
    {
        self::notifyRole('super_admin', $type, $data);
    }

    public static function notifyEventPosted($event, User $poster): void
    {
        $event->loadMissing('creator');
        $creator = $event->creator;

        if ($creator && $creator->id !== $poster->id) {
            self::send($creator, 'event_posted', [
                'title' => 'Your event was posted',
                'message' => 'Super Admin posted "' . Str::limit($event->title, 50) . '".',
                'icon' => 'calendar-check',
                'color' => 'success',
                'link' => self::memberStatusUrl($creator, $event),
                'action_url' => self::memberStatusUrl($creator, $event),
                'action_text' => 'View status',
            ]);
        }

        $forApplicants = $event->purpose === 'applicants';
        $roles = $forApplicants
            ? User::memberRoles()
            : array_values(array_intersect($event->mop_roles ?? [], User::memberRoles()));

        if ($roles === []) {
            return;
        }

        $members = User::whereIn('role', $roles)
            ->when($creator, fn ($query) => $query->where('id', '!=', $creator->id))
            ->get();

        $method = strtoupper($event->payment_method ?: 'gcash');
        self::send($members, $forApplicants ? 'event_open_for_apply' : 'event_mop_posted', [
            'title' => $forApplicants ? 'Event open for apply requests' : 'Event payment details',
            'message' => $forApplicants
                ? '"' . Str::limit($event->title, 50) . '" is posted for applicants. Request to apply, then submit the application after Super Admin approves your request.'
                : '"' . Str::limit($event->title, 50) . '" includes ' . $method . ' payment details.',
            'icon' => $forApplicants ? 'store' : 'wallet',
            'color' => 'info',
            'link' => $forApplicants ? route('nonWorking.franchise.status') : route('nonWorking.events.index'),
            'action_url' => $forApplicants ? route('nonWorking.franchise.status') : route('nonWorking.events.index'),
            'action_text' => $forApplicants ? 'Request to apply' : 'View event',
        ]);
    }

    public static function notifyApplyRequestStatus($applyRequest): void
    {
        $applyRequest->loadMissing('user', 'event');
        $user = $applyRequest->user;
        if (! $user) {
            return;
        }

        $approved = $applyRequest->status === 'approved';
        self::send($user, 'apply_request_' . $applyRequest->status, [
            'title' => $approved ? 'Apply request approved' : 'Apply request updated',
            'message' => $approved
                ? 'Your request to apply for "' . Str::limit($applyRequest->event?->title ?? 'the event', 50) . '" was approved. You can submit the franchise application now.'
                : 'Your request to apply for "' . Str::limit($applyRequest->event?->title ?? 'the event', 50) . '" was ' . $applyRequest->status . '.',
            'icon' => $approved ? 'check-circle' : 'clock',
            'color' => $approved ? 'success' : 'warning',
            'link' => route('nonWorking.franchise.status'),
            'action_url' => route('nonWorking.franchise.status'),
            'action_text' => $approved ? 'Apply now' : 'View status',
        ]);
    }

    private static function memberStatusUrl(User $user, $event): string
    {
        if (in_array($user->role, User::memberRoles(), true)) {
            return route('nonWorking.posts.index');
        }

        return self::eventShowUrl($event, $user) ?? route('superadmin.events.post');
    }

    /**
     * Notify about content approval
     *
     * @param mixed $content
     * @param User $user
     * @return void
     */
    public static function notifyContentApproved($content, User $user): void
    {
        $data = [
            'title' => 'Content Approved',
            'message' => 'Your content "' . Str::limit($content->title, 50) . '" has been approved.',
            'content_id' => $content->id,
            'content_title' => $content->title,
            'approved_by' => Auth::check() ? Auth::user()->name : 'System',
            'approved_by_id' => Auth::id(),
            'approved_at' => now()->toDateTimeString(),
            'icon' => 'check-circle',
            'color' => 'success',
            'action_url' => fn (User $recipient) => self::contentShowUrl($content, $recipient),
            'action_text' => 'View Content',
            'metadata' => [
                'content_type' => get_class($content),
                'content_status' => 'approved'
            ]
        ];

        if (in_array($user->role, User::memberRoles(), true)) {
            $data['action_url'] = route('nonWorking.posts.index');
            $data['link'] = route('nonWorking.posts.index');
        }

        self::send($user, 'content_approved', $data);
    }

    /**
     * Notify about content rejection
     *
     * @param mixed $content
     * @param User $user
     * @param string|null $reason
     * @return void
     */
    public static function notifyContentRejected($content, User $user, ?string $reason = null): void
    {
        $data = [
            'title' => 'Content Rejected',
            'message' => 'Your content "' . Str::limit($content->title, 50) . '" was rejected.' .
                        ($reason ? ' Reason: ' . $reason : ''),
            'content_id' => $content->id,
            'content_title' => $content->title,
            'rejected_by' => Auth::check() ? Auth::user()->name : 'System',
            'rejected_by_id' => Auth::id(),
            'rejected_at' => now()->toDateTimeString(),
            'reason' => $reason,
            'icon' => 'x-circle',
            'color' => 'danger',
            'action_url' => fn (User $recipient) => self::contentEditUrl($content, $recipient),
            'action_text' => 'Edit Content',
            'metadata' => [
                'content_type' => get_class($content),
                'content_status' => 'rejected'
            ]
        ];

        if (in_array($user->role, User::memberRoles(), true)) {
            $data['action_url'] = route('nonWorking.posts.index');
            $data['link'] = route('nonWorking.posts.index');
        }

        self::send($user, 'content_rejected', $data);
    }

    /**
     * Notify about user account creation
     *
     * @param User $user
     * @param User $creator
     * @param string|null $password
     * @return void
     */
    public static function notifyUserCreated(User $user, User $creator, ?string $password = null): void
    {
        $data = [
            'title' => 'Account Created',
            'message' => 'A new user account has been created for you by ' . $creator->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'created_by' => $creator->name,
            'created_by_id' => $creator->id,
            'created_at' => now()->toDateTimeString(),
            'temporary_password' => $password,
            'icon' => 'user-plus',
            'color' => 'info',
            'action_url' => route('login'),
            'action_text' => 'Login Now',
            'metadata' => [
                'account_status' => $user->status,
                'requires_password_change' => !is_null($password)
            ]
        ];

        self::send($user, 'user_account_created', $data);
    }

    /**
     * Notify about franchise application status
     *
     * @param mixed $application
     * @param string $status
     * @param string|null $notes
     * @return void
     */
    public static function notifyFranchiseApplicationStatus($application, string $status, ?string $notes = null): void
{
    if (!$application->user) {
        Log::warning('Franchise application has no associated user', ['application_id' => $application->id]);
        return;
    }

    $statusMessages = [
        'approved' => 'has been approved. Your account is now business and can post MOP events',
        'rejected' => 'has been rejected',
        'pending' => 'is now pending review',
        'under_review' => 'is under review',
        'more_info_required' => 'needs more information',
    ];

    $message = $statusMessages[$status] ?? 'status has been updated to ' . $status;

    $actionUrl = fn (User $recipient) => self::firstNamedRouteUrl(
        match ($recipient->role) {
            'working' => ['working.franchise.status'],
            'business' => ['working.franchise.status'],
            'sub_admin' => ['subadmin.franchise.show'],
            'super_admin' => ['superadmin.franchise.show'],
            default => ['working.franchise.status'],
        },
        ['working.franchise.status', 'subadmin.franchise.show', 'superadmin.franchise.show'],
        $application->id
    ) ?? url('/working/franchise/status');

    $data = [
        'title' => 'Franchise Application ' . ucfirst($status),
        'message' => 'Your franchise application for "' . Str::limit($application->business_name, 50) . '" ' . $message,
        'application_id' => $application->id,
        'business_name' => $application->business_name,
        'status' => $status,
        'reviewed_by' => Auth::check() ? Auth::user()->name : 'System',
        'reviewed_by_id' => Auth::id(),
        'reviewed_at' => now()->toDateTimeString(),
        'admin_notes' => $notes,
        'icon' => self::getStatusIcon($status),
        'color' => self::getStatusColor($status),
        'action_url' => $actionUrl,
        'action_text' => 'View Application',
        'metadata' => [
            'application_type' => $application->type ?? 'standard',
            'submitted_at' => $application->created_at->toDateTimeString()
        ]
    ];

    self::send($application->user, 'franchise_application_' . $status, $data);
}
    /**
     * Get icon for status
     *
     * @param string $status
     * @return string
     */
    private static function getStatusIcon(string $status): string
    {
        return match($status) {
            'approved' => 'check-circle',
            'rejected' => 'x-circle',
            'pending', 'under_review' => 'clock',
            default => 'bell'
        };
    }

    /**
     * Get color for status
     *
     * @param string $status
     * @return string
     */
    private static function getStatusColor(string $status): string
    {
        return match($status) {
            'approved' => 'success',
            'rejected' => 'danger',
            'pending', 'under_review' => 'warning',
            default => 'primary'
        };
    }

    /**
     * Notify about event creation
     *
     * @param mixed $event
     * @param User $creator
     * @return void
     */
    public static function notifyEventCreated($event, User $creator): void
    {
        try {
            $data = [
                'title' => 'New Event Created',
                'message' => 'New event created: ' . Str::limit($event->title, 50),
                'event_id' => $event->id,
                'event_title' => $event->title,
                'event_date' => $event->event_date,
                'event_time' => $event->event_time ?? null,
                'event_location' => $event->location ?? 'TBD',
                'created_by' => $creator->name,
                'created_by_id' => $creator->id,
                'created_at' => now()->toDateTimeString(),
                'icon' => 'calendar',
                'color' => 'primary',
                'action_url' => fn (User $recipient) => self::eventShowUrl($event, $recipient),
                'action_text' => 'View Event',
                'metadata' => [
                    'event_type' => $event->type ?? 'general',
                    'event_status' => $event->status ?? 'scheduled'
                ]
            ];

            $data['message'] = 'Event "' . Str::limit($event->title, 50) . '" is waiting for you to post it.';
            $data['link'] = route('superadmin.events.post');
            $data['action_url'] = route('superadmin.events.post');
            $data['action_text'] = 'Post event';
            self::notifySuperAdmins('event_pending_post', $data);
        } catch (\Exception $e) {
            Log::error('Failed to send event created notification: ' . $e->getMessage(), [
                'event_id' => $event->id ?? null,
            ]);
        }
    }

    /**
     * Notify about event cancellation
     *
     * @param mixed $event
     * @param string|null $cancelReason
     * @return void
     */
    public static function notifyEventCancelled($event, ?string $cancelReason = null): void
    {
        try {
            $data = [
                'title' => 'Event Cancelled',
                'message' => 'The event "' . $event->title . '" has been cancelled.' .
                            ($cancelReason ? ' Reason: ' . $cancelReason : ''),
                'event_id' => $event->id,
                'event_title' => $event->title,
                'cancelled_by' => Auth::id(),
                'cancelled_by_name' => Auth::check() ? Auth::user()->name : 'System',
                'cancel_reason' => $cancelReason,
                'cancelled_at' => now()->toDateTimeString(),
                'icon' => 'calendar-x',
                'color' => 'danger',
                'action_url' => fn (User $recipient) => self::eventShowUrl($event, $recipient),
                'action_text' => 'View Details',
                'metadata' => [
                    'original_date' => $event->event_date,
                    'event_status' => 'cancelled'
                ]
            ];

            $usersToNotify = User::whereIn('role', array_merge(self::adminRoles(), ['working', 'non_working']))->get();

            // Add event creator if they're not already in the list
            if ($event->created_by && !$usersToNotify->contains('id', $event->created_by)) {
                $creator = User::find($event->created_by);
                if ($creator) {
                    $usersToNotify->push($creator);
                }
            }

            self::send($usersToNotify, 'event_cancelled', $data);

            Log::info('Event cancellation notification sent', [
                'event_id' => $event->id,
                'notified_users' => $usersToNotify->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send event cancellation notification: ' . $e->getMessage(), [
                'event_id' => $event->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify about document upload
     *
     * @param mixed $document
     * @return void
     */
    public static function notifyDocumentUploaded($document): void
    {
        $data = [
            'title' => 'Document Uploaded',
            'message' => 'New document uploaded: ' . Str::limit($document->title, 50),
            'document_id' => $document->id,
            'document_title' => $document->title,
            'document_type' => $document->file_type,
            'uploaded_by' => $document->uploader->name ?? 'System',
            'uploaded_by_id' => $document->uploaded_by,
            'uploaded_at' => now()->toDateTimeString(),
            'icon' => 'file-text',
            'color' => 'info',
            'action_url' => self::namedRouteUrl('documents.show', $document->id)
                ?? self::namedRouteUrl('documents.public.show', $document->id)
                ?? self::namedRouteUrl('subadmin.documents.show', $document->id),
            'action_text' => 'View Document',
            'metadata' => [
                'file_size' => $document->file_size,
                'file_extension' => $document->extension
            ]
        ];

        // Determine who can view this document
        $viewableRoles = $document->viewable_by;
        if (is_string($viewableRoles)) {
            $viewableRoles = json_decode($viewableRoles, true) ?? [];
        }
        if (!is_array($viewableRoles)) {
            $viewableRoles = [];
        }

        if (empty($viewableRoles) || in_array('all', $viewableRoles)) {
            $users = User::all();
        } else {
            $users = User::whereIn('role', $viewableRoles)->get();
        }

        self::send($users, 'document_uploaded', $data);
    }

    public static function notifyInstructorFileReportSubmitted($report): void
    {
        $report->loadMissing(['instructor', 'sender']);

        self::notifyRole('secretary', 'instructor_file_report_submitted', [
            'title' => 'Instructor file report',
            'message' => ($report->instructor->name ?? 'An instructor').' submitted "'.Str::limit($report->title, 50).'".',
            'icon' => 'file-text',
            'color' => 'info',
            'report_id' => $report->id,
            'action_url' => self::namedRouteUrl('secretary.file-reports.show', $report->id),
            'action_text' => 'Review report',
        ]);
    }

    public static function notifyInstructorFileReportHandled($report): void
    {
        $report->loadMissing(['instructor', 'handler']);

        if (! $report->instructor) {
            return;
        }

        self::send($report->instructor, 'instructor_file_report_handled', [
            'title' => 'File report handled',
            'message' => 'Your report "'.Str::limit($report->title, 50).'" was handled by the secretary.',
            'icon' => 'check-circle',
            'color' => 'success',
            'report_id' => $report->id,
            'action_url' => self::namedRouteUrl('instructor.file-reports.show', $report->id),
            'action_text' => 'View report',
        ]);
    }

    public static function notifyInstructorFileReportReturned($report): void
    {
        $report->loadMissing(['instructor', 'sender']);

        if (! $report->instructor) {
            return;
        }

        self::send($report->instructor, 'instructor_file_report_returned', [
            'title' => 'File received from secretary',
            'message' => ($report->sender->name ?? 'Secretary').' sent you "'.Str::limit($report->title, 50).'".',
            'icon' => 'download',
            'color' => 'info',
            'report_id' => $report->id,
            'action_url' => self::namedRouteUrl('instructor.file-reports.show', $report->id),
            'action_text' => 'Open file',
        ]);
    }

    /**
     * Notify about announcement
     *
     * @param mixed $announcement
     * @param string|array $targetAudience
     * @return void
     */
    public static function notifyAnnouncementPublished($announcement, $targetAudience = 'all'): void
    {
        $data = [
            'title' => 'New Announcement',
            'message' => Str::limit($announcement->content ?? $announcement->message, 100),
            'announcement_id' => $announcement->id,
            'announcement_title' => $announcement->title,
            'announcement_type' => $announcement->type ?? 'general',
            'created_by' => $announcement->creator->name ?? 'System',
            'created_by_id' => $announcement->created_by,
            'created_at' => now()->toDateTimeString(),
            'icon' => 'bullhorn',
            'color' => 'info',
            'action_url' => route('announcements.show', $announcement->id),
            'action_text' => 'Read More',
            'metadata' => [
                'priority' => $announcement->priority ?? 'normal',
                'expires_at' => $announcement->expires_at
            ]
        ];

        if ($targetAudience === 'all') {
            $users = User::all();
        } elseif (is_array($targetAudience)) {
            $users = User::whereIn('role', $targetAudience)->get();
        } else {
            $users = User::where('role', $targetAudience)->get();
        }

        self::send($users, 'announcement_published', $data);
    }

    /**
     * Notify about FAQ
     *
     * @param mixed $faq
     * @return void
     */
    public static function notifyFaqPublished($faq): void
    {
        $data = [
            'title' => 'New FAQ Published',
            'message' => 'New FAQ published: ' . Str::limit($faq->question, 50),
            'faq_id' => $faq->id,
            'faq_question' => $faq->question,
            'faq_answer' => Str::limit($faq->answer, 100),
            'faq_category' => $faq->category,
            'created_by' => $faq->creator->name ?? 'System',
            'created_by_id' => $faq->created_by,
            'created_at' => now()->toDateTimeString(),
            'icon' => 'question-circle',
            'color' => 'success',
            'action_url' => route('faqs.show', $faq->id),
            'action_text' => 'View FAQ',
            'metadata' => [
                'category' => $faq->category,
                'is_featured' => $faq->is_featured ?? false
            ]
        ];

        // Notify all users
        $users = User::all();
        self::send($users, 'faq_published', $data);
    }

    /**
     * System notification for important updates
     *
     * @param string $message
     * @param string $importance
     * @param array $additionalData
     * @return void
     */
    public static function notifySystemUpdate(string $message, string $importance = 'info', array $additionalData = []): void
    {
        $colors = [
            'info' => 'blue',
            'warning' => 'yellow',
            'danger' => 'red',
            'success' => 'green'
        ];

        $data = [
            'title' => 'System Update',
            'message' => $message,
            'importance' => $importance,
            'sent_at' => now()->toDateTimeString(),
            'icon' => 'cog',
            'color' => $colors[$importance] ?? 'blue',
            'action_url' => $additionalData['action_url'] ?? null,
            'action_text' => $additionalData['action_text'] ?? 'Learn More',
            'metadata' => array_merge([
                'system_version' => config('app.version', '1.0.0'),
                'environment' => app()->environment()
            ], $additionalData['metadata'] ?? [])
        ];

        // Notify all admins and sub_admins
        self::notifyAdmins('system_notification', $data);
    }

    /**
     * Notify when a user is activated
     *
     * @param User $user
     * @param User $admin
     * @return void
     */
    public static function notifyUserActivated(User $user, User $admin): void
    {
        $data = [
            'title' => 'Account Activated',
            'message' => 'Your account has been activated by ' . $admin->name . '. You can now log in.',
            'activated_by' => $admin->id,
            'activated_by_name' => $admin->name,
            'activated_at' => now()->toDateTimeString(),
            'icon' => 'user-check',
            'color' => 'success',
            'action_url' => url('/login'),
            'action_text' => 'Login Now',
            'metadata' => [
                'account_status' => 'active',
                'previous_status' => 'inactive'
            ]
        ];

        self::send($user, 'user_activated', $data);

        Log::info('User activation notification sent', [
            'user_id' => $user->id,
            'admin_id' => $admin->id,
        ]);
    }

    /**
     * Notify when a user is deactivated
     *
     * @param User $user
     * @param User $admin
     * @return void
     */
    public static function notifyUserDeactivated(User $user, User $admin): void
    {
        $data = [
            'title' => 'Account Deactivated',
            'message' => 'Your account has been deactivated by ' . $admin->name . '. Please contact support for assistance.',
            'deactivated_by' => $admin->id,
            'deactivated_by_name' => $admin->name,
            'deactivated_at' => now()->toDateTimeString(),
            'icon' => 'user-x',
            'color' => 'danger',
            'action_url' => url('/contact'),
            'action_text' => 'Contact Support',
            'metadata' => [
                'account_status' => 'inactive',
                'previous_status' => 'active'
            ]
        ];

        self::send($user, 'user_deactivated', $data);

        Log::info('User deactivation notification sent', [
            'user_id' => $user->id,
            'admin_id' => $admin->id,
        ]);
    }

    /**
     * Mark notification as read
     *
     * @param int $notificationId
     * @param int $userId
     * @return bool
     */
    public static function markAsRead(string $notificationId, int $userId): bool
    {
        try {
            return (bool) Notification::where('id', $notificationId)
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $userId)
                ->update(['read_at' => now()]);
        } catch (\Exception $e) {
            Log::error('Failed to mark notification as read: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark all notifications as read for a user
     *
     * @param int $userId
     * @return int
     */
    public static function markAllAsRead(int $userId): int
    {
        try {
            return Notification::where('notifiable_type', User::class)
                ->where('notifiable_id', $userId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } catch (\Exception $e) {
            Log::error('Failed to mark all notifications as read: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Delete a notification
     *
     * @param string $notificationId
     * @param int $userId
     * @return bool
     */
    public static function delete(string $notificationId, int $userId): bool
    {
        try {
            return (bool) Notification::where('id', $notificationId)
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $userId)
                ->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete notification: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get unread notifications count for a user
     *
     * @param int $userId
     * @return int
     */
    public static function getUnreadCount(int $userId): int
    {
        try {
            return Notification::where('notifiable_type', User::class)
                ->where('notifiable_id', $userId)
                ->whereNull('read_at')
                ->count();
        } catch (\Exception $e) {
            Log::error('Failed to get unread count: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get recent notifications for a user
     *
     * @param int $userId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getRecent(int $userId, int $limit = 5)
    {
        try {
            return Notification::where('notifiable_type', User::class)
                ->where('notifiable_id', $userId)
                ->latest()
                ->limit($limit)
                ->get()
                ->map(function ($notification) {
                    $data = $notification->data ?? [];
                    $notification->title = $data['title'] ?? self::getDefaultTitle($notification->type);
                    $notification->message = $data['message'] ?? '';
                    $notification->icon = $data['icon'] ?? 'bell';
                    $notification->color = $data['color'] ?? 'primary';
                    $notification->action_url = $data['action_url'] ?? $data['link'] ?? null;
                    $notification->created_at_diff = $notification->created_at->diffForHumans();
                    $notification->is_unread = is_null($notification->read_at);
                    return $notification;
                });
        } catch (\Exception $e) {
            Log::error('Failed to get recent notifications: ' . $e->getMessage());
            return collect();
        }
    }
}
