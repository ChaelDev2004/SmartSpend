<x-layouts.app>

@section('title', 'User Profile - ' . $user->name)

@php
    $roleStyles = [
        'super_admin'      => ['bg' => '#FAEEDA', 'color' => '#854F0B'],
        'instructor_admin' => ['bg' => '#E6F1FB', 'color' => '#185FA5'],
        'cbma_student'     => ['bg' => '#E1F5EE', 'color' => '#0F6E56'],
        'guest'            => ['bg' => '#F1EFE8', 'color' => '#5F5E5A'],
        'working'          => ['bg' => '#E6F1FB', 'color' => '#185FA5'],
        'non_working'      => ['bg' => '#EEEDFE', 'color' => '#3C3489'],
    ];
    $rs       = $roleStyles[$user->role] ?? ['bg' => '#F1EFE8', 'color' => '#5F5E5A'];
    $initials = strtoupper(substr($user->name, 0, 2));
    $profilePhone = $user->phone ?? $user->profile?->phone;
    $profileAddress = $user->address ?? $user->profile?->address;
    $profileBio = $user->bio ?? $user->profile?->bio;
    $isMemberProfile = $isMemberProfile ?? $user->isMemberAccount();

    $iconBgs = [
        'primary'   => '#E6F1FB',
        'success'   => '#E1F5EE',
        'warning'   => '#FAEEDA',
        'danger'    => '#FCEBEB',
        'info'      => '#EEEDFE',
        'secondary' => '#F1EFE8',
    ];
    $iconEmojis = [
        'sign-in-alt'  => '🔐',
        'user-edit'    => '📋',
        'bell'         => '🔔',
        'key'          => '🔑',
        'user-check'   => '✅',
        'user-times'   => '🚫',
        'envelope'     => '✉️',
        'history'      => '🕐',
        'shield-alt'   => '🛡️',
        'cog'          => '⚙️',
    ];
@endphp



<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
*, *::before, *::after { box-sizing: border-box; }

.ps-wrap { font-family: 'DM Sans', sans-serif; padding: 2rem 1.5rem; background: #f5f5f3; min-height: 100vh; }

/* Header */
.ps-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 10px; }
.ps-title { font-size: 20px; font-weight: 600; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
.ps-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.ps-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-family: 'DM Sans', sans-serif; cursor: pointer; border: 0.5px solid #d0cfc8; background: #fff; color: #5f5e5a; transition: all 0.15s; font-weight: 500; text-decoration: none; }
.ps-btn:hover { background: #f1efe8; color: #1a1a1a; text-decoration: none; }
.ps-btn-dark { background: #1a1a1a; color: #fff !important; border-color: transparent; }
.ps-btn-dark:hover { opacity: 0.85; background: #1a1a1a; }
.ps-btn-sm { padding: 5px 12px; font-size: 12px; }

/* Layout */
.ps-layout { display: grid; grid-template-columns: 280px 1fr; gap: 1.5rem; align-items: start; }
@media (max-width: 768px) { .ps-layout { grid-template-columns: 1fr; } }

/* Cards */
.ps-card { background: #fff; border: 0.5px solid rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden; margin-bottom: 1rem; }
.ps-card:last-child { margin-bottom: 0; }
.ps-card-header { padding: 0.85rem 1.25rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); display: flex; align-items: center; justify-content: space-between; }
.ps-card-header-title { font-size: 11px; font-weight: 500; color: #888780; letter-spacing: 0.06em; text-transform: uppercase; }
.ps-card-body { padding: 1.25rem; }

/* Profile hero */
.ps-hero { display: flex; flex-direction: column; align-items: center; text-align: center; padding: 1.75rem 1.25rem 1.25rem; }
.ps-avatar { width: 72px; height: 72px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 600; margin-bottom: 12px; position: relative; overflow: hidden; flex-shrink: 0; }
.ps-avatar img { width: 100%; height: 100%; object-fit: cover; }
.ps-avatar-dot { position: absolute; bottom: 2px; right: 2px; width: 14px; height: 14px; border-radius: 50%; border: 2px solid #fff; }
.ps-name { font-size: 17px; font-weight: 600; color: #1a1a1a; }
.ps-email { font-size: 12px; color: #888780; margin-top: 3px; font-family: 'DM Mono', monospace; word-break: break-all; }
.ps-badges { display: flex; gap: 6px; margin-top: 12px; flex-wrap: wrap; justify-content: center; }
.ps-badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 500; }
.ps-since { font-size: 11px; color: #888780; margin-top: 8px; }
.ps-divider { height: 0.5px; background: rgba(0,0,0,0.08); }

/* Action buttons */
.ps-actions { display: flex; flex-direction: column; gap: 7px; }
.ps-action { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; border: 0.5px solid rgba(0,0,0,0.08); background: transparent; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: background 0.15s; width: 100%; text-align: left; text-decoration: none; }
.ps-action:hover { background: #f5f5f3; text-decoration: none; }
.ps-action-icon { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
.ps-action-label { font-size: 13px; font-weight: 500; color: #1a1a1a; }
.ps-action-sub { font-size: 11px; color: #888780; }
.ps-action-arrow { margin-left: auto; color: #888780; font-size: 14px; }

/* Stats */
.ps-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 1px; background: rgba(0,0,0,0.08); }
.ps-stat {
    background: #fff;
    padding: 1rem 0.75rem;
    text-align: center;
    min-height: 88px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
}
.ps-stat-val {
    font-size: 22px;
    font-weight: 600;
    line-height: 1.15;
    max-width: 100%;
    overflow-wrap: anywhere;
}
.ps-stat-lbl {
    font-size: 11px;
    color: #888780;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    line-height: 1.3;
}

/* Info grid */
.ps-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
@media (max-width: 500px) { .ps-info-grid { grid-template-columns: 1fr; } }
.ps-info-lbl { font-size: 11px; font-weight: 500; color: #888780; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; }
.ps-info-val { font-size: 14px; color: #1a1a1a; line-height: 1.5; }
.ps-info-val.muted { color: #888780; font-style: italic; }
.ps-role-section { margin-top: 1.25rem; padding-top: 1.25rem; border-top: 0.5px solid rgba(0,0,0,0.08); }
.ps-role-hdr { font-size: 11px; font-weight: 500; color: #888780; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px; }

/* Timeline */
.ps-timeline { display: flex; flex-direction: column; }
.ps-tl-item { display: flex; gap: 14px; padding: 14px 0; border-bottom: 0.5px solid rgba(0,0,0,0.06); }
.ps-tl-item:last-child { border-bottom: none; }
.ps-tl-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
.ps-tl-title { font-size: 13px; font-weight: 500; color: #1a1a1a; }
.ps-tl-msg { font-size: 12px; color: #5f5e5a; margin-top: 2px; line-height: 1.5; }
.ps-tl-time { font-size: 11px; color: #888780; margin-top: 4px; font-family: 'DM Mono', monospace; }
.ps-empty { text-align: center; padding: 2.5rem 1rem; color: #888780; font-size: 13px; }
.ps-post { padding: 14px 0; border-bottom: 0.5px solid rgba(0,0,0,0.06); }
.ps-post:last-child { border-bottom: none; }
.ps-post-title { font-size: 14px; font-weight: 600; color: #1a1a1a; margin-bottom: 4px; }
.ps-post-meta { font-size: 12px; color: #888780; display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 6px; }
.ps-post-body { font-size: 13px; color: #5f5e5a; line-height: 1.5; }
.ps-status { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 500; }
.ps-status.approved, .ps-status.posted { background: #E1F5EE; color: #0F6E56; }
.ps-status.pending { background: #FAEEDA; color: #854F0B; }
.ps-status.rejected, .ps-status.suspended { background: #FCEBEB; color: #A32D2D; }
.ps-list-row { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 0.5px solid rgba(0,0,0,0.06); }
.ps-list-row:last-child { border-bottom: none; }
.ps-list-title { font-size: 13px; font-weight: 500; color: #1a1a1a; }
.ps-list-sub { font-size: 12px; color: #888780; margin-top: 2px; }
.ps-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 1rem; }
.ps-tab { padding: 6px 12px; border-radius: 999px; border: 0.5px solid #d0cfc8; background: #fff; color: #5f5e5a; font-size: 12px; font-weight: 500; cursor: pointer; font-family: inherit; }
.ps-tab.active { background: #1a1a1a; color: #fff; border-color: #1a1a1a; }
.ps-panel { display: none; }
.ps-panel.active { display: block; }

/* Modal */
.ps-modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.35); display: flex; align-items: center; justify-content: center; z-index: 9999; opacity: 0; pointer-events: none; transition: opacity 0.2s; }
.ps-modal-overlay.open { opacity: 1; pointer-events: all; }
.ps-modal-box { background: #fff; border: 0.5px solid #d0cfc8; border-radius: 12px; width: 100%; max-width: 420px; margin: 1rem; overflow: hidden; transform: translateY(8px); transition: transform 0.2s; }
.ps-modal-overlay.open .ps-modal-box { transform: translateY(0); }
.ps-modal-head { padding: 1rem 1.25rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); display: flex; justify-content: space-between; align-items: center; }
.ps-modal-title { font-size: 15px; font-weight: 500; color: #1a1a1a; }
.ps-modal-close { background: none; border: none; cursor: pointer; color: #888780; font-size: 22px; line-height: 1; padding: 0; }
.ps-modal-body { padding: 1.25rem; font-size: 14px; color: #5f5e5a; line-height: 1.6; }
.ps-modal-warn { margin-top: 10px; padding: 10px 12px; background: #FAEEDA; border-radius: 8px; font-size: 13px; color: #854F0B; }
.ps-modal-foot { padding: 1rem 1.25rem; border-top: 0.5px solid rgba(0,0,0,0.08); display: flex; justify-content: flex-end; gap: 8px; }
</style>

<div class="ps-wrap">

    {{-- Header --}}
    <div class="ps-header">
        <div class="ps-title">👤 User profile</div>
        <div class="ps-header-actions">
            <a href="{{ route('user-management') }}" class="ps-btn">← Back to users</a>
            <a href="{{ route('superadmin.user.profile.edit', $user) }}" class="ps-btn ps-btn-dark">✏️ Edit profile</a>
        </div>
    </div>

    <div class="ps-layout">

        {{-- ── Left column ── --}}
        <div>

            {{-- Profile card --}}
            <div class="ps-card">
                <div class="ps-hero">
                    <div class="ps-avatar" style="background:{{ $rs['bg'] }};color:{{ $rs['color'] }};">
                        @if($user->profile_image)
                            <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
                        @else
                            {{ $initials }}
                        @endif
                        <div class="ps-avatar-dot" style="background:{{ $user->is_active ? '#1D9E75' : '#E24B4A' }};"></div>
                    </div>

                    <div class="ps-name">{{ $user->name }}</div>
                    <div class="ps-email">{{ $user->email }}</div>

                    <div class="ps-badges">
                        <span class="ps-badge" style="background:{{ $rs['bg'] }};color:{{ $rs['color'] }};">
                            {{ $user->role_label }}
                        </span>
                        @if($user->is_active)
                            <span class="ps-badge" style="background:#E1F5EE;color:#0F6E56;">Active</span>
                        @else
                            <span class="ps-badge" style="background:#FCEBEB;color:#A32D2D;">Inactive</span>
                        @endif
                    </div>

                    <div class="ps-since">
                        @if($user->last_login_at)
                            Last login {{ $user->last_login_at->format('M d, Y h:i A') }}
                            <span style="opacity:.75;">({{ $user->last_login_at->diffForHumans() }})</span>
                        @else
                            Never logged in
                        @endif
                    </div>
                </div>

                <div class="ps-divider"></div>

                <div class="ps-card-body">
                    <div class="ps-actions">

                        {{-- Set password manually --}}
                        <a href="{{ route('superadmin.user.change-password', $user) }}" class="ps-action">
                            <div class="ps-action-icon" style="background:#E1F5EE;">🔐</div>
                            <div>
                                <div class="ps-action-label">Set new password</div>
                                <div class="ps-action-sub">Choose a password for this user</div>
                            </div>
                            <span class="ps-action-arrow">›</span>
                        </a>

                        {{-- Password modal trigger --}}
                        <button type="button" class="ps-action" onclick="document.getElementById('psPasswordModal').classList.add('open')">
                            <div class="ps-action-icon" style="background:#E6F1FB;">🔑</div>
                            <div>
                                <div class="ps-action-label">Send new password</div>
                                <div class="ps-action-sub">Email credentials to user</div>
                            </div>
                            <span class="ps-action-arrow">›</span>
                        </button>

                        {{-- Toggle status --}}
                        <form action="{{ route('superadmin.user.toggle-status', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="ps-action" style="width:100%;">
                                <div class="ps-action-icon" style="background:{{ $user->is_active ? '#FAEEDA' : '#E1F5EE' }};">
                                    {{ $user->is_active ? '⏸️' : '✅' }}
                                </div>
                                <div>
                                    <div class="ps-action-label">{{ $user->is_active ? 'Deactivate account' : 'Activate account' }}</div>
                                    <div class="ps-action-sub">{{ $user->is_active ? 'Revoke login access' : 'Restore login access' }}</div>
                                </div>
                                <span class="ps-action-arrow">›</span>
                            </button>
                        </form>

                        {{-- Send email --}}
                        <a href="mailto:{{ $user->email }}" class="ps-action">
                            <div class="ps-action-icon" style="background:#E1F5EE;">✉️</div>
                            <div>
                                <div class="ps-action-label">Send email</div>
                                <div class="ps-action-sub">Open mail client</div>
                            </div>
                            <span class="ps-action-arrow">›</span>
                        </a>

                    </div>
                </div>
            </div>

            {{-- Stats card --}}
            <div class="ps-card">
                <div class="ps-card-header">
                    <span class="ps-card-header-title">Statistics</span>
                </div>
                <div class="ps-stats">
                    @if($isMemberProfile)
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#185FA5;">{{ $userStats['total_posts'] ?? 0 }}</div>
                            <div class="ps-stat-lbl">Posts</div>
                        </div>
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#0F6E56;">{{ $userStats['approved_posts'] ?? 0 }}</div>
                            <div class="ps-stat-lbl">Approved</div>
                        </div>
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#BA7517;">{{ $userStats['apply_requests'] ?? 0 }}</div>
                            <div class="ps-stat-lbl">Applications</div>
                        </div>
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#3C3489;">{{ $userStats['event_registrations'] ?? 0 }}</div>
                            <div class="ps-stat-lbl">Registrations</div>
                        </div>
                    @else
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#185FA5;">{{ $userStats['total_notifications'] }}</div>
                            <div class="ps-stat-lbl">Notifications</div>
                        </div>
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#BA7517;">{{ $userStats['unread_notifications'] }}</div>
                            <div class="ps-stat-lbl">Unread</div>
                        </div>
                        <div class="ps-stat">
                            <div class="ps-stat-val" style="color:#0F6E56;">{{ $userStats['account_age'] ?? 0 }}</div>
                            <div class="ps-stat-lbl">Days old</div>
                        </div>
                        <div class="ps-stat">
                            @if($user->is_active)
                                <div class="ps-stat-val" style="color:#1D9E75;font-size:16px;">Active</div>
                            @else
                                <div class="ps-stat-val" style="color:#E24B4A;font-size:16px;">Inactive</div>
                            @endif
                            <div class="ps-stat-lbl">Status</div>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- ── Right column ── --}}
        <div>

            {{-- Personal information --}}
            <div class="ps-card">
                <div class="ps-card-header">
                    <span class="ps-card-header-title">Personal information</span>
                </div>
                <div class="ps-card-body">
                    <div class="ps-info-grid">
                        <div>
                            <div class="ps-info-lbl">Email</div>
                            <div class="ps-info-val">{{ $user->email }}</div>
                        </div>
                        <div>
                            <div class="ps-info-lbl">Phone</div>
                            <div class="ps-info-val {{ !$profilePhone ? 'muted' : '' }}">{{ $profilePhone ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div class="ps-info-lbl">Date of birth</div>
                            <div class="ps-info-val {{ !$user->date_of_birth ? 'muted' : '' }}">
                                {{ $user->date_of_birth ? \Carbon\Carbon::parse($user->date_of_birth)->format('M d, Y') : 'Not provided' }}
                            </div>
                        </div>
                        <div>
                            <div class="ps-info-lbl">Address</div>
                            <div class="ps-info-val {{ !$profileAddress ? 'muted' : '' }}">{{ $profileAddress ?? 'Not provided' }}</div>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <div class="ps-info-lbl">Bio</div>
                            <div class="ps-info-val {{ !$profileBio ? 'muted' : '' }}">{{ $profileBio ?? 'Not provided' }}</div>
                        </div>
                    </div>

                    @if(!empty($roleData))
                        <div class="ps-role-section">
                            <div class="ps-role-hdr">
                                Role details
                                <span class="ps-badge" style="background:{{ $rs['bg'] }};color:{{ $rs['color'] }};">
                                    {{ $user->role_label }}
                                </span>
                            </div>
                            <div class="ps-info-grid">
                                @foreach($roleData as $key => $value)
                                    @if($value)
                                        <div>
                                            <div class="ps-info-lbl">{{ ucfirst(str_replace('_', ' ', $key)) }}</div>
                                            <div class="ps-info-val" @if(in_array($key, ['student_id','employee_id'])) style="font-family:'DM Mono',monospace;font-size:13px;" @endif>
                                                {{ $value }}
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if($isMemberProfile)
                <div class="ps-card">
                    <div class="ps-card-header">
                        <span class="ps-card-header-title">Member activity</span>
                    </div>
                    <div class="ps-card-body">
                        <div class="ps-tabs" role="tablist">
                            <button type="button" class="ps-tab active" data-panel="posts">Posts ({{ $memberPosts->total() }})</button>
                            <button type="button" class="ps-tab" data-panel="events">Events ({{ $memberEvents->count() }})</button>
                            <button type="button" class="ps-tab" data-panel="applications">Applications ({{ $memberApplyRequests->count() }})</button>
                            <button type="button" class="ps-tab" data-panel="registrations">Registrations ({{ $memberRegistrations->count() }})</button>
                        </div>

                        <div class="ps-panel active" id="ps-panel-posts">
                            @forelse($memberPosts as $post)
                                <div class="ps-post">
                                    <div class="ps-post-title">{{ $post->title }}</div>
                                    <div class="ps-post-meta">
                                        <span class="ps-status {{ $post->status }}">{{ ucfirst($post->status) }}</span>
                                        <span>{{ ucfirst($post->type) }}</span>
                                        <span>{{ $post->created_at->format('M d, Y g:i A') }}</span>
                                    </div>
                                    <div class="ps-post-body">{{ \Illuminate\Support\Str::limit(strip_tags($post->body), 180) }}</div>
                                    @if($post->file_path)
                                        <div class="ps-post-meta" style="margin-top:6px;">
                                            <a href="{{ asset('storage/' . ltrim($post->file_path, '/')) }}" target="_blank" rel="noopener">View attachment</a>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="ps-empty">No posts yet.</div>
                            @endforelse
                            @if($memberPosts->hasPages())
                                <div style="padding-top:12px;">{{ $memberPosts->links() }}</div>
                            @endif
                        </div>

                        <div class="ps-panel" id="ps-panel-events">
                            @forelse($memberEvents as $event)
                                <div class="ps-list-row">
                                    <div>
                                        <div class="ps-list-title">{{ $event->title }}</div>
                                        <div class="ps-list-sub">
                                            {{ optional($event->event_date)->format('M d, Y') ?? 'No date' }}
                                            @if($event->location) · {{ $event->location }} @endif
                                        </div>
                                    </div>
                                    <span class="ps-status {{ $event->posted_at ? 'posted' : $event->status }}">
                                        {{ $event->posted_at ? 'Posted' : ucfirst($event->status) }}
                                    </span>
                                </div>
                            @empty
                                <div class="ps-empty">No events created.</div>
                            @endforelse
                        </div>

                        <div class="ps-panel" id="ps-panel-applications">
                            @forelse($memberApplyRequests as $applyRequest)
                                <div class="ps-list-row">
                                    <div>
                                        <div class="ps-list-title">{{ $applyRequest->event->title ?? 'Franchise apply request' }}</div>
                                        <div class="ps-list-sub">{{ $applyRequest->created_at->format('M d, Y g:i A') }}</div>
                                    </div>
                                    <span class="ps-status {{ $applyRequest->status }}">{{ ucfirst($applyRequest->status) }}</span>
                                </div>
                            @empty
                                <div class="ps-empty">No apply requests.</div>
                            @endforelse
                        </div>

                        <div class="ps-panel" id="ps-panel-registrations">
                            @forelse($memberRegistrations as $registration)
                                <div class="ps-list-row">
                                    <div>
                                        <div class="ps-list-title">{{ $registration->event->title ?? 'Event registration' }}</div>
                                        <div class="ps-list-sub">
                                            {{ $registration->created_at->format('M d, Y g:i A') }}
                                            @if($registration->ticket_code) · Ticket {{ $registration->ticket_code }} @endif
                                        </div>
                                    </div>
                                    <span class="ps-status {{ $registration->status }}">{{ ucfirst($registration->status) }}</span>
                                </div>
                            @empty
                                <div class="ps-empty">No event registrations.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif

            {{-- Recent activity --}}
            <div class="ps-card">
                <div class="ps-card-header">
                    <span class="ps-card-header-title">Recent activity</span>
                </div>
                <div class="ps-card-body" style="padding: 0 1.25rem;">
                    @if($recentActivity->count() > 0)
                        <div class="ps-timeline">
                            @foreach($recentActivity as $activity)
                                <div class="ps-tl-item">
                                    <div class="ps-tl-icon" style="background:{{ $iconBgs[$activity['color']] ?? '#F1EFE8' }};">
                                        {{ $iconEmojis[$activity['icon']] ?? '📌' }}
                                    </div>
                                    <div>
                                        <div class="ps-tl-title">{{ $activity['title'] }}</div>
                                        <div class="ps-tl-msg">{{ $activity['message'] }}</div>
                                        <div class="ps-tl-time">{{ $activity['time'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="ps-empty">
                            <div style="font-size:28px;margin-bottom:8px;">🕐</div>
                            No recent activity found.
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>

{{-- Send Password Modal --}}
<div class="ps-modal-overlay" id="psPasswordModal">
    <div class="ps-modal-box">
        <div class="ps-modal-head">
            <span class="ps-modal-title">Send new password</span>
            <button class="ps-modal-close" onclick="document.getElementById('psPasswordModal').classList.remove('open')">&times;</button>
        </div>
        <form action="{{ route('superadmin.user.send-reset', $user) }}" method="POST">
            @csrf
            <div class="ps-modal-body">
                <p>Are you sure you want to send a new password to <strong>{{ $user->email }}</strong>?</p>
                <div class="ps-modal-warn">
                    ⚠️ This will change the user's current password and send the new one via email.
                </div>
            </div>
            <div class="ps-modal-foot">
                <button type="button" class="ps-btn" onclick="document.getElementById('psPasswordModal').classList.remove('open')">Cancel</button>
                <button type="submit" class="ps-btn ps-btn-dark">Send password</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('psPasswordModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
});

document.querySelectorAll('.ps-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
        const panel = tab.dataset.panel;
        document.querySelectorAll('.ps-tab').forEach((el) => el.classList.remove('active'));
        document.querySelectorAll('.ps-panel').forEach((el) => el.classList.remove('active'));
        tab.classList.add('active');
        const target = document.getElementById('ps-panel-' + panel);
        if (target) target.classList.add('active');
    });
});
</script>

</x-layouts.app>
