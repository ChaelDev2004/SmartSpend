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
            placeholder="Search users, analytics..."
            id="globalSearch" />
        </div>
      </div>

      <ul class="nav-actions">
        <!-- Notifications Dropdown for SUPER ADMIN -->
        <li class="nav-notifications">
          <div class="dropdown-hidden"></div>
          @php
            $unreadCount = auth()->user()->unreadNotificationsCount();
            $recentNotifications = auth()->user()->notifications()->take(10)->get();
          @endphp
          <a href="javascript:void(0);" class="notifications-toggle" aria-expanded="false" aria-controls="notificationsDropdown" id="notificationsToggle" title="Notifications">
            <div class="notifications-info">
              <div class="notifications-bell {{ $unreadCount > 0 ? 'has-unread' : '' }}">
                <svg class="bell-svg" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M22 20H2V18H3V11.031C3 6.043 7.03 2 12 2C16.97 2 21 6.043 21 11.031V18H22V20ZM5 18H19V11.031C19 7.148 15.866 4 12 4C8.134 4 5 7.148 5 11.031V18ZM9.5 21H14.5C14.5 22.1 13.6 23 12.5 23H11.5C10.4 23 9.5 22.1 9.5 21Z"/>
                </svg>
                <span class="notifications-badge" id="notificationBadge" @if($unreadCount < 1) style="display:none" @endif>
                  {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
              </div>
              <span class="notifications-count" id="notificationCountText">
                @if($unreadCount > 0)
                  {{ $unreadCount }} new
                @endif
              </span>
            </div>
          </a>

          <ul class="notifications-dropdown" id="notificationsDropdown" role="menu" aria-label="Notifications">
            <li class="dropdown-header">
              <div class="notifications-header">
                <div class="notifications-header-left">
                  <h6 class="notifications-title">Notifications</h6>
                  <span class="notifications-unread-pill" id="notificationsUnreadPill" @if($unreadCount < 1) hidden @endif>
                    {{ $unreadCount }} unread
                  </span>
                </div>
                <button type="button" class="mark-all-read-btn" id="markAllReadBtn" @if($unreadCount < 1) hidden @endif>
                  Mark all read
                </button>
              </div>
            </li>

            <li class="notifications-list-container">
              <div id="notificationsList" class="notifications-list">
                @forelse($recentNotifications as $notification)
                  @php
                    $data = $notification->data ?? [];
                    $type = $notification->type ?? 'system';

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
                      'post_removed' => 'fa-trash',
                      'added_to_group' => 'fa-users',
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
                      'post_removed' => 'danger',
                      'added_to_group' => 'success',
                    ];

                    $icon = $icons[$type] ?? 'fa-bell';
                    $color = $colors[$type] ?? 'secondary';
                    $isRead = !is_null($notification->read_at);
                    $notifUrl = $data['action_url'] ?? $data['link'] ?? null;
                    $senderId = $data['sender_id'] ?? null;
                    $title = $data['title'] ?? null;
                    $message = $data['message'] ?? $title ?? 'New notification';
                  @endphp
                  <div class="notification-item {{ $isRead ? 'is-read' : 'unread' }}"
                       data-id="{{ $notification->id }}"
                       data-url="{{ $notifUrl }}"
                       data-sender-id="{{ $senderId }}"
                       role="menuitem"
                       tabindex="0">
                    <span class="notification-unread-dot" aria-hidden="true"></span>
                    <div class="notification-icon bg-{{ $color }}-light">
                      <i class="fas {{ $icon }} text-{{ $color }}"></i>
                    </div>
                    <div class="notification-content">
                      @if($title && $title !== $message)
                        <div class="notification-heading">{{ $title }}</div>
                      @endif
                      <div class="notification-message">{{ $message }}</div>
                      <div class="notification-meta">
                        <span class="notification-time">{{ $notification->created_at->diffForHumans() }}</span>
                        @if($notifUrl)
                          <span class="notification-link-hint">Open</span>
                        @endif
                      </div>
                    </div>
                    @if(!$isRead)
                      <button type="button" class="notification-mark-read" data-id="{{ $notification->id }}" title="Mark as read" aria-label="Mark as read">
                        <svg class="check-svg" viewBox="0 0 24 24" aria-hidden="true">
                          <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                        </svg>
                      </button>
                    @endif
                  </div>
                @empty
                  <div class="notification-empty">
                    <div class="empty-icon"><i class="fas fa-bell-slash"></i></div>
                    <p class="empty-title">You're all caught up</p>
                    <p class="empty-text">New alerts will show up here.</p>
                  </div>
                @endforelse
              </div>
            </li>

            <li class="notifications-footer">
              <a href="{{ route('superadmin.notifications.index') }}" class="view-all-notifications">
                View all notifications
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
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
                <img src="{{ auth()->user()->avatar_url }}"
                     alt="{{ auth()->user()->name }}"
                     class="avatar-image"
                     onerror="this.onerror=null;this.src='{{ \App\Models\User::defaultAvatarUrl() }}';">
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
                  <img src="{{ auth()->user()->avatar_url }}"
                       alt="{{ auth()->user()->name }}"
                       class="profile-image"
                       onerror="this.onerror=null;this.src='{{ \App\Models\User::defaultAvatarUrl() }}';">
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
              <a href="{{ route('superadmin.settings') }}" class="dropdown-link">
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
  transition: background-color .25s ease, border-color .25s ease, color .25s ease, box-shadow .25s ease;
  border-radius: 1rem;
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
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
  align-items: center;
  width: 100%;
  transition: all 0.3s ease;
}

.search-icon {
  position: absolute;
  left: 0.875rem;
  top: 50%;
  transform: translateY(-50%);
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
  color: #6b7280;
  line-height: 1;
}

.search-svg {
  width: 1rem;
  height: 1rem;
  fill: currentColor;
  display: block;
}

.search-wrapper .search-input {
  box-sizing: border-box;
  font-size: 0.875rem;
  line-height: 1.5;
  padding: 0.5rem 0.875rem 0.5rem 2.75rem;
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

.search-wrapper .search-input:focus {
  outline: none;
  border-color: #a855f7;
  box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.1);
}

.search-wrapper .search-input::placeholder {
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
  margin-right: 0.75rem;
}

.notifications-toggle {
  display: block;
  padding: 0;
  transition: all 0.2s ease;
  font-size: 0.875rem;
  color: #5a736e;
  text-decoration: none;
  cursor: pointer;
}

.notifications-info {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.notifications-bell {
  position: relative;
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #eef5f3;
  border: 1px solid #d7e4e1;
  transition: background 0.2s, border-color 0.2s, transform 0.2s;
}

.notifications-toggle:hover .notifications-bell,
.nav-notifications.open .notifications-bell {
  background: #e0f2ed;
  border-color: #b8d5cd;
}

.notifications-bell.has-unread {
  background: rgba(14, 124, 107, 0.12);
  border-color: rgba(14, 124, 107, 0.28);
}

.bell-svg {
  width: 1.15rem;
  height: 1.15rem;
  fill: #0e7c6b;
}

.notifications-badge {
  position: absolute;
  top: -0.35rem;
  right: -0.35rem;
  min-width: 1.15rem;
  height: 1.15rem;
  border-radius: 999px;
  background: #c0392b;
  color: #fff;
  font-size: 0.65rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 4px;
  border: 2px solid #fff;
  line-height: 1;
}

.notifications-badge.pulse {
  animation: notifBadgePulse 0.6s ease;
}

@keyframes notifBadgePulse {
  0% { transform: scale(1); }
  40% { transform: scale(1.2); }
  100% { transform: scale(1); }
}

.notifications-count {
  display: none;
  font-size: 0.8rem;
  font-weight: 700;
  color: #102018;
}

/* Notifications Dropdown — click to open only */
.notifications-dropdown {
  font-size: 0.875rem;
  pointer-events: none;
  position: absolute;
  right: 0;
  top: calc(100% + 10px);
  z-index: 1000;
  width: min(400px, calc(100vw - 24px));
  list-style: none;
  margin: 0;
  border-radius: 16px;
  border: 1px solid #d7e4e1;
  background: #fff;
  padding: 0;
  text-align: left;
  color: #5a736e;
  opacity: 0;
  visibility: hidden;
  transform: translateY(8px) scale(0.98);
  transform-origin: top right;
  transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
  box-shadow: 0 22px 48px rgba(16, 32, 24, 0.14);
  overflow: hidden;
}

.nav-notifications.open .notifications-dropdown {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0) scale(1);
}

.notifications-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border-bottom: 1px solid #e7efec;
  background: linear-gradient(180deg, #f7fbfa 0%, #fff 100%);
}

.notifications-header-left {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.notifications-title {
  font-size: 0.95rem;
  font-weight: 800;
  color: #102018;
  margin: 0;
  letter-spacing: -0.01em;
}

.notifications-unread-pill {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(14, 124, 107, 0.12);
  color: #0e7c6b;
  font-size: 0.68rem;
  font-weight: 800;
  white-space: nowrap;
}

.mark-all-read-btn {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 6px 10px;
  background: #fff;
  border: 1px solid #d7e4e1;
  border-radius: 999px;
  color: #0e7c6b;
  cursor: pointer;
  transition: background 0.15s, border-color 0.15s, color 0.15s;
  white-space: nowrap;
}

.mark-all-read-btn:hover {
  background: rgba(14, 124, 107, 0.08);
  border-color: #0e7c6b;
}

.notifications-list-container {
  max-height: min(420px, 55vh);
  overflow-y: auto;
  overscroll-behavior: contain;
}

.notifications-list {
  padding: 6px;
}

.notification-item {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  padding: 12px 12px 12px 14px;
  border-radius: 12px;
  transition: background 0.15s ease;
  position: relative;
  cursor: pointer;
  outline: none;
}

.notification-item + .notification-item {
  margin-top: 2px;
}

.notification-item:hover,
.notification-item:focus-visible {
  background: #f4faf8;
}

.notification-item.unread {
  background: rgba(14, 124, 107, 0.06);
}

.notification-item.unread:hover,
.notification-item.unread:focus-visible {
  background: rgba(14, 124, 107, 0.1);
}

.notification-unread-dot {
  display: none;
  position: absolute;
  left: 5px;
  top: 50%;
  transform: translateY(-50%);
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #0e7c6b;
}

.notification-item.unread .notification-unread-dot {
  display: block;
}

.notification-icon {
  flex-shrink: 0;
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 11px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.85rem;
}

.notification-content {
  flex: 1;
  min-width: 0;
}

.notification-heading {
  font-size: 0.78rem;
  font-weight: 800;
  color: #0e7c6b;
  margin-bottom: 2px;
  line-height: 1.25;
}

.notification-message {
  font-size: 0.84rem;
  color: #183029;
  margin-bottom: 4px;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.notification-item.unread .notification-message {
  font-weight: 650;
}

.notification-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.notification-time {
  font-size: 0.7rem;
  color: #7a908a;
  font-weight: 600;
}

.notification-link-hint {
  font-size: 0.68rem;
  font-weight: 800;
  color: #0e7c6b;
  letter-spacing: 0.02em;
}

.notification-mark-read {
  flex-shrink: 0;
  width: 1.75rem;
  height: 1.75rem;
  border-radius: 9px;
  border: 1px solid transparent;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.15s, background 0.15s, border-color 0.15s;
}

.notification-item:hover .notification-mark-read,
.notification-item:focus-within .notification-mark-read {
  opacity: 1;
}

.notification-mark-read:hover {
  background: #fff;
  border-color: #d7e4e1;
}

.check-svg {
  width: 0.95rem;
  height: 0.95rem;
  fill: #0e7c6b;
}

.notification-empty {
  padding: 2.25rem 1.25rem;
  text-align: center;
}

.empty-icon {
  width: 52px;
  height: 52px;
  margin: 0 auto 10px;
  border-radius: 16px;
  display: grid;
  place-items: center;
  background: #eef5f3;
  color: #0e7c6b;
  font-size: 1.15rem;
}

.empty-title {
  margin: 0 0 4px;
  font-size: 0.92rem;
  font-weight: 800;
  color: #102018;
}

.empty-text {
  font-size: 0.8rem;
  color: #7a908a;
  margin: 0;
}

.notifications-footer {
  padding: 10px 12px;
  border-top: 1px solid #e7efec;
  background: #f7fbfa;
}

.view-all-notifications {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 10px 12px;
  border-radius: 11px;
  font-size: 0.82rem;
  color: #fff;
  background: #0e7c6b;
  text-decoration: none;
  font-weight: 750;
  transition: background 0.15s, transform 0.15s;
}

.view-all-notifications:hover {
  background: #0b5f52;
  color: #fff;
  text-decoration: none;
  transform: translateY(-1px);
}

.view-all-notifications i {
  font-size: 0.72rem;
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

/* Dark Mode Styles — scoped to html so toggle updates immediately */
html.dark-mode .nav-main,
html[data-theme="dark"] .nav-main,
.dark-mode .nav-main {
  background-color: #111827;
  border-color: #1f2937;
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
}

html.dark-mode .breadcrumb-link,
html[data-theme="dark"] .breadcrumb-link,
.dark-mode .breadcrumb-link {
  color: #d1d5db;
}

html.dark-mode .page-title,
html[data-theme="dark"] .page-title,
.dark-mode .page-title {
  color: #f9fafb;
}

html.dark-mode .search-wrapper .search-input,
html[data-theme="dark"] .search-wrapper .search-input,
.dark-mode .search-wrapper .search-input {
  background-color: #374151;
  border-color: #4b5563;
  color: #f9fafb;
}

html.dark-mode .search-wrapper .search-input::placeholder,
html[data-theme="dark"] .search-wrapper .search-input::placeholder,
.dark-mode .search-wrapper .search-input::placeholder {
  color: #9ca3af;
}

html.dark-mode .search-wrapper .search-input:focus,
html[data-theme="dark"] .search-wrapper .search-input:focus,
.dark-mode .search-wrapper .search-input:focus {
  border-color: #a855f7;
}

html.dark-mode .search-icon,
html[data-theme="dark"] .search-icon,
.dark-mode .search-icon {
  color: #9ca3af;
}

html.dark-mode .menu-bar,
html[data-theme="dark"] .menu-bar,
.dark-mode .menu-bar {
  background-color: #cbd5e1;
}

.dark-mode .notifications-bell {
  background: #1a2924;
  border-color: #2a3d36;
}

.dark-mode .notifications-toggle:hover .notifications-bell,
.dark-mode .nav-notifications.open .notifications-bell {
  background: #21332d;
  border-color: #3a5249;
}

.dark-mode .notifications-bell.has-unread {
  background: rgba(61, 184, 159, 0.16);
  border-color: rgba(61, 184, 159, 0.35);
}

.dark-mode .bell-svg {
  fill: #3db89f;
}

.dark-mode .notifications-badge {
  border-color: #14201c;
}

.dark-mode .notifications-count {
  color: #e8f2ee;
}

.dark-mode .notifications-dropdown {
  background-color: #14201c;
  border-color: #2a3d36;
  box-shadow: 0 24px 50px rgba(0, 0, 0, 0.45);
}

.dark-mode .notifications-header {
  background: linear-gradient(180deg, #1a2924 0%, #14201c 100%);
  border-bottom-color: #2a3d36;
}

.dark-mode .notifications-title {
  color: #e8f2ee;
}

.dark-mode .notifications-unread-pill {
  background: rgba(61, 184, 159, 0.16);
  color: #3db89f;
}

.dark-mode .mark-all-read-btn {
  background: #1a2924;
  border-color: #2a3d36;
  color: #3db89f;
}

.dark-mode .mark-all-read-btn:hover {
  background: rgba(61, 184, 159, 0.12);
  border-color: #3db89f;
  color: #5eead4;
}

.dark-mode .notification-item:hover,
.dark-mode .notification-item:focus-visible {
  background: #1a2924;
}

.dark-mode .notification-item.unread {
  background: rgba(61, 184, 159, 0.1);
}

.dark-mode .notification-item.unread:hover,
.dark-mode .notification-item.unread:focus-visible {
  background: rgba(61, 184, 159, 0.16);
}

.dark-mode .notification-unread-dot {
  background: #3db89f;
}

.dark-mode .notification-heading {
  color: #3db89f;
}

.dark-mode .notification-message {
  color: #e8f2ee;
}

.dark-mode .notification-time {
  color: #9bb0a8;
}

.dark-mode .notification-link-hint {
  color: #3db89f;
}

.dark-mode .notification-mark-read:hover {
  background: #21332d;
  border-color: #2a3d36;
}

.dark-mode .check-svg {
  fill: #3db89f;
}

.dark-mode .empty-icon {
  background: #1a2924;
  color: #3db89f;
}

.dark-mode .empty-title {
  color: #e8f2ee;
}

.dark-mode .empty-text {
  color: #9bb0a8;
}

.dark-mode .notifications-footer {
  background-color: #1a2924;
  border-top-color: #2a3d36;
}

.dark-mode .view-all-notifications {
  background: #0e7c6b;
}

.dark-mode .view-all-notifications:hover {
  background: #14a38b;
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

  .search-wrapper .search-input {
    width: 16rem;
  }

  .notifications-dropdown {
    width: 400px;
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
.search-wrapper .search-input:focus,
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

.notification-content {
  padding-right: 4px;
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
        notificationItem.classList.add('is-read');
        const markReadBtn = notificationItem.querySelector('.notification-mark-read');
        if (markReadBtn) {
          markReadBtn.remove();
        }
      }

      updateNotificationBadge(data.unread_count || 0);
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
        item.classList.add('is-read');
        const markReadBtn = item.querySelector('.notification-mark-read');
        if (markReadBtn) {
          markReadBtn.remove();
        }
      });

      updateNotificationBadge(0);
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
        <div class="empty-icon"><i class="fas fa-bell-slash"></i></div>
        <p class="empty-title">You're all caught up</p>
        <p class="empty-text">New alerts will show up here.</p>
      </div>
    `;
    return;
  }

  let html = '';
  notifications.forEach(notification => {
    const rawIcon = notification.icon || 'bell';
    const icon = rawIcon.startsWith('fa-') ? rawIcon : `fa-${rawIcon}`;
    const color = notification.color || 'secondary';
    const title = notification.title || notification.data?.title || '';
    const message = notification.message || title || 'New notification';
    const url = notification.data?.action_url || notification.data?.link || '';
    const senderId = notification.data?.sender_id || '';
    const isRead = !!notification.is_read;

    html += `
      <div class="notification-item ${isRead ? 'is-read' : 'unread'}"
           data-id="${escapeSearchHtml(String(notification.id || ''))}"
           data-url="${escapeSearchHtml(String(url))}"
           data-sender-id="${escapeSearchHtml(String(senderId))}"
           role="menuitem"
           tabindex="0">
        <span class="notification-unread-dot" aria-hidden="true"></span>
        <div class="notification-icon bg-${escapeSearchHtml(color)}-light">
          <i class="fas ${escapeSearchHtml(icon)} text-${escapeSearchHtml(color)}"></i>
        </div>
        <div class="notification-content">
          ${title && title !== message ? `<div class="notification-heading">${escapeSearchHtml(title)}</div>` : ''}
          <div class="notification-message">${escapeSearchHtml(message)}</div>
          <div class="notification-meta">
            <span class="notification-time">${escapeSearchHtml(notification.time || 'Just now')}</span>
            ${url ? '<span class="notification-link-hint">Open</span>' : ''}
          </div>
        </div>
        ${!isRead ? `
          <button type="button" class="notification-mark-read" data-id="${escapeSearchHtml(String(notification.id || ''))}" title="Mark as read" aria-label="Mark as read">
            <svg class="check-svg" viewBox="0 0 24 24" aria-hidden="true">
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
  const unreadPill = document.getElementById('notificationsUnreadPill');
  const markAllBtn = document.getElementById('markAllReadBtn');
  const bell = document.querySelector('.notifications-bell');
  const safeCount = Math.max(0, Number(count) || 0);

  if (badge) {
    if (safeCount > 0) {
      badge.textContent = safeCount > 99 ? '99+' : String(safeCount);
      badge.style.display = 'flex';
      badge.classList.add('pulse');
      setTimeout(() => badge.classList.remove('pulse'), 2000);
    } else {
      badge.style.display = 'none';
      badge.classList.remove('pulse');
    }
  }

  if (countText) {
    countText.textContent = safeCount > 0 ? `${safeCount} new` : '';
    countText.style.display = safeCount > 0 ? 'inline' : 'none';
  }

  if (unreadPill) {
    unreadPill.hidden = safeCount < 1;
    unreadPill.textContent = `${safeCount} unread`;
  }

  if (markAllBtn) {
    markAllBtn.hidden = safeCount < 1;
  }

  if (bell) {
    bell.classList.toggle('has-unread', safeCount > 0);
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

// Prefer shared theme helper; keep a thin legacy wrapper
function toggleDarkMode() {
  if (window.SmartSpendTheme && typeof window.SmartSpendTheme.toggle === 'function') {
    window.SmartSpendTheme.toggle();
    return;
  }
  const html = document.documentElement;
  const isDark = !html.classList.contains('dark-mode');
  const theme = isDark ? 'dark' : 'light';
  html.classList.toggle('dark-mode', isDark);
  html.classList.toggle('dark', isDark);
  html.setAttribute('data-theme', theme);
  if (document.body) {
    document.body.classList.toggle('dark-mode', isDark);
    document.body.classList.toggle('dark', isDark);
    document.body.setAttribute('data-theme', theme);
  }
  localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
  localStorage.setItem('ss_theme', theme);
  const status = document.getElementById('darkModeStatus');
  if (status) status.textContent = isDark ? 'On' : 'Off';
  window.dispatchEvent(new CustomEvent('themechange', { detail: { theme } }));
}

// Check for saved dark mode preference
document.addEventListener('DOMContentLoaded', function() {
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

  .notification-item:focus-visible {
    outline: 2px solid #0e7c6b;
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
