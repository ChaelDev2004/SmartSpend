@extends('layouts.sub-admin')

@section('title', 'Messages')
@section('subtitle', 'Private chats and group conversations')
@section('icon', 'comments')

@section('header-actions')
    <button type="button" class="btn-act" id="openNewChatBtn" style="border-color:#0e7c6b;color:#0e7c6b;">
        <i class="fas fa-plus"></i> New Chat
    </button>
    @if(App\Services\ChatService::canCreateGroup(Auth::user()))
    <button type="button" class="btn-act pri" id="openNewGroupBtn">
        <i class="fas fa-users"></i> New Group
    </button>
    @endif
@endsection

@section('content')
@php
    $chatCurrentUser = Auth::user()->only(['id', 'name', 'email', 'role', 'profile_image']);
    $chatContacts = collect($contacts)->map(function ($contact) {
        return [
            'id' => (int) $contact->id,
            'name' => $contact->name,
            'email' => $contact->email,
            'role' => $contact->role,
            'profile_image' => $contact->profile_image,
            'is_online' => (bool) ($contact->is_online ?? false),
            'unread_count' => (int) ($contact->unread_count ?? 0),
        ];
    })->values()->all();
@endphp

<style>
    .sa-msg-page {
        --accent: #0e7c6b;
        --accent-2: #0b5f52;
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e2e8f0;
        --surface: #ffffff;
        --panel: #f8fafc;
    }

    .chat-container {
        height: calc(100vh - 220px);
        min-height: 520px;
        max-height: calc(100vh - 180px);
        background: var(--surface);
        border-radius: 18px;
        border: 1px solid var(--line);
        box-shadow: 0 10px 30px rgba(15,23,42,.05);
        overflow: hidden;
    }

    .chat-sidebar {
        width: 350px;
        border-right: 1px solid var(--line);
        background: var(--panel);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
    }

    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: var(--surface);
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
    }

    .chat-header {
        padding: 15px 20px;
        border-bottom: 1px solid var(--line);
        background: var(--surface);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }

    .chat-user-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .chat-user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        object-fit: cover;
    }

    /* Custom modal (Bootstrap 4 attrs broken under BS5 layout) */
    .sa-modal {
        position: fixed;
        inset: 0;
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(5px);
    }
    .sa-modal.open { display: flex; }
    .sa-modal-card {
        width: min(720px, 100%);
        max-height: min(88vh, 820px);
        background: #fff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 30px 80px rgba(15,23,42,.25);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: saModalIn .2s ease;
    }
    @keyframes saModalIn {
        from { opacity: 0; transform: translateY(8px) scale(.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .sa-modal-head, .sa-modal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 18px;
        border-bottom: 1px solid #e2e8f0;
    }
    .sa-modal-foot {
        border-bottom: 0;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        justify-content: flex-end;
    }
    .sa-modal-head h3 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
    }
    .sa-modal-body {
        padding: 16px 18px;
        overflow: auto;
    }
    .sa-modal-close {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #fff;
        cursor: pointer;
        display: grid;
        place-items: center;
    }
    .sa-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #0f172a;
        font-weight: 700;
        font-size: .9rem;
        cursor: pointer;
    }
    .sa-btn.primary {
        background: linear-gradient(145deg, #0e7c6b, #0b5f52);
        border-color: transparent;
        color: #fff;
    }
    .sa-btn:disabled { opacity: .55; cursor: not-allowed; }
    .sa-field { margin-bottom: 14px; }
    .sa-field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        margin-bottom: 6px;
    }
    .sa-field input[type="text"],
    .sa-field textarea {
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 12px;
        font: inherit;
    }
    .sa-field input:focus,
    .sa-field textarea:focus {
        outline: none;
        border-color: #0e7c6b;
        box-shadow: 0 0 0 3px rgba(14,124,107,.12);
    }
    .sa-check-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .sa-check {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        cursor: pointer;
        background: #fff;
    }
    .sa-check:hover { border-color: #0e7c6b; }
    .sa-check input { accent-color: #0e7c6b; width: 16px; height: 16px; }
    .sa-member-list {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        max-height: 240px;
        overflow: auto;
        padding: 8px;
    }
    .sa-user-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .sa-user-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px;
        cursor: pointer;
        background: #fff;
        transition: .15s ease;
    }
    .sa-user-card:hover { border-color: #0e7c6b; transform: translateY(-1px); }
    .sa-user-card.selected {
        border-color: #0e7c6b;
        box-shadow: 0 0 0 3px rgba(14,124,107,.15);
        background: #f2faf8;
    }
    .sa-user-card img {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        object-fit: cover;
    }
    @media (max-width: 700px) {
        .sa-check-grid, .sa-user-grid { grid-template-columns: 1fr; }
    }

    .chat-user-details h6 {
        margin: 0;
        font-weight: 600;
    }

    .chat-user-details small {
        color: #6c757d;
    }

    .messages-container {
        flex: 1 1 0%;
        min-height: 0;
        padding: 20px;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        background: #eef5f3;
    }

    .message-wrapper {
        margin-bottom: 15px;
        display: flex;
    }

    .message-wrapper.sent {
        justify-content: flex-end;
    }

    .message-wrapper.received {
        justify-content: flex-start;
    }

    .message-bubble {
        max-width: 65%;
        padding: 10px 15px;
        border-radius: 18px;
        position: relative;
        word-wrap: break-word;
    }

    .message-wrapper.sent .message-bubble {
        background: linear-gradient(145deg, #0e7c6b, #0b5f52);
        color: white;
        border-bottom-right-radius: 5px;
    }

    .message-wrapper.received .message-bubble {
        background: #e8eef1;
        color: #0f172a;
        border-bottom-left-radius: 5px;
    }

    .message-time {
        font-size: 11px;
        opacity: 0.8;
        margin-top: 5px;
        text-align: right;
    }

    .message-input-area {
        padding: 15px 20px;
        border-top: 1px solid #e9ecef;
        background: #fff;
    }

    .attachment-preview {
        padding: 10px;
        background: #f8f9fa;
        border-radius: 5px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .attachment-preview img {
        max-width: 100px;
        max-height: 100px;
        border-radius: 5px;
    }

    .search-contacts {
        padding: 15px;
        border-bottom: 1px solid #e9ecef;
        flex-shrink: 0;
    }

    .contacts-list {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        scrollbar-gutter: stable;
    }

    .contact-item {
        padding: 12px 15px;
        border-bottom: 1px solid #e9ecef;
        cursor: pointer;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .contact-item:hover {
        background: #e9ecef;
    }

    .contact-item.active {
        background: #e3f2fd;
        border-left: 3px solid #0e7c6b;
    }

    .contact-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .contact-info {
        flex: 1;
        min-width: 0;
    }

    .contact-name {
        font-weight: 600;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .contact-role {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 2px;
    }

    .contact-last-message {
        font-size: 12px;
        color: #6c757d;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .contact-time {
        font-size: 11px;
        color: #adb5bd;
    }

    .unread-badge {
        background: #0e7c6b;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
    }

    .chat-status {
        font-size: 11px;
        color: #28a745;
        display: flex;
        align-items: center;
        gap: 3px;
    }

    .chat-status.offline {
        color: #6c757d;
    }

    .group-item {
        padding: 12px 15px;
        border-bottom: 1px solid #e9ecef;
        cursor: pointer;
        transition: background 0.2s;
    }

    .group-item:hover {
        background: #e9ecef;
    }

    .group-item.active {
        background: #e3f2fd;
        border-left: 3px solid #0e7c6b;
    }

    .group-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #0e7c6b;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: bold;
    }

    .chat-tabs {
        border-bottom: 1px solid #e9ecef;
        padding: 0 15px;
        flex-shrink: 0;
    }

    .chat-tab {
        padding: 12px 20px;
        border: none;
        background: none;
        color: #6c757d;
        font-weight: 500;
        position: relative;
    }

    .chat-tab.active {
        color: #0e7c6b;
    }

    .chat-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 3px;
        background: #0e7c6b;
    }

    .no-chat-selected {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        text-align: center;
        color: #6c757d;
    }

    .message-file {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px;
        background: rgba(255,255,255,0.2);
        border-radius: 5px;
        margin-top: 5px;
    }

    .message-file a {
        color: inherit;
        text-decoration: none;
    }

    .message-file a:hover {
        text-decoration: underline;
    }

    .chat-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .chat-actions button {
        background: none;
        border: none;
        color: #6c757d;
        font-size: 18px;
        cursor: pointer;
        padding: 5px;
        border-radius: 50%;
    }

    .chat-actions button:hover {
        background: #e9ecef;
        color: #333;
    }

    .chat-actions button:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .chat-actions button:disabled:hover {
        background: none;
        color: #6c757d;
    }

    .typing-indicator {
        padding: 5px 15px;
        font-size: 12px;
        color: #6c757d;
        font-style: italic;
    }

    /* Sub Admin Specific Styles */
    .sub-admin-badge {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-left: 8px;
    }

    .current-user-info {
        padding: 15px;
        border-bottom: 1px solid #e9ecef;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .current-user-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #0e7c6b;
    }

    .current-user-details {
        flex: 1;
    }

    .current-user-name {
        font-weight: 600;
        margin-bottom: 2px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
    }

    .current-user-role {
        font-size: 12px;
        color: #6c757d;
    }

    .admin-features {
        background: #e3f2fd;
        border-radius: 8px;
        padding: 10px;
        margin: 10px 15px;
    }

    .admin-features-title {
        font-size: 12px;
        font-weight: 600;
        color: #0e7c6b;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .permission-badge {
        background: #28a745;
        color: white;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 10px;
        margin-right: 5px;
        margin-bottom: 3px;
        display: inline-block;
    }

    #messageInput:disabled {
        background-color: #e9ecef;
        cursor: not-allowed;
    }
</style>

<div class="container-fluid sa-msg-page">
    <div class="row">
        <div class="col-12">
            <div class="chat-container d-flex">
                <!-- Left Sidebar -->
                <div class="chat-sidebar">
                    <!-- Current User Info -->
                    <div class="current-user-info">
                        <img src="{{ Auth::user()->profile_image ? asset('storage/' . Auth::user()->profile_image) : '/images/default-avatar.png' }}"
                             alt="{{ Auth::user()->name }}" class="current-user-avatar">
                        <div class="current-user-details">
                            <div class="current-user-name">
                                {{ Auth::user()->name }}
                                <span class="sub-admin-badge">
                                    <i class="fas fa-user-shield"></i> Sub Admin
                                </span>
                            </div>
                            <div class="current-user-role">
                                {{ App\Services\ChatService::getRoleDisplayName(Auth::user()->role) }}
                            </div>
                        </div>
                    </div>

                    <!-- Sub Admin Permissions -->
                    <div class="admin-features">
                        <div class="admin-features-title">
                            <i class="fas fa-universal-access"></i> Your Permissions
                        </div>
                        <div>
                            <span class="permission-badge">Can Message All Users</span>
                            <span class="permission-badge">Can Create Groups</span>
                            <span class="permission-badge">Can Delete Messages</span>
                        </div>
                    </div>

                    <div class="search-contacts">
                        <div class="input-group">
                            <input type="text" id="searchContacts" class="form-control" placeholder="Search contacts...">
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="chat-tabs d-flex">
                        <button class="chat-tab active" data-tab="private">Private ({{ $contacts->count() }})</button>
                        <button class="chat-tab" data-tab="groups">Groups ({{ $groups->count() }})</button>
                    </div>

                    <div class="contacts-list" id="privateTab">
                        <script>
                            window.pickSubAdminContact = window.pickSubAdminContact || function (id) {
                                window.__pendingChatUser = id;
                            };
                        </script>
                        @if($contacts->count() > 0)
                            @foreach($contacts as $contact)
                            <div class="contact-item" data-id="{{ $contact->id }}"
                                 onclick="window.pickSubAdminContact({{ (int) $contact->id }})">
                                <img src="{{ $contact->profile_image ? asset('storage/' . $contact->profile_image) : '/images/default-avatar.png' }}"
                                     alt="{{ $contact->name }}" class="contact-avatar">
                                <div class="contact-info">
                                    <div class="d-flex justify-content-between">
                                        <div class="contact-name">{{ $contact->name }}</div>
                                        <div class="contact-time">{{ $contact->last_message_time ? $contact->last_message_time->diffForHumans() : '' }}</div>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <div class="contact-role">{{ App\Services\ChatService::getRoleDisplayName($contact->role) }}</div>
                                        @if($contact->unread_count > 0)
                                        <span class="unread-badge">{{ $contact->unread_count }}</span>
                                        @endif
                                    </div>
                                    <div class="chat-status {{ $contact->is_online ? 'online' : 'offline' }}">
                                        <i class="fas fa-circle"></i>
                                        {{ $contact->is_online ? 'Online' : 'Offline' }}
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <p>No contacts available</p>
                            </div>
                        @endif
                    </div>

                    <div class="contacts-list d-none" id="groupsTab">
                        @if($groups->count() > 0)
                            @foreach($groups as $group)
                            <div class="group-item" data-id="{{ $group->id }}"
                                 onclick="window.chat && window.chat.selectGroup({{ (int) $group->id }})">
                                <div class="d-flex align-items-center gap-3">
                                    @php
                                        $initials = implode('', array_map(function($word) {
                                            return strtoupper(substr($word, 0, 1));
                                        }, explode(' ', $group->name)));
                                        $initials = substr($initials, 0, 2);
                                    @endphp
                                    <div class="group-avatar">{{ $initials }}</div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between">
                                            <div class="contact-name">{{ $group->name }}</div>
                                            @if($group->unread_count > 0)
                                            <span class="unread-badge">{{ $group->unread_count }}</span>
                                            @endif
                                        </div>
                                        <div class="contact-role">{{ $group->members_count ?? $group->members->count() }} members</div>
                                        <div class="contact-last-message">
                                            {{ $group->last_message ? Str::limit($group->last_message, 30) : 'No messages yet' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <p>No groups available</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Main Chat Area -->
                <div class="chat-main">
                    <div class="chat-header">
                        <div class="chat-user-info">
                            <div id="chatUserInfo">
                                <div class="no-chat-selected">
                                    <div>
                                        <x-icon-message class="text-primary" style="font-size:3em;margin-bottom:1rem;" />
                                        <h5>Welcome, Sub Admin!</h5>
                                        <p>Select a contact or group to start chatting</p>
                                        <small class="text-muted">You can message all users</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="chat-actions">
                            <button id="userInfoBtn" title="User Info" disabled>
                                <i class="fas fa-info-circle"></i>
                            </button>
                            <button id="clearChatBtn" title="Clear Chat" disabled>
                                <i class="fas fa-trash"></i>
                            </button>
                            <button id="adminActionsBtn" title="Admin Actions" disabled>
                                <i class="fas fa-user-shield"></i>
                            </button>
                        </div>
                    </div>

                    <div class="messages-container" id="messagesContainer">
                        <div class="text-center py-4 text-muted">
                            <p>Select a conversation to view messages</p>
                        </div>
                    </div>

                    <div class="message-input-area">
                        <div id="attachmentPreview" class="d-none"></div>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <button class="btn btn-outline-secondary" type="button" id="attachFileBtn" disabled>
                                    <i class="fas fa-paperclip"></i>
                                </button>
                                <button class="btn btn-outline-info" type="button" id="emojiBtn" disabled title="Emoji">
                                    <i class="fas fa-smile"></i>
                                </button>
                            </div>
                            <textarea id="messageInput" class="form-control"
                                     placeholder="Type your message as Sub Admin..."
                                     rows="1" disabled></textarea>
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="button" id="sendMessageBtn" disabled>
                                    <i class="fas fa-paper-plane"></i> Send
                                </button>
                            </div>
                        </div>
                        <input type="file" id="fileInput" class="d-none" multiple="false" accept="image/*,image/webp,.pdf,.doc,.docx,.txt">
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle"></i> As Sub Admin, you can message all users
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- New Group Modal -->
@if(App\Services\ChatService::canCreateGroup(Auth::user()))
<div class="sa-modal" id="newGroupModal" aria-hidden="true">
    <div class="sa-modal-card" role="dialog" aria-modal="true" aria-labelledby="newGroupTitle">
        <div class="sa-modal-head">
            <h3 id="newGroupTitle"><i class="fas fa-users me-2" style="color:#0e7c6b;"></i>Create New Group</h3>
            <button type="button" class="sa-modal-close" data-close-modal="newGroupModal" aria-label="Close">&times;</button>
        </div>
        <div class="sa-modal-body">
            <form id="createGroupForm" onsubmit="return false;">
                <div class="sa-field">
                    <label for="groupName">Group Name *</label>
                    <input type="text" id="groupName" required placeholder="e.g. Operations Team">
                </div>
                <div class="sa-field">
                    <label for="groupDescription">Description</label>
                    <textarea id="groupDescription" rows="2" placeholder="Optional description"></textarea>
                </div>
                <div class="sa-field">
                    <label>Allowed Roles</label>
                    <div class="sa-check-grid">
                        @foreach(App\Services\ChatService::ALL_ROLES as $role)
                        <label class="sa-check">
                            <input type="checkbox" value="{{ $role }}" name="allowed_roles[]" checked>
                            <span>{{ App\Services\ChatService::getRoleDisplayName($role) }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="sa-field">
                    <label>Add Members *</label>
                    <div class="mb-2 d-flex gap-2">
                        <button type="button" class="sa-btn" id="selectAllMembers">Select All</button>
                        <button type="button" class="sa-btn" id="deselectAllMembers">Clear</button>
                    </div>
                    <div id="availableMembers" class="sa-member-list">
                        @forelse($contacts as $contact)
                        <label class="sa-check mb-2">
                            <input type="checkbox" class="member-checkbox" id="member_{{ $contact->id }}" value="{{ $contact->id }}">
                            <img src="{{ $contact->profile_image ? asset('storage/' . $contact->profile_image) : '/images/default-avatar.png' }}"
                                 alt="" width="30" height="30" style="border-radius:8px;object-fit:cover;">
                            <span>
                                <strong style="display:block;font-size:13px;">{{ $contact->name }}</strong>
                                <small class="text-muted">{{ App\Services\ChatService::getRoleDisplayName($contact->role) }}</small>
                            </span>
                        </label>
                        @empty
                        <div class="text-muted p-3 text-center">No contacts available</div>
                        @endforelse
                    </div>
                </div>
            </form>
        </div>
        <div class="sa-modal-foot">
            <button type="button" class="sa-btn" data-close-modal="newGroupModal">Cancel</button>
            <button type="button" class="sa-btn primary" id="createGroupBtn">
                <i class="fas fa-plus-circle"></i> Create Group
            </button>
        </div>
    </div>
</div>
@endif

<!-- New Chat Modal -->
<div class="sa-modal" id="newChatModal" aria-hidden="true">
    <div class="sa-modal-card" role="dialog" aria-modal="true" aria-labelledby="newChatTitle">
        <div class="sa-modal-head">
            <h3 id="newChatTitle"><i class="fas fa-user-plus me-2" style="color:#0e7c6b;"></i>Start New Chat</h3>
            <button type="button" class="sa-modal-close" data-close-modal="newChatModal" aria-label="Close">&times;</button>
        </div>
        <div class="sa-modal-body">
            <div class="sa-field">
                <label for="searchUserInput">Search users</label>
                <input type="text" id="searchUserInput" placeholder="Search by name or role...">
            </div>
            <div class="sa-user-grid" id="userList">
                @forelse($contacts as $contact)
                <div class="user-item"
                     data-user-id="{{ $contact->id }}"
                     data-user-name="{{ strtolower($contact->name) }}"
                     data-user-role="{{ strtolower(App\Services\ChatService::getRoleDisplayName($contact->role)) }}">
                    <div class="sa-user-card" onclick="selectUserForChat({{ $contact->id }}, this)">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $contact->profile_image ? asset('storage/' . $contact->profile_image) : '/images/default-avatar.png' }}"
                                 alt="{{ $contact->name }}">
                            <div>
                                <div style="font-weight:700;">{{ $contact->name }}</div>
                                <small class="text-muted">{{ App\Services\ChatService::getRoleDisplayName($contact->role) }}</small>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-muted">No users available</div>
                @endforelse
            </div>
        </div>
        <div class="sa-modal-foot">
            <button type="button" class="sa-btn" data-close-modal="newChatModal">Cancel</button>
            <button type="button" class="sa-btn primary" id="startChatBtn" disabled>
                <x-icon-message /> Start Chat
            </button>
        </div>
    </div>
</div>

<!-- Include necessary scripts -->
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="https://js.pusher.com/7.0/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.chat-send-sound')

<script>
    window.pickSubAdminContact = function (contactId) {
        contactId = String(contactId || '');
        if (!contactId) return;
        if (window.chat && typeof window.chat.selectContact === 'function') {
            window.chat.selectContact(contactId);
            return;
        }
        window.__pendingChatUser = contactId;
    };

    var MESSAGE_ICON = @json(trim(view('components.icon-message')->render()));
    let chat = null;

    class ChatSystem {
        constructor() {
            window.chat = this;
            chat = this;
            this.currentUser = @json($chatCurrentUser);
            this.currentUser.role_display = "{{ App\Services\ChatService::getRoleDisplayName(Auth::user()->role) }}";
            this.selectedContact = null;
            this.selectedGroup = null;
            this.typingTimeout = null;
            this.pusher = null;
            this.channel = null;
            var rawContacts = @json($chatContacts);
            this.contacts = Array.isArray(rawContacts) ? rawContacts : Object.values(rawContacts || {});
            var rawGroups = @json($groups);
            this.groups = Array.isArray(rawGroups) ? rawGroups : Object.values(rawGroups || {});
            this.isRefreshing = false;
            this.lastMessageSignature = '';

            this.initialize();
        }

        initialize() {
            this.setupEventListeners();
            this.initializePusher();
            this.loadInitialData();
            this.openUserFromQuery();
        }

        openUserFromQuery() {
            const params = new URLSearchParams(window.location.search);
            const userId = params.get('user') || window.__pendingChatUser;
            if (userId) {
                this.selectContact(userId);
            }
        }

        initializePusher() {
            try {
                const key = '{{ env('PUSHER_APP_KEY') }}';
                if (!key) return;
                this.pusher = new Pusher(key, {
                    cluster: '{{ env('PUSHER_APP_CLUSTER') }}',
                    authEndpoint: '/broadcasting/auth',
                    auth: {
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    }
                });
            } catch (e) {
                console.warn('Realtime chat unavailable', e);
            }
        }

        loadInitialData() {
            // Data is already loaded server-side, just set up channels
            this.setupChannels(this.groups);
        }

        // Get role display name from role
        getRoleDisplayName(role) {
            return {
                'super_admin': 'Super Admin',
                'sub_admin': 'Sub Admin',
                'admin': 'Admin',
                'franchising_admin': 'Franchising Admin',
                'instructor_admin': 'Instructor',
                'cbma_student': 'CBMA Student',
                'working': 'Working Student',
                'non_working': 'Non Working',
                'guest': 'Guest'
            }[role] || String(role || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        }

        // Get profile image URL
        getProfileImageUrl(contact) {
            if (!contact) return '/images/default-avatar.png';

            if (contact.profile_image) {
                // Check if it already has storage/ prefix
                if (contact.profile_image.startsWith('storage/')) {
                    return '/' + contact.profile_image;
                }
                return '/storage/' + contact.profile_image;
            }
            return '/images/default-avatar.png';
        }

        async selectContact(contactId) {
            try {
                // Find contact in the contacts array
                const contact = this.contacts.find(c => c.id == contactId);

                if (!contact) {
                    // If not found in local data, fetch from server
                    const response = await axios.get(`/subadmin/api/chat/contact/${contactId}`);
                    this.selectedContact = response.data;
                } else {
                    this.selectedContact = contact;
                }

                // Add required properties
                this.selectedContact.role_display = this.getRoleDisplayName(this.selectedContact.role);
                this.selectedContact.profile_image_url = this.getProfileImageUrl(this.selectedContact);

                this.selectedGroup = null;

                // Update UI
                this.updateSelectedContactUI();
                this.loadMessages();
                this.setupPrivateChannel();
            } catch (error) {
                console.error('Failed to select contact:', error);
                this.showError('Failed to load contact details');
            }
        }

        async selectGroup(groupId) {
            try {
                // Find group in the groups array
                const group = this.groups.find(g => g.id == groupId);

                if (!group) {
                    // If not found in local data, fetch from server
                    const response = await axios.get(`/subadmin/api/chat/group/${groupId}`);
                    this.selectedGroup = response.data;
                } else {
                    this.selectedGroup = group;
                }

                // Ensure members property exists
                this.selectedGroup.members = this.selectedGroup.members || [];

                this.selectedContact = null;

                // Update UI
                this.updateSelectedGroupUI();
                this.loadGroupMessages();
                this.setupGroupChannel();
            } catch (error) {
                console.error('Failed to select group:', error);
                this.showError('Failed to load group details');
            }
        }

        updateSelectedContactUI() {
            // Remove active class from all contacts and groups
            document.querySelectorAll('.contact-item, .group-item').forEach(item => {
                item.classList.remove('active');
            });

            // Add active class to selected contact
            const selectedElement = document.querySelector(`.contact-item[data-id="${this.selectedContact.id}"]`);
            if (selectedElement) {
                selectedElement.classList.add('active');
            }

            // Update chat header
            const chatUserInfo = document.getElementById('chatUserInfo');
            const profileImage = this.getProfileImageUrl(this.selectedContact);

            chatUserInfo.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    <img src="${profileImage}"
                         alt="${this.selectedContact.name}"
                         class="chat-user-avatar"
                         onerror="this.src='/images/default-avatar.png'">
                    <div class="chat-user-details">
                        <h6 class="mb-0">${this.selectedContact.name}</h6>
                        <small>${this.selectedContact.role_display}</small>
                        <div class="chat-status ${this.selectedContact.is_online ? 'online' : 'offline'} mt-1">
                            <i class="fas fa-circle"></i>
                            ${this.selectedContact.is_online ? 'Online' : 'Offline'}
                        </div>
                    </div>
                </div>
            `;

            // Enable input
            this.enableChatInput();
        }

        updateSelectedGroupUI() {
            // Remove active class from all contacts and groups
            document.querySelectorAll('.contact-item, .group-item').forEach(item => {
                item.classList.remove('active');
            });

            // Add active class to selected group
            const selectedElement = document.querySelector(`.group-item[data-id="${this.selectedGroup.id}"]`);
            if (selectedElement) {
                selectedElement.classList.add('active');
            }

            // Get group initials
            const initials = this.selectedGroup.name
                .split(' ')
                .map(n => n[0])
                .join('')
                .toUpperCase()
                .substring(0, 2);

            // Update chat header
            const chatUserInfo = document.getElementById('chatUserInfo');
            chatUserInfo.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    <div class="group-avatar">${initials}</div>
                    <div class="chat-user-details">
                        <h6 class="mb-0">${this.selectedGroup.name}</h6>
                        <small>${this.selectedGroup.members_count || this.selectedGroup.members.length} members</small>
                    </div>
                </div>
            `;

            // Enable input
            this.enableChatInput();
        }

        enableChatInput() {
            const messageInput = document.getElementById('messageInput');
            const sendBtn = document.getElementById('sendMessageBtn');
            const attachBtn = document.getElementById('attachFileBtn');
            const emojiBtn = document.getElementById('emojiBtn');
            const userInfoBtn = document.getElementById('userInfoBtn');
            const clearChatBtn = document.getElementById('clearChatBtn');
            const adminActionsBtn = document.getElementById('adminActionsBtn');

            messageInput.disabled = false;
            sendBtn.disabled = false;
            attachBtn.disabled = false;
            emojiBtn.disabled = false;
            userInfoBtn.disabled = false;
            clearChatBtn.disabled = false;
            adminActionsBtn.disabled = false;

            messageInput.focus();
        }

        async loadMessages() {
            if (!this.selectedContact) return;

            try {
                const response = await axios.get(`/subadmin/api/chat/messages/${this.selectedContact.id}`);
                const messages = response.data.data || response.data;
                this.lastMessageSignature = (Array.isArray(messages) ? messages : []).map(m => m.id).sort((a, b) => a - b).join(',');
                this.renderMessages(messages);
            } catch (error) {
                console.error('Failed to load messages:', error);
                this.showError('Failed to load messages');
            }
        }

        async loadGroupMessages() {
            if (!this.selectedGroup) return;

            try {
                const response = await axios.get(`/subadmin/api/chat/group/messages/${this.selectedGroup.id}`);
                const messages = response.data.data || response.data;
                this.lastMessageSignature = (Array.isArray(messages) ? messages : []).map(m => m.id).sort((a, b) => a - b).join(',');
                this.renderMessages(messages);
            } catch (error) {
                console.error('Failed to load group messages:', error);
                this.showError('Failed to load group messages');
            }
        }

        async refreshMessagesSilent(type = 'private') {
            if (this.isRefreshing) return;
            this.isRefreshing = true;
            try {
                const url = type === 'group' && this.selectedGroup
                    ? `/subadmin/api/chat/group/messages/${this.selectedGroup.id}`
                    : (this.selectedContact ? `/subadmin/api/chat/messages/${this.selectedContact.id}` : null);
                if (!url) return;

                const response = await axios.get(url);
                const messages = response.data.data || response.data;
                const list = Array.isArray(messages) ? messages : [];
                const signature = list.map(m => m.id).sort((a, b) => a - b).join(',');
                if (signature === this.lastMessageSignature) return;

                const container = document.getElementById('messagesContainer');
                const nearBottom = container
                    ? container.scrollHeight - container.scrollTop <= container.clientHeight + 120
                    : true;
                const draft = document.getElementById('messageInput')?.value ?? '';

                this.lastMessageSignature = signature;
                this.renderMessages(list);

                const input = document.getElementById('messageInput');
                if (input && draft) {
                    input.value = draft;
                    input.style.height = 'auto';
                    input.style.height = Math.min(input.scrollHeight, 120) + 'px';
                }
                if (nearBottom) this.scrollToBottom();
            } catch (e) {
                // Keep UI stable during background refresh
            } finally {
                this.isRefreshing = false;
            }
        }

        renderMessages(messages) {
            const container = document.getElementById('messagesContainer');
            container.innerHTML = '';

            if (!messages || messages.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-4 text-muted">
                        ${MESSAGE_ICON}
                        <p>No messages yet. Start the conversation!</p>
                        <small>As Sub Admin, you can initiate any conversation</small>
                    </div>
                `;
                return;
            }

            // Sort messages by created_at (oldest first)
            const sortedMessages = messages.sort((a, b) =>
                new Date(a.created_at) - new Date(b.created_at)
            );

            sortedMessages.forEach(message => {
                const messageElement = this.createMessageElement(message);
                container.appendChild(messageElement);
            });

            this.scrollToBottom();
        }

        createMessageElement(message) {
            const isSent = message.sender_id === this.currentUser.id;
            const wrapper = document.createElement('div');
            wrapper.className = `message-wrapper ${isSent ? 'sent' : 'received'}`;

            let messageContent = '';

            if (message.file_path) {
                const fileType = this.getFileType(message.file_path);
                const fileUrl = message.file_path.startsWith('storage/')
                    ? '/' + message.file_path
                    : '/storage/' + message.file_path;

                if (fileType === 'image') {
                    messageContent = `
                        <div class="mb-2">
                            <img src="${fileUrl}"
                                 alt="Image"
                                 style="max-width: 300px; max-height: 300px; border-radius: 10px; cursor: pointer;"
                                 onclick="window.open('${fileUrl}', '_blank')"
                                 class="img-fluid">
                        </div>
                        ${message.message ? `<div>${this.escapeHtml(message.message)}</div>` : ''}
                    `;
                } else {
                    messageContent = `
                        <div class="message-file">
                            <i class="fas ${this.getFileIcon(fileType)} fa-2x"></i>
                            <div>
                                <a href="${fileUrl}" download="${message.message || 'file'}">
                                    ${message.message || 'Download File'}
                                </a>
                                <div class="text-muted small">${this.getFileTypeDisplay(fileType)}</div>
                            </div>
                        </div>
                    `;
                }
            } else {
                messageContent = `<div>${this.escapeHtml(message.message)}</div>`;
            }

            const time = new Date(message.created_at).toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit'
            });

            wrapper.innerHTML = `
                <div class="message-bubble">
                    ${!isSent ? `
                        <small class="text-muted d-block mb-1">
                            <strong>${message.sender?.name || 'Unknown'}</strong>
                            ${message.sender?.role === 'sub_admin' ?
                              '<span class="sub-admin-badge" style="font-size: 9px; padding: 1px 6px;">Sub Admin</span>' : ''}
                        </small>
                    ` : ''}
                    ${messageContent}
                    <div class="message-time">
                        ${time}
                        ${isSent ? `
                            ${message.is_read ?
                              '<i class="fas fa-check-double text-success ml-1" title="Read"></i>' :
                              '<i class="fas fa-check text-muted ml-1" title="Sent"></i>'}
                        ` : ''}
                    </div>
                </div>
            `;

            return wrapper;
        }

        async sendMessage() {
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            const fileInput = document.getElementById('fileInput');
            const file = fileInput.files[0];

            if (!message && !file) return;

            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');

            if (this.selectedContact) {
                formData.append('receiver_id', this.selectedContact.id);
            } else if (this.selectedGroup) {
                formData.append('group_id', this.selectedGroup.id);
            } else {
                this.showError('No conversation selected');
                return;
            }

            if (message) {
                formData.append('message', message);
            }

            if (file) {
                formData.append('file', file);
            }

            try {
                const response = await axios.post('/subadmin/api/chat/send', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    }
                });

                if (response.data.success) {
                    // Add message to chat
                    if (response.data.message) {
                        this.addMessageToChat(response.data.message);
                    } else if (response.data.data) {
                        this.addMessageToChat(response.data.data);
                    }

                    // Clear input
                    messageInput.value = '';
                    this.clearAttachmentPreview();
                    fileInput.value = '';
                    messageInput.style.height = 'auto';
                    playChatSendSound();
                } else {
                    this.showError(response.data.error || response.data.message || 'Failed to send message');
                }
            } catch (error) {
                console.error('Failed to send message:', error);
                const msg = error.response?.data?.error
                    || error.response?.data?.message
                    || (error.response?.data?.errors ? Object.values(error.response.data.errors).flat().join(' ') : null)
                    || 'Unknown error';
                this.showError('Failed to send message: ' + msg);
            }
        }

        addMessageToChat(message) {
            const container = document.getElementById('messagesContainer');

            // Remove "no messages" placeholder if it exists
            if (container.children.length === 1 && container.children[0].classList.contains('text-center')) {
                container.innerHTML = '';
            }

            const messageElement = this.createMessageElement(message);
            container.appendChild(messageElement);
            this.scrollToBottom();
        }

        setupPrivateChannel() {
            if (!this.pusher) return;

            if (this.channel) {
                this.channel.unsubscribe();
            }

            const sortedIds = [this.currentUser.id, this.selectedContact.id].sort((a, b) => a - b);
            const channelName = `private-chat.${sortedIds[0]}.${sortedIds[1]}`;

            this.channel = this.pusher.subscribe(channelName);

            this.channel.bind('message.sent', (data) => {
                if (data.type === 'private') {
                    this.addMessageToChat(data.message);
                    this.updateUnreadCount();
                }
            });

            this.channel.bind('message.read', (data) => {
                // Update message read status
                this.updateMessageReadStatus(data.message_id);
            });
        }

        setupGroupChannel() {
            if (!this.pusher) return;

            if (this.channel) {
                this.channel.unsubscribe();
            }

            const channelName = `group-chat.${this.selectedGroup.id}`;

            this.channel = this.pusher.subscribe(channelName);

            this.channel.bind('message.sent', (data) => {
                if (data.type === 'group' && data.message.group_id === this.selectedGroup.id) {
                    this.addMessageToChat(data.message);
                    this.updateUnreadCount();
                }
            });
        }

        setupChannels(groups) {
            if (!this.pusher || !groups) return;

            groups.forEach(group => {
                const channel = this.pusher.subscribe(`group-chat.${group.id}`);

                channel.bind('message.sent', (data) => {
                    if (data.type === 'group' && data.message.group_id === group.id) {
                        this.updateGroupUnreadCount(group.id);
                        this.updateUnreadCount();
                    }
                });
            });
        }

        updateMessageReadStatus(messageId) {
            // Update message read status in UI
            const messageElements = document.querySelectorAll('.message-bubble');
            // Implementation depends on your UI
        }

        updateGroupUnreadCount(groupId) {
            const groupElement = document.querySelector(`.group-item[data-id="${groupId}"]`);
            if (groupElement) {
                const badge = groupElement.querySelector('.unread-badge');
                if (badge) {
                    badge.textContent = parseInt(badge.textContent) + 1;
                } else {
                    const newBadge = document.createElement('span');
                    newBadge.className = 'unread-badge';
                    newBadge.textContent = '1';
                    groupElement.querySelector('.contact-name').parentElement.appendChild(newBadge);
                }
            }
        }

        setupEventListeners() {
            // Tabs
            document.querySelectorAll('.chat-tab').forEach(tab => {
                tab.addEventListener('click', (e) => {
                    const tabName = e.target.dataset.tab;
                    this.switchTab(tabName);
                });
            });

            // Send message
            document.getElementById('sendMessageBtn').addEventListener('click', () => this.sendMessage());

            // Enter key to send (Shift+Enter for new line)
            document.getElementById('messageInput').addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });

            // Auto-resize textarea
            document.getElementById('messageInput').addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });

            // File attachment
            document.getElementById('attachFileBtn').addEventListener('click', () => {
                document.getElementById('fileInput').click();
            });

            document.getElementById('fileInput').addEventListener('change', (e) => {
                if (e.target.files[0]) {
                    this.previewAttachment(e.target.files[0]);
                }
            });

            // Search contacts
            document.getElementById('searchContacts').addEventListener('input', (e) => {
                this.searchContacts(e.target.value);
            });

            // Create group
            @if(App\Services\ChatService::canCreateGroup(Auth::user()))
            document.getElementById('createGroupBtn').addEventListener('click', () => {
                this.createGroup();
            });

            // Select all/deselect all members
            const selectAllBtn = document.getElementById('selectAllMembers');
            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', () => {
                    document.querySelectorAll('.member-checkbox').forEach(cb => cb.checked = true);
                });
            }

            const deselectAllBtn = document.getElementById('deselectAllMembers');
            if (deselectAllBtn) {
                deselectAllBtn.addEventListener('click', () => {
                    document.querySelectorAll('.member-checkbox').forEach(cb => cb.checked = false);
                });
            }
            @endif

            // Search users in new chat modal
            document.getElementById('searchUserInput').addEventListener('input', (e) => {
                this.searchUsers(e.target.value);
            });

            // Clear chat
            document.getElementById('clearChatBtn').addEventListener('click', () => {
                this.clearChat();
            });

            // Admin actions
            document.getElementById('adminActionsBtn').addEventListener('click', () => {
                this.showAdminActions();
            });

            // User info
            document.getElementById('userInfoBtn').addEventListener('click', () => {
                this.showUserInfo();
            });

            // Emoji button (placeholder)
            document.getElementById('emojiBtn').addEventListener('click', () => {
                this.showEmojiPicker();
            });
        }

        switchTab(tabName) {
            // Update active tab
            document.querySelectorAll('.chat-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelector(`.chat-tab[data-tab="${tabName}"]`).classList.add('active');

            // Show/hide tabs
            if (tabName === 'private') {
                document.getElementById('privateTab').classList.remove('d-none');
                document.getElementById('groupsTab').classList.add('d-none');
            } else {
                document.getElementById('privateTab').classList.add('d-none');
                document.getElementById('groupsTab').classList.remove('d-none');
            }
        }

        previewAttachment(file) {
            if (!file) return;

            const preview = document.getElementById('attachmentPreview');
            preview.classList.remove('d-none');

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    preview.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <img src="${e.target.result}" alt="Preview" style="max-width: 80px; max-height: 80px; border-radius: 5px;">
                                <div>
                                    <strong>${file.name}</strong>
                                    <div class="text-muted">${this.formatFileSize(file.size)}</div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-danger" onclick="chat.clearAttachmentPreview()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-file fa-3x text-primary"></i>
                            <div>
                                <strong>${file.name}</strong>
                                <div class="text-muted">${this.formatFileSize(file.size)}</div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-danger" onclick="chat.clearAttachmentPreview()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            }
        }

        clearAttachmentPreview() {
            const preview = document.getElementById('attachmentPreview');
            preview.classList.add('d-none');
            preview.innerHTML = '';
            document.getElementById('fileInput').value = '';
        }

        async createGroup() {
            const form = document.getElementById('createGroupForm');

            // Get group name
            const groupName = document.getElementById('groupName').value.trim();
            if (!groupName) {
                this.showError('Please enter a group name');
                return;
            }

            // Get selected members
            const selectedMembers = [];
            document.querySelectorAll('#availableMembers input[type="checkbox"]:checked').forEach(cb => {
                selectedMembers.push(Number(cb.value));
            });

            if (selectedMembers.length === 0) {
                this.showError('Please select at least one member');
                return;
            }

            // Get allowed roles
            const allowedRoles = [];
            document.querySelectorAll('input[name="allowed_roles[]"]:checked').forEach(cb => {
                allowedRoles.push(cb.value);
            });

            const createBtn = document.getElementById('createGroupBtn');
            if (createBtn) {
                createBtn.disabled = true;
                createBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
            }

            try {
                const response = await axios.post('/subadmin/api/chat/group/create', {
                    name: groupName,
                    description: document.getElementById('groupDescription').value,
                    allowed_roles: allowedRoles,
                    members: selectedMembers
                }, {
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                });

                if (response.data.success) {
                    closeSaModal('newGroupModal');
                    this.showSuccess('Group created successfully');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                } else {
                    this.showError(response.data.error || response.data.message || 'Failed to create group');
                }
            } catch (error) {
                console.error('Failed to create group:', error);
                const msg = error.response?.data?.error
                    || error.response?.data?.message
                    || (error.response?.data?.errors ? Object.values(error.response.data.errors).flat().join(' ') : null)
                    || 'Failed to create group';
                this.showError(msg);
            } finally {
                if (createBtn) {
                    createBtn.disabled = false;
                    createBtn.innerHTML = '<i class="fas fa-plus-circle"></i> Create Group';
                }
            }
        }

        searchUsers(query) {
            const userItems = document.querySelectorAll('.user-item');
            const searchLower = query.toLowerCase();

            userItems.forEach(item => {
                const userName = item.dataset.userName || '';
                const userRole = item.dataset.userRole || '';

                if (userName.includes(searchLower) || userRole.includes(searchLower)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        searchContacts(query) {
            const contacts = document.querySelectorAll('.contact-item');
            const groups = document.querySelectorAll('.group-item');

            const searchLower = query.toLowerCase();

            // Search contacts
            contacts.forEach(contact => {
                const name = contact.querySelector('.contact-name')?.textContent.toLowerCase() || '';
                const role = contact.querySelector('.contact-role')?.textContent.toLowerCase() || '';

                if (name.includes(searchLower) || role.includes(searchLower)) {
                    contact.style.display = '';
                } else {
                    contact.style.display = 'none';
                }
            });

            // Search groups
            groups.forEach(group => {
                const name = group.querySelector('.contact-name')?.textContent.toLowerCase() || '';
                const members = group.querySelector('.contact-role')?.textContent.toLowerCase() || '';

                if (name.includes(searchLower) || members.includes(searchLower)) {
                    group.style.display = '';
                } else {
                    group.style.display = 'none';
                }
            });
        }

        clearChat() {
            if (!this.selectedContact && !this.selectedGroup) {
                this.showError('Please select a conversation first');
                return;
            }

            Swal.fire({
                title: 'Clear Chat History?',
                text: 'This will delete all messages in this conversation. This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, clear it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Implement clear chat functionality based on your API
                    const conversationId = this.selectedContact ? this.selectedContact.id : this.selectedGroup.id;
                    const type = this.selectedContact ? 'private' : 'group';

                    axios.post('/subadmin/api/chat/clear', {
                        conversation_id: conversationId,
                        type: type
                    })
                    .then(response => {
                        if (response.data.success) {
                            this.showSuccess('Chat cleared successfully');
                            document.getElementById('messagesContainer').innerHTML = `
                                <div class="text-center py-4 text-muted">
                                    <i class="fas fa-broom fa-2x mb-3"></i>
                                    <p>Chat history has been cleared</p>
                                </div>
                            `;
                        }
                    })
                    .catch(error => {
                        console.error('Failed to clear chat:', error);
                        this.showError('Failed to clear chat');
                    });
                }
            });
        }

        showUserInfo() {
            if (!this.selectedContact && !this.selectedGroup) return;

            if (this.selectedContact) {
                Swal.fire({
                    title: 'User Information',
                    html: `
                        <div class="text-left">
                            <p><strong>Name:</strong> ${this.selectedContact.name}</p>
                            <p><strong>Role:</strong> ${this.selectedContact.role_display}</p>
                            <p><strong>Email:</strong> ${this.selectedContact.email || 'N/A'}</p>
                            <p><strong>Status:</strong> ${this.selectedContact.is_online ? 'Online' : 'Offline'}</p>
                            <p><strong>Last Seen:</strong> ${this.selectedContact.last_seen ? new Date(this.selectedContact.last_seen).toLocaleString() : 'N/A'}</p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Close'
                });
            } else if (this.selectedGroup) {
                const members = this.selectedGroup.members || [];
                const memberList = members.map(m => m.name).join(', ');

                Swal.fire({
                    title: 'Group Information',
                    html: `
                        <div class="text-left">
                            <p><strong>Name:</strong> ${this.selectedGroup.name}</p>
                            <p><strong>Description:</strong> ${this.selectedGroup.description || 'No description'}</p>
                            <p><strong>Members:</strong> ${memberList || 'No members'}</p>
                            <p><strong>Total Members:</strong> ${members.length}</p>
                            <p><strong>Created:</strong> ${new Date(this.selectedGroup.created_at).toLocaleDateString()}</p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Close'
                });
            }
        }

        showAdminActions() {
            Swal.fire({
                title: 'Sub Admin Actions',
                html: `
                    <div class="text-left">
                        <h6>Available Actions:</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success mr-2"></i>
                                Can message all users
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-users text-primary mr-2"></i>
                                Can create groups
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-trash text-danger mr-2"></i>
                                Can delete messages
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-ban text-warning mr-2"></i>
                                Can block users
                            </li>
                            <li>
                                <i class="fas fa-archive text-info mr-2"></i>
                                Can archive conversations
                            </li>
                        </ul>
                        ${this.selectedContact ? `
                            <hr>
                            <div class="mt-3">
                                <button class="btn btn-sm btn-danger btn-block" onclick="chat.blockUser()">
                                    <i class="fas fa-ban"></i> Block User
                                </button>
                                <button class="btn btn-sm btn-warning btn-block mt-2" onclick="chat.reportUser()">
                                    <i class="fas fa-flag"></i> Report User
                                </button>
                            </div>
                        ` : ''}
                    </div>
                `,
                icon: 'info',
                showConfirmButton: false,
                showCloseButton: true
            });
        }

        blockUser() {
            if (!this.selectedContact) return;

            Swal.fire({
                title: 'Block User?',
                text: `Are you sure you want to block ${this.selectedContact.name}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, block them'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Implement block user functionality
                    axios.post('/subadmin/api/chat/block', {
                        user_id: this.selectedContact.id
                    })
                    .then(response => {
                        if (response.data.success) {
                            this.showSuccess('User blocked successfully');
                        }
                    })
                    .catch(error => {
                        this.showError('Failed to block user');
                    });
                }
            });
        }

        reportUser() {
            if (!this.selectedContact) return;

            Swal.fire({
                title: 'Report User',
                input: 'textarea',
                inputLabel: 'Reason for reporting',
                inputPlaceholder: 'Type your reason here...',
                showCancelButton: true,
                confirmButtonText: 'Submit Report',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    // Implement report user functionality
                    axios.post('/subadmin/api/chat/report', {
                        user_id: this.selectedContact.id,
                        reason: result.value
                    })
                    .then(response => {
                        if (response.data.success) {
                            this.showSuccess('User reported successfully');
                        }
                    })
                    .catch(error => {
                        this.showError('Failed to report user');
                    });
                }
            });
        }

        showEmojiPicker() {
            // Simple emoji picker implementation
            const commonEmojis = ['😊', '😂', '❤️', '👍', '😢', '😡', '🎉', '🔥', '✅', '⭐'];

            Swal.fire({
                title: 'Select Emoji',
                html: `
                    <div class="emoji-picker" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; padding: 10px;">
                        ${commonEmojis.map(emoji => `
                            <span onclick="chat.insertEmoji('${emoji}')"
                                  style="font-size: 30px; cursor: pointer; text-align: center; padding: 5px; border-radius: 5px;"
                                  onmouseover="this.style.backgroundColor='#f0f0f0'"
                                  onmouseout="this.style.backgroundColor='transparent'">
                                ${emoji}
                            </span>
                        `).join('')}
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true
            });
        }

        insertEmoji(emoji) {
            const messageInput = document.getElementById('messageInput');
            const start = messageInput.selectionStart;
            const end = messageInput.selectionEnd;
            const text = messageInput.value;

            messageInput.value = text.substring(0, start) + emoji + text.substring(end);
            messageInput.focus();
            messageInput.selectionStart = messageInput.selectionEnd = start + emoji.length;

            Swal.close();
        }

        updateUnreadCount() {
            // Update badge in sidebar
            axios.get('/subadmin/api/chat/unread-count')
                .then(response => {
                    const total = response.data.total;
                    const badge = document.querySelector('#unreadCountBadge');
                    if (badge) {
                        if (total > 0) {
                            badge.textContent = total > 99 ? '99+' : total;
                            badge.classList.remove('d-none');
                        } else {
                            badge.classList.add('d-none');
                        }
                    }
                })
                .catch(error => {
                    console.error('Failed to get unread count:', error);
                });
        }

        // Utility methods
        getFileType(filename) {
            if (!filename) return 'file';
            const ext = filename.split('.').pop().toLowerCase();
            if (['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'].includes(ext)) {
                return 'image';
            } else if (ext === 'pdf') {
                return 'pdf';
            } else if (['doc', 'docx', 'txt', 'rtf', 'odt'].includes(ext)) {
                return 'document';
            } else {
                return 'file';
            }
        }

        getFileIcon(type) {
            switch (type) {
                case 'pdf': return 'fa-file-pdf';
                case 'document': return 'fa-file-word';
                case 'image': return 'fa-file-image';
                default: return 'fa-file';
            }
        }

        getFileTypeDisplay(type) {
            switch (type) {
                case 'pdf': return 'PDF Document';
                case 'document': return 'Text Document';
                case 'image': return 'Image File';
                default: return 'File';
            }
        }

        formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        scrollToBottom() {
            const container = document.getElementById('messagesContainer');
            container.scrollTop = container.scrollHeight;
        }

        // Notification methods
        showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                timer: 3000,
                showConfirmButton: false
            });
        }

        showSuccess(message) {
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: message,
                timer: 2000,
                showConfirmButton: false
            });
        }

        showWarning(message) {
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: message,
                timer: 3000,
                showConfirmButton: false
            });
        }
    }

    // Global functions
    function selectUserForChat(userId, element) {
        document.querySelectorAll('.sa-user-card').forEach(card => {
            card.classList.remove('selected');
        });
        element.classList.add('selected');

        const startBtn = document.getElementById('startChatBtn');
        if (startBtn) {
            startBtn.disabled = false;
            startBtn.dataset.userId = userId;
        }
    }

    function openSaModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeSaModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.sa-modal.open')) {
            document.body.style.overflow = '';
        }
    }

    // Initialize chat system when page loads
    document.addEventListener('DOMContentLoaded', () => {
        chat = new ChatSystem();
        window.chat = chat;
        if (window.__pendingChatUser && chat.selectContact) {
            chat.selectContact(window.__pendingChatUser);
        }

        document.getElementById('openNewChatBtn')?.addEventListener('click', () => {
            const startBtn = document.getElementById('startChatBtn');
            if (startBtn) {
                startBtn.disabled = true;
                delete startBtn.dataset.userId;
            }
            document.querySelectorAll('.sa-user-card').forEach(c => c.classList.remove('selected'));
            const search = document.getElementById('searchUserInput');
            if (search) search.value = '';
            if (chat) chat.searchUsers('');
            openSaModal('newChatModal');
        });

        document.getElementById('openNewGroupBtn')?.addEventListener('click', () => {
            openSaModal('newGroupModal');
        });

        document.querySelectorAll('[data-close-modal]').forEach(btn => {
            btn.addEventListener('click', () => closeSaModal(btn.getAttribute('data-close-modal')));
        });

        document.querySelectorAll('.sa-modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeSaModal(modal.id);
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.sa-modal.open').forEach(m => closeSaModal(m.id));
            }
        });

        document.getElementById('startChatBtn')?.addEventListener('click', function () {
            const userId = this.dataset.userId;
            if (userId && chat) {
                chat.selectContact(parseInt(userId, 10));
                closeSaModal('newChatModal');
            }
        });

        setInterval(() => {
            if (chat) chat.updateUnreadCount();
        }, 30000);

        setInterval(() => {
            if (!chat || document.hidden || chat.isRefreshing) return;
            if (chat.selectedContact) chat.refreshMessagesSilent('private');
            else if (chat.selectedGroup) chat.refreshMessagesSilent('group');
        }, 4000);

        if (chat) chat.updateUnreadCount();
    });
</script>
@endsection
