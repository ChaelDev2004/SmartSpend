<x-layouts.app>
@php
    $chatService = app(\App\Services\ChatService::class);
    $authUser = Auth::user();
    $chatCurrentUser = $authUser->only(['id', 'name', 'email', 'role', 'profile_image']);
    $chatContacts = $contacts->map(function ($contact) {
        return [
            'id' => (int) $contact->id,
            'name' => $contact->name,
            'email' => $contact->email,
            'role' => $contact->role,
            'profile_image' => $contact->profile_image,
            'is_online' => (bool) $contact->is_online,
            'unread_count' => (int) ($contact->unread_count ?? 0),
        ];
    })->values()->all();
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700&display=swap');

    .sa-chat {
        --ink: #0f1c24;
        --muted: #5f6f78;
        --line: #d7e0e5;
        --surface: #ffffff;
        --panel: #f3f7f8;
        --accent: #0e7c6b;
        --accent-2: #145a8c;
        --sent: #0e7c6b;
        --recv: #e8eef1;
        --online: #1f9d6c;
        --danger: #b42318;
        --radius: 18px;
        --shadow: 0 18px 50px rgba(15, 28, 36, 0.08);
        font-family: 'Manrope', sans-serif;
        color: var(--ink);
        position: relative;
        z-index: 1;
        pointer-events: auto;
        height: calc(100vh - 160px);
        min-height: 520px;
        max-height: calc(100vh - 120px);
    }

    .sa-chat * { box-sizing: border-box; }

    .sa-chat-shell {
        height: 100%;
        min-height: 0;
        display: grid;
        grid-template-columns: 360px minmax(0, 1fr);
        grid-template-rows: minmax(0, 1fr);
        background:
            radial-gradient(1200px 420px at 0% 0%, rgba(14,124,107,0.10), transparent 55%),
            radial-gradient(900px 380px at 100% 0%, rgba(20,90,140,0.10), transparent 50%),
            linear-gradient(180deg, #eef4f6 0%, #f7fafb 100%);
        border: 1px solid var(--line);
        border-radius: 24px;
        overflow: hidden;
        box-shadow: var(--shadow);
    }

    .sa-chat-shell > * {
        min-height: 0;
        min-width: 0;
        max-height: 100%;
    }

    .sa-chat-sidebar {
        background: rgba(255,255,255,0.88);
        backdrop-filter: blur(10px);
        border-right: 1px solid var(--line);
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
    }

    .sa-chat-side-head {
        padding: 22px 20px 16px;
        border-bottom: 1px solid var(--line);
        flex-shrink: 0;
    }

    .sa-chat-side-head h1 {
        font-family: 'Fraunces', serif;
        font-size: 1.55rem;
        margin: 0 0 4px;
        letter-spacing: -0.02em;
    }

    .sa-chat-side-head p {
        margin: 0;
        color: var(--muted);
        font-size: 0.86rem;
    }

    .sa-chat-search {
        position: relative;
        margin-top: 16px;
    }

    .sa-chat-search i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #8aa0aa;
        font-size: 0.85rem;
    }

    .sa-chat-search input {
        width: 100%;
        border: 1px solid var(--line);
        background: var(--panel);
        border-radius: 999px;
        padding: 11px 14px 11px 38px;
        font-size: 0.9rem;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .sa-chat-search input:focus {
        border-color: rgba(14,124,107,0.55);
        box-shadow: 0 0 0 4px rgba(14,124,107,0.12);
        background: #fff;
    }

    .sa-chat-contacts {
        flex: 1 1 0%;
        min-height: 0;
        height: 100%;
        overflow-x: hidden;
        overflow-y: auto !important;
        overscroll-behavior: contain;
        padding: 10px;
        -webkit-overflow-scrolling: touch;
        scrollbar-gutter: stable;
    }

    .sa-chat-contacts::-webkit-scrollbar {
        width: 8px;
    }
    .sa-chat-contacts::-webkit-scrollbar-thumb {
        background: rgba(14,124,107,0.28);
        border-radius: 999px;
    }
    .sa-chat-contacts::-webkit-scrollbar-track {
        background: transparent;
    }

    .sa-contact {
        width: 100%;
        display: grid;
        grid-template-columns: 48px 1fr auto;
        gap: 12px;
        align-items: center;
        padding: 12px;
        border: 0;
        background: transparent;
        border-radius: 16px;
        text-align: left;
        cursor: pointer;
        position: relative;
        z-index: 2;
        pointer-events: auto;
        transition: background .18s, transform .18s;
    }

    .sa-contact:hover { background: #eef5f4; }
    .sa-contact.active {
        background: #dff3ee;
        box-shadow: inset 0 0 0 1px rgba(14,124,107,0.18);
    }

    .sa-avatar {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        object-fit: cover;
        background: linear-gradient(135deg, #145a8c, #0e7c6b);
        color: #fff;
        display: grid;
        place-items: center;
        font-weight: 700;
        position: relative;
        flex-shrink: 0;
    }

    .sa-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: inherit;
    }

    .sa-online-dot {
        position: absolute;
        right: -2px;
        bottom: -2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #9aa8b0;
        border: 2px solid #fff;
    }

    .sa-online-dot.on { background: var(--online); }

    .sa-contact-meta { min-width: 0; }
    .sa-contact-name {
        font-weight: 700;
        font-size: 0.95rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sa-contact-sub {
        color: var(--muted);
        font-size: 0.78rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }
    .sa-contact-preview {
        color: #70818a;
        font-size: 0.8rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 3px;
    }

    .sa-contact-aside {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 8px;
        align-self: start;
        padding-top: 2px;
    }

    .sa-contact-time {
        font-size: 0.72rem;
        color: #8aa0aa;
        white-space: nowrap;
    }

    .sa-unread {
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: var(--accent);
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        display: grid;
        place-items: center;
    }

    .sa-chat-main {
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
        background: rgba(255,255,255,0.72);
    }

    .sa-chat-empty {
        flex: 1 1 0%;
        min-height: 0;
        display: grid;
        place-items: center;
        text-align: center;
        padding: 32px;
        color: var(--muted);
        overflow: auto;
    }

    .sa-chat-empty.is-hidden { display: none !important; }
    .sa-composer.is-hidden { display: none !important; }
    .sa-chat-header.is-hidden { display: none !important; }

    .sa-chat-empty-card {
        max-width: 360px;
        animation: saFadeUp .45s ease both;
    }

    .sa-chat-empty-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 16px;
        border-radius: 22px;
        display: grid;
        place-items: center;
        background: linear-gradient(145deg, rgba(14,124,107,0.14), rgba(20,90,140,0.14));
        color: var(--accent);
        font-size: 1.6rem;
    }

    .sa-chat-empty h2 {
        font-family: 'Fraunces', serif;
        font-size: 1.6rem;
        color: var(--ink);
        margin: 0 0 8px;
    }

    .sa-chat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--line);
        background: rgba(255,255,255,0.9);
        flex-shrink: 0;
    }

    .sa-chat-header-user {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .sa-chat-header-user h3 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sa-chat-header-user small {
        color: var(--muted);
        font-size: 0.8rem;
    }

    .sa-chat-actions {
        display: flex;
        gap: 6px;
    }

    .sa-icon-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--muted);
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: .18s ease;
    }

    .sa-icon-btn:hover:not(:disabled) {
        color: var(--accent);
        border-color: rgba(14,124,107,0.35);
        background: #eef8f5;
    }

    .sa-icon-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .sa-messages {
        flex: 1 1 0%;
        min-height: 0;
        height: auto;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 22px 20px;
        background:
            linear-gradient(180deg, rgba(243,247,248,0.55), rgba(255,255,255,0.2)),
            repeating-linear-gradient(
                -12deg,
                transparent,
                transparent 18px,
                rgba(15,28,36,0.015) 18px,
                rgba(15,28,36,0.015) 19px
            );
        scrollbar-gutter: stable;
    }

    .sa-messages.is-hidden { display: none !important; }

    .sa-messages-loading,
    .sa-messages-empty {
        min-height: 100%;
        display: grid;
        place-items: center;
        text-align: center;
        padding: 32px;
        color: var(--muted);
    }

    .sa-msg {
        display: flex;
        margin-bottom: 12px;
        flex-shrink: 0;
        animation: saFadeUp .28s ease both;
    }

    .sa-msg.sent { justify-content: flex-end; }
    .sa-msg.recv { justify-content: flex-start; }

    .sa-bubble {
        max-width: min(68%, 520px);
        padding: 11px 14px;
        border-radius: 18px;
        word-break: break-word;
        line-height: 1.45;
        font-size: 0.92rem;
        box-shadow: 0 6px 18px rgba(15,28,36,0.04);
    }

    .sa-msg.sent .sa-bubble {
        background: linear-gradient(145deg, #0e7c6b, #0b6759);
        color: #fff;
        border-bottom-right-radius: 6px;
    }

    .sa-msg.recv .sa-bubble {
        background: #fff;
        color: var(--ink);
        border: 1px solid var(--line);
        border-bottom-left-radius: 6px;
    }

    .sa-msg-time {
        margin-top: 6px;
        font-size: 0.7rem;
        opacity: 0.75;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .sa-msg-file {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 12px;
        background: rgba(255,255,255,0.14);
    }

    .sa-msg.recv .sa-msg-file { background: var(--panel); }
    .sa-msg-file a { color: inherit; text-decoration: underline; }

    .sa-composer {
        border-top: 1px solid var(--line);
        background: rgba(255,255,255,0.94);
        padding: 14px 16px 16px;
        flex-shrink: 0;
        position: relative;
    }

    .sa-attach-preview {
        display: none;
        margin-bottom: 10px;
        padding: 10px 12px;
        border-radius: 14px;
        background: var(--panel);
        border: 1px solid var(--line);
    }

    .sa-attach-preview.show { display: block; }

    .sa-composer-row {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 8px;
        align-items: end;
    }

    .sa-composer textarea {
        width: 100%;
        min-height: 46px;
        max-height: 140px;
        resize: none;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 12px 14px;
        font-family: inherit;
        font-size: 0.92rem;
        outline: none;
        background: #fff;
        transition: border-color .2s, box-shadow .2s;
    }

    .sa-composer textarea:focus {
        border-color: rgba(14,124,107,0.5);
        box-shadow: 0 0 0 4px rgba(14,124,107,0.1);
    }

    .sa-composer textarea:disabled {
        background: #f1f4f5;
        cursor: not-allowed;
    }

    .sa-send-btn {
        height: 46px;
        min-width: 46px;
        border: 0;
        border-radius: 14px;
        padding: 0 16px;
        background: linear-gradient(145deg, #0e7c6b, #0b6759);
        color: #fff;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: transform .15s, opacity .15s;
    }

    .sa-send-btn:hover:not(:disabled) { transform: translateY(-1px); }
    .sa-send-btn:disabled { opacity: 0.45; cursor: not-allowed; transform: none; }

    .sa-empty-contacts {
        text-align: center;
        color: var(--muted);
        padding: 40px 16px;
    }

    @keyframes saFadeUp {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 991px) {
        .sa-chat {
            height: calc(100vh - 120px);
            min-height: 560px;
        }
        .sa-chat-shell {
            grid-template-columns: 1fr;
            grid-template-rows: minmax(180px, 34%) minmax(0, 1fr);
            height: 100%;
        }
        .sa-chat-sidebar {
            max-height: none;
            border-right: 0;
            border-bottom: 1px solid var(--line);
        }
        .sa-chat-main {
            min-height: 0;
            height: 100%;
        }
        .sa-bubble { max-width: 84%; }
    }
</style>

<div class="sa-chat w-full px-2">
    <div class="sa-chat-shell">
        <aside class="sa-chat-sidebar">
            <div class="sa-chat-side-head">
                <h1>Messages</h1>
                <p>Direct messages with your team</p>
                <div class="sa-chat-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchContacts" placeholder="Search people..." autocomplete="off">
                </div>
            </div>

            <script>
                window.pickSuperAdminContact = window.pickSuperAdminContact || function (id) {
                    window.__pendingChatUser = id;
                };
            </script>
            <div class="sa-chat-contacts" id="contactsList">
                @forelse($contacts as $contact)
                    @php
                        $initials = collect(explode(' ', $contact->name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                        $last = $contact->last_message;
                        if (is_object($last)) {
                            $preview = $last->message
                                ? \Illuminate\Support\Str::limit($last->message, 42)
                                : ($last->file_path ? 'Sent an attachment' : 'No messages yet');
                        } elseif (is_string($last) && $last !== '') {
                            $preview = \Illuminate\Support\Str::limit($last, 42);
                        } else {
                            $preview = 'No messages yet';
                        }
                        $avatar = $contact->profile_image
                            ? \App\Support\FilePreview::storageUrl($contact->profile_image)
                            : null;
                    @endphp
                    <button type="button"
                        class="sa-contact"
                        data-id="{{ $contact->id }}"
                        data-name="{{ strtolower($contact->name) }}"
                        data-role="{{ strtolower($chatService->getRoleDisplayName($contact->role)) }}"
                        onclick="window.pickSuperAdminContact({{ (int) $contact->id }})">
                        <div class="sa-avatar">
                            @if($avatar)
                                <img src="{{ $avatar }}" alt="{{ $contact->name }}" onerror="this.remove()">
                            @else
                                {{ $initials }}
                            @endif
                            <span class="sa-online-dot {{ $contact->is_online ? 'on' : '' }}"></span>
                        </div>
                        <div class="sa-contact-meta">
                            <div class="sa-contact-name">{{ $contact->name }}</div>
                            <div class="sa-contact-sub">{{ $chatService->getRoleDisplayName($contact->role) }}</div>
                            <div class="sa-contact-preview">{{ $preview }}</div>
                        </div>
                        <div class="sa-contact-aside">
                            <span class="sa-contact-time">
                                {{ $contact->last_message_time ? \Carbon\Carbon::parse($contact->last_message_time)->diffForHumans(null, true) : '' }}
                            </span>
                            @if(($contact->unread_count ?? 0) > 0)
                                <span class="sa-unread">{{ $contact->unread_count }}</span>
                            @endif
                        </div>
                    </button>
                @empty
                    <div class="sa-empty-contacts">
                        <i class="fas fa-user-friends fa-2x mb-2"></i>
                        <p>No contacts available</p>
                    </div>
                @endforelse
            </div>
        </aside>

        <section class="sa-chat-main">
            <div class="sa-chat-header is-hidden" id="chatHeader">
                <div class="sa-chat-header-user" id="chatUserInfo"></div>
                <div class="sa-chat-actions">
                    <button type="button" class="sa-icon-btn" id="userInfoBtn" title="Contact info" disabled>
                        <i class="fas fa-info"></i>
                    </button>
                    <button type="button" class="sa-icon-btn" id="clearChatBtn" title="Clear conversation" disabled>
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>

            <div class="sa-chat-empty" id="emptyState">
                <div class="sa-chat-empty-card">
                    <div class="sa-chat-empty-icon"><x-icon-message style="font-size:1.8rem;" /></div>
                    <h2>Start a conversation</h2>
                    <p>Pick someone from the list to send a direct message.</p>
                </div>
            </div>

            <div class="sa-messages is-hidden" id="messagesContainer"></div>

            <div class="sa-composer is-hidden" id="composer">
                <div class="sa-attach-preview" id="attachmentPreview"></div>
                <div class="sa-composer-row">
                    <button type="button" class="sa-icon-btn" id="attachFileBtn" title="Attach file" disabled>
                        <i class="fas fa-paperclip"></i>
                    </button>
                    <textarea id="messageInput" rows="1" placeholder="Write a message..." disabled></textarea>
                    <button type="button" class="sa-send-btn" id="sendMessageBtn" disabled>
                        <i class="fas fa-paper-plane"></i>
                        <span>Send</span>
                    </button>
                </div>
                <input type="file" id="fileInput" style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;" tabindex="-1" aria-hidden="true" accept="image/*,image/webp,.pdf,.doc,.docx,.txt">
            </div>
        </section>
    </div>
</div>

<script src="https://js.pusher.com/7.0/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.chat-send-sound')

<script>
window.pickSuperAdminContact = function (contactId) {
    contactId = String(contactId || '');
    if (!contactId) return;
    if (window.chat && typeof window.chat.selectContact === 'function') {
        window.chat.selectContact(contactId);
        return;
    }
    window.__pendingChatUser = contactId;
};

const MESSAGE_ICON = '<i class="fas fa-comment-dots"></i>';
let chat = null;

class ChatSystem {
    constructor() {
        window.chat = this;
        chat = this;
        this.currentUser = @json($chatCurrentUser);
        this.baseUrl = '/superadmin';
        this.selectedContact = null;
        this.pusher = null;
        this.channel = null;
        var rawContacts = @json($chatContacts);
        this.contacts = Array.isArray(rawContacts) ? rawContacts : Object.values(rawContacts || {});
        this.csrfToken = '{{ csrf_token() }}';
        this.pollTimer = null;
        this.isRefreshing = false;
        this.lastMessageSignature = '';
        this._openingId = null;
        this._openingAt = 0;
        this.initialize();
    }

    initialize() {
        this.setupEventListeners();
        this.initializePusher();
        this.startSilentPolling();
        this.openUserFromQuery();
    }

    openUserFromQuery() {
        const userId = new URLSearchParams(window.location.search).get('user');
        if (userId) {
            this.selectContact(userId);
        }
    }

    initializePusher() {
        @if(config('broadcasting.connections.pusher.key') && config('broadcasting.connections.pusher.options.cluster'))
        try {
            this.pusher = new Pusher('{{ config('broadcasting.connections.pusher.key') }}', {
                cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
                authEndpoint: '/broadcasting/auth',
                auth: { headers: { 'X-CSRF-TOKEN': this.csrfToken } }
            });
        } catch (e) {
            console.warn('Pusher init failed', e);
        }
        @endif
    }

    getRoleDisplayName(role) {
        return {
            admin: 'Administrator',
            sub_admin: 'Sub Admin',
            super_admin: 'Super Admin',
            cbma_student: 'CBMA Student',
            instructor_admin: 'Instructor/Dean',
            instructor: 'Instructor',
            guest: 'Guest',
            working: 'Working Student',
            non_working: 'Non-Working Student',
            franchising_admin: 'Franchising Admin'
        }[role] || String(role || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    getProfileImageUrl(contact) {
        if (!contact?.profile_image) return null;
        return this.fileUrl(contact.profile_image);
    }

    fileUrl(path) {
        if (!path) return '';
        if (path.startsWith('http://') || path.startsWith('https://')) return path;
        if (path.startsWith('/media/')) return path;
        if (path.startsWith('/storage/')) return '/media/' + path.slice('/storage/'.length);
        if (path.startsWith('storage/')) return '/media/' + path.slice('storage/'.length);
        if (path.startsWith('media/')) return '/' + path;
        return '/media/' + String(path).replace(/^\/+/, '');
    }

    initials(name = '') {
        return name.split(' ').map(w => w[0] || '').join('').slice(0, 2).toUpperCase() || '?';
    }

    async selectContact(contactId) {
        contactId = String(contactId || '');
        if (!contactId) return;

        const now = Date.now();
        if (this._openingId === contactId && now - this._openingAt < 400) {
            return;
        }
        this._openingId = contactId;
        this._openingAt = now;

        const contact = this.contacts.find(c => String(c.id) === contactId);
        if (!contact) {
            this.showError('Contact not found');
            return;
        }

        this.selectedContact = contact;
        this.selectedContact.role_display = this.getRoleDisplayName(contact.role);
        this.selectedContact.profile_image_url = this.getProfileImageUrl(contact);

        this.updateSelectedContactUI();
        this.lastMessageSignature = '';
        await this.loadMessages();
        this.setupPrivateChannel();
        this.startSilentPolling();
        this.clearUnread(contactId);
    }

    updateSelectedContactUI() {
        document.querySelectorAll('.sa-contact').forEach(el => el.classList.remove('active'));
        document.querySelector(`.sa-contact[data-id="${this.selectedContact.id}"]`)?.classList.add('active');

        document.getElementById('emptyState')?.classList.add('is-hidden');
        document.getElementById('chatHeader')?.classList.remove('is-hidden');
        document.getElementById('messagesContainer')?.classList.remove('is-hidden');
        document.getElementById('composer')?.classList.remove('is-hidden');

        const img = this.selectedContact.profile_image_url;
        document.getElementById('chatUserInfo').innerHTML = `
            <div class="sa-avatar" style="width:44px;height:44px;border-radius:12px;">
                ${img
                    ? `<img src="${img}" alt="" onerror="this.parentElement.textContent='${this.initials(this.selectedContact.name)}'">`
                    : this.initials(this.selectedContact.name)}
                <span class="sa-online-dot ${this.selectedContact.is_online ? 'on' : ''}"></span>
            </div>
            <div style="min-width:0">
                <h3>${this.escapeHtml(this.selectedContact.name)}</h3>
                <small>${this.escapeHtml(this.selectedContact.role_display)} · ${this.selectedContact.is_online ? 'Online' : 'Offline'}</small>
            </div>
        `;

        ['messageInput', 'sendMessageBtn', 'attachFileBtn', 'userInfoBtn', 'clearChatBtn']
            .forEach(id => {
                const el = document.getElementById(id);
                if (el) el.disabled = false;
            });

        document.getElementById('messageInput')?.focus();
    }

    clearUnread(contactId) {
        const item = document.querySelector(`.sa-contact[data-id="${contactId}"] .sa-unread`);
        item?.remove();
        const contact = this.contacts.find(c => c.id == contactId);
        if (contact) contact.unread_count = 0;
    }

    normalizeMessagesPayload(payload) {
        if (!payload) return [];
        if (Array.isArray(payload)) return payload;
        if (Array.isArray(payload.data)) return payload.data;
        if (payload.data && Array.isArray(payload.data.data)) return payload.data.data;
        if (Array.isArray(payload.messages)) return payload.messages;
        return [];
    }

    showMessagesLoading() {
        const container = document.getElementById('messagesContainer');
        if (!container) return;
        container.innerHTML = `
            <div class="sa-messages-loading">
                <div>
                    <i class="fas fa-spinner fa-spin" style="font-size:1.4rem;margin-bottom:10px;"></i>
                    <p>Loading conversation...</p>
                </div>
            </div>`;
    }

    async fetchJson(url, options = {}) {
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': this.csrfToken,
        }, options.headers || {});

        const response = await fetch(url, Object.assign({}, options, {
            headers,
            credentials: 'same-origin',
        }));

        let data = null;
        const text = await response.text();
        try {
            data = text ? JSON.parse(text) : null;
        } catch (e) {
            data = null;
        }

        if (!response.ok) {
            const message = data?.message || data?.error || `Request failed (${response.status})`;
            const error = new Error(message);
            error.status = response.status;
            error.data = data;
            throw error;
        }

        return data;
    }

    async loadMessages() {
        if (!this.selectedContact) return;
        this.showMessagesLoading();
        try {
            const data = await this.fetchJson(`${this.baseUrl}/chat/messages/${this.selectedContact.id}`);
            const list = this.normalizeMessagesPayload(data);
            this.lastMessageSignature = list.map(m => m.id).sort((a, b) => a - b).join(',');
            this.renderMessages(list);
        } catch (error) {
            console.error('Failed to load messages', error);
            const container = document.getElementById('messagesContainer');
            if (container) {
                container.innerHTML = `
                    <div class="sa-messages-empty">
                        <div>
                            <i class="fas fa-exclamation-circle" style="font-size:1.4rem;margin-bottom:10px;"></i>
                            <p>Could not load previous messages.</p>
                            <p style="margin-top:8px;font-size:0.82rem;">${this.escapeHtml(error.message || 'Please try again.')}</p>
                        </div>
                    </div>`;
            }
            this.showError(error.message || 'Failed to load messages');
        }
    }

    renderMessages(messages) {
        const container = document.getElementById('messagesContainer');
        if (!container) return;
        container.innerHTML = '';

        if (!messages.length) {
            container.innerHTML = `
                <div class="sa-messages-empty">
                    <div>
                        ${MESSAGE_ICON}
                        <p>No messages yet. Say hello.</p>
                    </div>
                </div>`;
            return;
        }

        messages
            .slice()
            .sort((a, b) => new Date(a.created_at) - new Date(b.created_at))
            .forEach(message => container.appendChild(this.createMessageElement(message)));

        this.scrollToBottom();
    }

    createMessageElement(message) {
        const isSent = Number(message.sender_id ?? message.sender?.id) === Number(this.currentUser.id);
        const wrapper = document.createElement('div');
        wrapper.className = `sa-msg ${isSent ? 'sent' : 'recv'}`;

        let content = '';
        if (message.file_path) {
            const fileType = this.getFileType(message.file_path);
            const fileUrl = this.fileUrl(message.file_path);

            if (fileType === 'image') {
                content = `
                    <div class="mb-2">
                        <img src="${fileUrl}" alt="Image"
                            style="max-width:260px;max-height:260px;border-radius:12px;cursor:pointer;"
                            onclick="window.open('${fileUrl}','_blank')">
                    </div>
                    ${message.message ? `<div>${this.escapeHtml(message.message)}</div>` : ''}`;
            } else {
                content = `
                    <div class="sa-msg-file">
                        <i class="fas ${this.getFileIcon(fileType)}"></i>
                        <a href="${fileUrl}" download>${this.escapeHtml(message.message || 'Download file')}</a>
                    </div>`;
            }
        } else {
            content = `<div>${this.escapeHtml(message.message || '')}</div>`;
        }

        const time = new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        wrapper.innerHTML = `
            <div class="sa-bubble">
                ${content}
                <div class="sa-msg-time">
                    ${time}
                    ${isSent ? (message.is_read
                        ? '<i class="fas fa-check-double" title="Read"></i>'
                        : '<i class="fas fa-check" title="Sent"></i>') : ''}
                </div>
            </div>`;

        return wrapper;
    }

    async sendMessage() {
        const input = document.getElementById('messageInput');
        const fileInput = document.getElementById('fileInput');
        const message = input?.value.trim() || '';
        const file = fileInput?.files?.[0];

        if ((!message && !file) || !this.selectedContact) return;

        const formData = new FormData();
        formData.append('_token', this.csrfToken);
        formData.append('receiver_id', this.selectedContact.id);
        if (message) formData.append('message', message);
        if (file) formData.append('file', file);

        try {
            const data = await this.fetchJson(`${this.baseUrl}/chat/send`, {
                method: 'POST',
                body: formData,
            });

            if (data.success) {
                if (input) {
                    input.value = '';
                    input.style.height = 'auto';
                }
                this.clearAttachmentPreview();
                this.bumpContactPreview(message || 'Attachment');
                if (typeof playChatSendSound === 'function') playChatSendSound();
                await this.loadMessages();
            }
        } catch (error) {
            const msg = error.data?.error
                || error.data?.message
                || (error.data?.errors ? Object.values(error.data.errors).flat().join(' ') : null)
                || error.message
                || 'Failed to send message';
            this.showError(msg);
        }
    }

    bumpContactPreview(text) {
        const item = document.querySelector(`.sa-contact[data-id="${this.selectedContact.id}"]`);
        if (!item) return;
        const preview = item.querySelector('.sa-contact-preview');
        const time = item.querySelector('.sa-contact-time');
        if (preview) preview.textContent = text.slice(0, 42);
        if (time) time.textContent = 'now';
        item.parentElement.prepend(item);
    }

    addMessageToChat(message) {
        if (!message) return;
        const container = document.getElementById('messagesContainer');
        if (container.querySelector('.sa-messages-empty')) container.innerHTML = '';
        container.appendChild(this.createMessageElement(message));
        this.scrollToBottom();
    }

    setupPrivateChannel() {
        if (!this.pusher || !this.selectedContact) return;
        if (this.channel) this.channel.unsubscribe();

        const ids = [this.currentUser.id, this.selectedContact.id].sort((a, b) => a - b);
        this.channel = this.pusher.subscribe(`private-chat.private.${ids[0]}.${ids[1]}`);
        this.channel.bind('message.sent', (data) => {
            if (data.type === 'private' && data.message) {
                this.addMessageToChat(data.message);
            }
        });
    }

    startSilentPolling() {
        if (this.pollTimer) clearInterval(this.pollTimer);
        this.pollTimer = setInterval(() => {
            if (!this.selectedContact || document.hidden || this.isRefreshing) return;
            this.refreshMessagesSilent();
        }, 4000);
    }

    async refreshMessagesSilent() {
        if (!this.selectedContact) return;
        this.isRefreshing = true;
        try {
            const data = await this.fetchJson(`${this.baseUrl}/chat/messages/${this.selectedContact.id}`);
            const messages = this.normalizeMessagesPayload(data);
            const signature = messages.map(m => m.id).sort((a, b) => a - b).join(',');
            if (signature === this.lastMessageSignature) return;

            const container = document.getElementById('messagesContainer');
            const nearBottom = container
                ? container.scrollHeight - container.scrollTop <= container.clientHeight + 120
                : true;
            const draft = document.getElementById('messageInput')?.value ?? '';

            this.lastMessageSignature = signature;
            this.renderMessages(messages);

            const input = document.getElementById('messageInput');
            if (input && draft) {
                input.value = draft;
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 120) + 'px';
            }
            if (nearBottom) this.scrollToBottom();
        } catch (e) {
            // Keep UI stable during background refresh failures
        } finally {
            this.isRefreshing = false;
        }
    }

    setupEventListeners() {
        document.getElementById('sendMessageBtn')?.addEventListener('click', () => this.sendMessage());

        const input = document.getElementById('messageInput');
        if (input) {
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            input.addEventListener('input', function () {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 140) + 'px';
            });
        }

        document.getElementById('attachFileBtn')?.addEventListener('click', () => {
            document.getElementById('fileInput')?.click();
        });

        document.getElementById('fileInput')?.addEventListener('change', (e) => {
            if (e.target.files[0]) this.previewAttachment(e.target.files[0]);
        });

        document.getElementById('searchContacts')?.addEventListener('input', (e) => {
            this.searchContacts(e.target.value);
        });

        document.getElementById('clearChatBtn')?.addEventListener('click', () => this.clearChat());
        document.getElementById('userInfoBtn')?.addEventListener('click', () => this.showUserInfo());
    }

    previewAttachment(file) {
        const preview = document.getElementById('attachmentPreview');
        preview.classList.add('show');

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.innerHTML = `
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <img src="${e.target.result}" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:10px;">
                            <div><strong>${this.escapeHtml(file.name)}</strong><div style="color:#70818a;font-size:0.78rem;">${this.formatFileSize(file.size)}</div></div>
                        </div>
                        <button type="button" class="sa-icon-btn" onclick="window.chat && window.chat.clearAttachmentPreview()"><i class="fas fa-times"></i></button>
                    </div>`;
            };
            reader.readAsDataURL(file);
        } else {
            preview.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <i class="fas fa-file"></i>
                        <div><strong>${this.escapeHtml(file.name)}</strong><div style="color:#70818a;font-size:0.78rem;">${this.formatFileSize(file.size)}</div></div>
                    </div>
                    <button type="button" class="sa-icon-btn" onclick="window.chat && window.chat.clearAttachmentPreview()"><i class="fas fa-times"></i></button>
                </div>`;
        }
    }

    clearAttachmentPreview() {
        const preview = document.getElementById('attachmentPreview');
        preview.classList.remove('show');
        preview.innerHTML = '';
        document.getElementById('fileInput').value = '';
    }

    searchContacts(term) {
        const q = term.trim().toLowerCase();
        document.querySelectorAll('.sa-contact').forEach(el => {
            const match = !q
                || el.dataset.name.includes(q)
                || (el.dataset.role || '').includes(q);
            el.style.display = match ? '' : 'none';
        });
    }

    clearChat() {
        if (!this.selectedContact) return;

        Swal.fire({
            title: 'Clear conversation?',
            text: 'This permanently deletes messages in this chat.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#b42318',
            confirmButtonText: 'Clear'
        }).then(async (result) => {
            if (!result.isConfirmed) return;

            try {
                const data = await this.fetchJson(`${this.baseUrl}/chat/clear`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        conversation_id: this.selectedContact.id,
                        type: 'private',
                        _token: this.csrfToken,
                    }),
                });

                if (data.success) {
                    this.lastMessageSignature = '';
                    this.showSuccess('Conversation cleared');
                    this.renderMessages([]);
                    this.bumpContactPreview('No messages yet');
                }
            } catch (e) {
                this.showError('Failed to clear chat');
            }
        });
    }

    showUserInfo() {
        if (!this.selectedContact) return;
        Swal.fire({
            title: this.selectedContact.name,
            html: `
                <div style="text-align:left;line-height:1.8">
                    <div><strong>Role:</strong> ${this.escapeHtml(this.selectedContact.role_display)}</div>
                    <div><strong>Email:</strong> ${this.escapeHtml(this.selectedContact.email || 'N/A')}</div>
                    <div><strong>Status:</strong> ${this.selectedContact.is_online ? 'Online' : 'Offline'}</div>
                </div>`,
            confirmButtonText: 'Close'
        });
    }

    scrollToBottom() {
        const el = document.getElementById('messagesContainer');
        if (!el) return;
        requestAnimationFrame(() => {
            el.scrollTop = el.scrollHeight;
        });
    }

    getFileType(path) {
        const ext = (path.split('.').pop() || '').toLowerCase();
        if (['jpg','jpeg','png','gif','webp','bmp'].includes(ext)) return 'image';
        if (ext === 'pdf') return 'pdf';
        if (['doc','docx'].includes(ext)) return 'document';
        return 'file';
    }

    getFileIcon(type) {
        return { image: 'fa-image', pdf: 'fa-file-pdf', document: 'fa-file-word', file: 'fa-file' }[type] || 'fa-file';
    }

    formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    showError(message) {
        if (window.Swal) {
            Swal.fire({ icon: 'error', title: 'Oops', text: message, timer: 2800, showConfirmButton: false });
        } else {
            console.error(message);
        }
    }

    showSuccess(message) {
        if (window.Swal) {
            Swal.fire({ icon: 'success', title: message, timer: 1800, showConfirmButton: false });
        }
    }
}

function bootSuperAdminChat() {
    if (window.chat) {
        return;
    }
    try {
        chat = new ChatSystem();
        window.chat = chat;
        if (window.__pendingChatUser) {
            chat.selectContact(window.__pendingChatUser);
            window.__pendingChatUser = null;
        }
    } catch (error) {
        console.error('Super Admin chat failed to start', error);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootSuperAdminChat);
} else {
    bootSuperAdminChat();
}
</script>
</x-layouts.app>
