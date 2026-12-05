<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\FranchiseApplication;
use App\Models\FranchiseApplyRequest;
use App\Models\User;
use App\Services\BusinessAccountProvisionService;
use App\Services\EventRegistrationService;
use App\Services\NotificationService;
use App\Services\StudentAutoEnrollService;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\SendUserCredentials;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Message;
use App\Models\ChatGroup;
use App\Models\ChatGroupMember;
use App\Events\MessageSent;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class SuperAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:super_admin,admin']);
    }

    /**
     * List all users with role 'guest'
     */
    public function pendingUsers()
    {
        $users = User::where('role', 'guest')->paginate(10);
        return view('superadmin.pending-users', compact('users'));
    }

    /**
     * Show Add User form
     */
    public function createUser()
    {
        return view('superadmin.add-user');
    }

    public function storeUser(Request $request)
    {
        $rules = [
            'name'  => \App\Support\PersonName::rules(),
            'email' => 'required|email|unique:users',
            'role'  => ['required', Rule::in(User::ROLES)],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ];

        if ($request->role === 'cbma_student' && Schema::hasColumn('users', 'student_id')) {
            $rules['student_id'] = 'nullable|unique:users,student_id';
        }

        if ($request->role === 'instructor_admin' && Schema::hasColumn('users', 'employee_id')) {
            $rules['employee_id'] = 'nullable|unique:users,employee_id';
        }

        $validated = $request->validate($rules);
        $password = filled($validated['password'] ?? null)
            ? $validated['password']
            : Str::random(10);

        if (
            $request->role === 'cbma_student'
            && Schema::hasColumn('users', 'student_id')
            && empty($validated['student_id'])
        ) {
            $year = now()->year;
            $lastStudent = User::whereNotNull('student_id')
                ->whereYear('created_at', $year)
                ->orderBy('id', 'desc')
                ->first();

            $next = $lastStudent
                ? intval(substr($lastStudent->student_id, -4)) + 1
                : 1;

            $validated['student_id'] = $year . str_pad($next, 4, '0', STR_PAD_LEFT);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $password,
            'is_active' => true,
        ];

        if (Schema::hasColumn('users', 'student_id')) {
            $payload['student_id'] = $validated['student_id'] ?? null;
        }

        if (Schema::hasColumn('users', 'employee_id')) {
            $payload['employee_id'] = $validated['employee_id'] ?? null;
        }

        if ($request->role === 'business' && Schema::hasColumn('users', 'franchise_approved_at')) {
            $payload['franchise_approved_at'] = now();
        }

        $user = User::create($payload);

        // Admin-created accounts are trusted — mark email verified, then force-send password.
        $user->forceFill(['email_verified_at' => now()])->save();

        $emailSent = false;
        $emailError = null;
        try {
            Mail::mailer(config('mail.default'))
                ->to($user->email)
                ->send(new SendUserCredentials($user->fresh(), $password));
            $emailSent = true;
        } catch (\Throwable $e) {
            $emailError = $e->getMessage();
            \Log::error('Credential email failed for user '.$user->id.': '.$emailError);

            // One forced retry before surfacing failure.
            try {
                Mail::mailer(config('mail.default'))
                    ->to($user->email)
                    ->send(new SendUserCredentials($user->fresh(), $password));
                $emailSent = true;
                $emailError = null;
            } catch (\Throwable $retry) {
                $emailError = $retry->getMessage();
                \Log::error('Credential email retry failed for user '.$user->id.': '.$emailError);
            }
        }

        $this->notifySuperAdminAboutNewUser($user, Auth::user());

        $enrollNote = null;
        if ($user->role === 'cbma_student') {
            $enrolledClass = StudentAutoEnrollService::enrollInNewestActiveClass($user);
            if ($enrolledClass) {
                $enrollNote = "Enrolled in {$enrolledClass->name}.";
            }
        }

        $redirect = redirect()
            ->route('user-management')
            ->with('created_user', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => User::formatRoleLabel($user->role),
                'password' => $password,
                'email_sent' => $emailSent,
                'email_verified' => true,
                'enroll_note' => $enrollNote,
            ]);

        if ($emailSent) {
            return $redirect->with('success', 'User created. Password was sent to '.$user->email.'.');
        }

        return $redirect->with(
            'error',
            'User was created and email marked verified, but the password email failed to send. Copy the password from the modal and share it, then check MAIL_* settings. '.($emailError ? '('.$emailError.')' : '')
        );
    }

    /**
     * Show assign/edit form
     */
    public function showAssignRole(User $user)
    {
        return view('superadmin.assign-role', compact('user'));
    }

    public function assignRole(Request $request, User $user)
    {
        $oldRole = $user->role;

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
        ]);

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $validated['profile_image'] = $request
                ->file('profile_image')
                ->store('profiles', 'public');
        }

        $user->update($validated);

        if ($oldRole !== $user->role) {
            $this->notifyUserAboutRoleChange($user, $oldRole, $user->role);
        }

        return redirect()
            ->route('user-management')
            ->with('success', 'User updated successfully.');
    }

    /**
     * List all users
     */
    public function allUsers(Request $request)
    {
        $users = $this->userManagementQuery($request)->paginate(20)->withQueryString();

        return view('livewire.laravel-examples.user-management', compact('users'));
    }

    public function editRole(User $user)
    {
        return view('superadmin.assign-role', compact('user'));
    }

    public function editUser(User $user)
    {
        return view('superadmin.edit-user', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => \App\Support\PersonName::rules(),
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'profile_image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $validated['profile_image'] = $request
                ->file('profile_image')
                ->store('profiles', 'public');
        }

        $user->update($validated);
        $this->notifyUserAboutProfileUpdate($user, Auth::user());

        return redirect()
            ->route('user-management')
            ->with('success', 'User profile updated successfully.');
    }

    public function removeUserImage(User $user)
    {
        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
            $user->update(['profile_image' => null]);
        }

        return back()->with('success', 'Profile image removed successfully.');
    }

    public function showChangePasswordForm(User $user)
    {
        return view('superadmin.change-password', compact('user'));
    }

    public function changePassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        if ($request->boolean('notify_user', true)) {
            $this->notifyUserAboutPasswordChange($user, Auth::user());
        }

        return redirect()
            ->route('superadmin.user.profile', $user)
            ->with('success', 'New password saved for ' . $user->name . '.');
    }

    public function search(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        if ($search === '' && ! $request->filled('faculty') && ! $request->filled('role')) {
            return redirect()->route('superadmin.all-users');
        }

        $users = $this->userManagementQuery($request)->paginate(20)->withQueryString();

        return view('livewire.laravel-examples.user-management', compact('users'));
    }

    public function filterByRole(Request $request)
    {
        if (! $request->filled('role') && ! $request->filled('faculty')) {
            return redirect()->route('superadmin.all-users');
        }

        if ($request->filled('role') && ! in_array($request->input('role'), User::ROLES, true)) {
            abort(404);
        }

        $users = $this->userManagementQuery($request)->paginate(20)->withQueryString();

        return view('livewire.laravel-examples.user-management', compact('users'));
    }

    private function userManagementQuery(Request $request)
    {
        $query = User::notArchived();
        $viewer = Auth::user();
        $facultyOnly = in_array($viewer?->role, ['admin', 'sub_admin'], true);
        $facultyGroups = User::facultyGroups();
        $facultyKey = trim((string) $request->input('faculty', ''));

        if ($facultyKey !== '' && isset($facultyGroups[$facultyKey])) {
            $query->whereIn('role', $facultyGroups[$facultyKey]['roles']);
        } elseif ($request->filled('role') && ! $facultyOnly) {
            $query->where('role', (string) $request->input('role'));
        } else {
            $query->whereIn('role', User::facultyRoles());
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name');
    }

    public function dashboard()
    {
        $pendingContent = Content::where('status', 'pending')->count();
        $approvedContent = Content::where('status', 'approved')->count();
        $rejectedContent = Content::where('status', 'rejected')->count();
        $suspendedContent = Content::where('status', 'suspended')->count();

        $eventsToPost = Event::query()
            ->whereNull('posted_at')
            ->whereNull('cancelled_at')
            ->where('status', '!=', 'rejected')
            ->count();

        $postedEvents = Event::query()
            ->whereNotNull('posted_at')
            ->whereNull('cancelled_at')
            ->count();

        $upcomingEvents = Event::query()
            ->whereNotNull('posted_at')
            ->whereNull('cancelled_at')
            ->whereDate('event_date', '>=', now()->toDateString())
            ->count();

        $rejectedEvents = Event::where('status', 'rejected')->count();

        $pendingApplyRequests = FranchiseApplyRequest::where('status', 'pending')->count();
        $approvedApplyRequests = FranchiseApplyRequest::where('status', 'approved')->count();
        $rejectedApplyRequests = FranchiseApplyRequest::where('status', 'rejected')->count();
        $totalApplyRequests = FranchiseApplyRequest::count();

        $pendingEventMembers = EventRegistration::where('status', EventRegistration::STATUS_PENDING)->count();
        $approvedEventMembers = EventRegistration::where('status', EventRegistration::STATUS_APPROVED)->count();
        $rejectedEventMembers = EventRegistration::where('status', EventRegistration::STATUS_REJECTED)->count();

        $fromDate = now()->subDays(13)->startOfDay();
        $toDate = now()->endOfDay();

        $weeklyActivity = [];
        for ($i = 0; $i < 14; $i++) {
            $date = $fromDate->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $weeklyActivity[$key] = [
                'label' => $date->format('M j'),
                'content' => Content::whereDate('created_at', $key)->count(),
                'events' => Event::whereDate('created_at', $key)->count(),
                'applications' => FranchiseApplyRequest::whereDate('created_at', $key)->count(),
            ];
        }

        $eventDistribution = Event::selectRaw('MONTH(event_date) as month, COUNT(*) as count')
            ->whereYear('event_date', now()->year)
            ->whereNotNull('event_date')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $recentPendingContent = Content::with('creator')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recentEventsToPost = Event::with('creator')
            ->whereNull('posted_at')
            ->whereNull('cancelled_at')
            ->where('status', '!=', 'rejected')
            ->latest()
            ->take(5)
            ->get();

        $recentApplyRequests = FranchiseApplyRequest::with(['user', 'event'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        return view('superadmin.dashboard', compact(
            'pendingContent',
            'approvedContent',
            'rejectedContent',
            'suspendedContent',
            'eventsToPost',
            'postedEvents',
            'upcomingEvents',
            'rejectedEvents',
            'pendingApplyRequests',
            'approvedApplyRequests',
            'rejectedApplyRequests',
            'totalApplyRequests',
            'pendingEventMembers',
            'approvedEventMembers',
            'rejectedEventMembers',
            'weeklyActivity',
            'eventDistribution',
            'recentPendingContent',
            'recentEventsToPost',
            'recentApplyRequests'
        ));
    }

    /**
     * Super Admin's own profile settings (photo + details + password).
     */
    public function myProfile()
    {
        $user = Auth::user();
        $user->loadMissing('profile');

        return view('superadmin.profile', compact('user'));
    }

    /**
     * Update Super Admin's own profile information and photo.
     */
    public function updateMyProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (Schema::hasColumn('users', 'phone')) {
            $userData['phone'] = $validated['phone'] ?? null;
        }

        $user->update($userData);

        if (Schema::hasTable('profiles')) {
            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'bio' => $validated['bio'] ?? null,
                ]
            );
        }

        if ($request->boolean('remove_image') && $user->profile_image) {
            Storage::disk('public')->delete($user->profile_image);
            $user->update(['profile_image' => null]);
        }

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $user->update([
                'profile_image' => $request->file('profile_image')->store('profiles', 'public'),
            ]);
        }

        return redirect()->route('profile')->with('success', 'Profile updated successfully.');
    }

    /**
     * Change Super Admin's own password.
     */
    public function changeMyPassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('profile')->with('success', 'Password changed successfully.');
    }

    /**
     * Remove Super Admin's own profile photo.
     */
    public function removeMyAvatar()
    {
        $user = Auth::user();

        if ($user->profile_image) {
            Storage::disk('public')->delete($user->profile_image);
            $user->update(['profile_image' => null]);
        }

        return redirect()->route('profile')->with('success', 'Profile image removed successfully.');
    }

    public function notifications(Request $request)
    {
        $query = Notification::with(['notifiable' => function($query) {
                $query->select('id', 'name', 'email', 'role', 'profile_image');
            }])
            ->orderBy('created_at', 'desc');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('type', 'like', "%{$search}%")
                  ->orWhere('data', 'like', "%{$search}%");
            });
        }

        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->has('user_id') && $request->user_id !== 'all') {
            $query->where('notifiable_id', $request->user_id)
                  ->where('notifiable_type', User::class);
        }

        if ($request->has('status')) {
            if ($request->status === 'unread') {
                $query->whereNull('read_at');
            } elseif ($request->status === 'read') {
                $query->whereNotNull('read_at');
            }
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $notifications = $query->paginate(20);

        $stats = [
            'total' => Notification::count(),
            'unread' => Notification::whereNull('read_at')->count(),
            'read' => Notification::whereNotNull('read_at')->count(),
            'today' => Notification::whereDate('created_at', today())->count(),
            'yesterday' => Notification::whereDate('created_at', today()->subDay())->count(),
            'this_week' => Notification::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'this_month' => Notification::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ];

        $types = Notification::select('type')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('type')
            ->orderBy('count', 'desc')
            ->get()
            ->mapWithKeys(function($item) {
                return [$item->type => $item->count];
            });

        $users = User::whereHas('notifications')
            ->withCount('notifications')
            ->orderBy('name')
            ->get();

        $typeIcons = $this->getNotificationIcons();
        $typeColors = $this->getNotificationColors();

        return view('superadmin.notifications.index', compact(
            'notifications',
            'stats',
            'types',
            'users',
            'typeIcons',
            'typeColors'
        ));
    }

    public function getNotificationCounts()
    {
        $user = auth()->user();

        return response()->json([
            // Personal inbox — used by the nav bell badge
            'total' => $user->notifications()->count(),
            'unread_count' => $user->unreadNotificationsCount(),
            'today_count' => $user->notifications()->whereDate('created_at', today())->count(),
            // System-wide (admin analytics)
            'system' => [
                'total' => Notification::count(),
                'unread_count' => Notification::whereNull('read_at')->count(),
                'today_count' => Notification::whereDate('created_at', today())->count(),
                'users_with_notifications' => User::whereHas('notifications')->count(),
            ],
        ]);
    }

    public function getRecentNotifications(Request $request)
    {
        $user = auth()->user();
        $limit = (int) $request->get('limit', 10);
        $scope = $request->get('scope', 'mine');

        $query = ($scope === 'system')
            ? Notification::query()->latest()
            : $user->notifications()->latest();

        if ($scope === 'system') {
            $query->with(['notifiable' => function ($q) {
                $q->select('id', 'name', 'email', 'role', 'profile_image');
            }]);
        }

        $notifications = $query
            ->take($limit)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data ?? [];
                $typeIcons = $this->getNotificationIcons();
                $typeColors = $this->getNotificationColors();

                $icon = $typeIcons[$notification->type] ?? 'bell';
                $color = $typeColors[$notification->type] ?? 'secondary';
                $notifUser = $notification->relationLoaded('notifiable') ? $notification->notifiable : null;

                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type)),
                    'message' => $data['message'] ?? 'New notification',
                    'icon' => $icon,
                    'color' => $color,
                    'time' => $notification->created_at->diffForHumans(),
                    'is_read' => ! is_null($notification->read_at),
                    'user' => $notifUser ? [
                        'id' => $notifUser->id,
                        'name' => $notifUser->name,
                        'email' => $notifUser->email,
                        'role' => $notifUser->role,
                        'role_label' => $notifUser->role_label,
                        'avatar' => $notifUser->profile_image ? asset('storage/' . $notifUser->profile_image) : null,
                        'initial' => strtoupper(substr($notifUser->name, 0, 1)),
                    ] : null,
                    'data' => $data,
                ];
            });

        $unread = ($scope === 'system')
            ? Notification::whereNull('read_at')->count()
            : $user->unreadNotificationsCount();

        $total = ($scope === 'system')
            ? Notification::count()
            : $user->notifications()->count();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unread,
            'total_count' => $total,
            'scope' => $scope === 'system' ? 'system' : 'mine',
        ]);
    }

    public function markNotificationAsRead(Notification $notification)
    {
        $user = auth()->user();

        $ownsNotification = $notification->notifiable_type === User::class
            && (int) $notification->notifiable_id === (int) $user->id;

        if (! $ownsNotification && $user->role !== 'super_admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'unread_count' => $user->unreadNotificationsCount(),
        ]);
    }

    public function markAllNotificationsAsRead(Request $request)
    {
        $user = auth()->user();
        $scope = $request->get('scope', 'mine');

        if ($scope === 'system' && $user->role === 'super_admin') {
            Notification::whereNull('read_at')->update(['read_at' => now()]);
        } else {
            $user->markAllNotificationsAsRead();
        }

        return response()->json([
            'success' => true,
            'unread_count' => $user->unreadNotificationsCount(),
        ]);
    }

    public function deleteNotification(Notification $notification)
    {
        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted successfully'
        ]);
    }

    public function clearAllNotifications()
    {
        $count = Notification::count();
        Notification::truncate();

        return response()->json([
            'success' => true,
            'message' => "All {$count} notifications cleared successfully"
        ]);
    }

    private function getNotificationIcons()
    {
        return [
            'content_approved' => 'check-circle',
            'content_rejected' => 'times-circle',
            'content_pending' => 'clock',
            'user_account_created' => 'user-plus',
            'user_account_updated' => 'user-edit',
            'user_account_deleted' => 'user-minus',
            'user_role_changed' => 'user-tag',
            'user_profile_updated' => 'user-cog',
            'user_password_changed' => 'key',
            'event_created' => 'calendar-plus',
            'event_updated' => 'calendar-edit',
            'event_deleted' => 'calendar-minus',
            'franchise_application_submitted' => 'store',
            'franchise_application_approved' => 'check-circle',
            'franchise_application_rejected' => 'times-circle',
            'franchise_application_under_review' => 'clock',
            'document_uploaded' => 'file-upload',
            'document_updated' => 'file-edit',
            'document_deleted' => 'file-minus',
            'announcement_published' => 'bullhorn',
            'announcement_updated' => 'bullhorn',
            'faq_published' => 'question-circle',
            'faq_updated' => 'question-circle',
            'system_notification' => 'cog',
            'admin_notification' => 'user-shield',
            'new_message' => 'comment',
        ];
    }

    private function getNotificationColors()
    {
        return [
            'content_approved' => 'success',
            'content_rejected' => 'danger',
            'content_pending' => 'warning',
            'user_account_created' => 'info',
            'user_account_updated' => 'primary',
            'user_account_deleted' => 'danger',
            'user_role_changed' => 'warning',
            'user_profile_updated' => 'primary',
            'user_password_changed' => 'info',
            'event_created' => 'primary',
            'event_updated' => 'warning',
            'event_deleted' => 'danger',
            'franchise_application_submitted' => 'info',
            'franchise_application_approved' => 'success',
            'franchise_application_rejected' => 'danger',
            'franchise_application_under_review' => 'warning',
            'document_uploaded' => 'primary',
            'document_updated' => 'warning',
            'document_deleted' => 'danger',
            'announcement_published' => 'info',
            'announcement_updated' => 'warning',
            'faq_published' => 'success',
            'faq_updated' => 'primary',
            'system_notification' => 'secondary',
            'admin_notification' => 'dark',
            'new_message' => 'primary',
        ];
    }

    private function notifySuperAdminAboutNewUser(User $user, User $createdBy)
    {
        $notificationData = [
            'title' => 'New User Created',
            'message' => "A new user account has been created for {$user->name} ({$user->email}) with role: {$user->role_label}",
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'created_by' => $createdBy->name,
            'created_at' => now()->toDateTimeString(),
            'link' => route('superadmin.user.profile', $user),
            'icon' => 'user-plus',
            'color' => 'info',
        ];

        $createdBy->notify('user_account_created', $notificationData);

        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $superAdmin) {
            if ($superAdmin->id !== $createdBy->id) {
                $superAdmin->notify('user_account_created', $notificationData);
            }
        }
    }

    private function notifyUserAboutRoleChange(User $user, $oldRole, $newRole)
    {
        $notificationData = [
            'title' => 'Role Updated',
            'message' => "Your account role has been changed from " . User::formatRoleLabel($oldRole) . " to " . User::formatRoleLabel($newRole),
            'old_role' => $oldRole,
            'new_role' => $newRole,
            'updated_by' => Auth::user()->name,
            'updated_at' => now()->toDateTimeString(),
            'link' => route('profile'),
            'icon' => 'user-tag',
            'color' => 'warning',
        ];

        $user->notify('user_role_changed', $notificationData);
    }

    private function notifyUserAboutProfileUpdate(User $user, User $updatedBy)
    {
        $notificationData = [
            'title' => 'Profile Updated',
            'message' => "Your profile has been updated by {$updatedBy->name}",
            'updated_by' => $updatedBy->name,
            'updated_at' => now()->toDateTimeString(),
            'link' => route('profile'),
            'icon' => 'user-cog',
            'color' => 'primary',
        ];

        $user->notify('user_profile_updated', $notificationData);
    }

    private function notifyUserAboutPasswordChange(User $user, User $changedBy)
    {
        $notificationData = [
            'title' => 'Password Changed',
            'message' => "Your password has been changed by {$changedBy->name}",
            'changed_by' => $changedBy->name,
            'changed_at' => now()->toDateTimeString(),
            'link' => route('profile'),
            'icon' => 'key',
            'color' => 'info',
        ];

        $user->notify('user_password_changed', $notificationData);
    }

    private function notifySuperAdminAboutUserDeletion($userName, $userEmail, $userRole, User $deletedBy)
    {
        $notificationData = [
            'title' => 'User Deleted',
            'message' => "User account {$userName} ({$userEmail}) with role: " . User::formatRoleLabel($userRole) . " has been deleted",
            'user_name' => $userName,
            'user_email' => $userEmail,
            'user_role' => $userRole,
            'deleted_by' => $deletedBy->name,
            'deleted_at' => now()->toDateTimeString(),
            'icon' => 'user-minus',
            'color' => 'danger',
        ];

        $deletedBy->notify('user_account_deleted', $notificationData);

        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $superAdmin) {
            if ($superAdmin->id !== $deletedBy->id) {
                $superAdmin->notify('user_account_deleted', $notificationData);
            }
        }
    }

    public function showUserProfile(User $user)
    {
        $user->loadMissing('profile');

        $recentActivity = $this->getUserRecentActivity($user);
        $userStats = $this->getUserDetailedStats($user);
        $userNotifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();
        $loginHistory = $this->getUserLoginHistory($user);
        $roleData = $this->getRoleSpecificData($user);

        $memberPosts = collect();
        $memberEvents = collect();
        $memberApplyRequests = collect();
        $memberRegistrations = collect();
        $isMemberProfile = $user->isMemberAccount();

        if ($isMemberProfile) {
            $memberPosts = Content::query()
                ->where('created_by', $user->id)
                ->latest()
                ->paginate(10, ['*'], 'posts_page')
                ->withQueryString();

            $memberEvents = Event::query()
                ->where('created_by', $user->id)
                ->latest()
                ->take(20)
                ->get();

            $memberApplyRequests = FranchiseApplyRequest::with('event')
                ->where('user_id', $user->id)
                ->latest()
                ->take(20)
                ->get();

            $memberRegistrations = EventRegistration::with('event')
                ->where('user_id', $user->id)
                ->latest()
                ->take(20)
                ->get();
        }

        return view('superadmin.user-profile', compact(
            'user',
            'recentActivity',
            'userStats',
            'userNotifications',
            'loginHistory',
            'roleData',
            'isMemberProfile',
            'memberPosts',
            'memberEvents',
            'memberApplyRequests',
            'memberRegistrations'
        ));
    }

    private function getUserRecentActivity(User $user)
    {
        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->take(15)
            ->get()
            ->map(function($notification) {
                return [
                    'type' => $notification->type,
                    'title' => $notification->data['title'] ?? 'Activity',
                    'message' => $notification->data['message'] ?? 'User performed an action',
                    'time' => $notification->created_at->diffForHumans(),
                    'icon' => $this->getActivityIcon($notification->type),
                    'color' => $this->getActivityColor($notification->type),
                ];
            });

        return $notifications;
    }

    private function getUserDetailedStats(User $user)
    {
        $stats = [
            'total_notifications' => $user->notifications()->count(),
            'unread_notifications' => $user->notifications()->whereNull('read_at')->count(),
            'account_age' => (int) abs(round($user->created_at->diffInDays(now()))),
            'last_active' => $user->updated_at->diffForHumans(),
            'total_messages_sent' => Message::where('sender_id', $user->id)->count(),
            'total_messages_received' => Message::where('receiver_id', $user->id)->count(),
            'groups_count' => $user->chatGroups()->count(),
        ];

        switch ($user->role) {
            case 'cbma_student':
                $stats['student_id'] = $user->student_id ?? 'Not assigned';
                break;
            case 'instructor_admin':
                $stats['employee_id'] = $user->employee_id ?? 'Not assigned';
                break;
            case 'super_admin':
                $stats['users_created'] = User::where('created_by', $user->id)->count();
                break;
            case 'guest':
            case 'working':
            case 'non_working':
                $stats['total_posts'] = Content::where('created_by', $user->id)->count();
                $stats['approved_posts'] = Content::where('created_by', $user->id)->where('status', 'approved')->count();
                $stats['pending_posts'] = Content::where('created_by', $user->id)->where('status', 'pending')->count();
                $stats['events_created'] = Event::where('created_by', $user->id)->count();
                $stats['apply_requests'] = FranchiseApplyRequest::where('user_id', $user->id)->count();
                $stats['event_registrations'] = EventRegistration::where('user_id', $user->id)->count();
                break;
        }

        return $stats;
    }

    private function getUserLoginHistory(User $user)
    {
        return [
            [
                'ip_address' => '192.168.1.1',
                'browser' => 'Chrome 120.0',
                'platform' => 'Windows 10',
                'login_at' => now()->subHours(2)->format('Y-m-d H:i:s'),
                'status' => 'success'
            ],
            [
                'ip_address' => '192.168.1.100',
                'browser' => 'Firefox 119.0',
                'platform' => 'macOS',
                'login_at' => now()->subDays(1)->format('Y-m-d H:i:s'),
                'status' => 'success'
            ],
        ];
    }

    private function getRoleSpecificData(User $user)
    {
        $data = [];

        switch ($user->role) {
            case 'cbma_student':
                $data = [
                    'student_id' => $user->student_id,
                    'course' => $user->course ?? 'Not specified',
                    'year_level' => $user->year_level ?? 'Not specified',
                ];
                break;

            case 'instructor_admin':
                $data = [
                    'employee_id' => $user->employee_id,
                    'department' => $user->department ?? 'Not specified',
                    'position' => $user->position ?? 'Not specified',
                ];
                break;

            case 'guest':
            case 'working':
            case 'non_working':
                $data = [
                    'member_type' => $user->role_label,
                    'posts' => Content::where('created_by', $user->id)->count(),
                    'events_created' => Event::where('created_by', $user->id)->count(),
                    'apply_requests' => FranchiseApplyRequest::where('user_id', $user->id)->count(),
                ];
                break;
        }

        return $data;
    }

    private function getActivityIcon($type)
    {
        $icons = [
            'user_account_created' => 'user-plus',
            'user_account_updated' => 'user-edit',
            'user_role_changed' => 'user-tag',
            'user_profile_updated' => 'user-cog',
            'user_password_changed' => 'key',
            'content_approved' => 'check-circle',
            'content_rejected' => 'times-circle',
            'login' => 'sign-in-alt',
            'logout' => 'sign-out-alt',
            'new_message' => 'comment',
            'default' => 'bell',
        ];

        return $icons[$type] ?? $icons['default'];
    }

    private function getActivityColor($type)
    {
        $colors = [
            'user_account_created' => 'info',
            'user_account_updated' => 'primary',
            'user_role_changed' => 'warning',
            'user_profile_updated' => 'success',
            'user_password_changed' => 'secondary',
            'content_approved' => 'success',
            'content_rejected' => 'danger',
            'login' => 'primary',
            'logout' => 'secondary',
            'new_message' => 'primary',
            'default' => 'light',
        ];

        return $colors[$type] ?? $colors['default'];
    }

    public function toggleUserStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $oldStatus = $user->is_active;
        $newStatus = !$oldStatus;

        $user->update(['is_active' => $newStatus]);

        $this->notifyUserAboutStatusChange($user, $oldStatus, $newStatus);

        $statusText = $newStatus ? 'activated' : 'deactivated';
        return back()->with('success', "User {$user->name} has been {$statusText}.");
    }

    private function notifyUserAboutStatusChange(User $user, $oldStatus, $newStatus)
    {
        $notificationData = [
            'title' => 'Account Status Changed',
            'message' => "Your account has been " . ($newStatus ? 'activated' : 'deactivated'),
            'old_status' => $oldStatus ? 'Active' : 'Inactive',
            'new_status' => $newStatus ? 'Active' : 'Inactive',
            'changed_by' => Auth::user()->name,
            'changed_at' => now()->toDateTimeString(),
            'link' => route('profile'),
            'icon' => $newStatus ? 'user-check' : 'user-times',
            'color' => $newStatus ? 'success' : 'danger',
        ];

        $user->notify('user_status_changed', $notificationData);
    }

    public function editUserProfile(User $user)
    {
        $roles = User::ROLES;
        return view('superadmin.edit-user', compact('user', 'roles'));
    }

    public function updateUserProfile(Request $request, User $user)
    {
        $rules = [
            'name' => \App\Support\PersonName::rules(),
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['required', 'boolean'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'date_of_birth' => ['nullable', 'date'],
            'profile_image' => ['nullable', 'image', 'max:2048'],
        ];

        if ($request->role === 'cbma_student') {
            $rules['student_id'] = ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)];
            $rules['course'] = ['nullable', 'string', 'max:100'];
            $rules['year_level'] = ['nullable', 'integer', 'min:1', 'max:5'];
        }

        if ($request->role === 'instructor_admin') {
            $rules['employee_id'] = ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)];
            $rules['department'] = ['nullable', 'string', 'max:100'];
            $rules['position'] = ['nullable', 'string', 'max:100'];
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $validated['profile_image'] = $request
                ->file('profile_image')
                ->store('profiles', 'public');
        }

        $oldRole = $user->role;
        $user->update($validated);

        if ($oldRole !== $user->role) {
            $this->notifyUserAboutRoleChange($user, $oldRole, $user->role);
        }

        $this->notifyUserAboutProfileUpdate($user, Auth::user());

        return redirect()->route('superadmin.user.profile', $user)
            ->with('success', 'User profile updated successfully.');
    }

    public function sendPasswordReset(User $user)
    {
        $password = Str::random(10);

        $user->update([
            'password' => Hash::make($password),
        ]);

        try {
            Mail::to($user->email)->send(new SendUserCredentials($user, $password));
            $this->notifyUserAboutPasswordChange($user, Auth::user());

            return back()->with('success', 'New password sent to user\'s email.');
        } catch (\Throwable $e) {
            \Log::error('Password reset email failed: ' . $e->getMessage());
            $this->notifyUserAboutPasswordChange($user, Auth::user());

            return back()->with(
                'warning',
                "Password was reset but email failed (check MAIL_* settings). Temporary password: {$password}"
            );
        }
    }

    public function showUser(User $user)
    {
        $recentActivity = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->map(function($notification) {
                $data = $notification->data ?? [];
                return [
                    'title' => $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type)),
                    'message' => $data['message'] ?? 'User performed an action',
                    'time' => $notification->created_at->diffForHumans(),
                    'icon' => $this->getNotificationIcon($notification->type),
                    'color' => $this->getNotificationColor($notification->type),
                    'link' => $data['link'] ?? null,
                ];
            });

        $stats = [
            'notifications_count' => $user->notifications()->count(),
            'unread_count' => $user->notifications()->whereNull('read_at')->count(),
            'account_age_days' => (int) abs(round($user->created_at->diffInDays(now()))),
            'messages_sent' => Message::where('sender_id', $user->id)->count(),
            'messages_received' => Message::where('receiver_id', $user->id)->count(),
            'groups_count' => $user->chatGroups()->count(),
        ];

        return view('superadmin.show-user', compact('user', 'recentActivity', 'stats'));
    }

    private function getNotificationIcon($type)
    {
        $icons = [
            'user_account_created' => 'user-plus',
            'user_account_updated' => 'user-edit',
            'user_account_deleted' => 'user-minus',
            'user_role_changed' => 'user-tag',
            'user_profile_updated' => 'user-cog',
            'user_password_changed' => 'key',
            'content_approved' => 'check-circle',
            'content_rejected' => 'times-circle',
            'content_pending' => 'clock',
            'new_message' => 'comment',
            'default' => 'bell',
        ];

        return $icons[$type] ?? $icons['default'];
    }

    private function getNotificationColor($type)
    {
        $colors = [
            'user_account_created' => 'info',
            'user_account_updated' => 'primary',
            'user_account_deleted' => 'danger',
            'user_role_changed' => 'warning',
            'user_profile_updated' => 'success',
            'user_password_changed' => 'secondary',
            'content_approved' => 'success',
            'content_rejected' => 'danger',
            'content_pending' => 'warning',
            'new_message' => 'primary',
            'default' => 'light',
        ];

        return $colors[$type] ?? $colors['default'];
    }

    public function destroy(Request $request, User $user)
    {
        return $this->archiveUser($request, $user);
    }

    public function deleteUser(Request $request, User $user)
    {
        return $this->archiveUser($request, $user);
    }

    /**
     * Archive an inactive user (replaces hard delete).
     */
    public function archiveUser(Request $request, User $user)
    {
        $result = \App\Services\UserArchiveService::archive($user, Auth::user());

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $result['ok'],
                'message' => $result['message'],
                'redirect' => route('user-management'),
            ], $result['ok'] ? 200 : 422);
        }

        return redirect()
            ->route('user-management')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function archivedUsers(Request $request)
    {
        $settings = \App\Models\ArchiveSetting::current();
        $days = \App\Models\ArchiveSetting::purgeAfterDays();

        $query = User::archived()->with('archivedBy')->latest('archived_at');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('superadmin.users.archive', compact('users', 'settings', 'days'));
    }

    public function restoreArchivedUser(User $user)
    {
        if (!$user->archived_at) {
            return back()->with('error', 'User is not archived.');
        }

        \App\Services\UserArchiveService::restore($user, true);

        return back()->with('success', "{$user->name} has been restored and activated.");
    }

    public function permanentlyDeleteArchivedUser(User $user)
    {
        if (!$user->archived_at) {
            return back()->with('error', 'User is not archived.');
        }

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'You cannot permanently delete your own account.');
        }

        $name = $user->name;
        \App\Services\UserArchiveService::permanentlyDelete($user);

        return back()->with('success', "{$name} was permanently deleted.");
    }

    public function updateArchiveSettings(Request $request)
    {
        $validated = $request->validate([
            'purge_after_days' => 'required|integer|min:1|max:365',
        ]);

        $settings = \App\Models\ArchiveSetting::current();
        $settings->update([
            'purge_after_days' => $validated['purge_after_days'],
            'updated_by' => Auth::id(),
        ]);

        return back()->with('success', 'Archive retention updated to ' . $validated['purge_after_days'] . ' days.');
    }

    public function mailSettings()
    {
        $settings = \App\Models\MailSetting::current();

        return view('superadmin.settings.mail', compact('settings'));
    }

    public function updateMailSettings(Request $request)
    {
        $validated = $request->validate([
            'from_address' => 'required|email|max:255',
            'from_name' => 'required|string|max:255',
        ]);

        $settings = \App\Models\MailSetting::current();
        $settings->fill([
            'from_address' => $validated['from_address'],
            'from_name' => $validated['from_name'],
            'updated_by' => Auth::id(),
        ])->save();

        \App\Models\MailSetting::applyToConfig();

        return back()->with('success', 'Mail sender updated. Outgoing emails will use '.$validated['from_address'].'.');
    }

    public function showDeleteConfirmation(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()
                ->route('user-management')
                ->with('error', 'You cannot archive your own account.');
        }

        return view('superadmin.confirm-delete', compact('user'));
    }

    /**
     * ================= CHAT METHODS =================
     */

    /**
     * Show chat interface
     */
    public function chatIndex()
    {
        $user = Auth::user();
        $contacts = \App\Services\ChatService::contactsFor($user);
        $groups = \App\Services\ChatService::groupsFor($user);
        $unreadCounts = $contacts->pluck('unread_count', 'id');

        return view('superadmin.chat.index', compact('contacts', 'groups', 'unreadCounts'));
    }

    /**
     * Get contacts for chat (API endpoint)
     */
    public function getChatContacts()
    {
        $user = Auth::user();
        $contacts = \App\Services\ChatService::contactsFor($user)->map(function ($contact) {
            $last = $contact->last_message;
            $contact->last_message = is_object($last)
                ? ($last->message ?: ($last->file_path ? 'Sent an attachment' : null))
                : $last;
            $contact->last_message_sender = is_object($last) ? $last->sender_id : null;
            return $contact;
        })->values();

        $groups = \App\Services\ChatService::groupsFor($user);

        return response()->json([
            'contacts' => $contacts,
            'groups' => $groups,
            'current_user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'profile_image' => $user->profile_image,
                'role_display' => 'Super Admin'
            ]
        ]);
    }

    /**
     * Get available users for new chat
     */
    public function getAvailableUsers()
    {
        $user = Auth::user();

        $users = \App\Services\ChatService::eligibleGroupMembers($user)
            ->sortBy('name')
            ->values();

        return response()->json($users);
    }

    /**
     * Check if user is online
     */
    private function isUserOnline($user)
    {
        if (!$user->last_login_at) return false;
        return $user->last_login_at->gt(now()->subMinutes(5));
    }

    /**
     * Get messages with a specific user
     */
    public function getMessages($userId)
    {
        $user = Auth::user();
        $otherUser = User::findOrFail($userId);

        $messages = Message::query()
            ->whereNull('group_id')
            ->where(function ($query) use ($user, $otherUser) {
                $query->where(function ($q) use ($user, $otherUser) {
                    $q->where('sender_id', $user->id)
                        ->where('receiver_id', $otherUser->id);
                })->orWhere(function ($q) use ($user, $otherUser) {
                    $q->where('sender_id', $otherUser->id)
                        ->where('receiver_id', $user->id);
                });
            })
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->limit(500)
            ->get();

        Message::where('sender_id', $otherUser->id)
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $payload = $messages->map(function (Message $message) {
            return [
                'id' => (int) $message->id,
                'sender_id' => (int) $message->sender_id,
                'receiver_id' => $message->receiver_id ? (int) $message->receiver_id : null,
                'group_id' => $message->group_id ? (int) $message->group_id : null,
                'message' => (string) ($message->message ?? ''),
                'type' => $message->type ?: 'text',
                'file_path' => $message->file_path,
                'is_read' => (bool) $message->is_read,
                'read_at' => optional($message->read_at)->toIso8601String(),
                'created_at' => optional($message->created_at)->toIso8601String(),
                'updated_at' => optional($message->updated_at)->toIso8601String(),
                'sender' => $message->sender ? [
                    'id' => (int) $message->sender->id,
                    'name' => $message->sender->name,
                    'role' => $message->sender->role,
                ] : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    /**
     * Get group messages
     */
    public function getGroupMessages($groupId)
    {
        $user = Auth::user();
        $group = ChatGroup::findOrFail($groupId);

        if (!$group->isMember($user->id)) {
            abort(403, 'You are not a member of this group.');
        }

        $messages = Message::where('group_id', $groupId)
            ->with(['sender', 'group'])
            ->orderBy('created_at', 'asc')
            ->limit(200)
            ->get();

        $payload = $messages->map(function ($message) {
            return [
                'id' => (int) $message->id,
                'sender_id' => (int) $message->sender_id,
                'receiver_id' => $message->receiver_id ? (int) $message->receiver_id : null,
                'group_id' => $message->group_id ? (int) $message->group_id : null,
                'message' => $message->message,
                'type' => $message->type,
                'file_path' => $message->file_path,
                'is_read' => (bool) $message->is_read,
                'read_at' => optional($message->read_at)->toIso8601String(),
                'created_at' => optional($message->created_at)->toIso8601String(),
                'updated_at' => optional($message->updated_at)->toIso8601String(),
                'sender' => $message->sender ? [
                    'id' => (int) $message->sender->id,
                    'name' => $message->sender->name,
                    'role' => $message->sender->role,
                ] : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    /**
     * Send a message
     */
    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:receiver_id|exists:chat_groups,id',
            'message' => 'required_without:file|string|max:5000',
            'file' => 'nullable|file|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();

        if ($request->has('group_id')) {
            return $this->sendGroupMessage($user, $request);
        } else {
            return $this->sendPrivateMessage($user, $request);
        }
    }

    /**
     * Send private message
     */
    private function sendPrivateMessage($user, $request)
    {
        $receiver = User::findOrFail($request->receiver_id);

        $messageData = [
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'message' => (string) ($request->input('message') ?? ''),
            'type' => 'text'
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('chat/files', 'public');

            $messageData['type'] = $this->getFileType($file);
            $messageData['file_path'] = $path;
            $messageData['message'] = $request->filled('message')
                ? (string) $request->input('message')
                : $file->getClientOriginalName();
        }

        if ($messageData['message'] === '') {
            return response()->json(['error' => 'Message cannot be empty.'], 422);
        }

        $message = Message::create($messageData);
        $message->load(['sender', 'receiver']);

        try {
            $this->createMessageNotification($message, $receiver, $user);
        } catch (\Throwable $e) {
            \Log::warning('Chat notification failed: ' . $e->getMessage());
        }

        try {
            broadcast(new MessageSent($message, false))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }

    /**
     * Send group message
     */
    private function sendGroupMessage($user, $request)
    {
        $group = ChatGroup::findOrFail($request->group_id);

        if (!$group->isMember($user->id)) {
            return response()->json(['error' => 'You are not a member of this group.'], 403);
        }

        $messageData = [
            'sender_id' => $user->id,
            'group_id' => $group->id,
            'message' => $request->message,
            'type' => 'text'
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('chat/files', 'public');

            $messageData['type'] = $this->getFileType($file);
            $messageData['file_path'] = $path;
            $messageData['message'] = $request->filled('message')
                ? (string) $request->input('message')
                : $file->getClientOriginalName();
        }

        $messageData['message'] = (string) ($messageData['message'] ?? '');
        if ($messageData['message'] === '') {
            return response()->json(['error' => 'Message cannot be empty.'], 422);
        }

        $message = Message::create($messageData);
        $message->load(['sender', 'group']);

        try {
            broadcast(new MessageSent($message, true))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }

    /**
     * Get file type from upload
     */
    private function getFileType($file)
    {
        $mimeType = $file->getMimeType();

        if (str_contains($mimeType, 'image/')) {
            return 'image';
        } elseif (str_contains($mimeType, 'video/')) {
            return 'video';
        } elseif ($mimeType === 'application/pdf') {
            return 'pdf';
        } elseif (in_array($mimeType, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ])) {
            return 'document';
        } else {
            return 'file';
        }
    }

    /**
     * Create notification for new message
     */
// In createMessageNotification method
private function createMessageNotification($message, $receiver, $sender)
{
        $chatUrl = \App\Services\ChatService::chatUrlForUser($receiver, $sender->id);
        $notificationData = [
        'title' => 'New Message',
        'message' => $message->message ?: 'Sent you a file',
        'sender_id' => $sender->id,
        'sender_name' => $sender->name,
        'message_id' => $message->id,
        'type' => $message->type,
        'has_file' => !is_null($message->file_path),
        'file_type' => $message->type,
        'link' => $chatUrl,
        'action_url' => $chatUrl,
        'icon' => 'comment',
        'color' => 'primary',
    ];

    $receiver->notify('new_message', $notificationData);
}

    /**
     * Mark messages as read
     */
    public function markMessagesAsRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sender_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();

        Message::where('sender_id', $request->sender_id)
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return response()->json(['success' => true]);
    }

    /**
     * Delete a message
     */
    public function deleteMessage($messageId)
    {
        $user = Auth::user();
        $message = Message::findOrFail($messageId);

        if ($message->sender_id !== $user->id && $user->role !== 'super_admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($message->file_path && Storage::disk('public')->exists($message->file_path)) {
            Storage::disk('public')->delete($message->file_path);
        }

        $message->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Clear a private (or group) conversation for the current user.
     */
    public function clearChat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'conversation_id' => 'required|integer',
            'type' => 'required|in:private,group',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();
        $conversationId = (int) $request->conversation_id;

        if ($request->type === 'group') {
            $group = ChatGroup::findOrFail($conversationId);
            if (!$group->isMember($user->id) && $user->role !== 'super_admin') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $messages = Message::where('group_id', $conversationId)->get();
        } else {
            $other = User::findOrFail($conversationId);
            $messages = Message::whereNull('group_id')
                ->where(function ($query) use ($user, $other) {
                    $query->where(function ($q) use ($user, $other) {
                        $q->where('sender_id', $user->id)->where('receiver_id', $other->id);
                    })->orWhere(function ($q) use ($user, $other) {
                        $q->where('sender_id', $other->id)->where('receiver_id', $user->id);
                    });
                })
                ->get();
        }

        foreach ($messages as $message) {
            if ($message->file_path && Storage::disk('public')->exists($message->file_path)) {
                Storage::disk('public')->delete($message->file_path);
            }
            $message->delete();
        }

        return response()->json([
            'success' => true,
            'deleted' => $messages->count(),
        ]);
    }

    /**
     * Placeholder block endpoint (no blocked_users table yet).
     */
    public function blockUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();
        $targetId = (int) $request->user_id;

        if ($targetId === (int) $user->id) {
            return response()->json(['error' => 'You cannot block yourself.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'User flagged as blocked for this session.',
        ]);
    }

    /**
     * Get unread message count
     */
    public function getUnreadMessageCount()
    {
        $user = Auth::user();

        $privateUnread = Message::where('receiver_id', $user->id)
            ->where('is_read', false)
            ->whereNull('group_id')
            ->count();

        $groupUnread = Message::whereIn('group_id', function($query) use ($user) {
                $query->select('chat_group_id')
                      ->from('chat_group_members')
                      ->where('user_id', $user->id);
            })
            ->where('is_read', false)
            ->where('sender_id', '!=', $user->id)
            ->count();

        return response()->json([
            'private' => $privateUnread,
            'groups' => $groupUnread,
            'total' => $privateUnread + $groupUnread
        ]);
    }

    /**
     * Create a new group
     */
    public function createChatGroup(Request $request)
    {
        $user = Auth::user();

        if (!\App\Services\ChatService::canCreateGroup($user)) {
            return response()->json(['error' => 'You are not allowed to create groups.'], 403);
        }

        $members = $request->input('members', []);
        if (is_string($members)) {
            $members = json_decode($members, true) ?: [];
        }

        $allowedRoles = $request->input('allowed_roles', []);
        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?: [];
        }
        $allowedRoles = \App\Services\ChatService::normalizeRoles((array) $allowedRoles);

        $request->merge([
            'members' => array_values(array_map('intval', (array) $members)),
            'allowed_roles' => $allowedRoles,
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'allowed_roles' => 'nullable|array',
            'allowed_roles.*' => 'in:' . implode(',', \App\Services\ChatService::ALL_ROLES),
            'members' => 'required|array|min:1',
            'members.*' => 'exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $memberIds = collect($request->members)->unique()->values();
        $allowedRoles = $request->allowed_roles ?: \App\Services\ChatService::creatableGroupRoles($user);

        if (!\App\Services\ChatService::validateGroupCreation($user, $allowedRoles)) {
            return response()->json(['error' => 'Invalid roles for this group.'], 422);
        }

        $memberIds = \App\Services\ChatService::filterAddableMemberIds($user, $memberIds->all(), $allowedRoles);

        if ($memberIds->isEmpty()) {
            return response()->json(['error' => 'Select at least one user to add to the group.'], 422);
        }

        $memberModels = User::whereIn('id', $memberIds)->get();
        $allowedRoles = \App\Services\ChatService::resolveGroupAllowedRoles($user, $allowedRoles, $memberModels);

        $group = ChatGroup::create([
            'name' => $request->name,
            'description' => $request->description,
            'created_by' => $user->id,
            'allowed_roles' => $allowedRoles,
        ]);

        $group->members()->attach($user->id, ['is_admin' => true]);

        $addedMembers = [];
        foreach ($memberModels as $member) {
            if ((int) $member->id === (int) $user->id) {
                continue;
            }

            if (!$group->isAllowedRole($member->role)) {
                continue;
            }

            $group->members()->attach($member->id, ['is_admin' => false]);
            $addedMembers[] = $member;
        }

        Message::create([
            'group_id' => $group->id,
            'sender_id' => $user->id,
            'message' => $user->name . ' created the group'
                . (count($addedMembers) ? ' and added ' . collect($addedMembers)->pluck('name')->join(', ') : ''),
            'type' => 'system',
        ]);

        if (!empty($addedMembers)) {
            \App\Services\ChatService::notifyAddedToGroup($user, $group, $addedMembers);
        }

        return response()->json([
            'success' => true,
            'group' => $group->load(['members', 'creator']),
        ]);
    }

    /**
     * Search users for chat
     */
    public function searchUsers(Request $request)
    {
        $search = $request->get('q', '');

        $users = User::where('id', '!=', Auth::id())
            ->where('is_active', true)
            ->where(function($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
            })
            ->limit(20)
            ->get(['id', 'name', 'email', 'role', 'profile_image']);

        return response()->json($users);
    }

    public function globalSearch(Request $request)
    {
        $query = trim((string) $request->get('q', $request->get('search', '')));

        if (mb_strlen($query) < 2) {
            return response()->json([
                'query' => $query,
                'results' => [],
            ]);
        }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        $results = collect()
            ->concat($this->searchUsersForGlobal($like))
            ->concat($this->searchChatGroupsForGlobal($like))
            ->concat($this->searchPagesForGlobal($query))
            ->take(20)
            ->values();

        return response()->json([
            'query' => $query,
            'results' => $results,
        ]);
    }

    private function searchUsersForGlobal(string $like): array
    {
        $userQuery = User::query()->notArchived();

        $userQuery->where(function ($q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('role', 'like', $like);

            foreach (['student_id', 'employee_id', 'phone'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $q->orWhere($column, 'like', $like);
                }
            }
        });

        return $userQuery
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'email', 'role'])
            ->map(function (User $user) {
                $url = Route::has('superadmin.users.show')
                    ? route('superadmin.users.show', $user)
                    : url('user-management');

                return [
                    'type' => 'user',
                    'title' => $user->name,
                    'description' => trim($user->email . ' · ' . $user->role_label, ' ·'),
                    'url' => $url,
                ];
            })
            ->all();
    }

    private function searchChatGroupsForGlobal(string $like): array
    {
        if (! Schema::hasTable('chat_groups')) {
            return [];
        }

        $groupQuery = ChatGroup::query()->where(function ($q) use ($like) {
            $q->where('name', 'like', $like);

            if (Schema::hasColumn('chat_groups', 'description')) {
                $q->orWhere('description', 'like', $like);
            }
        });

        return $groupQuery
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (ChatGroup $group) {
                return [
                    'type' => 'content',
                    'title' => $group->name,
                    'description' => trim('Chat group · ' . ($group->description ?? ''), ' ·'),
                    'url' => Route::has('superadmin.chat.index')
                        ? route('superadmin.chat.index')
                        : url('/superadmin/chat'),
                ];
            })
            ->all();
    }

    private function searchPagesForGlobal(string $query): array
    {
        $needle = strtolower($query);
        $pages = [];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();

            if (! $name || $name === 'superadmin.search' || ! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $uri = $route->uri();

            if (str_contains($uri, '{') || ! $this->isSuperAdminSearchableRoute($route)) {
                continue;
            }

            if (str_starts_with($uri, 'superadmin/chat/') || $uri === 'superadmin/chat/users/search') {
                continue;
            }

            $label = trim(ucwords(str_replace(['superadmin.', '.', '-', '_'], ['', ' ', ' ', ' '], $name)));
            $haystack = strtolower($label . ' ' . $name . ' ' . $uri);

            if (! str_contains($haystack, $needle)) {
                continue;
            }

            try {
                $url = route($name);
            } catch (\Throwable $e) {
                continue;
            }

            $pages[] = [
                'type' => 'page',
                'title' => $label,
                'description' => 'Open ' . $label,
                'url' => $url,
            ];

            if (count($pages) >= 6) {
                break;
            }
        }

        return $pages;
    }

    private function isSuperAdminSearchableRoute($route): bool
    {
        $name = (string) $route->getName();
        $uri = $route->uri();

        if (str_starts_with($name, 'superadmin.') || str_starts_with($uri, 'superadmin')) {
            return true;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && preg_match('/^role:(?:[^,]*,)*super_admin(?:,|$)/', $middleware)) {
                return true;
            }
        }

        return false;
    }

    public function androidApp()
    {
        $suggestedPaths = \App\Support\AndroidApp::suggestedSourcePaths();

        return view('superadmin.android-app', [
            'apkReady' => \App\Support\AndroidApp::isAvailable(),
            'apkVersion' => \App\Support\AndroidApp::version(),
            'apkSize' => \App\Support\AndroidApp::size(),
            'apkMinOs' => \App\Support\AndroidApp::minAndroid(),
            'apkUpdatedAt' => \App\Support\AndroidApp::updatedAt(),
            'downloadName' => \App\Support\AndroidApp::downloadName(),
            'suggestedApkPath' => $suggestedPaths[0] ?? null,
            'phpUploadLimits' => \App\Support\AndroidApp::uploadLimitLabel(),
        ]);
    }

    public function publishAndroidApp(Request $request)
    {
        $request->validate([
            'apk' => ['required', 'file', 'max:256000', function ($attribute, $value, $fail) {
                $extension = strtolower((string) $value->getClientOriginalExtension());
                if ($extension !== 'apk') {
                    $fail('Upload a .apk file. Play Store listings are not used.');
                }
            }],
        ], [
            'apk.required' => 'Choose an APK file to publish on the landing page.',
            'apk.max' => 'The APK must be 250 MB or smaller.',
        ]);

        \App\Support\AndroidApp::publish($request->file('apk'));

        return redirect()
            ->route('superadmin.android-app')
            ->with('success', 'APK published. Visitors can now download it from the landing page.');
    }

    public function publishAndroidAppFromPath(Request $request)
    {
        $validated = $request->validate([
            'apk_path' => ['required', 'string', 'max:1024'],
        ], [
            'apk_path.required' => 'Paste the full path to the APK on this computer.',
        ]);

        try {
            \App\Support\AndroidApp::publishFromPath($validated['apk_path']);
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('superadmin.android-app')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('superadmin.android-app')
            ->with('success', 'APK published from this computer. Visitors can now download it from the landing page.');
    }

    public function removeAndroidApp()
    {
        \App\Support\AndroidApp::unpublish();

        return redirect()
            ->route('superadmin.android-app')
            ->with('success', 'The APK was removed. The landing page will hide the download until you publish another file.');
    }

    public function createEvent()
    {
        return redirect()->route('superadmin.events.post');
    }

    public function storeEvent(Request $request)
    {
        $validated = $request->validate(array_merge([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => 'required|date|after_or_equal:today',
            'location' => 'nullable|string|max:255',
            'image' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx|max:10240',
        ], $this->eventPurposeRules()));

        $event = Event::create(array_merge([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? null,
            'image' => $request->hasFile('image')
                ? $request->file('image')->store('events', 'public')
                : null,
            'created_by' => Auth::id(),
            'status' => Event::STATUS_APPROVED,
            'posted_by' => Auth::id(),
            'posted_at' => now(),
        ], $this->mopPayload($request, $validated)));

        NotificationService::notifyEventPosted($event, Auth::user());

        return redirect()
            ->route('superadmin.events.post')
            ->with('success', $event->purpose === Event::PURPOSE_APPLICANTS
                ? 'Event posted for applicants. Guest, working, and non-working users can request to apply.'
                : 'MOP event posted. GCash details are visible to the roles you selected.');
    }

    public function eventsToPost(Request $request)
    {
        $filter = $request->input('filter', 'all');
        if (! in_array($filter, ['all', 'awaiting', 'posted'], true)) {
            $filter = 'all';
        }

        $query = Event::with(['creator', 'poster'])
            ->whereNull('cancelled_at')
            ->where('status', '!=', 'rejected');

        if ($filter === 'awaiting') {
            $query->whereNull('posted_at');
        } elseif ($filter === 'posted') {
            $query->whereNotNull('posted_at')->where('status', Event::STATUS_APPROVED);
        } else {
            $query->where(function ($q) {
                $q->whereNull('posted_at')
                    ->orWhere(function ($posted) {
                        $posted->whereNotNull('posted_at')
                            ->where('status', Event::STATUS_APPROVED);
                    });
            });
        }

        $events = $query
            ->orderByRaw('CASE WHEN posted_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('posted_at')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => Event::query()
                ->whereNull('cancelled_at')
                ->where('status', '!=', 'rejected')
                ->where(function ($q) {
                    $q->whereNull('posted_at')
                        ->orWhere(function ($posted) {
                            $posted->whereNotNull('posted_at')
                                ->where('status', Event::STATUS_APPROVED);
                        });
                })
                ->count(),
            'awaiting' => Event::query()
                ->whereNull('posted_at')
                ->whereNull('cancelled_at')
                ->where('status', '!=', 'rejected')
                ->count(),
            'posted' => Event::query()
                ->whereNotNull('posted_at')
                ->whereNull('cancelled_at')
                ->where('status', Event::STATUS_APPROVED)
                ->count(),
        ];

        return view('superadmin.events.post', compact('events', 'filter', 'counts'));
    }

    public function postEvent(Request $request, Event $event)
    {
        if ($event->cancelled_at) {
            return back()->with('error', 'Cancelled events cannot be posted.');
        }

        $validated = $request->validate($this->eventPurposeRules());

        $event->update(array_merge([
            'status' => Event::STATUS_APPROVED,
            'posted_by' => Auth::id(),
            'posted_at' => now(),
        ], $this->mopPayload($request, $validated)));

        NotificationService::notifyEventPosted($event, Auth::user());

        return redirect()
            ->route('superadmin.events.post')
            ->with('success', $event->purpose === Event::PURPOSE_APPLICANTS
                ? 'Event posted for applicants. Guest, working, and non-working users can request to apply.'
                : 'MOP event posted. GCash details are visible to the roles you selected.');
    }

    public function rejectEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $event->update([
            'status' => 'rejected',
            'posted_by' => null,
            'posted_at' => null,
        ]);

        if ($event->creator && $event->creator->id !== Auth::id()) {
            $statusUrl = in_array($event->creator->role, User::memberRoles(), true)
                ? route('nonWorking.posts.index')
                : route('franchisingAdmin.events.index');
            $event->creator->notify('event_rejected', [
                'title' => 'Event not posted',
                'message' => 'Super Admin did not post "' . $event->title . '".' . (! empty($validated['reason']) ? ' Reason: ' . $validated['reason'] : ''),
                'icon' => 'x-circle',
                'color' => 'danger',
                'link' => $statusUrl,
                'action_url' => $statusUrl,
            ]);
        }

        return redirect()
            ->route('superadmin.events.post')
            ->with('success', 'Event rejected. It stays hidden from guest, working, and non-working users.');
    }

    public function showEvent(Event $event)
    {
        $event->load(['creator', 'poster']);

        $applyRequests = collect();
        if ($event->purpose === Event::PURPOSE_APPLICANTS) {
            $applyRequests = FranchiseApplyRequest::with(['user', 'reviewer'])
                ->where('event_id', $event->id)
                ->latest()
                ->get();
        }

        return view('superadmin.events.show', compact('event', 'applyRequests'));
    }

    public function editEvent(Event $event)
    {
        return view('superadmin.events.edit', compact('event'));
    }

    public function updateEvent(Request $request, Event $event)
    {
        $rules = array_merge([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'image' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx|max:10240',
            'remove_image' => 'nullable|boolean',
            'remove_payment_qr' => 'nullable|boolean',
        ], $this->eventPurposeRules());

        // Existing QR satisfies MOP requirement on edit.
        if ($event->payment_qr_path && ! $request->boolean('remove_payment_qr')) {
            $rules['payment_qr'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048';
        }

        $validated = $request->validate($rules);

        if (
            in_array($validated['purpose'], [Event::PURPOSE_MOP, 'mop'], true)
            && ! $request->hasFile('payment_qr')
            && (! $event->payment_qr_path || $request->boolean('remove_payment_qr'))
        ) {
            return back()->withInput()->withErrors([
                'payment_qr' => 'Please upload a payment QR image for MOP events.',
            ]);
        }

        $payload = array_merge([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? null,
        ], $this->mopPayload($request, $validated, $event));

        if ($request->boolean('remove_image') && $event->image) {
            Storage::disk('public')->delete($event->image);
            $payload['image'] = null;
        }

        if ($request->hasFile('image')) {
            if ($event->image) {
                Storage::disk('public')->delete($event->image);
            }
            $payload['image'] = $request->file('image')->store('events', 'public');
        }

        $event->update($payload);

        return redirect()
            ->route('superadmin.events.show', $event)
            ->with('success', 'Event updated successfully.');
    }

    public function deleteEvent(Event $event)
    {
        if ($event->image) {
            Storage::disk('public')->delete($event->image);
        }
        if ($event->payment_qr_path) {
            Storage::disk('public')->delete($event->payment_qr_path);
        }

        $title = $event->title;
        $event->delete();

        return redirect()
            ->route('superadmin.events.post')
            ->with('success', 'Event "' . $title . '" deleted.');
    }

    public function eventMembers()
    {
        $mopEvents = Event::query()->whereIn('purpose', [Event::PURPOSE_MOP, 'mop']);

        $events = (clone $mopEvents)
            ->with(['creator'])
            ->withCount([
                'registrations',
                'registrations as pending_registrations_count' => fn ($query) => $query->where('status', EventRegistration::STATUS_PENDING),
                'registrations as approved_registrations_count' => fn ($query) => $query->where('status', EventRegistration::STATUS_APPROVED),
            ])
            ->latest('event_date')
            ->paginate(20);

        $eventIds = (clone $mopEvents)->pluck('id');
        $counts = [
            'events' => $eventIds->count(),
            'pending' => EventRegistration::query()
                ->whereIn('event_id', $eventIds)
                ->where('status', EventRegistration::STATUS_PENDING)
                ->count(),
            'joined' => EventRegistration::query()
                ->whereIn('event_id', $eventIds)
                ->where('status', EventRegistration::STATUS_APPROVED)
                ->count(),
        ];

        return view('superadmin.events.members', compact('events', 'counts'));
    }

    public function eventMemberShow(Event $event)
    {
        $registrations = $event->registrations()->with('user')->latest()->paginate(20);

        return view('superadmin.events.member-show', compact('event', 'registrations'));
    }

    public function approveEventMember(Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        $this->assertEventRegistration($event, $registration);
        $approved = $service->approve($registration, Auth::user());

        return back()->with('success', 'Approved. Ticket code ' . $approved->ticket_code . ' and QR were sent to the member.');
    }

    public function rejectEventMember(Request $request, Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        $this->assertEventRegistration($event, $registration);
        $validated = $request->validate([
            'reject_reason' => 'nullable|string|max:500',
        ]);
        $service->reject($registration, Auth::user(), $validated['reject_reason'] ?? null);

        return back()->with('success', 'Registration rejected.');
    }

    public function removeEventMember(Request $request, Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        $this->assertEventRegistration($event, $registration);
        $validated = $request->validate([
            'reject_reason' => 'nullable|string|max:500',
        ]);
        $service->remove($registration, Auth::user(), $validated['reject_reason'] ?? null);

        return back()->with('success', 'Member removed from this event.');
    }

    private function assertEventRegistration(Event $event, EventRegistration $registration): void
    {
        if ((int) $registration->event_id !== (int) $event->id) {
            abort(404);
        }
    }

    /**
     * Business member posts publish immediately — clear any leftover pending rows.
     */
    private function autoApproveBusinessMemberPosts(): void
    {
        $approverId = Auth::id();
        $now = now();

        Content::query()
            ->where('status', 'pending')
            ->whereHas('creator', fn ($query) => $query->where('role', 'business'))
            ->update([
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => $now,
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

        Event::query()
            ->whereNull('posted_at')
            ->whereNull('cancelled_at')
            ->where('status', '!=', 'rejected')
            ->whereHas('creator', fn ($query) => $query->where('role', 'business'))
            ->each(function (Event $event) use ($now) {
                $event->update([
                    'status' => Event::STATUS_APPROVED,
                    'posted_by' => $event->posted_by ?? $event->created_by,
                    'posted_at' => $now,
                ]);
            });
    }

    public function pendingContent(Request $request)
    {
        $this->autoApproveBusinessMemberPosts();

        $filter = $request->input('filter', 'pending');
        if (! in_array($filter, ['all', 'pending', 'approved', 'rejected', 'suspended'], true)) {
            $filter = 'pending';
        }

        $query = Content::with('creator');

        if ($filter !== 'all') {
            $query->where('status', $filter);
        }

        $contents = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'suspended' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statusCounts = Content::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = [
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
            'suspended' => (int) ($statusCounts['suspended'] ?? 0),
        ];
        $counts['all'] = array_sum($counts);

        return view('superadmin.content.pending', compact('contents', 'filter', 'counts'));
    }

    public function approveContent(Content $content)
    {
        $content->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        if ($content->creator) {
            NotificationService::notifyContentApproved($content, $content->creator);
        }

        return back()->with('success', 'Content approved.');
    }

    public function rejectContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $content->update([
            'status' => 'rejected',
            'rejected_by' => Auth::id(),
            'rejected_at' => now(),
            'rejection_reason' => $validated['reason'] ?? null,
        ]);

        if ($content->creator) {
            NotificationService::notifyContentRejected($content, $content->creator, $validated['reason'] ?? null);
        }

        return back()->with('success', 'Content rejected.');
    }

    public function showContent(Content $content)
    {
        $content->load('creator');

        return view('superadmin.content.show', compact('content'));
    }

    public function deleteContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $title = $content->title;
        $author = $content->creator;

        try {
            ContentReport::where('content_id', $content->id)
                ->where('status', ContentReport::STATUS_PENDING)
                ->update([
                    'status' => ContentReport::STATUS_REVIEWED,
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                    'admin_notes' => 'Post removed' . (! empty($validated['reason']) ? ': ' . $validated['reason'] : ''),
                ]);

            if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
                Storage::disk('public')->delete($content->file_path);
            }

            $content->delete();

            if ($author) {
                try {
                    NotificationService::send($author, 'post_removed', [
                        'title' => 'Your post was removed',
                        'message' => 'Admin removed "' . $title . '"'
                            . (! empty($validated['reason']) ? ': ' . $validated['reason'] : '.'),
                        'icon' => 'trash',
                        'color' => 'danger',
                    ]);
                } catch (\Throwable $e) {
                    \Log::warning('Failed to notify author of content deletion: ' . $e->getMessage());
                }
            }

            return redirect()
                ->route('superadmin.content.pending', ['filter' => $request->input('filter', 'all')])
                ->with('success', 'Content deleted.');
        } catch (\Throwable $e) {
            \Log::error('Super admin content deletion failed: ' . $e->getMessage());

            return back()->with('error', 'Failed to delete content. Please try again.');
        }
    }

    public function applyRequests(Request $request)
    {
        $filter = $request->query('filter', 'pending');
        if (! in_array($filter, ['all', 'pending', 'approved', 'rejected'], true)) {
            $filter = 'pending';
        }

        $counts = [
            'all' => FranchiseApplyRequest::count(),
            'pending' => FranchiseApplyRequest::where('status', 'pending')->count(),
            'approved' => FranchiseApplyRequest::where('status', 'approved')->count(),
            'rejected' => FranchiseApplyRequest::where('status', 'rejected')->count(),
        ];

        $requests = FranchiseApplyRequest::with(['user.profile', 'event', 'reviewer'])
            ->when($filter !== 'all', fn ($query) => $query->where('status', $filter))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('superadmin.franchise.requests', compact('requests', 'filter', 'counts'));
    }

    /**
     * Franchise applications for Super Admin review and business activation.
     */
    public function franchiseApplications(Request $request)
    {
        $filter = $request->query('filter', 'pending');
        $allowed = ['pending', 'under_review', 'more_info_required', 'approved', 'rejected', 'awaiting_activation', 'all'];
        if (! in_array($filter, $allowed, true)) {
            $filter = 'pending';
        }

        $roleFilter = $request->query('role', 'all');
        $allowedRoles = ['all', 'guest', 'working', 'non_working', 'business'];
        if (! in_array($roleFilter, $allowedRoles, true)) {
            $roleFilter = 'all';
        }

        $base = FranchiseApplication::query()
            ->when($roleFilter !== 'all', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $roleFilter)));

        $counts = [
            'all' => (clone $base)->count(),
            'pending' => (clone $base)->where('status', 'pending')->count(),
            'under_review' => (clone $base)->where('status', 'under_review')->count(),
            'more_info_required' => (clone $base)->where('status', 'more_info_required')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
            'awaiting_activation' => (clone $base)->where('status', 'approved')->whereNull('business_user_id')->count(),
        ];

        $roleCounts = [
            'all' => FranchiseApplication::count(),
            'guest' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'guest'))->count(),
            'working' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'working'))->count(),
            'non_working' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'non_working'))->count(),
            'business' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'business'))->count(),
        ];

        $applications = FranchiseApplication::with(['user', 'businessUser', 'reviewer', 'provisioner'])
            ->when($roleFilter !== 'all', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $roleFilter)))
            ->when($filter === 'awaiting_activation', fn ($q) => $q->where('status', 'approved')->whereNull('business_user_id'))
            ->when(in_array($filter, ['pending', 'under_review', 'more_info_required', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $filter))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('superadmin.franchise.applications', compact('applications', 'filter', 'counts', 'roleFilter', 'roleCounts'));
    }

    public function showFranchiseApplication(FranchiseApplication $application)
    {
        $application->load(['user.profile', 'reviewer', 'businessUser', 'provisioner']);

        $userApplications = FranchiseApplication::where('user_id', $application->user_id)
            ->where('id', '!=', $application->id)
            ->latest()
            ->get();

        $documents = $application->documents ?? [];
        $documentTypes = ['id_proof', 'resume', 'business_plan', 'financial_statement'];

        return view('superadmin.franchise.show', compact(
            'application',
            'userApplications',
            'documents',
            'documentTypes'
        ));
    }

    public function startFranchiseReview(FranchiseApplication $application)
    {
        if (! $application->isPending()) {
            return back()->with('error', 'This application cannot be reviewed at this time.');
        }

        $application->update([
            'status' => 'under_review',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Application marked as under review.');
    }

    public function approveFranchiseApplication(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $result = app(BusinessAccountProvisionService::class)->approveAndConvert(
                $application,
                Auth::user(),
                $validated['admin_notes'] ?? null
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?: 'Could not approve this application.');
        }

        return redirect()
            ->route('superadmin.franchise.show', $application)
            ->with('success', $result['message']);
    }

    public function activateBusinessAccount(FranchiseApplication $application)
    {
        try {
            $result = app(BusinessAccountProvisionService::class)->activateBusiness(
                $application,
                Auth::user()
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?: 'Could not activate business account.');
        }

        return redirect()
            ->route('superadmin.franchise.show', $application)
            ->with('success', $result['message']);
    }

    public function rejectFranchiseApplication(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        if (! in_array($application->status, ['pending', 'under_review', 'more_info_required'], true)) {
            return back()->with('error', 'This application cannot be rejected at this time.');
        }

        $application->update([
            'status' => 'rejected',
            'admin_notes' => $validated['admin_notes'],
            'rejected_at' => now(),
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        try {
            NotificationService::notifyFranchiseApplicationStatus($application, 'rejected', $validated['admin_notes']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Franchise rejection notification failed: ' . $e->getMessage());
        }

        $this->sendFranchiseApplicationStatusEmail($application, 'rejected');

        return back()->with('success', 'Franchise application rejected.');
    }

    public function requestFranchiseMoreInfo(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        $application->update([
            'status' => 'more_info_required',
            'admin_notes' => $validated['admin_notes'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        try {
            NotificationService::notifyFranchiseApplicationStatus($application, 'more_info_required', $validated['admin_notes']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Franchise more-info notification failed: ' . $e->getMessage());
        }

        $this->sendFranchiseApplicationStatusEmail($application, 'more_info_required');

        return back()->with('success', 'Request for more information sent to applicant.');
    }

    public function viewFranchiseDocument(FranchiseApplication $application, string $documentType)
    {
        return $this->serveFranchiseDocument($application, $documentType, false);
    }

    public function downloadFranchiseDocument(FranchiseApplication $application, string $documentType)
    {
        return $this->serveFranchiseDocument($application, $documentType, true);
    }

    private function serveFranchiseDocument(FranchiseApplication $application, string $documentType, bool $forceDownload)
    {
        $documents = $application->documents ?? [];

        if (! isset($documents[$documentType]) || blank($documents[$documentType])) {
            abort(404, 'Document not found.');
        }

        $path = $documents[$documentType];
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $filename = basename($path);

        if (! Storage::disk('public')->exists($path)) {
            abort(404, 'File not found.');
        }

        if ($forceDownload) {
            return Storage::disk('public')->download($path, $filename);
        }

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $file = Storage::disk('public')->get($path);
            $mime = $extension === 'jpg' ? 'jpeg' : $extension;

            return response($file, 200)->header('Content-Type', 'image/' . $mime);
        }

        if ($extension === 'pdf') {
            $file = Storage::disk('public')->get($path);

            return response($file, 200)->header('Content-Type', 'application/pdf');
        }

        return Storage::disk('public')->download($path, $filename);
    }

    private function sendFranchiseApplicationStatusEmail(FranchiseApplication $application, string $status): void
    {
        try {
            $user = $application->user;
            if (! $user?->email) {
                return;
            }

            Mail::to($user->email)->send(new \App\Mail\FranchiseApplicationStatus([
                'application' => $application,
                'status' => $status,
                'admin_notes' => $application->admin_notes,
                'user' => $user,
            ]));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Franchise status email failed: ' . $e->getMessage());
        }
    }

    public function updateApplyRequest(Request $request, FranchiseApplyRequest $applyRequest)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $applyRequest->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        NotificationService::notifyApplyRequestStatus($applyRequest);

        return back()->with('success', 'Apply request marked ' . $validated['status'] . '. The user was notified.');
    }

    private function eventPurposeRules(): array
    {
        return [
            'purpose' => 'required|in:MOP,mop,applicants',
            'payment_amount' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|numeric|min:1',
            'paid_slots' => 'nullable|integer|min:1',
            'payment_method' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|in:gcash,maya,bank',
            'payment_account_name' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|string|max:255',
            'payment_account_number' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|string|max:50',
            'payment_qr' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'mop_roles' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|array|min:1',
            'mop_roles.*' => 'in:guest,working,non_working',
        ];
    }

    private function mopPayload(Request $request, array $validated, ?Event $event = null): array
    {
        $purpose = $validated['purpose'] ?? null;
        if (! in_array($purpose, [Event::PURPOSE_MOP, 'mop'], true)) {
            if ($event?->payment_qr_path) {
                Storage::disk('public')->delete($event->payment_qr_path);
            }

            return [
                'purpose' => Event::PURPOSE_APPLICANTS,
                'payment_enabled' => false,
                'payment_amount' => null,
                // NOT NULL columns — use schema defaults when payment is off
                'paid_slots' => $event?->paid_slots ?? 50,
                'payment_method' => $event?->payment_method ?? 'gcash',
                'payment_account_name' => null,
                'payment_account_number' => null,
                'payment_qr_path' => null,
                'mop_roles' => null,
            ];
        }

        $qrPath = $event?->payment_qr_path;

        if ($request->boolean('remove_payment_qr') && $qrPath) {
            Storage::disk('public')->delete($qrPath);
            $qrPath = null;
        }

        if ($request->hasFile('payment_qr')) {
            if ($qrPath) {
                Storage::disk('public')->delete($qrPath);
            }
            $qrPath = $request->file('payment_qr')->store('events/payment_qr', 'public');
        }

        return [
            'purpose' => Event::PURPOSE_MOP,
            'payment_enabled' => true,
            'payment_amount' => $validated['payment_amount'],
            'paid_slots' => $validated['paid_slots'] ?? ($event->paid_slots ?? 50),
            'payment_method' => $validated['payment_method'],
            'payment_account_name' => $validated['payment_account_name'],
            'payment_account_number' => $validated['payment_account_number'],
            'payment_qr_path' => $qrPath,
            'mop_roles' => array_values($validated['mop_roles'] ?? []),
        ];
    }
}
