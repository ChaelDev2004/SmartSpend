@extends('layouts.instructor')

@section('content')
@php
    $instructorChatContacts = collect($contacts ?? [])->map(function ($contact) {
        $last = $contact->last_message;
        $preview = is_object($last)
            ? ($last->message ?: ($last->file_path ? 'Sent an attachment' : null))
            : $last;
        return [
            'id' => (int) $contact->id,
            'name' => $contact->name,
            'email' => $contact->email,
            'role' => $contact->role,
            'role_display' => \App\Services\ChatService::getRoleDisplayName($contact->role),
            'profile_image' => $contact->profile_image,
            'unread_count' => (int) ($contact->unread_count ?? 0),
            'is_online' => (bool) ($contact->is_online ?? false),
            'last_message' => $preview,
            'last_message_time' => $contact->last_message_time,
        ];
    })->values()->all();

    $instructorChatGroups = collect($groups ?? [])->map(function ($group) {
        return [
            'id' => (int) $group->id,
            'name' => $group->name,
            'unread_count' => (int) ($group->unread_count ?? 0),
            'last_message' => is_object($group->last_message) ? ($group->last_message->message ?? null) : $group->last_message,
            'last_message_time' => $group->last_message_time,
        ];
    })->values()->all();
@endphp
<style>
    /* Chat Interface Styles */
    .chat-container {
        display: flex;
        height: calc(100vh - 180px);
        min-height: 520px;
        max-height: calc(100vh - 140px);
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
    }

    /* Contacts Sidebar */
    .chat-contacts {
        width: 320px;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
    }

    .chat-contacts-header {
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        background: white;
        flex-shrink: 0;
    }

    .chat-contacts-header h3 {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 12px 0;
    }

    .chat-search {
        position: relative;
    }

    .chat-search input {
        width: 100%;
        padding: 10px 14px 10px 38px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 13px;
        outline: none;
        transition: all 0.2s;
    }

    .chat-search input:focus {
        border-color: #0e7c6b;
        box-shadow: 0 0 0 3px rgba(14,124,107,0.12);
    }

    .chat-search i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 18px;
    }

    .chat-tabs {
        display: flex;
        padding: 12px 16px;
        gap: 8px;
        border-bottom: 1px solid #e2e8f0;
        background: white;
        flex-shrink: 0;
    }

    .chat-tab {
        flex: 1;
        padding: 8px 12px;
        background: none;
        border: none;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 500;
        color: #64748b;
        cursor: pointer;
        transition: all 0.2s;
    }

    .chat-tab:hover {
        background: #f1f5f9;
    }

    .chat-tab.active {
        background: rgba(14,124,107,.12);
        color: #0e7c6b;
    }

    .chat-header-actions {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }

    .chat-header-actions .ichat-btn {
        flex: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 12px;
        border-radius: 11px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: .15s ease;
    }

    .chat-header-actions .ichat-btn.primary {
        background: linear-gradient(145deg, #0e7c6b, #0b5f52);
        border-color: transparent;
        color: #fff;
    }

    .chat-header-actions .ichat-btn:hover {
        transform: translateY(-1px);
        border-color: #0e7c6b;
        color: #0e7c6b;
    }

    .chat-header-actions .ichat-btn.primary:hover {
        color: #fff;
    }

    .ichat-modal {
        position: fixed;
        inset: 0;
        z-index: 90;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15,23,42,.55);
        backdrop-filter: blur(4px);
    }

    .ichat-modal.open { display: flex; }

    .ichat-modal-card {
        width: min(520px, 100%);
        max-height: min(86vh, 720px);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        background: #fff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 60px rgba(15,23,42,.18);
    }

    .ichat-modal-head,
    .ichat-modal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px;
        border-bottom: 1px solid #e2e8f0;
    }

    .ichat-modal-foot {
        border-bottom: 0;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        justify-content: flex-end;
    }

    .ichat-modal-head h3 {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
    }

    .ichat-modal-body {
        padding: 16px;
        overflow: auto;
    }

    .ichat-field {
        margin-bottom: 12px;
    }

    .ichat-field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        margin-bottom: 6px;
    }

    .ichat-field input,
    .ichat-field textarea {
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 12px;
        font: inherit;
        outline: none;
    }

    .ichat-field input:focus,
    .ichat-field textarea:focus {
        border-color: #0e7c6b;
        box-shadow: 0 0 0 3px rgba(14,124,107,.12);
    }

    .ichat-student-list {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        max-height: 260px;
        overflow: auto;
        padding: 8px;
    }

    .ichat-student {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px;
        border-radius: 10px;
    }

    .ichat-student:hover { background: #f8fafc; }

    .ichat-student input { width: 16px; height: 16px; accent-color: #0e7c6b; }

    .ichat-hint {
        font-size: 12px;
        color: #64748b;
        margin: 0 0 10px;
    }

    .contacts-list {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 8px;
        scrollbar-gutter: stable;
    }

    .contact-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s;
        margin-bottom: 4px;
        position: relative;
    }

    .contact-item:hover {
        background: white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .contact-item.active {
        background: white;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .contact-avatar {
        position: relative;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        overflow: hidden;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 18px;
        color: white;
    }

    .contact-avatar.group {
        background: linear-gradient(135deg, #7c3aed, #a78bfa);
    }

    .contact-avatar.private {
        background: linear-gradient(135deg, #6366f1, #818cf8);
    }

    .contact-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .online-status {
        position: absolute;
        bottom: 2px;
        right: 2px;
        width: 12px;
        height: 12px;
        background: #22c55e;
        border: 2px solid white;
        border-radius: 50%;
    }

    .contact-info {
        flex: 1;
        min-width: 0;
    }

    .contact-name {
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .contact-role {
        font-size: 10px;
        padding: 2px 6px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        font-weight: 500;
    }

    .contact-role.admin { background: #fee2e2; color: #dc2626; }
    .contact-role.instructor { background: #dbeafe; color: #2563eb; }
    .contact-role.student { background: #d1fae5; color: #059669; }

    .contact-preview {
        font-size: 11px;
        color: #94a3b8;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    .contact-time {
        font-size: 10px;
        color: #94a3b8;
        text-align: right;
    }

    .unread-badge {
        background: #ef4444;
        color: white;
        font-size: 10px;
        font-weight: 700;
        min-width: 18px;
        height: 18px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 5px;
        margin-left: 6px;
    }

    /* Chat Area */
    .chat-area {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: white;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
    }

    .chat-header {
        padding: 16px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: white;
        flex-shrink: 0;
    }

    .chat-header-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .chat-header-avatar {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: 600;
        color: white;
    }

    .chat-header-details h4 {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px 0;
    }

    .chat-header-details p {
        font-size: 11px;
        color: #94a3b8;
        margin: 0;
    }

    .chat-actions {
        display: flex;
        gap: 8px;
    }

    .chat-action-btn {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        color: #64748b;
    }

    .chat-action-btn:hover {
        background: #f1f5f9;
        color: #1e293b;
    }

    /* Messages Area */
    .messages-container {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 24px;
        background: #f8fafc;
    }

    .message {
        display: flex;
        gap: 12px;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .message.outgoing {
        flex-direction: row-reverse;
    }

    .message-avatar {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
        color: white;
    }

    .message-bubble {
        max-width: 60%;
        padding: 10px 14px;
        border-radius: 16px;
        position: relative;
    }

    .message.incoming .message-bubble {
        background: white;
        border: 1px solid #e2e8f0;
        border-top-left-radius: 4px;
    }

    .message.outgoing .message-bubble {
        background: #6366f1;
        color: white;
        border-top-right-radius: 4px;
    }

    .message-text {
        font-size: 13px;
        line-height: 1.5;
        word-wrap: break-word;
    }

    .message-time {
        font-size: 9px;
        margin-top: 4px;
        opacity: 0.7;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .message.outgoing .message-time {
        justify-content: flex-end;
    }

    .message-status {
        font-size: 10px;
    }

    /* File/Image Messages */
    .message-file {
        max-width: 300px;
        border-radius: 12px;
        overflow: hidden;
    }

    .message-file img {
        width: 100%;
        max-height: 200px;
        object-fit: cover;
        cursor: pointer;
    }

    .file-attachment {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        background: rgba(0,0,0,0.05);
        border-radius: 10px;
        text-decoration: none;
        color: inherit;
    }

    .file-attachment i {
        font-size: 24px;
    }

    .file-info {
        flex: 1;
    }

    .file-name {
        font-size: 12px;
        font-weight: 500;
        margin-bottom: 2px;
    }

    .file-size {
        font-size: 10px;
        opacity: 0.7;
    }

    /* Typing Indicator */
    .typing-indicator {
        display: flex;
        gap: 4px;
        padding: 10px 14px;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        border-top-left-radius: 4px;
        width: fit-content;
    }

    .typing-indicator span {
        width: 6px;
        height: 6px;
        background: #94a3b8;
        border-radius: 50%;
        animation: typing 1.4s infinite;
    }

    .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
    .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }

    @keyframes typing {
        0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
        30% { transform: translateY(-6px); opacity: 1; }
    }

    /* Message Input */
    .message-input-container {
        padding: 16px 24px;
        border-top: 1px solid #e2e8f0;
        background: white;
    }

    .message-input-wrapper {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        background: #f8fafc;
        border-radius: 20px;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
    }

    .message-input-wrapper:focus-within {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
    }

    .message-input {
        flex: 1;
        border: none;
        background: none;
        padding: 8px 0;
        font-size: 13px;
        outline: none;
        resize: none;
        max-height: 100px;
        font-family: inherit;
    }

    .input-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .input-btn {
        background: none;
        border: none;
        padding: 6px;
        border-radius: 8px;
        cursor: pointer;
        color: #94a3b8;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .input-btn:hover {
        background: #e2e8f0;
        color: #6366f1;
    }

    .send-btn {
        background: #0e7c6b;
        color: white;
        padding: 8px 16px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
    }

    .send-btn:hover {
        background: #4f46e5;
        transform: scale(1.02);
    }

    .send-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Empty State */
    .empty-chat-state {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 40px;
    }

    .empty-chat-icon {
        width: 80px;
        height: 80px;
        background: #f1f5f9;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        color: #cbd5e1;
        margin-bottom: 20px;
    }

    .empty-chat-title {
        font-size: 18px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 8px;
    }

    .empty-chat-text {
        font-size: 13px;
        color: #94a3b8;
    }

    /* Loading States */
    .loading-spinner {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px;
    }

    .spinner {
        width: 30px;
        height: 30px;
        border: 3px solid #e2e8f0;
        border-top-color: #6366f1;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Responsive */
    @media (max-width: 768px) {
        .chat-container {
            height: calc(100vh - 120px);
            border-radius: 0;
        }

        .chat-contacts {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            z-index: 10;
            transform: translateX(0);
            transition: transform 0.3s ease;
        }

        .chat-contacts.hidden-mobile {
            transform: translateX(-100%);
        }

        .chat-area {
            width: 100%;
        }

        .message-bubble {
            max-width: 85%;
        }
    }
</style>

<div class="chat-container">
    <!-- Contacts Sidebar -->
    <div class="chat-contacts" id="contactsSidebar">
        <div class="chat-contacts-header">
            <h3>Messages</h3>
            <div class="chat-search">
                <i class="ri-search-line"></i>
                <input type="text" placeholder="Search conversations..." id="searchInput">
            </div>
            <div class="chat-header-actions">
                <button type="button" class="ichat-btn primary" onclick="openCreateGroupModal()">
                    <i class="ri-group-line"></i> New group
                </button>
            </div>
        </div>

        <div class="chat-tabs">
            <button class="chat-tab active" data-tab="all">All</button>
            <button class="chat-tab" data-tab="private">Private</button>
            <button class="chat-tab" data-tab="groups">Groups</button>
        </div>

        <div class="contacts-list" id="contactsList">
            <div class="loading-spinner">
                <div class="spinner"></div>
            </div>
        </div>
    </div>

    <!-- Chat Area -->
    <div class="chat-area" id="chatArea">
        <div class="empty-chat-state">
            <div class="empty-chat-icon">
                <x-icon-message />
            </div>
            <div class="empty-chat-title">Select a conversation</div>
            <div class="empty-chat-text">Choose a contact or group to start messaging</div>
        </div>
    </div>
</div>

<div class="ichat-modal" id="createGroupModal" role="dialog" aria-modal="true" aria-labelledby="createGroupTitle">
    <div class="ichat-modal-card">
        <div class="ichat-modal-head">
            <h3 id="createGroupTitle">Create student group</h3>
            <button type="button" class="ichat-btn" onclick="closeCreateGroupModal()" aria-label="Close">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <div class="ichat-modal-body">
            <p class="ichat-hint">Only students enrolled in your classes can be added.</p>
            <div class="ichat-field">
                <label for="groupNameInput">Group name</label>
                <input type="text" id="groupNameInput" maxlength="255" placeholder="e.g. Section A announcements">
            </div>
            <div class="ichat-field">
                <label for="groupDescInput">Description (optional)</label>
                <textarea id="groupDescInput" rows="2" placeholder="What is this group for?"></textarea>
            </div>
            <div class="ichat-field">
                <label>Your students</label>
                <div style="display:flex;gap:8px;margin-bottom:8px;">
                    <button type="button" class="ichat-btn" onclick="toggleAllStudents(true)">Select all</button>
                    <button type="button" class="ichat-btn" onclick="toggleAllStudents(false)">Clear</button>
                </div>
                <div class="ichat-student-list" id="groupStudentList">
                    <div class="empty-chat-text" style="padding:16px;text-align:center;">Loading students…</div>
                </div>
            </div>
        </div>
        <div class="ichat-modal-foot">
            <button type="button" class="ichat-btn" onclick="closeCreateGroupModal()">Cancel</button>
            <button type="button" class="ichat-btn primary" id="createGroupSubmitBtn" onclick="submitCreateGroup()">
                Create group
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.chat-send-sound')
<script>
var MESSAGE_ICON = @json(trim(view('components.icon-message')->render()));
// Chat Application State
const state = {
    currentChat: null, // { type: 'private' or 'group', id: number, name: string }
    contacts: @json($instructorChatContacts),
    groups: @json($instructorChatGroups),
    groupStudents: [],
    messages: [],
    typingTimeout: null,
    isTyping: false,
    currentPage: 1,
    hasMorePages: false,
    pusherChannel: null,
    isPolling: false,
    isSending: false
};

const currentUser = {
    id: {{ auth()->id() }},
    name: '{{ auth()->user()->name }}',
    email: '{{ auth()->user()->email }}',
    role: '{{ auth()->user()->role }}',
    profile_image: '{{ auth()->user()->profile_image }}'
};

// Helper Functions
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

function formatTime(date) {
    const now = new Date();
    const msgDate = new Date(date);
    const diffHours = (now - msgDate) / (1000 * 60 * 60);

    if (diffHours < 24) {
        return msgDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } else if (diffHours < 48) {
        return 'Yesterday';
    } else {
        return msgDate.toLocaleDateString([], { month: 'short', day: 'numeric' });
    }
}

function formatFileSize(bytes) {
    if (!bytes) return '';
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return (bytes / Math.pow(1024, i)).toFixed(1) + ' ' + sizes[i];
}

function getAvatarInitials(name) {
    return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
}

function getRoleColor(role) {
    const colors = {
        'admin': '#dc2626',
        'instructor': '#2563eb',
        'student': '#059669',
        'working': '#d97706',
        'non_working': '#64748b'
    };
    return colors[role] || '#64748b';
}

function getRoleDisplayName(role) {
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

function messagePreview(item) {
    const raw = item && item.last_message;
    if (!raw) return 'Click to start chatting';
    const text = typeof raw === 'string' ? raw : (raw.message || (raw.file_path ? 'Sent an attachment' : ''));
    return text ? escapeHtml(String(text).substring(0, 40)) : 'Click to start chatting';
}

// Load Contacts
async function loadContacts() {
    try {
        const response = await fetch('/instructor/chat/contacts', {
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        if (!response.ok) throw new Error('Failed to load contacts');

        const data = await response.json();
        state.contacts = data.contacts || state.contacts || [];
        state.groups = data.groups || state.groups || [];
        state.groupStudents = data.group_students || [];

        renderContactsList();
        renderGroupStudentList();

        const urlParams = new URLSearchParams(window.location.search);
        const type = urlParams.get('type');
        const id = urlParams.get('id') || urlParams.get('user');
        if (id && (type === 'group')) {
            const group = state.groups.find(g => g.id == id);
            if (group) openChat('group', group.id, group.name);
        } else if (id) {
            const contact = state.contacts.find(c => c.id == id);
            if (contact) openChat('private', contact.id, contact.name);
        }

    } catch (error) {
        console.error('Error loading contacts:', error);
        if ((state.contacts || []).length) {
            renderContactsList();
            return;
        }
        document.getElementById('contactsList').innerHTML = `
            <div class="empty-chat-state" style="padding: 40px 20px;">
                <div class="empty-chat-icon" style="width: 50px; height: 50px; font-size: 24px;">
                    <i class="ri-error-warning-line"></i>
                </div>
                <div class="empty-chat-text">Failed to load conversations</div>
            </div>
        `;
    }
}

// Render Contacts List
function renderContactsList() {
    const container = document.getElementById('contactsList');
    const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';
    const activeTab = document.querySelector('.chat-tab.active')?.dataset.tab || 'all';

    let items = [];

    // Add private contacts
    if (activeTab === 'all' || activeTab === 'private') {
        state.contacts.forEach(contact => {
            if (searchTerm && !contact.name.toLowerCase().includes(searchTerm)) return;
            items.push({
                type: 'private',
                ...contact
            });
        });
    }

    // Add groups
    if (activeTab === 'all' || activeTab === 'groups') {
        state.groups.forEach(group => {
            if (searchTerm && !group.name.toLowerCase().includes(searchTerm)) return;
            items.push({
                type: 'group',
                ...group
            });
        });
    }

    // Sort by latest message or unread first
    items.sort((a, b) => {
        if (a.unread_count > 0 && b.unread_count === 0) return -1;
        if (a.unread_count === 0 && b.unread_count > 0) return 1;
        return 0;
    });

    if (items.length === 0) {
        container.innerHTML = `
            <div class="empty-chat-state" style="padding: 40px 20px;">
                <div class="empty-chat-icon" style="width: 50px; height: 50px; font-size: 24px;">
                    ${MESSAGE_ICON}
                </div>
                <div class="empty-chat-text">No conversations found</div>
            </div>
        `;
        return;
    }

    container.innerHTML = items.map(item => `
        <div class="contact-item ${state.currentChat && state.currentChat.type === item.type && state.currentChat.id === item.id ? 'active' : ''}"
             onclick="openChat('${item.type}', ${item.id}, '${escapeHtml(item.name)}')">
            <div class="contact-avatar ${item.type}">
                ${item.type === 'private' ?
                    (item.profile_image ? `<img src="/storage/${item.profile_image}" alt="${escapeHtml(item.name)}">` : getAvatarInitials(item.name)) :
                    `<i class="ri-group-line" style="font-size: 24px;"></i>`
                }
                ${item.type === 'private' && item.is_online ? '<span class="online-status"></span>' : ''}
            </div>
            <div class="contact-info">
                <div class="contact-name">
                    ${escapeHtml(item.name)}
                    ${item.type === 'private' ? `<span class="contact-role ${item.role}">${escapeHtml(item.role_display || getRoleDisplayName(item.role))}</span>` : ''}
                    ${item.unread_count > 0 ? `<span class="unread-badge">${item.unread_count > 99 ? '99+' : item.unread_count}</span>` : ''}
                </div>
                <div class="contact-preview">
                    ${messagePreview(item)}
                </div>
            </div>
            <div class="contact-time">
                ${item.last_message_time ? formatTime(item.last_message_time) : ''}
            </div>
        </div>
    `).join('');
}

// Open Chat
async function openChat(type, id, name) {
    state.currentChat = { type, id, name };
    state.currentPage = 1;
    state.messages = [];

    // Update URL without reload
    const url = new URL(window.location);
    url.searchParams.set('type', type);
    url.searchParams.set('id', id);
    window.history.pushState({}, '', url);

    // Highlight active contact
    renderContactsList();

    // Load messages
    await loadMessages();

    // Mark as read
    markAsRead();

    // Subscribe to real-time updates
    subscribeToChat();
}

// Load Messages
async function loadMessages(append = false, { silent = false } = {}) {
    if (!state.currentChat) return;
    if (state.isPolling && silent) return;

    const chatArea = document.getElementById('chatArea');
    const draft = document.getElementById('messageInput')?.value ?? '';
    const messagesContainer = document.querySelector('.messages-container');
    const wasNearBottom = messagesContainer
        ? messagesContainer.scrollHeight - messagesContainer.scrollTop <= messagesContainer.clientHeight + 120
        : true;
    const prevScrollHeight = messagesContainer?.scrollHeight || 0;
    const prevScrollTop = messagesContainer?.scrollTop || 0;
    const previousSignature = messageListSignature(state.messages);

    if (!append && !silent) {
        chatArea.innerHTML = `
            <div class="loading-spinner">
                <div class="spinner"></div>
            </div>
        `;
    }

    if (silent) state.isPolling = true;

    try {
        let url;
        if (state.currentChat.type === 'private') {
            url = `/instructor/chat/messages/${state.currentChat.id}`;
        } else {
            url = `/instructor/chat/group/messages/${state.currentChat.id}`;
        }

        url += `?page=${state.currentPage}`;

        const response = await fetch(url, {
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        if (!response.ok) throw new Error('Failed to load messages');

        const data = await response.json();
        const incoming = Array.isArray(data.data) ? data.data : [];
        const sorted = sortMessagesAsc(incoming);

        if (append) {
            const existingIds = new Set(state.messages.map(m => m.id));
            const older = sorted.filter(m => !existingIds.has(m.id));
            state.messages = [...older, ...state.messages];
        } else {
            const signature = messageListSignature(sorted);
            if (silent && signature === previousSignature) {
                return;
            }
            state.messages = sorted;
        }

        state.hasMorePages = !!data.next_page_url;

        renderMessages({ preserveDraft: draft });

        const nextContainer = document.querySelector('.messages-container');
        if (nextContainer) {
            if (append) {
                nextContainer.scrollTop = nextContainer.scrollHeight - prevScrollHeight + prevScrollTop;
            } else if (!silent || wasNearBottom) {
                nextContainer.scrollTop = nextContainer.scrollHeight;
            } else {
                nextContainer.scrollTop = prevScrollTop;
            }
        }

    } catch (error) {
        console.error('Error loading messages:', error);
        if (!silent) {
            chatArea.innerHTML = `
                <div class="empty-chat-state">
                    <div class="empty-chat-icon">
                        <i class="ri-error-warning-line"></i>
                    </div>
                    <div class="empty-chat-title">Unable to load messages</div>
                    <div class="empty-chat-text">Please try again later</div>
                </div>
            `;
        }
    } finally {
        if (silent) state.isPolling = false;
    }
}

function sortMessagesAsc(messages) {
    return (messages || []).slice().sort((a, b) => {
        const ta = new Date(a.created_at).getTime();
        const tb = new Date(b.created_at).getTime();
        if (ta !== tb) return ta - tb;
        return (a.id || 0) - (b.id || 0);
    });
}

function messageListSignature(messages) {
    if (!messages || !messages.length) return '0';
    const first = messages[0]?.id ?? '';
    const last = messages[messages.length - 1]?.id ?? '';
    return `${messages.length}:${first}:${last}`;
}

// Render Messages
function renderMessages({ preserveDraft = '' } = {}) {
    const chatArea = document.getElementById('chatArea');

    if (state.messages.length === 0) {
        chatArea.innerHTML = `
            <div class="empty-chat-state">
                <div class="empty-chat-icon">
                    ${MESSAGE_ICON}
                </div>
                <div class="empty-chat-title">No messages yet</div>
                <div class="empty-chat-text">Send a message to start the conversation!</div>
            </div>
            ${renderMessageInput()}
        `;
        restoreDraft(preserveDraft);
        return;
    }

    let messagesHtml = `
        <div class="messages-container" id="messagesContainer">
            ${state.hasMorePages ? `
                <div style="text-align: center; padding: 10px;">
                    <button class="chat-action-btn" onclick="loadMoreMessages()" style="width: auto; padding: 6px 12px;">
                        Load older messages <i class="ri-arrow-up-line"></i>
                    </button>
                </div>
            ` : ''}
            ${state.messages.map(msg => renderMessage(msg)).join('')}
        </div>
        ${renderMessageInput()}
    `;

    chatArea.innerHTML = messagesHtml;
    restoreDraft(preserveDraft);

    // Auto-resize textarea
    const textarea = document.getElementById('messageInput');
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
            sendTypingIndicator();
        });
    }
}

function restoreDraft(draft) {
    const textarea = document.getElementById('messageInput');
    if (!textarea || !draft) return;
    textarea.value = draft;
    textarea.style.height = 'auto';
    textarea.style.height = Math.min(textarea.scrollHeight, 100) + 'px';
}

// Render Single Message
function renderMessage(msg) {
    const isOutgoing = msg.sender_id === currentUser.id;
    const isFile = msg.type !== 'text';

    let contentHtml = '';
    if (isFile && msg.file_path) {
        if (msg.type === 'image') {
            contentHtml = `
                <div class="message-file">
                    <img src="/storage/${msg.file_path}" alt="${escapeHtml(msg.message)}" onclick="window.open('/storage/${msg.file_path}', '_blank')">
                </div>
                ${msg.message ? `<div class="message-text" style="margin-top: 8px;">${escapeHtml(msg.message)}</div>` : ''}
            `;
        } else {
            contentHtml = `
                <a href="/storage/${msg.file_path}" target="_blank" class="file-attachment">
                    <i class="ri-file-${msg.type === 'pdf' ? 'pdf' : (msg.type === 'document' ? 'file-text' : 'file')}-line"></i>
                    <div class="file-info">
                        <div class="file-name">${escapeHtml(msg.message)}</div>
                        ${msg.file_size ? `<div class="file-size">${formatFileSize(msg.file_size)}</div>` : ''}
                    </div>
                    <i class="ri-download-line"></i>
                </a>
            `;
        }
    } else {
        contentHtml = `<div class="message-text">${escapeHtml(msg.message)}</div>`;
    }

    const avatarContent = msg.sender && msg.sender.profile_image
        ? `<img src="/storage/${msg.sender.profile_image}" alt="${escapeHtml(msg.sender.name)}">`
        : (msg.sender ? getAvatarInitials(msg.sender.name) : '?');

    const senderName = msg.sender ? msg.sender.name : 'Unknown';

    return `
        <div class="message ${isOutgoing ? 'outgoing' : 'incoming'}">
            <div class="message-avatar" style="background: ${isOutgoing ? '#0e7c6b' : getRoleColor(msg.sender?.role)}">
                ${avatarContent}
            </div>
            <div class="message-bubble">
                ${!isOutgoing ? `<div style="font-size: 11px; font-weight: 600; margin-bottom: 4px;">${escapeHtml(senderName)}</div>` : ''}
                ${contentHtml}
                <div class="message-time">
                    ${formatTime(msg.created_at)}
                    ${isOutgoing ? `<span class="message-status">${msg.is_read ? '<i class="ri-check-double-line"></i>' : '<i class="ri-check-line"></i>'}</span>` : ''}
                </div>
            </div>
        </div>
    `;
}

// Render Message Input
function renderMessageInput() {
    return `
        <div class="message-input-container">
            <div class="message-input-wrapper">
                <textarea class="message-input" id="messageInput" placeholder="Type a message..." rows="1"></textarea>
                <div class="input-actions">
                    <button class="input-btn" onclick="document.getElementById('fileInput').click()" title="Attach file">
                        <i class="ri-attachment-2-line"></i>
                    </button>
                    <button class="send-btn" onclick="sendMessage()">
                        Send <i class="ri-send-plane-line"></i>
                    </button>
                </div>
            </div>
            <input type="file" id="fileInput" style="display: none;" accept="image/*,image/webp,.pdf,.doc,.docx,.txt">
        </div>
    `;
}

// Send Message
async function sendMessage() {
    if (state.isSending || !state.currentChat) return;

    const messageInput = document.getElementById('messageInput');
    const message = messageInput?.value.trim();
    const fileInput = document.getElementById('fileInput');
    const file = fileInput?.files[0];

    if (!message && !file) return;

    const formData = new FormData();
    if (state.currentChat.type === 'private') {
        formData.append('receiver_id', state.currentChat.id);
    } else {
        formData.append('group_id', state.currentChat.id);
    }
    if (message) formData.append('message', message);
    if (file) formData.append('file', file);

    const sendBtn = document.querySelector('.send-btn');
    state.isSending = true;
    if (sendBtn) {
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<div class="spinner" style="width: 16px; height: 16px;"></div>';
    }

    try {
        const response = await fetch('/instructor/chat/send', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: formData,
            credentials: 'same-origin'
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok || !data.success) {
            const errMsg = data.error
                || data.message
                || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                || 'Failed to send message. Please try again.';
            throw new Error(errMsg);
        }

        if (messageInput) {
            messageInput.value = '';
            messageInput.style.height = 'auto';
        }
        if (fileInput) fileInput.value = '';

        if (data.message && !state.messages.some(m => m.id === data.message.id)) {
            state.messages.push(data.message);
            state.messages = sortMessagesAsc(state.messages);
            renderMessages();
        } else {
            await loadMessages(false, { silent: true });
        }

        const container = document.querySelector('.messages-container');
        if (container) container.scrollTop = container.scrollHeight;

        loadContacts();
        playChatSendSound();
    } catch (error) {
        console.error('Error sending message:', error);
        showChatAlert('error', error.message || 'Failed to send message. Please try again.', 'Unable to send');
    } finally {
        state.isSending = false;
        if (sendBtn) {
            sendBtn.disabled = false;
            sendBtn.innerHTML = 'Send <i class="ri-send-plane-line"></i>';
        }
    }
}

function showChatAlert(icon, text, title) {
    if (window.Swal) {
        Swal.fire({
            icon,
            title: title || (icon === 'success' ? 'Success' : 'Unable to send'),
            text,
            timer: icon === 'success' ? 1600 : undefined,
            showConfirmButton: icon !== 'success',
            confirmButtonColor: '#0e7c6b'
        });
        return;
    }
    alert(text);
}

function openCreateGroupModal() {
    renderGroupStudentList();
    document.getElementById('groupNameInput').value = '';
    document.getElementById('groupDescInput').value = '';
    document.getElementById('createGroupModal')?.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeCreateGroupModal() {
    document.getElementById('createGroupModal')?.classList.remove('open');
    document.body.style.overflow = '';
}

function renderGroupStudentList() {
    const list = document.getElementById('groupStudentList');
    if (!list) return;

    if (!state.groupStudents.length) {
        list.innerHTML = `
            <div style="padding:16px;text-align:center;color:#64748b;font-size:13px;">
                No students enrolled in your classes yet.
            </div>`;
        return;
    }

    list.innerHTML = state.groupStudents.map(student => `
        <label class="ichat-student">
            <input type="checkbox" class="group-student-cb" value="${student.id}">
            <div>
                <strong style="display:block;font-size:13px;">${escapeHtml(student.name)}</strong>
                <span style="font-size:11px;color:#64748b;">${escapeHtml(student.email || '')}</span>
            </div>
        </label>
    `).join('');
}

function toggleAllStudents(checked) {
    document.querySelectorAll('.group-student-cb').forEach(cb => { cb.checked = !!checked; });
}

async function submitCreateGroup() {
    const name = document.getElementById('groupNameInput')?.value.trim();
    const description = document.getElementById('groupDescInput')?.value.trim() || '';
    const members = Array.from(document.querySelectorAll('.group-student-cb:checked')).map(cb => Number(cb.value));
    const btn = document.getElementById('createGroupSubmitBtn');

    if (!name) {
        showChatAlert('error', 'Please enter a group name.');
        return;
    }
    if (!members.length) {
        showChatAlert('error', 'Select at least one of your students.');
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Creating…';
    }

    try {
        const response = await fetch('/instructor/chat/group/create', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                name,
                description,
                members,
                allowed_roles: ['cbma_student', 'instructor_admin']
            })
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.success) {
            const err = data.error
                || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                || 'Failed to create group.';
            throw new Error(err);
        }

        closeCreateGroupModal();
        showChatAlert('success', 'Group created', 'Success');
        await loadContacts();

        if (data.group?.id) {
            openChat('group', data.group.id, data.group.name);
        }
    } catch (error) {
        showChatAlert('error', error.message || 'Failed to create group.', 'Unable to create');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Create group';
        }
    }
}

// Mark messages as read
async function markAsRead() {
    if (!state.currentChat) return;

    try {
        const response = await fetch('/instructor/chat/mark-read', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                message_ids: state.messages.filter(m => m.sender_id !== currentUser.id && !m.is_read).map(m => m.id)
            }),
            credentials: 'same-origin'
        });

        if (response.ok) {
            // Update unread counts in contacts
            if (state.currentChat.type === 'private') {
                const contact = state.contacts.find(c => c.id === state.currentChat.id);
                if (contact) contact.unread_count = 0;
            } else {
                const group = state.groups.find(g => g.id === state.currentChat.id);
                if (group) group.unread_count = 0;
            }
            renderContactsList();
        }
    } catch (error) {
        console.error('Error marking messages as read:', error);
    }
}

// Send typing indicator
let typingTimeout;
function sendTypingIndicator() {
    if (typingTimeout) clearTimeout(typingTimeout);

    // In a real app, you would broadcast typing event via Pusher
    // For now, we'll just simulate

    typingTimeout = setTimeout(() => {
        // Stop typing indicator
    }, 1000);
}

// Load more messages (pagination)
async function loadMoreMessages() {
    state.currentPage++;
    await loadMessages(true);
}

// Subscribe to real-time updates
function subscribeToChat() {
    if (window.pollInterval) clearInterval(window.pollInterval);

    window.pollInterval = setInterval(async () => {
        if (!state.currentChat || state.isSending || document.hidden) return;
        await loadMessages(false, { silent: true });
    }, 4000);
}

// Escape HTML
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

// Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    if (!Array.isArray(state.contacts)) state.contacts = Object.values(state.contacts || {});
    if (!Array.isArray(state.groups)) state.groups = Object.values(state.groups || {});
    renderContactsList();
    loadContacts();

    // Search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', () => renderContactsList());
    }

    // Tab switching
    document.querySelectorAll('.chat-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.chat-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            renderContactsList();
        });
    });

    // File input change
    const fileInput = document.getElementById('fileInput');
    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                sendMessage();
            }
        });
    }

    // Enter key to send
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && document.activeElement?.id === 'messageInput') {
            e.preventDefault();
            sendMessage();
        }
        if (e.key === 'Escape') closeCreateGroupModal();
    });

    document.getElementById('createGroupModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'createGroupModal') closeCreateGroupModal();
    });
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (window.pollInterval) clearInterval(window.pollInterval);
});
</script>

@endsection
