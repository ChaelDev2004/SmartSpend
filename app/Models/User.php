<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Profile;
use App\Models\DocumentDownload;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;
use App\Models\DocumentView;
use App\Models\Document;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\ChatGroup;
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;


    // The roles available in the system
    const ROLES = [
        'admin',
        'cbma_student',
        'instructor_admin',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'sub_admin',
        'secretary',
        'business',
    ];

    /**
     * Removed roles that must never authenticate (web or API).
     * Franchising Admin was previously stored as `dean` / `franchising_admin`.
     */
    public static function loginDisabledRoles(): array
    {
        return ['dean', 'franchising_admin'];
    }

    public function isLoginDisabled(): bool
    {
        return in_array($this->role, self::loginDisabledRoles(), true);
    }

    public static function loginDisabledMessage(): string
    {
        return 'Franchising Admin accounts have been removed. Please contact a Super Admin.';
    }

    /**
     * Admin account roles (dean / franchising admin removed).
     */
    public static function adminEquivalentRoles(): array
    {
        return ['admin'];
    }

    public static function platformAdminRoles(): array
    {
        return array_values(array_unique(array_merge(
            ['super_admin'],
            self::adminEquivalentRoles()
        )));
    }

    /**
     * Guest, working, and non-working accounts share the same member screens.
     */
    public static function memberRoles(): array
    {
        return ['guest', 'working', 'non_working', 'business'];
    }

    /**
     * Active headcount for the admin and sub admin overview cards.
     *
     * @return array{students: int, instructors: int, secretaries: int, sub_admins: int}
     */
    public static function peopleOverviewCounts(): array
    {
        $counts = static::query()
            ->notArchived()
            ->whereIn('role', ['cbma_student', 'instructor_admin', 'instructor', 'secretary', 'sub_admin'])
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return [
            'students' => (int) ($counts['cbma_student'] ?? 0),
            'instructors' => (int) ($counts['instructor_admin'] ?? 0) + (int) ($counts['instructor'] ?? 0),
            'secretaries' => (int) ($counts['secretary'] ?? 0),
            'sub_admins' => (int) ($counts['sub_admin'] ?? 0),
        ];
    }

    /**
     * Document audiences shown on the shared member pages.
     *
     * @return array<int, string>
     */
    public static function memberDocumentRoles(): array
    {
        return array_values(array_unique(array_merge(['all'], self::memberRoles())));
    }

    public function isMemberAccount(): bool
    {
        return in_array($this->role, self::memberRoles(), true);
    }

    public static function instructorRoles(): array
    {
        return ['instructor_admin', 'instructor'];
    }

    public function isInstructorAccount(): bool
    {
        return in_array($this->role, self::instructorRoles(), true);
    }

    public static function guestModeSessionKey(): string
    {
        return 'instructor_guest_mode';
    }

    public static function guestModeTokenAbility(): string
    {
        return 'guest_mode';
    }

    /**
     * Instructor explicitly switched into guest browse mode (web session or API token).
     */
    public function isInGuestMode(): bool
    {
        if (! $this->isInstructorAccount()) {
            return false;
        }

        if ((bool) session(self::guestModeSessionKey())) {
            return true;
        }

        $token = $this->currentAccessToken();
        if ($token && is_object($token) && isset($token->abilities) && is_array($token->abilities)) {
            return in_array(self::guestModeTokenAbility(), $token->abilities, true);
        }

        return false;
    }

    /**
     * True for real guests, or instructors currently browsing as guest.
     */
    public function browsesAsGuest(): bool
    {
        return $this->role === 'guest' || $this->isInGuestMode();
    }

    /**
     * Role used for member feeds / MOP visibility while browsing.
     */
    public function effectiveMemberRole(): string
    {
        if ($this->isInGuestMode()) {
            return 'guest';
        }

        return (string) $this->role;
    }

    public function enterGuestMode(): void
    {
        if (! $this->isInstructorAccount()) {
            return;
        }

        session([self::guestModeSessionKey() => true]);

        $token = $this->currentAccessToken();
        if ($token && is_object($token) && method_exists($token, 'forceFill')) {
            $abilities = is_array($token->abilities ?? null) ? $token->abilities : ['*'];
            if (! in_array(self::guestModeTokenAbility(), $abilities, true)) {
                $abilities[] = self::guestModeTokenAbility();
                $token->forceFill(['abilities' => array_values($abilities)])->save();
            }
        }
    }

    public function exitGuestMode(): void
    {
        session()->forget(self::guestModeSessionKey());

        $token = $this->currentAccessToken();
        if ($token && is_object($token) && method_exists($token, 'forceFill') && is_array($token->abilities ?? null)) {
            $abilities = array_values(array_filter(
                $token->abilities,
                fn ($ability) => $ability !== self::guestModeTokenAbility()
            ));
            $token->forceFill(['abilities' => $abilities === [] ? ['*'] : $abilities])->save();
        }
    }

    /**
     * Guest / working / non_working use the mobile API only — no web session auth.
     */
    public static function memberWebAuthBlockedMessage(string $action = 'login'): string
    {
        $app = (string) config('app.name', 'SmartSpend');

        return $action === 'register'
            ? "Please sign up in the {$app} mobile app. Web registration is not available."
            : "Please use the {$app} mobile app. Web login is for staff and students only.";
    }

    public static function equivalentRoles(?string $role): array
    {
        $role = trim((string) $role);

        if ($role === '') {
            return [];
        }

        if (in_array($role, self::adminEquivalentRoles(), true)) {
            return self::adminEquivalentRoles();
        }

        if (in_array($role, self::memberRoles(), true)) {
            return self::memberRoles();
        }

        return [$role];
    }

    public static function expandRoles(array $roles): array
    {
        $expanded = [];

        foreach ($roles as $role) {
            $expanded = array_merge($expanded, self::equivalentRoles(is_string($role) ? $role : (string) $role));
        }

        return array_values(array_unique(array_filter($expanded)));
    }

    /**
     * Human-readable role label for UI (no underscores).
     */
    public static function formatRoleLabel(?string $role): string
    {
        $role = trim((string) $role);

        if ($role === '') {
            return 'Member';
        }

        $labels = [
            'admin' => 'Admin (Dean)',
            'dean' => 'Franchising Admin (disabled)',
            'franchising_admin' => 'Franchising Admin (disabled)',
            'cbma_student' => 'CBMA Student',
            'instructor_admin' => 'Instructor',
            'super_admin' => 'Super Admin',
            'guest' => 'Guest',
            'working' => 'Working Student',
            'non_working' => 'Non-Working Student',
            'sub_admin' => 'Sub Admin',
            'secretary' => 'Secretary',
            'business' => 'Business',
        ];

        return $labels[$role] ?? Str::headline($role);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::formatRoleLabel($this->role);
    }

    public function getRoleLabel(): string
    {
        return self::formatRoleLabel($this->role);
    }

    /**
     * Faculty groups shown in admin / sub-admin user management.
     *
     * @return array<string, array{label: string, roles: array<int, string>}>
     */
    public static function facultyGroups(): array
    {
        return [
            'instructors' => [
                'label' => 'Instructors',
                'roles' => ['instructor_admin', 'instructor'],
            ],
            'students' => [
                'label' => 'CBMA Students',
                'roles' => ['cbma_student'],
            ],
            'sub_admins' => [
                'label' => 'Sub Admins',
                'roles' => ['sub_admin'],
            ],
            'secretaries' => [
                'label' => 'Secretaries',
                'roles' => ['secretary'],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function facultyRoles(): array
    {
        $roles = [];
        foreach (self::facultyGroups() as $group) {
            $roles = array_merge($roles, $group['roles']);
        }

        return array_values(array_unique($roles));
    }

    public function loggedInToday(): bool
    {
        return $this->last_login_at !== null && $this->last_login_at->isToday();
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status', // Add this if you added the column
        'is_active',
        'archived_at',
        'archived_by',
        'profile_image',
        'phone',
        'student_id',
        'qr_token',
        'qr_code_path',
        'last_login_at',
        'franchise_approved_at',
        'employee_id',
    ];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
        'franchise_approved_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function scopeNotArchived($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return !is_null($this->archived_at);
    }

    public function archivedBy()
    {
        return $this->belongsTo(self::class, 'archived_by');
    }

    /**
     * Check if the user has a specific role
     */
    public function hasRole($role)
    {
        if (is_array($role)) {
            return $this->hasAnyRole($role);
        }

        return in_array($this->role, self::equivalentRoles($role), true);
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, self::expandRoles($roles), true);
    }

    public function isDean(): bool
    {
        return $this->role === 'dean';
    }

    public function isSecretary(): bool
    {
        return $this->role === 'secretary';
    }

    public function isAdminAccount(): bool
    {
        return in_array($this->role, self::adminEquivalentRoles(), true);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            'guest', 'working', 'non_working', 'business' => 'nonWorking.dashboard',
            'instructor_admin' => 'instructor.dashboard',
            'cbma_student' => 'student.dashboard',
            'sub_admin' => 'subadmin.franchise.dashboard',
            'secretary' => 'secretary.dashboard',
            'super_admin' => 'super-admin.dashboard',
            'admin' => 'admin.dashboard',
            default => 'guest.dashboard',
        };
    }
    public function isGuest(): bool
{
    return $this->role === 'guest';
}
public function attendances()
{
    return $this->hasMany(Attendance::class, 'instructor_id');
}

// User.php
public function classes()
{
    return $this->belongsToMany(ClassRoom::class, 'class_student', 'student_id', 'class_room_id', )
                ->withTimestamps();
}
public function studentClasses()
{
    return $this->classes(); // Alias for clarity
}


public function taughtClasses()
{
    return $this->hasMany(ClassRoom::class, 'instructor_id');
}

// In User model — do not shadow the real is_active column
public function getIsRecentlyActiveAttribute(): bool
{
    return $this->last_login_at && $this->last_login_at->gt(now()->subDays(30));
}

// Add this method for last login tracking
public function recordLogin()
{
    $this->forceFill(['last_login_at' => now()])->save();
}


public function submissions()
{
    return $this->hasMany(ActivitySubmission::class);
}
  public function events()
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    /**
     * Content saved by user
     */
    public function savedContents()
    {
        return $this->belongsToMany(Content::class, 'saved_contents')
            ->withTimestamps()
            ->withPivot('saved_at');
    }

    public function likedContents()
    {
        return $this->belongsToMany(Content::class, 'content_likes')->withTimestamps();
    }

    public function contentComments()
    {
        return $this->hasMany(ContentComment::class);
    }

    public function contentReposts()
    {
        return $this->hasMany(ContentRepost::class);
    }

    public function eventReposts()
    {
        return $this->hasMany(EventRepost::class);
    }

    public function repostedContents()
    {
        return $this->belongsToMany(Content::class, 'content_reposts')
            ->withTimestamps()
            ->withPivot('reposted_at');
    }

    public function repostedEvents()
    {
        return $this->belongsToMany(Event::class, 'event_reposts')
            ->withTimestamps()
            ->withPivot('reposted_at');
    }

    /**
     * Content viewed by user
     */
    public function viewedContents()
    {
        return $this->belongsToMany(Content::class, 'content_views')
            ->withTimestamps()
            ->withPivot(['viewed_at', 'count']);
    }

    /**
     * Events user registered for
     */
    public function eventRegistrations()
    {
        return $this->belongsToMany(Event::class, 'event_attendees')
            ->withTimestamps()
            ->withPivot(['registered_at', 'status', 'notes']);
    }

    /**
     * Content approved by user (as admin)
     */
    public function approvedContents()
    {
        return $this->hasMany(Content::class, 'approved_by');
    }

    /**
     * Content rejected by user (as admin)
     */
    public function rejectedContents()
    {
        return $this->hasMany(Content::class, 'rejected_by');
    }

    /**
     * Events approved by user (as admin)
     */
    public function approvedEvents()
    {
        return $this->hasMany(Event::class, 'approved_by');
    }

    /**
     * Scope for working role users
     */
    public function scopeWorking($query)
    {
        return $query->where('role', 'working');
    }

       public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function contentReportsFiled()
    {
        return $this->hasMany(ContentReport::class, 'reporter_id');
    }

    public function eventReportsFiled()
    {
        return $this->hasMany(EventReport::class, 'reporter_id');
    }
    // In User.php model, add:
public function franchiseApplications()
{
    return $this->hasMany(FranchiseApplication::class);
}

public function hasPendingFranchiseApplication()
{
    return $this->franchiseApplications()
        ->whereIn('status', ['pending', 'under_review', 'more_info_required'])
        ->exists();
}

/**
 * True when this user owns an approved franchise application (applicant side).
 */
public function ownsApprovedFranchiseApplication(): bool
{
    return $this->franchiseApplications()
        ->where('status', 'approved')
        ->exists();
}

/**
 * MOP / paid posting unlock — Super Admin–approved business accounts.
 */
public function hasApprovedFranchiseApplication(): bool
{
    return $this->role === 'business' && $this->franchise_approved_at !== null;
}

/**
 * Content and event posting unlock — same gate as approved business.
 */
public function canCreateMemberPosts(): bool
{
    return $this->hasApprovedFranchiseApplication();
}

public function provisionedFranchiseApplication()
{
    return $this->hasOne(FranchiseApplication::class, 'business_user_id');
}

public function franchiseApplyRequests()
{
    return $this->hasMany(FranchiseApplyRequest::class);
}

public function hasApprovedFranchiseApplyRequest(): bool
{
    return $this->franchiseApplyRequests()
        ->where('status', 'approved')
        ->whereHas('event', fn ($query) => $query->forApplicants())
        ->exists();
}
 public function uploadedDocuments()
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    /**
     * Get the user's document views
     */
    public function documentViews()
    {
        return $this->hasMany(DocumentView::class);
    }

    /**
     * Get the user's document downloads
     */
    public function documentDownloads()
    {
        return $this->hasMany(DocumentDownload::class);
    }

    /**
     * Get the count of documents uploaded by this user
     */
    public function getDocumentCountAttribute()
    {
        return $this->uploadedDocuments()->count();
    }

    /**
     * Get the total downloads of user's documents
     */
    public function getTotalDocumentDownloadsAttribute()
    {
        return $this->uploadedDocuments()->sum('download_count');
    }

    /**
     * Get the total views of user's documents
     */
    public function getTotalDocumentViewsAttribute()
    {
        return $this->uploadedDocuments()->sum('view_count');
    }
   public function notifications()
    {
        return $this->morphMany(Notification::class, 'notifiable')
                    ->orderBy('created_at', 'desc');
    }

    /**
     * Get unread notifications count
     */
    public function unreadNotificationsCount()
    {
        return $this->notifications()->unread()->count();
    }

    /**
     * Get unread notifications
     */
    public function unreadNotifications()
    {
        return $this->notifications()->unread()->get();
    }

    /**
     * Create a new notification
     */
    public function notify($type, $data = [])
    {
        if (!isset($data['link']) && isset($data['action_url'])) {
            $data['link'] = $data['action_url'];
        }

        return $this->notifications()->create([
            'type' => $type,
            'data' => $data,
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsAsRead()
    {
        $this->notifications()->unread()->update(['read_at' => now()]);
        return $this;
    }

    /**
     * Clear all notifications
     */
    public function clearAllNotifications()
    {
        $this->notifications()->delete();
        return $this;
    }
        public function contents()
    {
        return $this->hasMany(Content::class, 'created_by');
    }

    public function instructorProfile()
{
    return $this->hasOne(\App\Models\InstructorProfile::class);
}

// Or if instructors have a direct relationship:
public function instructorClasses()
{
    return $this->hasMany(ClassRoom::class, 'instructor_id');
}
public function createToken($name = 'auth_token')
{
    return $this->tokens()->create([
        'name' => $name,
        'token' => hash('sha256', $plainTextToken = Str::random(60)),
        'abilities' => ['*'],
    ]);
}

public function chatGroups()
{
    return $this->belongsToMany(
        ChatGroup::class,
        'chat_group_members',
        'user_id',
        'chat_group_id' // ✅ correct column
    )->withPivot('is_admin')
     ->withTimestamps();
}

//new Model
    public function isAdmin()
    {
        return $this->hasAnyRole(['admin', 'super_admin', 'sub_admin']);
    }

    public static function defaultAvatarUrl(): string
    {
        return asset('images/default-avatar.png');
    }

    public function getAvatarUrlAttribute()
    {
        $path = $this->profile_image;

        if ($path && \App\Support\FilePreview::exists($path)) {
            return \App\Support\FilePreview::storageUrl($path);
        }

        return static::defaultAvatarUrl();
    }

    public function hasCustomAvatar(): bool
    {
        $path = $this->profile_image;

        return filled($path) && \App\Support\FilePreview::exists($path);
    }

    /**
     * Never expose an email/Gmail as an instructor's display name.
     */
    public function getNameAttribute(?string $value): string
    {
        $raw = trim((string) ($value ?? ''));

        if ($this->isInstructorAccount() && \App\Support\PersonName::looksLikeEmail($raw)) {
            return 'Instructor';
        }

        return $raw;
    }

    /**
     * Up to two uppercase initials for avatar fallbacks.
     */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) >= 2) {
            return Str::upper(Str::substr($parts[0], 0, 1) . Str::substr($parts[1], 0, 1));
        }

        return Str::upper(Str::substr($this->name ?: 'U', 0, 2));
    }
}
