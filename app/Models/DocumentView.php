<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Stevebauman\Location\Facades\Location;

class DocumentView extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'document_id',
        'user_id',
        'ip_address',
        'user_agent',
        'country',
        'city',
        'device_type',
        'browser',
        'platform',
        'referrer',
        'viewed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'viewed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the document that was viewed.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the user who viewed the document.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate = null)
    {
        if ($endDate) {
            return $query->whereBetween('viewed_at', [$startDate, $endDate]);
        }

        return $query->whereDate('viewed_at', $startDate);
    }

    /**
     * Scope a query to filter by document.
     */
    public function scopeForDocument($query, $documentId)
    {
        return $query->where('document_id', $documentId);
    }

    /**
     * Scope a query to filter by user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to filter by role.
     */
    public function scopeForRole($query, $role)
    {
        return $query->whereHas('user', function ($q) use ($role) {
            $q->where('role', $role);
        });
    }

    /**
     * Scope a query to get unique views (by user).
     */
    public function scopeUniqueViews($query)
    {
        return $query->selectRaw('MIN(id) as id, document_id, user_id, COUNT(*) as view_count')
            ->groupBy('document_id', 'user_id');
    }

    /**
     * Scope a query to get daily views.
     */
    public function scopeDailyViews($query)
    {
        return $query->selectRaw('DATE(viewed_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date');
    }

    /**
     * Get the user's role for the view.
     */
    public function getUserRoleAttribute()
    {
        return $this->user ? $this->user->role : 'guest';
    }

    /**
     * Get the view date formatted.
     */
    public function getFormattedDateAttribute()
    {
        return $this->viewed_at->format('M d, Y h:i A');
    }

    /**
     * Get the view time ago.
     */
    public function getTimeAgoAttribute()
    {
        return $this->viewed_at->diffForHumans();
    }

    /**
     * Get device icon based on device type.
     */
    public function getDeviceIconAttribute()
    {
        $icons = [
            'desktop' => 'fas fa-desktop',
            'mobile' => 'fas fa-mobile-alt',
            'tablet' => 'fas fa-tablet-alt',
        ];

        return $icons[$this->device_type] ?? 'fas fa-question-circle';
    }

    /**
     * Get browser icon based on browser.
     */
    public function getBrowserIconAttribute()
    {
        $browser = strtolower($this->browser ?? '');

        if (str_contains($browser, 'chrome')) {
            return 'fab fa-chrome';
        } elseif (str_contains($browser, 'firefox')) {
            return 'fab fa-firefox-browser';
        } elseif (str_contains($browser, 'safari')) {
            return 'fab fa-safari';
        } elseif (str_contains($browser, 'edge')) {
            return 'fab fa-edge';
        } elseif (str_contains($browser, 'opera')) {
            return 'fab fa-opera';
        }

        return 'fas fa-globe';
    }

    /**
     * Detect location from IP address.
     */
    public static function detectLocation($ip)
    {
        try {
            if ($ip && $ip !== '127.0.0.1') {
                $location = Location::get($ip);
                if ($location) {
                    return [
                        'country' => $location->countryName,
                        'city' => $location->cityName,
                        'region' => $location->regionName,
                    ];
                }
            }
        } catch (\Exception $e) {
            \Log::error('Location detection failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Detect device and browser information.
     */
    public static function detectDeviceInfo($userAgent)
    {
        $deviceType = 'desktop';
        $browser = 'Unknown';
        $platform = 'Unknown';

        if (!$userAgent) {
            return compact('deviceType', 'browser', 'platform');
        }

        // Detect device type
        $userAgent = strtolower($userAgent);
        if (preg_match('/(mobile|android|iphone|ipad)/', $userAgent)) {
            if (preg_match('/(tablet|ipad)/', $userAgent)) {
                $deviceType = 'tablet';
            } else {
                $deviceType = 'mobile';
            }
        }

        // Detect browser
        if (strpos($userAgent, 'chrome') !== false) {
            $browser = 'Chrome';
        } elseif (strpos($userAgent, 'firefox') !== false) {
            $browser = 'Firefox';
        } elseif (strpos($userAgent, 'safari') !== false && strpos($userAgent, 'chrome') === false) {
            $browser = 'Safari';
        } elseif (strpos($userAgent, 'edge') !== false) {
            $browser = 'Edge';
        } elseif (strpos($userAgent, 'opera') !== false) {
            $browser = 'Opera';
        }

        // Detect platform
        if (strpos($userAgent, 'windows') !== false) {
            $platform = 'Windows';
        } elseif (strpos($userAgent, 'mac') !== false) {
            $platform = 'macOS';
        } elseif (strpos($userAgent, 'linux') !== false) {
            $platform = 'Linux';
        } elseif (strpos($userAgent, 'android') !== false) {
            $platform = 'Android';
        } elseif (strpos($userAgent, 'iphone') !== false || strpos($userAgent, 'ipad') !== false) {
            $platform = 'iOS';
        }

        return compact('deviceType', 'browser', 'platform');
    }

    /**
     * Log a document view.
     */
    public static function logView(Document $document, $userId = null, $ip = null, $userAgent = null, $referrer = null)
    {
        $ip = $ip ?? request()->ip();
        $userAgent = $userAgent ?? request()->userAgent();
        $referrer = $referrer ?? request()->header('referer');

        // Detect location
        $location = self::detectLocation($ip);

        // Detect device info
        $deviceInfo = self::detectDeviceInfo($userAgent);

        return self::create([
            'document_id' => $document->id,
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'country' => $location['country'] ?? null,
            'city' => $location['city'] ?? null,
            'device_type' => $deviceInfo['deviceType'],
            'browser' => $deviceInfo['browser'],
            'platform' => $deviceInfo['platform'],
            'referrer' => $referrer,
            'viewed_at' => now(),
        ]);
    }

    /**
     * Get views grouped by country.
     */
    public static function getViewsByCountry($documentId = null)
    {
        $query = self::selectRaw('country, COUNT(*) as views')
            ->whereNotNull('country')
            ->groupBy('country')
            ->orderByDesc('views');

        if ($documentId) {
            $query->where('document_id', $documentId);
        }

        return $query->get();
    }

    /**
     * Get views grouped by device.
     */
    public static function getViewsByDevice($documentId = null)
    {
        $query = self::selectRaw('device_type, COUNT(*) as views')
            ->whereNotNull('device_type')
            ->groupBy('device_type')
            ->orderByDesc('views');

        if ($documentId) {
            $query->where('document_id', $documentId);
        }

        return $query->get();
    }

    /**
     * Get views grouped by browser.
     */
    public static function getViewsByBrowser($documentId = null)
    {
        $query = self::selectRaw('browser, COUNT(*) as views')
            ->whereNotNull('browser')
            ->groupBy('browser')
            ->orderByDesc('views');

        if ($documentId) {
            $query->where('document_id', $documentId);
        }

        return $query->get();
    }

    /**
     * Get views grouped by hour of day.
     */
    public static function getViewsByHour($documentId = null, $days = 30)
    {
        $query = self::selectRaw('HOUR(viewed_at) as hour, COUNT(*) as views')
            ->where('viewed_at', '>=', now()->subDays($days))
            ->groupBy('hour')
            ->orderBy('hour');

        if ($documentId) {
            $query->where('document_id', $documentId);
        }

        return $query->get();
    }

    /**
     * Get unique viewers count for a document.
     */
    public static function getUniqueViewersCount($documentId)
    {
        return self::where('document_id', $documentId)
            ->distinct('user_id')
            ->count('user_id');
    }

    /**
     * Get user's viewing history.
     */
    public static function getUserViewingHistory($userId, $limit = 20)
    {
        return self::with('document')
            ->where('user_id', $userId)
            ->orderByDesc('viewed_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get document viewing statistics.
     */
    public static function getDocumentStats($documentId, $days = 30)
    {
        $startDate = now()->subDays($days);

        $stats = self::selectRaw('
                COUNT(*) as total_views,
                COUNT(DISTINCT user_id) as unique_viewers,
                COUNT(DISTINCT ip_address) as unique_ips,
                AVG(TIMESTAMPDIFF(SECOND, viewed_at, NOW())) as avg_time_since_view
            ')
            ->where('document_id', $documentId)
            ->where('viewed_at', '>=', $startDate)
            ->first();

        return $stats ?? (object) [
            'total_views' => 0,
            'unique_viewers' => 0,
            'unique_ips' => 0,
            'avg_time_since_view' => 0,
        ];
    }
}
