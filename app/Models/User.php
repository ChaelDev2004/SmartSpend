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
        'franchising_admin',
        'sub_admin',
    ];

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
            'admin' => 'Administrator',
            'cbma_student' => 'CBMA Student',
            'instructor_admin' => 'Instructor/Dean',
            'super_admin' => 'Super Admin',
            'guest' => 'Guest',
            'working' => 'Working Student',
            'non_working' => 'Non-Working Student',
            'franchising_admin' => 'Franchising Admin',
            'sub_admin' => 'Sub Admin',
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
        return $this->role === $role;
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

    /**
     * Scope for franchising admin users
     */
    public function scopeFranchisingAdmin($query)
    {
        return $query->where('role', 'franchising_admin');
    }
       public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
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

public function hasApprovedFranchiseApplication()
{
    return $this->franchiseApplications()
        ->where('status', 'approved')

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
        return in_array($this->role, ['admin', 'super_admin', 'sub_admin', 'franchising_admin']);
    }

    public function isFranchisingAdmin()
    {
        return $this->role === 'franchising_admin';
    }

    public function getAvatarUrlAttribute()
    {
        $path = $this->profile_image;

        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        return asset('storage/' . $path);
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
