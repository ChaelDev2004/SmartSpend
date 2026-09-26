@extends('layouts.franchising-admin')

@section('content')
<style>
    .chat-container {
        display: flex;
        height: calc(100vh - 120px);
        min-height: 520px;
        max-height: calc(100vh - 100px);
        background: #f8f9fa;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    }

    /* Sidebar Styles */
    .chat-sidebar {
        width: 320px;
        background: white;
        border-right: 1px solid #e5e7eb;
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
    }

    .sidebar-header {
        padding: 20px;
        background: linear-gradient(135deg, #16a34a, #15803d);
        color: white;
        flex-shrink: 0;
    }

    .sidebar-header h3 {
        margin: 0 0 4px 0;
        font-size: 1.2rem;
        font-weight: 600;
    }

    .sidebar-header p {
        margin: 0;
        font-size: 0.8rem;
        opacity: 0.9;
    }

    .chat-search {
        padding: 12px 16px;
        background: #fff;
        border-bottom: 1px solid #f0f0f0;
        position: relative;
        flex-shrink: 0;
    }

    .chat-search i {
        position: absolute;
        left: 28px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        font-size: 0.8rem;
        pointer-events: none;
    }

    .chat-search input {
        width: 100%;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 8px 12px 8px 34px;
        font-size: 0.82rem;
        color: #374151;
        background: #f9fafb;
        outline: none;
        font-family: inherit;
    }

    .chat-search input:focus {
        border-color: #86efac;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
    }

    .chat-list-scroll {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    .section-title {
        padding: 12px 20px 8px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6b7280;
        background: #f9fafb;
        border-bottom: 1px solid #f0f0f0;
        position: sticky;
        top: 0;
        z-index: 1;
    }

    .contact-item, .group-item {
        padding: 12px 20px;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
    }

    .contact-item:hover, .group-item:hover {
        background: #f9fafb;
        transform: translateX(2px);
    }

    .contact-item.active, .group-item.active {
        background: #f0fdf4;
        border-left: 3px solid #16a34a;
    }

    .contact-name, .group-name {
        font-weight: 600;
        color: #111827;
        margin-bottom: 4px;
        font-size: 0.9rem;
    }

    .contact-role {
        font-size: 0.7rem;
        color: #6b7280;
    }

    .contact-last-message {
        font-size: 0.7rem;
        color: #9ca3af;
        margin-top: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .unread-badge {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        background: #ef4444;
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: 600;
        min-width: 20px;
        text-align: center;
    }

    /* Chat Area Styles */
    .chat-main {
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
        background: white;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }

    .chat-header-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .chat-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #16a34a, #15803d);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 1rem;
    }

    .chat-title {
        font-weight: 600;
        font-size: 1rem;
        color: #111827;
    }

    .chat-subtitle {
        font-size: 0.7rem;
        color: #6b7280;
    }

    .chat-actions button {
        padding: 6px 12px;
        background: #f3f4f6;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .chat-actions button:hover {
        background: #e5e7eb;
    }

    /* Messages Container - FIXED SCROLLING */
    .messages-container {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 20px 24px;
        background: #f9fafb;
    }

    /* Message Bubbles */
    .message-wrapper {
        display: flex;
        width: 100%;
        animation: fadeInUp 0.3s ease;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .message-wrapper.sent {
        justify-content: flex-end;
    }

    .message-wrapper.received {
        justify-content: flex-start;
    }

    .message-bubble {
        max-width: 65%;
        padding: 10px 14px;
        border-radius: 12px;
        position: relative;
        word-wrap: break-word;
    }

    .message-wrapper.sent .message-bubble {
        background: linear-gradient(135deg, #16a34a, #15803d);
        color: white;
        border-bottom-right-radius: 4px;
    }

    .message-wrapper.received .message-bubble {
        background: white;
        color: #111827;
        border: 1px solid #e5e7eb;
        border-bottom-left-radius: 4px;
    }

    .message-sender {
        font-size: 0.7rem;
        font-weight: 600;
        margin-bottom: 4px;
        color: #16a34a;
    }

    .message-text {
        font-size: 0.85rem;
        line-height: 1.4;
        margin-bottom: 6px;
    }

    .message-meta {
        font-size: 0.6rem;
        opacity: 0.7;
        display: flex;
        align-items: center;
        gap: 8px;
        justify-content: flex-end;
    }

    .message-file {
        margin-top: 6px;
        padding-top: 6px;
        border-top: 1px solid rgba(0,0,0,0.1);
    }

    .message-file img {
        display: block;
        max-width: min(240px, 70vw);
        max-height: 240px;
        border-radius: 12px;
        cursor: pointer;
        object-fit: cover;
    }

    .message-file a {
        color: inherit;
        text-decoration: none;
        font-size: 0.7rem;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .message-file a:hover {
        text-decoration: underline;
    }

    /* Typing Indicator */
    .typing-indicator {
        padding: 8px 24px;
        background: #f9fafb;
        font-size: 0.7rem;
        color: #6b7280;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .typing-dots {
        display: flex;
        gap: 3px;
    }

    .typing-dots span {
        width: 6px;
        height: 6px;
        background: #9ca3af;
        border-radius: 50%;
        animation: typing 1.4s infinite;
    }

    .typing-dots span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .typing-dots span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes typing {
        0%, 60%, 100% {
            transform: translateY(0);
            opacity: 0.5;
        }
        30% {
            transform: translateY(-6px);
            opacity: 1;
        }
    }

    /* Input Area */
    .chat-input-area {
        padding: 16px 24px;
        background: white;
        border-top: 1px solid #e5e7eb;
        display: flex;
        gap: 12px;
        align-items: flex-end;
    }

    .input-wrapper {
        flex: 1;
        position: relative;
    }

    .message-input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.85rem;
        resize: none;
        font-family: inherit;
        transition: all 0.2s;
        max-height: 100px;
    }

    .message-input:focus {
        outline: none;
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22,163,74,0.1);
    }

    .input-actions {
        display: flex;
        gap: 8px;
    }

    .input-actions button {
        padding: 8px 16px;
        background: #f3f4f6;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.85rem;
    }

    .input-actions button:hover {
        background: #e5e7eb;
    }

    .send-btn {
        background: #16a34a !important;
        color: white !important;
    }

    .send-btn:hover {
        background: #15803d !important;
        transform: translateY(-1px);
    }

    .file-btn {
        position: relative;
        overflow: hidden;
    }

    .file-input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }

    /* Scrollbar */
    .messages-container::-webkit-scrollbar,
    .chat-sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .messages-container::-webkit-scrollbar-track,
    .chat-sidebar::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .messages-container::-webkit-scrollbar-thumb,
    .chat-sidebar::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .messages-container::-webkit-scrollbar-thumb:hover,
    .chat-sidebar::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    /* Empty State */
    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #9ca3af;
        text-align: center;
    }

    .empty-state i {
        font-size: 48px;
        margin-bottom: 16px;
        opacity: 0.5;
    }

    /* Loading Spinner */
    .spinner {
        width: 30px;
        height: 30px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid #16a34a;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin: 20px auto;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    /* Responsive */
    @media (max-width: 768px) {
        .chat-sidebar {
            width: 260px;
        }

        .message-bubble {
            max-width: 85%;
        }

        .chat-header {
            padding: 12px 16px;
        }

        .messages-container {
            padding: 16px;
        }

        .chat-input-area {
            padding: 12px 16px;
        }
    }
</style>

<div class="chat-container">

    {{-- ================= LEFT SIDEBAR ================= --}}
    <div class="chat-sidebar">
        <div class="sidebar-header">
            <h3><x-icon-message /> Messages</h3>
            <p>Chat with team members</p>
        </div>

        <div class="chat-search">
            <i class="fas fa-search"></i>
            <input type="search" id="chatSearch" placeholder="Search people or groups..." autocomplete="off">
        </div>

        <div class="chat-list-scroll">
        <div class="section-title">
            <i class="fas fa-user-friends"></i> Direct Messages
        </div>
        <div id="contactsList">
            @forelse($contacts as $contact)
                <div class="contact-item" data-contact-id="{{ $contact->id }}" data-contact-name="{{ $contact->name }}" data-contact-role="{{ $contact->role }}">
                    <div class="contact-name">{{ $contact->name }}</div>
                    <div class="contact-role">{{ ucfirst(str_replace('_', ' ', $contact->role)) }}</div>
                    @if($contact->unread_count > 0)
                        <span class="unread-badge">{{ $contact->unread_count }}</span>
                    @endif
                </div>
            @empty
                <div style="padding: 20px; text-align: center; color: #9ca3af;">
                    <i class="fas fa-user-slash"></i>
                    <p style="margin-top: 8px;">No contacts available</p>
                </div>
            @endforelse
        </div>

        <div class="section-title">
            <i class="fas fa-users"></i> Group Chats
        </div>
        <div id="groupsList">
            @forelse($groups as $group)
                <div class="group-item" data-group-id="{{ $group->id }}" data-group-name="{{ $group->name }}">
                    <div class="group-name">
                        <i class="fas fa-users" style="font-size: 0.8rem; margin-right: 6px;"></i>
                        {{ $group->name }}
                    </div>
                    <div class="contact-role">{{ $group->members->count() }} members</div>
                    @if($group->unread_count > 0)
                        <span class="unread-badge">{{ $group->unread_count }}</span>
                    @endif
                </div>
            @empty
                <div style="padding: 20px; text-align: center; color: #9ca3af;">
                    <i class="fas fa-users-slash"></i>
                    <p style="margin-top: 8px;">No groups available</p>
                </div>
            @endforelse
        </div>
        </div>
    </div>

    {{-- ================= CHAT AREA ================= --}}
    <div class="chat-main">
        <div class="chat-header">
            <div class="chat-header-info">
                <div class="chat-avatar" id="chatAvatar">
                    <x-icon-message />
                </div>
                <div>
                    <div class="chat-title" id="chatTitle">Select a conversation</div>
                    <div class="chat-subtitle" id="chatSubtitle">Choose a contact or group to start messaging</div>
                </div>
            </div>
            <div class="chat-actions">
                <button onclick="clearChat()" id="clearChatBtn" style="display: none;">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>

        {{-- Messages Container - AUTO-SCROLLS TO BOTTOM --}}
        <div class="messages-container" id="messagesContainer">
            <div class="empty-state">
                <x-icon-message style="font-size:1.8rem;" />
                <p>No conversation selected</p>
                <small>Select a contact or group to start chatting</small>
            </div>
        </div>

        {{-- Typing Indicator --}}
        <div class="typing-indicator" id="typingIndicator" style="display: none;">
            <div class="typing-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <span id="typingText">Someone is typing...</span>
        </div>

        {{-- Input Area --}}
        <div class="chat-input-area" id="chatInputArea" style="display: none;">
            <div class="input-wrapper">
                <textarea class="message-input" id="messageInput"
                          placeholder="Type your message..."
                          rows="1"
                          onkeydown="handleEnter(event)"></textarea>
            </div>
            <div class="input-actions">
                <button class="file-btn" onclick="document.getElementById('fileInput').click()">
                    <i class="fas fa-paperclip"></i>
                </button>
                <input type="file" id="fileInput" style="display: none;" accept="image/*,image/webp,application/pdf,.doc,.docx,.txt">
                <button class="send-btn" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i> Send
                </button>
            </div>
        </div>
    </div>
</div>

<meta name="csrf-token" content="{{ csrf_token() }}">

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.chat-send-sound')
<script>
var MESSAGE_ICON = @json(trim(view('components.icon-message')->render()));
// State variables
let selectedUserId = null;
let selectedGroupId = null;
let currentChatType = null;
let typingTimeout = null;
let isTyping = false;
let lastMessageId = null;
let pollingInterval = null;

// Auto-resize textarea
document.getElementById('messageInput')?.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 100) + 'px';
});

// Handle Enter key
function handleEnter(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

// Scroll to bottom of messages
function scrollToBottom() {
    const container = document.getElementById('messagesContainer');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }
}

// Format time
function formatTime(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    const now = new Date();
    const diff = now - date;

    if (diff < 60000) return 'Just now';
    if (diff < 3600000) return Math.floor(diff / 60000) + ' min ago';
    if (diff < 86400000) return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

// Escape HTML
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function fileUrl(path) {
    const value = String(path || '');
    if (!value) return '';
    if (/^https?:\/\//i.test(value) || value.startsWith('/storage/')) return value;
    if (value.startsWith('storage/')) return '/' + value;
    return '/storage/' + value;
}

function isImageMessage(msg) {
    if ((msg.type || '') === 'image') return true;
    return /\.(jpe?g|png|gif|webp|bmp|heic|heif)$/i.test(String(msg.file_path || '').split('?')[0]);
}

function attachmentHtml(msg) {
    if (!msg.file_path) return '';
    const url = escapeHtml(fileUrl(msg.file_path));
    if (isImageMessage(msg)) {
        return `<div class="message-file"><img src="${url}" alt="${escapeHtml(msg.message || 'Image')}" onclick="window.open('${url}', '_blank')"></div>`;
    }
    return `<div class="message-file"><a href="${url}" target="_blank" rel="noopener"><i class="fas ${msg.type === 'image' ? 'fa-image' : 'fa-file'}"></i> View attachment</a></div>`;
}

// Display messages (newest at bottom)
function displayMessages(messages) {
    const container = document.getElementById('messagesContainer');

    if (!messages || messages.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                ${MESSAGE_ICON}
                <p>No messages yet</p>
                <small>Send a message to start the conversation!</small>
            </div>
        `;
        return;
    }

    let html = '';
    messages.forEach(msg => {
        const isSelf = msg.sender_id === {{ auth()->id() }};
        const messageText = msg.message || '';
        const senderName = msg.sender?.name || 'Unknown';
        const timeAgo = formatTime(msg.created_at);

        html += `
            <div class="message-wrapper ${isSelf ? 'sent' : 'received'}">
                <div class="message-bubble">
                    ${!isSelf ? `<div class="message-sender">${escapeHtml(senderName)}</div>` : ''}
                    <div class="message-text">${escapeHtml(messageText)}</div>
                    ${attachmentHtml(msg)}
                    <div class="message-meta">
                        <span>${timeAgo}</span>
                        ${isSelf && msg.is_read ? '<span><i class="fas fa-check-double"></i></span>' : ''}
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;

    // Auto-scroll to bottom after messages load
    setTimeout(() => scrollToBottom(), 100);
}

// Load messages
async function loadMessages(url, isGroup = false) {
    try {
        const container = document.getElementById('messagesContainer');
        container.innerHTML = '<div class="spinner"></div>';

        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        });

        if (!response.ok) throw new Error('Failed to load messages');

        const data = await response.json();
        const messages = data.data || data;

        displayMessages(messages);

        // Update last message ID for polling (use max id after chronological sort)
        if (messages && messages.length > 0) {
            const sorted = messages.slice().sort((a, b) => (a.id || 0) - (b.id || 0));
            lastMessageId = sorted[sorted.length - 1].id;
        }

        // Mark messages as read
        await markAsRead();

    } catch (error) {
        console.error('Error:', error);
        document.getElementById('messagesContainer').innerHTML = `
            <div class="empty-state">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Error loading messages</p>
                <small>Please try again later</small>
            </div>
        `;
    }
}

// Mark messages as read
async function markAsRead() {
    if (!selectedUserId && !selectedGroupId) return;

    try {
        const response = await fetch("", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                user_id: selectedUserId,
                group_id: selectedGroupId
            })
        });

        if (response.ok) {
            // Update UI to remove unread badges
            if (selectedUserId) {
                const contactDiv = document.querySelector(`.contact-item[data-contact-id="${selectedUserId}"]`);
                const badge = contactDiv?.querySelector('.unread-badge');
                if (badge) badge.style.display = 'none';
            } else if (selectedGroupId) {
                const groupDiv = document.querySelector(`.group-item[data-group-id="${selectedGroupId}"]`);
                const badge = groupDiv?.querySelector('.unread-badge');
                if (badge) badge.style.display = 'none';
            }
        }
    } catch (error) {
        console.error('Error marking as read:', error);
    }
}

// Send message
async function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    const message = messageInput.value.trim();
    const fileInput = document.getElementById('fileInput');
    const file = fileInput.files[0];

    if (!message && !file) return;
    if (!selectedUserId && !selectedGroupId) {
        showChatToast('error', 'Please select a conversation first');
        return;
    }

    const formData = new FormData();
    if (message) formData.append('message', message);
    if (file) formData.append('file', file);
    if (selectedUserId) formData.append('receiver_id', selectedUserId);
    if (selectedGroupId) formData.append('group_id', selectedGroupId);

    try {
        const response = await fetch("{{ route('franchisingAdmin.chat.send') }}", {
            method: "POST",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: formData
        });

        const data = await response.json().catch(() => ({}));

        if (response.ok && data.success) {
            messageInput.value = '';
            fileInput.value = '';
            messageInput.style.height = 'auto';

            if (selectedUserId) {
                await loadMessages(`/franchising-admin/chat/messages/${selectedUserId}`);
            } else if (selectedGroupId) {
                await loadMessages(`/franchising-admin/chat/group/messages/${selectedGroupId}`);
            }
            playChatSendSound();
        } else {
            const err = data.error
                || data.message
                || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                || 'Failed to send message';
            showChatToast('error', err);
        }
    } catch (error) {
        console.error('Error:', error);
        showChatToast('error', 'Network error. Please try again.');
    }
}

function showChatToast(icon, text) {
    if (window.Swal) {
        Swal.fire({
            icon,
            title: icon === 'success' ? 'Sent' : 'Unable to send',
            text,
            timer: icon === 'success' ? 1600 : undefined,
            showConfirmButton: icon !== 'success',
            confirmButtonColor: '#0e7c6b'
        });
        return;
    }
    alert(text);
}

// Send typing indicator
async function sendTypingIndicator() {
    if (!selectedUserId && !selectedGroupId) return;

    try {
        await fetch("", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                user_id: selectedUserId,
                group_id: selectedGroupId,
                is_typing: true
            })
        });
    } catch (error) {
        console.error('Error sending typing indicator:', error);
    }
}

// Start polling for new messages
function startPolling() {
    if (pollingInterval) clearInterval(pollingInterval);

    pollingInterval = setInterval(async () => {
        if ((!selectedUserId && !selectedGroupId) || document.hidden) return;

        try {
            let url;
            if (selectedUserId) {
                url = `/franchising-admin/chat/messages/${selectedUserId}`;
            } else {
                url = `/franchising-admin/chat/group/messages/${selectedGroupId}`;
            }

            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                }
            });

            if (!response.ok) return;

            const data = await response.json();
            let messages = data.data || data;
            if (!Array.isArray(messages)) return;

            messages = messages.slice().sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
            const newest = messages.filter(msg => !lastMessageId || msg.id > lastMessageId);
            if (!newest.length) return;

            const container = document.getElementById('messagesContainer');
            const wasAtBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 100;
            const authId = {{ auth()->id() }};

            newest.forEach(msg => {
                const isSelf = msg.sender_id === authId;
                const messageText = msg.message || '';
                const senderName = msg.sender?.name || 'Unknown';

                const messageHtml = `
                    <div class="message-wrapper ${isSelf ? 'sent' : 'received'}" data-msg-id="${msg.id}">
                        <div class="message-bubble">
                            ${!isSelf ? `<div class="message-sender">${escapeHtml(senderName)}</div>` : ''}
                            <div class="message-text">${escapeHtml(messageText)}</div>
                            ${attachmentHtml(msg)}
                            <div class="message-meta">
                                <span>${formatTime(msg.created_at)}</span>
                            </div>
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', messageHtml);
            });

            lastMessageId = Math.max(...newest.map(m => m.id), lastMessageId || 0);

            if (wasAtBottom) scrollToBottom();

            if (newest.some(msg => msg.sender_id !== authId)) {
                await markAsRead();
            }
        } catch (error) {
            console.error('Polling error:', error);
        }
    }, 4000);
}

// Select contact
function selectContact(userId, userName, userRole) {
    selectedUserId = userId;
    selectedGroupId = null;
    currentChatType = 'user';

    // Update UI
    document.querySelectorAll('.contact-item, .group-item').forEach(el => {
        el.classList.remove('active');
    });
    const contactDiv = document.querySelector(`.contact-item[data-contact-id="${userId}"]`);
    if (contactDiv) contactDiv.classList.add('active');

    // Update header
    const avatarInitial = userName.charAt(0).toUpperCase();
    document.getElementById('chatAvatar').innerHTML = avatarInitial;
    document.getElementById('chatTitle').innerText = userName;
    document.getElementById('chatSubtitle').innerText = userRole ? ucfirst(userRole.replace('_', ' ')) : 'Contact';
    document.getElementById('chatInputArea').style.display = 'flex';

    // Load messages
    loadMessages(`/franchising-admin/chat/messages/${userId}`);
    startPolling();
}

// Select group
function selectGroup(groupId, groupName) {
    selectedGroupId = groupId;
    selectedUserId = null;
    currentChatType = 'group';

    // Update UI
    document.querySelectorAll('.contact-item, .group-item').forEach(el => {
        el.classList.remove('active');
    });
    const groupDiv = document.querySelector(`.group-item[data-group-id="${groupId}"]`);
    if (groupDiv) groupDiv.classList.add('active');

    // Update header
    document.getElementById('chatAvatar').innerHTML = '<i class="fas fa-users"></i>';
    document.getElementById('chatTitle').innerText = groupName;
    document.getElementById('chatSubtitle').innerText = 'Group Chat';
    document.getElementById('chatInputArea').style.display = 'flex';

    // Load messages
    loadMessages(`/franchising-admin/chat/group/messages/${groupId}`);
    startPolling();
}

// Clear chat
function clearChat() {
    if (confirm('Clear this conversation?')) {
        selectedUserId = null;
        selectedGroupId = null;
        document.getElementById('messagesContainer').innerHTML = `
            <div class="empty-state">
                ${MESSAGE_ICON}
                <p>Conversation cleared</p>
                <small>Select a contact to start chatting</small>
            </div>
        `;
        document.getElementById('chatTitle').innerText = 'Select a conversation';
        document.getElementById('chatSubtitle').innerText = 'Choose a contact or group to start messaging';
        document.getElementById('chatAvatar').innerHTML = MESSAGE_ICON;
        document.getElementById('chatInputArea').style.display = 'none';
        if (pollingInterval) clearInterval(pollingInterval);
    }
}

// Helper function
function ucfirst(str) {
    if (!str) return str;
    return str.charAt(0).toUpperCase() + str.slice(1);
}

// Typing indicator
document.getElementById('messageInput')?.addEventListener('input', function() {
    if (!isTyping && (selectedUserId || selectedGroupId)) {
        isTyping = true;
        sendTypingIndicator();
    }

    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(() => {
        if (isTyping) {
            isTyping = false;
            sendTypingIndicator();
        }
    }, 1000);
});

// File upload handler
document.getElementById('fileInput')?.addEventListener('change', function() {
    if (this.files.length > 0) {
        sendMessage();
    }
});

function filterChatList(query) {
    const q = (query || '').trim().toLowerCase();
    let visibleContacts = 0;
    let visibleGroups = 0;

    document.querySelectorAll('#contactsList .contact-item').forEach(el => {
        const hay = `${el.dataset.contactName || ''} ${el.dataset.contactRole || ''}`.toLowerCase();
        const show = !q || hay.includes(q);
        el.style.display = show ? '' : 'none';
        if (show) visibleContacts++;
    });

    document.querySelectorAll('#groupsList .group-item').forEach(el => {
        const hay = (el.dataset.groupName || '').toLowerCase();
        const show = !q || hay.includes(q);
        el.style.display = show ? '' : 'none';
        if (show) visibleGroups++;
    });

    const emptyContacts = document.querySelector('#contactsList [data-empty-filter]');
    if (emptyContacts) emptyContacts.remove();
    if (q && visibleContacts === 0 && document.querySelectorAll('#contactsList .contact-item').length) {
        document.getElementById('contactsList').insertAdjacentHTML('beforeend',
            '<div data-empty-filter style="padding:16px 20px;color:#9ca3af;font-size:0.82rem;">No matching people</div>');
    }

    const emptyGroups = document.querySelector('#groupsList [data-empty-filter]');
    if (emptyGroups) emptyGroups.remove();
    if (q && visibleGroups === 0 && document.querySelectorAll('#groupsList .group-item').length) {
        document.getElementById('groupsList').insertAdjacentHTML('beforeend',
            '<div data-empty-filter style="padding:16px 20px;color:#9ca3af;font-size:0.82rem;">No matching groups</div>');
    }
}

window.filterChatList = filterChatList;

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('chatSearch')?.addEventListener('input', function() {
        filterChatList(this.value);
    });

    // Contact click
    document.getElementById('contactsList').addEventListener('click', function(e) {
        const contactDiv = e.target.closest('.contact-item');
        if (!contactDiv) return;

        const userId = contactDiv.dataset.contactId;
        const userName = contactDiv.dataset.contactName;
        const userRole = contactDiv.dataset.contactRole;

        selectContact(userId, userName, userRole);
    });

    // Group click
    document.getElementById('groupsList').addEventListener('click', function(e) {
        const groupDiv = e.target.closest('.group-item');
        if (!groupDiv) return;

        const groupId = groupDiv.dataset.groupId;
        const groupName = groupDiv.dataset.groupName;

        selectGroup(groupId, groupName);
    });

    console.log('Chat initialized successfully');

    const openUserId = new URLSearchParams(window.location.search).get('user');
    if (openUserId) {
        const contactDiv = document.querySelector(`.contact-item[data-contact-id="${openUserId}"]`);
        if (contactDiv) {
            selectContact(contactDiv.dataset.contactId, contactDiv.dataset.contactName, contactDiv.dataset.contactRole);
        }
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (pollingInterval) clearInterval(pollingInterval);
});
</script>
@endsection
