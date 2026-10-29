<!-- Navbar -->
<nav class="nav-main" navbar-main navbar-scroll="true">
  <div class="nav-container">
    <nav class="breadcrumb-nav">
      <!-- breadcrumb -->
      <ol class="breadcrumb">
        <li class="breadcrumb-item">
          <a class="breadcrumb-link" href="javascript:void(0);">Pages</a>
        </li>
        <li class="breadcrumb-item active">
          {{ str_replace('-', ' ', Request::path()) }}
        </li>
      </ol>
      <h6 class="page-title">{{ str_replace('-', ' ', Request::path()) }}</h6>
    </nav>

    <div class="nav-controls">
      <!-- Search Bar -->
      <div class="search-container">
        <div class="search-wrapper">
          <span class="search-icon">
            <svg class="search-svg" viewBox="0 0 24 24">
              <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
            </svg>
          </span>
          <input type="text"
            class="search-input"
            placeholder="Search users, attendance, analytics..."
            id="globalSearch" />
        </div>
      </div>

      <ul class="nav-actions">
        <li class="nav-theme-switch" style="display:flex;align-items:center;margin-right:8px;">
          <x-theme-switch id="themeToggleNav" />
        </li>
        <!-- Notifications Dropdown for SUPER ADMIN -->
        <li class="nav-notifications">
          <div class="dropdown-hidden"></div>
          <a href="javascript:void(0);" class="notifications-toggle" aria-expanded="false" id="notificationsToggle">
            <div class="notifications-info">
              <!-- Notification Bell -->
              <div class="notifications-bell">
                <svg class="bell-svg" viewBox="0 0 24 24">
                  <path d="M22 20H2V18H3V11.031C3 6.043 7.03 2 12 2C16.97 2 21 6.043 21 11.031V18H22V20ZM5 18H19V11.031C19 7.148 15.866 4 12 4C8.134 4 5 7.148 5 11.031V18ZM9.5 21H14.5C14.5 22.1 13.6 23 12.5 23H11.5C10.4 23 9.5 22.1 9.5 21Z"/>
                </svg>
                @php
                  // For Super Admin: Show ALL notifications from ALL users
                  $unreadCount = \App\Models\Notification::whereNull('read_at')->count();
                  // Get recent notifications from all users
                  $recentNotifications = \App\Models\Notification::with(['notifiable' => function($query) {
                      $query->select('id', 'name', 'email', 'role', 'profile_image');
                  }])
                  ->orderBy('created_at', 'desc')
                  ->take(10)
                  ->get();
                @endphp
                @if($unreadCount > 0)
                  <span class="notifications-badge" id="notificationBadge">{{ $unreadCount }}</span>
                @endif
              </div>
              <!-- Notification Count -->
              <span class="notifications-count" id="notificationCountText">
                @if($unreadCount > 0)
                  {{ $unreadCount }} new
                @endif
              </span>
              <span class="notifications-arrow">▼</span>
            </div>
          </a>

          <!-- Notifications Dropdown Menu -->
          <ul class="notifications-dropdown" id="notificationsDropdown">
            <!-- Header -->
            <li class="dropdown-header">
              <div class="notifications-header">
                <h6 class="notifications-title">All System Notifications</h6>
                <small class="text-muted">Super Admin View</small>
                @if($unreadCount > 0)
                  <button class="mark-all-read-btn" id="markAllReadBtn">Mark all as read</button>
                @endif
              </div>
            </li>

            <!-- Notifications List -->
            <li class="notifications-list-container">
              <div id="notificationsList" class="notifications-list">
                @forelse($recentNotifications as $notification)
                  @php
                    $data = $notification->data ?? [];
                    $type = $notification->type ?? 'system';

                    // Define icons and colors
                    $icons = [
                      'content_approved' => 'fa-circle-check',
                      'content_rejected' => 'fa-circle-xmark',

                      'user_account_created' => 'fa-user-plus',
                      'user_account_updated' => 'fa-user-pen',
                      'user_account_deleted' => 'fa-user-xmark',
                      'user_role_changed' => 'fa-user-tag',
                      'user_profile_updated' => 'fa-user-gear',
                      'user_password_changed' => 'fa-key',

                      'event_created' => 'fa-calendar-plus',
                      'event_updated' => 'fa-calendar-pen',
                      'event_deleted' => 'fa-calendar-xmark',

                      'franchise_application_approved' => 'fa-circle-check',
                      'franchise_application_rejected' => 'fa-circle-xmark',
                      'franchise_application_under_review' => 'fa-hourglass-half',

                      'document_uploaded' => 'fa-file-arrow-up',
                      'document_updated' => 'fa-file-pen',
                      'document_deleted' => 'fa-file-xmark',

                      'announcement_published' => 'fa-bullhorn',
                      'announcement_updated' => 'fa-bullhorn',

                      'faq_published' => 'fa-circle-question',
                      'faq_updated' => 'fa-circle-question',

                      'system_notification' => 'fa-gear',
                      'admin_notification' => 'fa-crown',
                      'new_message' => 'fa-comment',
                    ];

                    $colors = [
                      'content_approved' => 'success',
                      'content_rejected' => 'danger',
                      'user_account_created' => 'info',
                      'user_account_updated' => 'primary',
                      'user_account_deleted' => 'danger',
                      'user_role_changed' => 'warning',
                      'user_profile_updated' => 'primary',
                      'user_password_changed' => 'info',
                      'event_created' => 'primary',
                      'event_updated' => 'warning',
                      'event_deleted' => 'danger',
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

                    $icon = $icons[$type] ?? 'fa-bell';
                    $color = $colors[$type] ?? 'secondary';
                    $isRead = !is_null($notification->read_at);
                    $user = $notification->notifiable;
                    $notifUrl = $data['action_url'] ?? $data['link'] ?? null;
                    $senderId = $data['sender_id'] ?? null;
                  @endphp
                  <div class="notification-item {{ $isRead ? '' : 'unread' }}"
                       data-id="{{ $notification->id }}"
                       data-url="{{ $notifUrl }}"
                       data-sender-id="{{ $senderId }}"
                       role="button"
                       tabindex="0">
                    <div class="notification-icon bg-{{ $color }}-light">
                      <i class="fas {{ $icon }} text-{{ $color }}"></i>
                    </div>
                    <div class="notification-content">
                      @if($user)
                        <div class="notification-user">
                          <small class="text-muted">
                            <i class="fas fa-user mr-1"></i>
                            {{ $user->name }} ({{ $user->role_label }})
                          </small>
                        </div>
                      @endif
                      <div class="notification-message">
                        {{ $data['message'] ?? 'New notification' }}
                      </div>
                      <div class="notification-time">
                        {{ $notification->created_at->diffForHumans() }}
                      </div>
                      @if($notifUrl)
                        <a href="{{ $notifUrl }}" class="notification-link">View details</a>
                      @endif
                    </div>
                    @if(!$isRead)
                      <button class="notification-mark-read" data-id="{{ $notification->id }}" title="Mark as read">
                        <svg class="check-svg" viewBox="0 0 24 24">
                          <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                        </svg>
                      </button>
                    @endif
                  </div>
                @empty
                  <div class="notification-empty">
                    <div class="empty-icon">
                      <i class="fas fa-bell text-muted"></i>
                    </div>
                    <p class="empty-text">No notifications in system</p>
                  </div>
                @endforelse
              </div>
            </li>

            <!-- Footer -->
            <li class="notifications-footer">
              <a href="{{ route('superadmin.notifications.index') }}" class="view-all-notifications">
                <i class="fas fa-list mr-1"></i> View All System Notifications
              </a>
            </li>
          </ul>
        </li>

        <!-- User Profile Dropdown -->
        <li class="nav-user">
          <p class="dropdown-hidden"></p>
          <a href="javascript:void(0);" class="user-toggle" aria-expanded="false">
            <div class="user-info">
              <!-- User Avatar -->
              <div class="user-avatar">
                @if(auth()->user()->avatar_url)
                  <img src="{{ auth()->user()->avatar_url }}"
                       alt="{{ auth()->user()->name }}"
                       class="avatar-image">
                @else
                  <div class="avatar-fallback">
                    {{ auth()->user()->initials }}
                  </div>
                @endif
              </div>
              <!-- User Name -->
              <span class="user-name">
                {{ auth()->user()->name }}
              </span>
              <span class="user-arrow">▼</span>
            </div>
          </a>

          <!-- Dropdown Menu -->
          <ul class="dropdown-menu">
            <!-- Profile Header -->
            <li class="dropdown-header">
              <div class="profile-info">
                <div class="profile-avatar">
                  @if(auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}"
                         alt="{{ auth()->user()->name }}"
                         class="profile-image">
                  @else
                    <div class="profile-fallback">
                      {{ auth()->user()->initials }}
                    </div>
                  @endif
                </div>
                <div class="profile-details">
                  <h6 class="profile-name">{{ auth()->user()->name }}</h6>
                  <p class="profile-role">
                    <span class="badge bg-warning">{{ auth()->user()->role_label }}</span>
                  </p>
                </div>
              </div>
            </li>

            <!-- Dashboard -->
            <li class="dropdown-item">
              <a href="{{ route('dashboard') }}" class="dropdown-link">
                <span class="dropdown-icon">
                  <x-icon-dashboard />
                </span>
                <span class="dropdown-text">Dashboard</span>
              </a>
            </li>

            <!-- My Profile -->
            <li class="dropdown-item">
              <a href="{{ route('profile') }}" class="dropdown-link">
                <span class="dropdown-icon">
                  <x-icon-profile />
                </span>
                <span class="dropdown-text">My Profile</span>
              </a>
            </li>

            <!-- System Notifications -->
            <li class="dropdown-item">
              <a href="{{ route('superadmin.notifications.index') }}" class="dropdown-link">
                <span class="dropdown-icon">
                  <i class="fa-solid fa-bell"></i>
                </span>
                <span class="dropdown-text">System Notifications</span>
                @if($unreadCount > 0)
                  <span class="dropdown-badge">{{ $unreadCount }}</span>
                @endif
              </a>
            </li>

            <!-- User Management -->
            <li class="dropdown-item">
              <a href="{{ url('user-management') }}" class="dropdown-link">
                <span class="dropdown-icon">
                  <i class="fa-solid fa-users"></i>
                </span>
                <span class="dropdown-text">User Management</span>
              </a>
            </li>

            <!-- Settings -->
            <li class="dropdown-item">
              <a href="{{ route('profile') }}" class="dropdown-link">
                <span class="dropdown-icon">
                  <i class="fa-solid fa-gear"></i>
                </span>
                <span class="dropdown-text">Settings</span>
              </a>
            </li>

            <li class="dropdown-item">
              <a href="{{ route('superadmin.android-app') }}" class="dropdown-link">
                <span class="dropdown-icon">
                  <i class="fa-solid fa-mobile-screen"></i>
                </span>
                <span class="dropdown-text">Android APK</span>
              </a>
            </li>

            <!-- Dark Mode Toggle -->
            <li class="dropdown-item">
              <div class="dropdown-link dark-toggle" style="display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:default;">
                <span style="display:inline-flex;align-items:center;gap:10px;">
                  <span class="dropdown-icon">
                    <i class="fa-solid fa-moon"></i>
                  </span>
                  <span class="dropdown-text">Dark Mode</span>
                </span>
                <x-theme-switch id="themeToggleDropdown" />
              </div>
            </li>

            <!-- Divider -->
            <li class="dropdown-divider"></li>

            <!-- Logout -->
            <li class="dropdown-item">
              <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                @csrf
                <a href="javascript:void(0);" onclick="document.getElementById('logoutForm').submit()" class="dropdown-link logout-link">
                  <span class="dropdown-icon">
                    <i class="fa-solid fa-right-from-bracket"></i>
                  </span>
                  <span class="dropdown-text">Logout</span>
                </a>
              </form>
            </li>
          </ul>
        </li>

        <!-- Mobile Menu Toggle -->
        <li class="mobile-toggle">
          <a href="javascript:void(0);" class="menu-toggle" sidenav-trigger>
            <div class="menu-bars">
              <span class="menu-bar"></span>
              <span class="menu-bar"></span>
              <span class="menu-bar"></span>
            </div>
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Search Results Modal -->
<div id="searchResultsModal" class="search-modal">
  <div class="modal-overlay" onclick="closeSearchModal()"></div>
  <div class="modal-container">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title">Search Results</h3>
        <button type="button" onclick="closeSearchModal()" class="modal-close">✕</button>
      </div>
      <div class="modal-body">
        <div id="searchResults" class="search-results">
          <!-- Results will be loaded here -->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" onclick="closeSearchModal()" class="modal-button">
          Close
        </button>
      </div>
    </div>
  </div>
</div>

<style>
/* Navbar Base Styles */
.nav-main {
  position: relative;
  z-index: 30;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  padding: 0.5rem 1.5rem;
  margin: 0 1.5rem;
  transition: all 0.25s ease;
  border-radius: 1rem;
}

.nav-container {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 0.25rem 1rem;
  margin: 0 auto;
  flex-wrap: inherit;
}

/* Breadcrumb Styles */
.breadcrumb-nav {
  display: block;
}

.breadcrumb {
  display: flex;
  flex-wrap: wrap;
  padding-top: 0.25rem;
  background: transparent;
  border-radius: 0.5rem;
  list-style: none;
  margin: 0;
}

.breadcrumb-item {
  font-size: 0.875rem;
  line-height: normal;
  padding-left: 0.5rem;
}

.breadcrumb-item:first-child {
  padding-left: 0;
}

.breadcrumb-item::before {
  content: '/';
  float: left;
  padding-right: 0.5rem;
  color: #6b7280;
}

.breadcrumb-item:first-child::before {
  display: none;
}

.breadcrumb-link {
  opacity: 0.5;
  color: #374151;
  text-decoration: none;
}

.page-title {
  margin-bottom: 0;
  font-weight: 700;
  color: #1f2937;
  font-size: 1.125rem;
  text-transform: capitalize;
}

/* Nav Controls */
.nav-controls {
  display: flex;
  align-items: center;
  margin-top: 0.5rem;
  flex-grow: 1;
  justify-content: flex-end;
}

/* Search Styles */
.search-container {
  display: flex;
  align-items: center;
  margin-left: auto;
  margin-right: 1rem;
}

.search-wrapper {
  position: relative;
  display: flex;
  flex-wrap: wrap;
  align-items: stretch;
  width: 100%;
  transition: all 0.3s ease;
  border-radius: 0.5rem;
}

.search-icon {
  font-size: 0.875rem;
  line-height: 1.5;
  position: absolute;
  z-index: 50;
  left: 0;
  display: flex;
  height: 100%;
  align-items: center;
  white-space: nowrap;
  padding: 0.5rem 0.625rem;
  border-radius: 0.5rem;
  border: 1px solid transparent;
  background: transparent;
  text-align: center;
  color: #6b7280;
  transition: all 0.2s;
}

.search-svg {
  width: 1rem;
  height: 1rem;
  fill: currentColor;
}

.search-input {
  font-size: 0.875rem;
  line-height: 1.5;
  padding-left: 2.5rem;
  padding-right: 0.75rem;
  width: 100%;
  min-width: 0;
  flex: 1 1 auto;
  border-radius: 0.5rem;
  border: 1px solid #d1d5db;
  background: white;
  color: #374151;
  transition: all 0.2s;
  height: 2.5rem;
}

.search-input:focus {
  outline: none;
  border-color: #a855f7;
  box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.1);
}

.search-input::placeholder {
  color: #9ca3af;
}

/* Nav Actions */
.nav-actions {
  display: flex;
  flex-direction: row;
  justify-content: flex-end;
  padding-left: 0;
  margin-bottom: 0;
  list-style: none;
}

/* Notifications Styles */
.nav-notifications {
  position: relative;
  z-index: 40;
  display: flex;
  align-items: center;
  margin-right: 1rem;
}

.notifications-toggle {
  display: block;
  padding: 0;
  transition: all 0.2s ease;
  font-size: 0.875rem;
  color: #6b7280;
  text-decoration: none;
  cursor: pointer;
}

.notifications-info {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.notifications-bell {
  position: relative;
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f3f4f6;
  transition: all 0.2s;
}

.notifications-toggle:hover .notifications-bell {
  background: #e5e7eb;
}

.bell-svg {
  width: 1.25rem;
  height: 1.25rem;
  fill: #4b5563;
}

.notifications-badge {
  position: absolute;
  top: -0.25rem;
  right: -0.25rem;
  min-width: 1.25rem;
  height: 1.25rem;
  border-radius: 50%;
  background: #ef4444;
  color: white;
  font-size: 0.75rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid white;
}

.notifications-count {
  display: none;
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
}

.notifications-arrow {
  font-size: 0.625rem;
  color: #6b7280;
}

/* Notifications Dropdown */
.notifications-dropdown {
  font-size: 0.875rem;
  pointer-events: none;
  position: absolute;
  right: 0;
  top: 100%;
  z-index: 1000;
  min-width: 320px;
  max-width: 400px;
  list-style: none;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  background: white;
  padding: 0;
  text-align: left;
  color: #6b7280;
  opacity: 0;
  visibility: hidden;
  transform: translateY(10px);
  transition: all 0.25s ease;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  overflow: hidden;
}

.nav-notifications:hover .notifications-dropdown,
.nav-notifications.open .notifications-dropdown {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0);
}

.notifications-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #f3f4f6;
  background: white;
}

.notifications-title {
  font-size: 1rem;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.mark-all-read-btn {
  font-size: 0.75rem;
  padding: 0.25rem 0.5rem;
  background: transparent;
  border: 1px solid #d1d5db;
  border-radius: 0.375rem;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
}

.mark-all-read-btn:hover {
  background: #f3f4f6;
  color: #374151;
}

.notifications-list-container {
  max-height: 400px;
  overflow-y: auto;
}

.notifications-list {
  padding: 0;
}

.notification-item {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.75rem 1.25rem;
  border-bottom: 1px solid #f9fafb;
  transition: all 0.2s;
  position: relative;
  cursor: pointer;
}

.notification-item:hover {
  background: #f9fafb;
}

.notification-item.unread {
  background: linear-gradient(90deg, rgba(219, 234, 254, 0.3) 0%, transparent 100%);
}

.notification-item.unread:hover {
  background: linear-gradient(90deg, rgba(219, 234, 254, 0.5) 0%, #f9fafb 100%);
}

.notification-icon {
  flex-shrink: 0;
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.875rem;
}

.notification-icon i {
  font-size: 0.875rem;
}

.notification-content {
  flex: 1;
  min-width: 0;
}

.notification-message {
  font-size: 0.875rem;
  color: #374151;
  margin-bottom: 0.25rem;
  line-height: 1.4;
}

.notification-time {
  font-size: 0.75rem;
  color: #9ca3af;
  margin-bottom: 0.25rem;
}

.notification-link {
  font-size: 0.75rem;
  color: #8b5cf6;
  text-decoration: none;
  font-weight: 500;
}

.notification-link:hover {
  text-decoration: underline;
}

.notification-mark-read {
  flex-shrink: 0;
  width: 1.5rem;
  height: 1.5rem;
  border-radius: 50%;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  opacity: 0;
  transition: all 0.2s;
}

.notification-item:hover .notification-mark-read {
  opacity: 1;
}

.notification-mark-read:hover {
  background: #f3f4f6;
}

.check-svg {
  width: 1rem;
  height: 1rem;
  fill: #6b7280;
}

.notification-empty {
  padding: 2rem 1.25rem;
  text-align: center;
}

.empty-icon {
  font-size: 2rem;
  margin-bottom: 0.5rem;
  opacity: 0.5;
}

.empty-text {
  font-size: 0.875rem;
  color: #9ca3af;
  margin: 0;
}

.notifications-footer {
  padding: 0.75rem 1.25rem;
  border-top: 1px solid #f3f4f6;
  text-align: center;
  background: white;
}

.view-all-notifications {
  font-size: 0.875rem;
  color: #8b5cf6;
  text-decoration: none;
  font-weight: 500;
}

.view-all-notifications:hover {
  text-decoration: underline;
}

/* User Profile Styles */
.nav-user {
  position: relative;
  z-index: 40;
  display: flex;
  align-items: center;
}

.user-toggle {
  display: block;
  padding: 0;
  transition: all 0.2s ease;
  font-size: 0.875rem;
  color: #6b7280;
  text-decoration: none;
  cursor: pointer;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.user-avatar {
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid #d8b4fe;
}

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-fallback {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #8b5cf6, #d946ef);
  color: white;
  font-weight: bold;
  font-size: 0.75rem;
}

.user-name {
  display: none;
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
}

.user-arrow {
  font-size: 0.625rem;
  color: #6b7280;
}

/* Dropdown Menu */
.dropdown-menu {
  font-size: 0.875rem;
  pointer-events: none;
  position: absolute;
  right: 0;
  top: 0;
  z-index: 50;
  min-width: 11rem;
  list-style: none;
  border-radius: 0.5rem;
  border: 0;
  border: 1px solid #e5e7eb;
  background: white;
  background-clip: padding-box;
  padding: 0.5rem 0;
  text-align: left;
  color: #6b7280;
  opacity: 0;
  visibility: hidden;
  transform: translateY(10px);
  transition: all 0.25s ease;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.dropdown-menu::before {
  content: '';
  position: absolute;
  top: -0.5rem;
  right: 1rem;
  width: 1rem;
  height: 1rem;
  background: white;
  transform: rotate(45deg);
  border-top: 1px solid #e5e7eb;
  border-left: 1px solid #e5e7eb;
  z-index: -1;
}

.nav-user:hover .dropdown-menu {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0);
}

/* Dropdown Items */
.dropdown-header {
  position: relative;
  margin-bottom: 0.5rem;
  padding: 0.5rem 1rem;
  border-bottom: 1px solid #f3f4f6;
}

.profile-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.profile-avatar {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid #d8b4fe;
}

.profile-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-fallback {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #8b5cf6, #d946ef);
  color: white;
  font-weight: bold;
  font-size: 1rem;
}

.profile-details {
  flex: 1;
}

.profile-name {
  margin-bottom: 0;
  font-size: 0.875rem;
  font-weight: 600;
  line-height: 1.25;
  color: #1f2937;
}

.profile-role {
  margin-bottom: 0;
  font-size: 0.75rem;
  line-height: 1;
  color: #6b7280;
}

.dropdown-item {
  position: relative;
}

.dropdown-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.5rem 1rem;
  color: #4b5563;
  text-decoration: none;
  transition: all 0.2s ease;
  width: 100%;
  border: none;
  background: none;
  cursor: pointer;
}

.dropdown-link:hover {
  background-color: #f9fafb;
  color: #1f2937;
}

.dropdown-icon {
  font-size: 1rem;
  width: 1.5rem;
  text-align: center;
}

.dropdown-text {
  flex: 1;
  font-size: 0.875rem;
}

.dropdown-badge {
  font-size: 0.75rem;
  padding: 0.125rem 0.375rem;
  border-radius: 9999px;
  background: #ef4444;
  color: white;
}

.dropdown-divider {
  height: 1px;
  margin: 0.5rem 0;
  background-color: #e5e7eb;
}

/* Dark Mode Toggle */
.dark-toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.dark-status {
  font-size: 0.75rem;
  color: #9ca3af;
}

/* Logout Link */
.logout-link {
  color: #ef4444;
}

.logout-link:hover {
  background-color: #fef2f2;
  color: #dc2626;
}

/* Mobile Toggle */
.mobile-toggle {
  display: flex;
  align-items: center;
  padding-left: 1rem;
}

.menu-toggle {
  display: block;
  padding: 0;
  transition: all 0.3s ease;
  font-size: 0.875rem;
  color: #6b7280;
  text-decoration: none;
  cursor: pointer;
}

.menu-bars {
  width: 1.125rem;
  overflow: hidden;
}

.menu-bar {
  display: block;
  height: 2px;
  border-radius: 0.125rem;
  background-color: #6b7280;
  transition: all 0.3s ease;
  margin-bottom: 0.1875rem;
}

.menu-bar:last-child {
  margin-bottom: 0;
}

/* Search Modal */
.search-modal {
  position: fixed;
  inset: 0;
  z-index: 1080;
  overflow-y: auto;
  display: none;
  pointer-events: none;
}

.search-modal.is-open {
  display: block;
  pointer-events: auto;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background-color: rgba(107, 114, 128, 0.75);
  pointer-events: none;
  transition-property: opacity;
  transition-duration: 150ms;
}

.search-modal.is-open .modal-overlay {
  pointer-events: auto;
}

.modal-container {
  display: flex;
  align-items: flex-end;
  justify-content: center;
  min-height: 100vh;
  padding: 1rem 0.25rem 5rem;
  text-align: center;
}

.modal-content {
  position: relative;
  display: inline-block;
  vertical-align: bottom;
  background-color: white;
  border-radius: 0.5rem;
  text-align: left;
  overflow: hidden;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  transform: translateY(0);
  transition: all 0.3s ease;
  max-width: 28rem;
  width: 100%;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background-color: white;
  padding: 1.25rem 1.5rem;
}

.modal-title {
  font-size: 1.125rem;
  line-height: 1.5rem;
  font-weight: 500;
  color: #111827;
  margin: 0;
}

.modal-close {
  background: none;
  border: none;
  font-size: 1.25rem;
  color: #6b7280;
  cursor: pointer;
  padding: 0;
  line-height: 1;
}

.modal-close:hover {
  color: #374151;
}

.modal-body {
  padding: 0 1.5rem 1.5rem;
}

.search-results {
  font-size: 0.875rem;
  color: #6b7280;
}

.modal-footer {
  display: flex;
  flex-direction: row-reverse;
  background-color: #f9fafb;
  padding: 0.75rem 1.5rem;
}

.modal-button {
  margin-top: 0;
  width: 100%;
  display: inline-flex;
  justify-content: center;
  border-radius: 0.375rem;
  border: 1px solid #d1d5db;
  padding: 0.5rem 1rem;
  font-size: 0.875rem;
  font-weight: 500;
  color: #374151;
  background-color: white;
  cursor: pointer;
  transition: all 0.2s;
}

.modal-button:hover {
  background-color: #f3f4f6;
}

/* Color classes for notification icons */
.bg-success-light {
  background: rgba(34, 197, 94, 0.1);
}

.bg-danger-light {
  background: rgba(239, 68, 68, 0.1);
}

.bg-primary-light {
  background: rgba(59, 130, 246, 0.1);
}

.bg-warning-light {
  background: rgba(245, 158, 11, 0.1);
}

.bg-info-light {
  background: rgba(6, 182, 212, 0.1);
}

.bg-secondary-light {
  background: rgba(107, 114, 128, 0.1);
}

.bg-dark-light {
  background: rgba(31, 41, 55, 0.1);
}

.text-success {
  color: #22c55e;
}

.text-danger {
  color: #ef4444;
}

.text-primary {
  color: #3b82f6;
}

.text-warning {
  color: #f59e0b;
}

.text-info {
  color: #06b6d4;
}

.text-secondary {
  color: #6b7280;
}

.text-dark {
  color: #1f2937;
}

/* Dark Mode Styles */
.dark-mode .nav-main {
  background-color: #1f2937;
}

.dark-mode .breadcrumb-link {
  color: #d1d5db;
}

.dark-mode .page-title {
  color: #f9fafb;
}

.dark-mode .search-input {
  background-color: #374151;
  border-color: #4b5563;
  color: #f9fafb;
}

.dark-mode .search-input::placeholder {
  color: #9ca3af;
}

.dark-mode .search-input:focus {
  border-color: #a855f7;
}

.dark-mode .notifications-bell {
  background: #4b5563;
}

.dark-mode .notifications-toggle:hover .notifications-bell {
  background: #6b7280;
}

.dark-mode .bell-svg {
  fill: #d1d5db;
}

.dark-mode .notifications-count {
  color: #f9fafb;
}

.dark-mode .notifications-arrow {
  color: #9ca3af;
}

.dark-mode .notifications-dropdown {
  background-color: #374151;
  border-color: #4b5563;
}

.dark-mode .notifications-header {
  background-color: #374151;
  border-bottom-color: #4b5563;
}

.dark-mode .notifications-title {
  color: #f9fafb;
}

.dark-mode .mark-all-read-btn {
  border-color: #6b7280;
  color: #9ca3af;
}

.dark-mode .mark-all-read-btn:hover {
  background: #4b5563;
  color: #d1d5db;
}

.dark-mode .notification-item:hover {
  background: #4b5563;
}

.dark-mode .notification-item.unread {
  background: linear-gradient(90deg, rgba(59, 130, 246, 0.3) 0%, transparent 100%);
}

.dark-mode .notification-item.unread:hover {
  background: linear-gradient(90deg, rgba(59, 130, 246, 0.5) 0%, #4b5563 100%);
}

.dark-mode .notification-message {
  color: #f9fafb;
}

.dark-mode .notification-time {
  color: #9ca3af;
}

.dark-mode .notification-mark-read:hover {
  background: #4b5563;
}

.dark-mode .check-svg {
  fill: #d1d5db;
}

.dark-mode .empty-text {
  color: #9ca3af;
}

.dark-mode .notifications-footer {
  background-color: #374151;
  border-top-color: #4b5563;
}

.dark-mode .user-name {
  color: #f9fafb;
}

.dark-mode .user-arrow {
  color: #9ca3af;
}

.dark-mode .dropdown-menu {
  background-color: #374151;
  border-color: #4b5563;
  color: #d1d5db;
}

.dark-mode .dropdown-menu::before {
  background-color: #374151;
  border-color: #4b5563;
}

.dark-mode .dropdown-header {
  border-bottom-color: #4b5563;
}

.dark-mode .profile-name {
  color: #f9fafb;
}

.dark-mode .profile-role {
  color: #9ca3af;
}

.dark-mode .dropdown-link {
  color: #d1d5db;
}

.dark-mode .dropdown-link:hover {
  background-color: #4b5563;
  color: #f9fafb;
}

.dark-mode .dropdown-divider {
  background-color: #4b5563;
}

.dark-mode .modal-content {
  background-color: #374151;
}

.dark-mode .modal-header {
  background-color: #374151;
}

.dark-mode .modal-title {
  color: #f9fafb;
}

.dark-mode .modal-close {
  color: #9ca3af;
}

.dark-mode .modal-close:hover {
  color: #d1d5db;
}

.dark-mode .modal-footer {
  background-color: #4b5563;
}

.dark-mode .modal-button {
  background-color: #4b5563;
  border-color: #6b7280;
  color: #f9fafb;
}

.dark-mode .modal-button:hover {
  background-color: #6b7280;
}

/* Responsive Styles */
@media (min-width: 640px) {
  .user-name,
  .notifications-count {
    display: inline-block;
  }

  .modal-container {
    padding: 1rem 1rem 5rem;
  }

  .modal-content {
    width: 100%;
  }
}

@media (min-width: 768px) {
  .nav-controls {
    margin-top: 0;
  }

  .search-input {
    width: 16rem;
  }

  .notifications-dropdown {
    min-width: 360px;
  }
}

@media (min-width: 1024px) {
  .nav-controls {
    flex-basis: auto;
  }

  .mobile-toggle {
    display: none;
  }
}

/* Animation Classes */
.show {
  display: block !important;
}

.hide {
  display: none !important;
}

.fade-in {
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Focus Styles */
.search-input:focus,
.modal-button:focus,
.modal-close:focus {
  outline: 2px solid #a855f7;
  outline-offset: 2px;
}

/* Scrollbar Styles */
.notifications-list-container::-webkit-scrollbar {
  width: 6px;
}

.notifications-list-container::-webkit-scrollbar-track {
  background: #f1f5f9;
}

.notifications-list-container::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

.notifications-list-container::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

.dark-mode .notifications-list-container::-webkit-scrollbar-track {
  background: #374151;
}

.dark-mode .notifications-list-container::-webkit-scrollbar-thumb {
  background: #4b5563;
}

.dark-mode .notifications-list-container::-webkit-scrollbar-thumb:hover {
  background: #6b7280;
}

/* Accessibility */
.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.notification-user {
  margin-bottom: 4px;
}

.notification-user small {
  font-size: 0.7rem;
  background: #f3f4f6;
  padding: 2px 6px;
  border-radius: 3px;
  display: inline-block;
}

.dark-mode .notification-user small {
  background: #4b5563;
  color: #d1d5db;
}

.notifications-header small {
  font-size: 0.75rem;
  opacity: 0.7;
}

.notifications-dropdown {
  min-width: 380px;
}

@media (min-width: 768px) {
  .notifications-dropdown {
    min-width: 420px;
  }
}

.notification-content {
  padding-right: 10px;
}
</style>

<script>
// Search Functionality
let searchTimeout;
let isSearchModalOpen = false;
let searchAbort = null;

document.getElementById('globalSearch').addEventListener('input', function(e) {
  clearTimeout(searchTimeout);

  searchTimeout = setTimeout(() => {
    if (e.target.value.length >= 2) {
      performSearch(e.target.value);
    }
  }, 500);
});

document.getElementById('globalSearch').addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    performSearch(e.target.value);
  }
});

function escapeSearchHtml(value) {
  const div = document.createElement('div');
  div.textContent = value == null ? '' : String(value);
  return div.innerHTML;
}

function searchTypeIcon(type) {
  const icons = {
    user: '👤',
    attendance: '📊',
    event: '📅',
    content: '📄',
    page: '🔗'
  };
  return icons[type] || '🔎';
}

async function performSearch(query) {
  query = (query || '').trim();
  if (query.length < 2) return;

  if (searchAbort) {
    searchAbort.abort();
  }
  searchAbort = new AbortController();

  try {
    document.getElementById('searchResults').innerHTML = `
      <div class="search-loading">
        <div class="loading-spinner"></div>
        <p>Searching...</p>
      </div>
    `;

    openSearchModal();

    const url = new URL(@json(route('superadmin.search')), window.location.origin);
    url.searchParams.set('q', query);

    const response = await fetch(url.toString(), {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      signal: searchAbort.signal
    });

    if (!response.ok) {
      throw new Error('Search failed');
    }

    const data = await response.json();
    displaySearchResults(data.results || [], query);
  } catch (error) {
    if (error.name === 'AbortError') {
      return;
    }
    console.error('Search error:', error);
    document.getElementById('searchResults').innerHTML = `
      <div class="search-error">
        <p>Error loading search results</p>
      </div>
    `;
  }
}

function displaySearchResults(results, query) {
  const resultsContainer = document.getElementById('searchResults');

  if (results && results.length > 0) {
    let html = '<ul class="results-list">';
    results.forEach(result => {
      html += `
        <li class="result-item">
          <a href="${escapeSearchHtml(result.url || '#')}" class="result-link">
            <div class="result-icon">
              ${searchTypeIcon(result.type)}
            </div>
            <div class="result-content">
              <h4 class="result-title">${escapeSearchHtml(result.title)}</h4>
              <p class="result-description">${escapeSearchHtml(result.description || '')}</p>
            </div>
          </a>
        </li>
      `;
    });
    html += '</ul>';
    resultsContainer.innerHTML = html;
  } else {
    resultsContainer.innerHTML = `
      <div class="no-results">
        <p>No results found for "${escapeSearchHtml(query)}"</p>
      </div>
    `;
  }
}

function openSearchModal() {
  isSearchModalOpen = true;
  const modal = document.getElementById('searchResultsModal');
  modal.classList.add('is-open');
  modal.style.display = 'block';
  modal.style.pointerEvents = 'auto';
  setTimeout(() => {
    modal.classList.add('fade-in');
  }, 10);
}

function closeSearchModal() {
  isSearchModalOpen = false;
  const modal = document.getElementById('searchResultsModal');
  modal.classList.remove('fade-in', 'is-open');
  modal.style.pointerEvents = 'none';
  modal.style.display = 'none';
  const input = document.getElementById('globalSearch');
  if (input) input.value = '';
}

// NOTIFICATION FUNCTIONS FOR SUPER ADMIN
document.addEventListener('DOMContentLoaded', function() {
  const notificationsToggle = document.getElementById('notificationsToggle');
  const notificationsDropdown = document.getElementById('notificationsDropdown');
  const notificationsWrap = document.querySelector('.nav-notifications');

  if (notificationsToggle && notificationsWrap) {
    notificationsToggle.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      notificationsWrap.classList.toggle('open');
      this.setAttribute('aria-expanded', notificationsWrap.classList.contains('open') ? 'true' : 'false');
    });
  }

  if (notificationsDropdown) {
    notificationsDropdown.addEventListener('click', function(e) {
      const markRead = e.target.closest('.notification-mark-read');
      if (markRead) {
        e.preventDefault();
        e.stopPropagation();
        markNotificationAsRead(markRead.getAttribute('data-id'));
        return;
      }

      const item = e.target.closest('.notification-item');
      if (item) {
        e.preventDefault();
        openNotificationTarget(item);
      }
    });
  }

  // Mark as read functionality
  document.querySelectorAll('.notification-mark-read').forEach(button => {
    button.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      const notificationId = this.getAttribute('data-id');
      markNotificationAsRead(notificationId);
    });
  });

  // Mark all as read
  const markAllReadBtn = document.getElementById('markAllReadBtn');
  if (markAllReadBtn) {
    markAllReadBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      markAllNotificationsAsRead();
    });
  }

  // Close dropdown when clicking outside
  document.addEventListener('click', function(e) {
    if (notificationsWrap && !notificationsWrap.contains(e.target)) {
      closeNotificationsDropdown();
    }
  });

  // Keyboard navigation for notifications
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeNotificationsDropdown();
      if (isSearchModalOpen) {
        closeSearchModal();
      }
    }

    if (notificationsWrap && notificationsWrap.classList.contains('open')) {
      const notifications = document.querySelectorAll('.notification-item');
      const focusedIndex = Array.from(notifications).findIndex(n => n === document.activeElement);

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        const nextIndex = focusedIndex < notifications.length - 1 ? focusedIndex + 1 : 0;
        notifications[nextIndex]?.focus();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const prevIndex = focusedIndex > 0 ? focusedIndex - 1 : notifications.length - 1;
        notifications[prevIndex]?.focus();
      } else if (e.key === 'Enter' && focusedIndex >= 0) {
        openNotificationTarget(notifications[focusedIndex]);
      }
    }
  });

  // Poll for new notifications every 30 seconds
  setInterval(fetchNotificationCount, 30000);

  // Fetch initial notification count
  fetchNotificationCount();

  // Auto-refresh notifications every 2 minutes
  setInterval(refreshNotifications, 120000);
});

function openNotificationTarget(item) {
  if (!item) return;

  const notificationId = item.getAttribute('data-id');
  const senderId = item.getAttribute('data-sender-id');
  const url = item.getAttribute('data-url')
    || item.querySelector('.notification-link')?.getAttribute('href');

  if (notificationId) {
    markNotificationAsRead(notificationId);
  }

  closeNotificationsDropdown();

  if (senderId && window.chat && typeof window.chat.selectContact === 'function') {
    window.chat.selectContact(senderId);
    return;
  }

  if (url && url !== '#' && url !== 'null') {
    try {
      const target = new URL(url, window.location.origin);
      const openUser = target.searchParams.get('user') || senderId;
      if (target.pathname === window.location.pathname && openUser && window.chat && typeof window.chat.selectContact === 'function') {
        window.chat.selectContact(openUser);
        return;
      }
    } catch (e) {
      // Fall through to navigation
    }
    window.location.href = url;
  }
}

function markNotificationAsRead(notificationId) {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

  if (!csrfToken) {
    console.error('CSRF token not found');
    showToast('error', 'Security error. Please refresh the page.');
    return;
  }

  fetch(`/superadmin/notifications/${notificationId}/read`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json'
    }
  })
  .then(response => {
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    return response.json();
  })
  .then(data => {
    if (data.success) {
      // Remove unread class
      const notificationItem = document.querySelector(`.notification-item[data-id="${notificationId}"]`);
      if (notificationItem) {
        notificationItem.classList.remove('unread');
        // Remove mark as read button
        const markReadBtn = notificationItem.querySelector('.notification-mark-read');
        if (markReadBtn) {
          markReadBtn.remove();
        }
      }

      // Update badge count
      updateNotificationBadge(data.unread_count || 0);

      // Show success message
      showToast('success', 'Notification marked as read');
    } else {
      showToast('error', data.message || 'Failed to mark as read');
    }
  })
  .catch(error => {
    console.error('Error marking notification as read:', error);
    showToast('error', 'Failed to mark notification as read. Please try again.');
  });
}

function markAllNotificationsAsRead() {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

  if (!csrfToken) {
    console.error('CSRF token not found');
    showToast('error', 'Security error. Please refresh the page.');
    return;
  }

  fetch('/superadmin/notifications/mark-all-read', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json'
    }
  })
  .then(response => {
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    return response.json();
  })
  .then(data => {
    if (data.success) {
      // Remove unread class from all notifications
      document.querySelectorAll('.notification-item.unread').forEach(item => {
        item.classList.remove('unread');
        // Remove mark as read buttons
        const markReadBtn = item.querySelector('.notification-mark-read');
        if (markReadBtn) {
          markReadBtn.remove();
        }
      });

      // Update badge count to 0
      updateNotificationBadge(0);

      // Show success message
      showToast('success', 'All notifications marked as read');
    } else {
      showToast('error', data.message || 'Failed to mark all as read');
    }
  })
  .catch(error => {
    console.error('Error marking all notifications as read:', error);
    showToast('error', 'Failed to mark all as read. Please try again.');
  });
}

function fetchNotificationCount() {
  fetch('/superadmin/notifications/counts')
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      updateNotificationBadge(data.unread_count || 0);
    })
    .catch(error => {
      console.error('Error fetching notification count:', error);
      // Don't show error toast for background fetch to avoid annoyance
    });
}

function refreshNotifications() {
  // Refresh the notifications list every 2 minutes
  fetch('/superadmin/notifications/recent')
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data.notifications && Array.isArray(data.notifications)) {
        updateNotificationsList(data.notifications);
        updateNotificationBadge(data.unread_count || 0);
      }
    })
    .catch(error => {
      console.error('Error refreshing notifications:', error);
    });
}

function updateNotificationsList(notifications) {
  const notificationsList = document.getElementById('notificationsList');

  if (!notificationsList || !Array.isArray(notifications)) return;

  if (notifications.length === 0) {
    notificationsList.innerHTML = `
      <div class="notification-empty">
        <div class="empty-icon">
          <i class="fas fa-bell text-muted"></i>
        </div>
        <p class="empty-text">No notifications in system</p>
      </div>
    `;
    return;
  }

  let html = '';
  notifications.forEach(notification => {
    const icon = notification.icon || 'fa-bell';
    const color = notification.color || 'secondary';
    const user = notification.user;

    html += `
      <div class="notification-item ${notification.is_read ? '' : 'unread'}"
           data-id="${notification.id}"
           data-url="${escapeSearchHtml(notification.data?.action_url || notification.data?.link || '')}"
           data-sender-id="${escapeSearchHtml(notification.data?.sender_id || '')}"
           role="button"
           tabindex="0">
        <div class="notification-icon bg-${color}-light">
          <i class="fas ${icon} text-${color}"></i>
        </div>
        <div class="notification-content">
          ${user ? `
            <div class="notification-user">
              <small class="text-muted">
                <i class="fas fa-user mr-1"></i>
                ${user.name} (${user.role_label || user.role || ''})
              </small>
            </div>
          ` : ''}
          <div class="notification-message">
            ${notification.message || 'New notification'}
          </div>
          <div class="notification-time">
            ${notification.time || 'Just now'}
          </div>
          ${notification.data?.link ? `
            <a href="${notification.data.link}" class="notification-link">View details</a>
          ` : ''}
        </div>
        ${!notification.is_read ? `
          <button class="notification-mark-read" data-id="${notification.id}" title="Mark as read">
            <svg class="check-svg" viewBox="0 0 24 24">
              <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
            </svg>
          </button>
        ` : ''}
      </div>
    `;
  });

  notificationsList.innerHTML = html;
}

function updateNotificationBadge(count) {
  const badge = document.getElementById('notificationBadge');
  const countText = document.getElementById('notificationCountText');

  if (badge) {
    if (count > 0) {
      badge.textContent = count > 99 ? '99+' : count;
      badge.style.display = 'flex';
      badge.classList.add('pulse');

      // Remove pulse animation after 2 seconds
      setTimeout(() => {
        badge.classList.remove('pulse');
      }, 2000);

      if (countText) {
        countText.textContent = `${count} new`;
        countText.style.display = 'inline';
      }
    } else {
      badge.style.display = 'none';
      badge.classList.remove('pulse');
      if (countText) {
        countText.textContent = '';
        countText.style.display = 'none';
      }
    }
  }
}

function closeNotificationsDropdown() {
  const wrap = document.querySelector('.nav-notifications');
  wrap?.classList.remove('open');
  document.getElementById('notificationsToggle')?.setAttribute('aria-expanded', 'false');
}

// Toast notification function
function showToast(type, message) {
  const toastId = 'toast-' + Date.now();
  const icon = type === 'success' ? 'check-circle' :
               type === 'error' ? 'exclamation-circle' :
               type === 'warning' ? 'exclamation-triangle' : 'info-circle';

  const toast = document.createElement('div');
  toast.id = toastId;
  toast.className = `toast fade show`;
  toast.setAttribute('role', 'alert');
  toast.setAttribute('aria-live', 'assertive');
  toast.setAttribute('aria-atomic', 'true');
  toast.innerHTML = `
    <div class="toast-header bg-${type} text-white">
      <i class="fas fa-${icon} me-2"></i>
      <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
    </div>
    <div class="toast-body">
      ${message}
    </div>
  `;

  // Create toast container if it doesn't exist
  let toastContainer = document.querySelector('.toast-container');
  if (!toastContainer) {
    toastContainer = document.createElement('div');
    toastContainer.className = 'toast-container';
    document.body.appendChild(toastContainer);
  }

  toastContainer.appendChild(toast);

  // Initialize Bootstrap toast
  const bsToast = new bootstrap.Toast(toast);
  bsToast.show();

  // Auto remove after 5 seconds
  setTimeout(() => {
    if (toast.parentNode) {
      toast.parentNode.removeChild(toast);
    }
  }, 5000);
}

// Dark Mode Toggle
function toggleDarkMode() {
  const html = document.documentElement;
  const isDark = html.classList.toggle('dark-mode');
  const status = document.getElementById('darkModeStatus');
  const theme = isDark ? 'dark' : 'light';

  html.setAttribute('data-theme', theme);
  localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
  localStorage.setItem('ss_theme', theme);

  if (status) status.textContent = isDark ? 'On' : 'Off';
  window.dispatchEvent(new CustomEvent('themechange', { detail: { theme } }));
}

// Check for saved dark mode preference
document.addEventListener('DOMContentLoaded', function() {
  // Dark mode
  const isDark = localStorage.getItem('darkMode') === 'enabled'
    || localStorage.getItem('ss_theme') === 'dark';
  if (isDark) {
    document.documentElement.classList.add('dark-mode');
    document.documentElement.setAttribute('data-theme', 'dark');
    const statusElement = document.getElementById('darkModeStatus');
    if (statusElement) {
      statusElement.textContent = 'On';
    }
  } else {
    document.documentElement.setAttribute('data-theme', 'light');
  }

  // Close modal when clicking outside
  document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
      closeSearchModal();
    }
  });

  // Close modal with Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeSearchModal();
    }
  });

  // Fetch initial notification count
  fetchNotificationCount();

  // Initialize tooltips
  const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });
});

// Add loading spinner and notification pulse animation styles
const style = document.createElement('style');
style.textContent = `
  .search-loading {
    text-align: center;
    padding: 2rem;
  }

  .loading-spinner {
    width: 2rem;
    height: 2rem;
    border: 3px solid #f3f4f6;
    border-top-color: #8b5cf6;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
  }

  @keyframes spin {
    to { transform: rotate(360deg); }
  }

  .search-error {
    text-align: center;
    padding: 2rem;
    color: #ef4444;
  }

  .no-results {
    text-align: center;
    padding: 2rem;
    color: #6b7280;
  }

  .results-list {
    list-style: none;
    padding: 0;
    margin: 0;
  }

  .result-item {
    border-bottom: 1px solid #e5e7eb;
    padding: 0.5rem 0;
  }

  .result-item:last-child {
    border-bottom: none;
  }

  .result-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem;
    border-radius: 0.375rem;
    text-decoration: none;
    color: inherit;
    transition: background-color 0.2s;
  }

  .result-link:hover {
    background-color: #f9fafb;
  }

  .result-icon {
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    background: linear-gradient(135deg, #8b5cf6, #d946ef);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
  }

  .result-content {
    flex: 1;
  }

  .result-title {
    font-size: 0.875rem;
    font-weight: 600;
    color: #111827;
    margin: 0 0 0.25rem;
  }

  .result-description {
    font-size: 0.75rem;
    color: #6b7280;
    margin: 0;
  }

  .dark-mode .result-link:hover {
    background-color: #4b5563;
  }

  .dark-mode .result-title {
    color: #f9fafb;
  }

  .dark-mode .result-description {
    color: #9ca3af;
  }

  /* Notification badge pulse animation */
  .notifications-badge.pulse {
    animation: pulse 0.6s ease-in-out 2;
  }

  @keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.2); }
    100% { transform: scale(1); }
  }

  /* Toast container */
  .toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    min-width: 300px;
  }

  /* Focus styles for accessibility */
  .notification-item:focus {
    outline: 2px solid #8b5cf6;
    outline-offset: 2px;
  }

  /* Loading state for buttons */
  .loading {
    position: relative;
    pointer-events: none;
  }

  .loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 1rem;
    height: 1rem;
    margin-top: -0.5rem;
    margin-left: -0.5rem;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
  }
`;
document.head.appendChild(style);
</script>
