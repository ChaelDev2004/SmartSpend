<x-layouts.app>
@php
    $chatService = app(\App\Services\ChatService::class);
    $authUser = Auth::user();
    $defaultAvatar = \App\Models\User::defaultAvatarUrl();
    $chatCurrentUser = [
        'id' => $authUser->id,
        'name' => $authUser->name,
        'email' => $authUser->email,
        'role' => $authUser->role,
        'profile_image' => $authUser->avatar_url,
    ];
    $canCreateGroup = \App\Services\ChatService::canCreateGroup($authUser);
    $chatContacts = $contacts->map(function ($contact) use ($defaultAvatar) {
        $avatar = null;
        if (! empty($contact->profile_image) && \App\Support\FilePreview::exists($contact->profile_image)) {
            $avatar = \App\Support\FilePreview::storageUrl($contact->profile_image);
        }

        return [
            'id' => (int) $contact->id,
            'name' => $contact->name,
            'email' => $contact->email,
            'role' => $contact->role,
            'profile_image' => $avatar ?: $defaultAvatar,
            'is_online' => (bool) $contact->is_online,
            'unread_count' => (int) ($contact->unread_count ?? 0),
        ];
    })->values()->all();
    $chatGroups = collect($groups ?? [])->map(function ($group) {
        return [
            'id' => (int) $group->id,
            'name' => $group->name,
            'description' => $group->description,
            'members_count' => (int) ($group->members_count ?? $group->members->count()),
            'unread_count' => (int) ($group->unread_count ?? 0),
            'last_message' => $group->last_message,
        ];
    })->values()->all();
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700&amp;display=swap">
<style>

    /* Shared tokens — modal sits outside .sa-chat in the DOM */
    .sa-chat,
    .sa-modal {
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
    }

    .sa-chat {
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

    .sa-chat-side-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 14px;
    }

    .sa-chat-side-btn {
        border: 1px solid var(--line);
        background: #fff;
        color: var(--ink);
        border-radius: 999px;
        padding: 8px 12px;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .sa-chat-side-btn.primary {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .sa-chat-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        margin-top: 14px;
        padding: 4px;
        background: #e8eef1;
        border-radius: 12px;
    }

    .sa-chat-tab {
        border: 0;
        background: transparent;
        border-radius: 10px;
        padding: 8px 10px;
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--muted);
        cursor: pointer;
    }

    .sa-chat-tab.active {
        background: #fff;
        color: var(--accent);
        box-shadow: 0 1px 4px rgba(15,28,36,.08);
    }

    .sa-group {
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
    }

    .sa-group:hover { background: #eef5f4; }
    .sa-group.active {
        background: #dff3ee;
        box-shadow: inset 0 0 0 1px rgba(14,124,107,0.18);
    }

    .sa-group-avatar {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        font-weight: 700;
        color: #fff;
        background: linear-gradient(135deg, #145a8c, #0e7c6b);
    }

    .sa-modal {
        position: fixed;
        inset: 0;
        z-index: 1080;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 28, 36, .45);
        font-family: 'Manrope', sans-serif;
        color: var(--ink);
        box-sizing: border-box;
    }

    .sa-modal.open { display: flex; }

    .sa-modal-card {
        width: min(640px, 100%);
        max-height: min(90vh, 820px);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 24px 60px rgba(15,28,36,.22);
    }

    .sa-modal-head,
    .sa-modal-foot {
        flex-shrink: 0;
        padding: 14px 18px;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #fff;
    }

    .sa-modal-foot {
        border-bottom: 0;
        border-top: 1px solid var(--line);
        justify-content: flex-end;
        background: #f7fafb;
    }

    .sa-modal-head h3 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
    }

    .sa-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        padding: 16px 18px;
        overflow-x: hidden;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    .sa-field { margin-bottom: 14px; }
    .sa-field:last-child { margin-bottom: 0; }
    .sa-field label {
        display: block;
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }
    .sa-field input,
    .sa-field textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 10px 12px;
        font: inherit;
        background: #f7fafb;
        color: var(--ink);
    }
    .sa-field input:focus,
    .sa-field textarea:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(14, 124, 107, 0.12);
        background: #fff;
    }
    .sa-check-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .sa-check {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 8px 10px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: #f8fbfa;
        font-size: 0.84rem;
        cursor: pointer;
        min-width: 0;
    }
    .sa-check input {
        flex-shrink: 0;
        margin-top: 2px;
        accent-color: var(--accent);
        width: 16px;
        height: 16px;
    }
    .sa-check span {
        min-width: 0;
        line-height: 1.35;
    }
    .sa-member-toolbar {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        flex-wrap: wrap;
    }
    .sa-member-toolbar .sa-link-btn {
        border: 0;
        background: none;
        color: var(--accent);
        font-weight: 700;
        font-size: 0.82rem;
        padding: 4px 2px;
        cursor: pointer;
    }
    .sa-member-toolbar .sa-link-btn:hover {
        text-decoration: underline;
    }
    .sa-member-toolbar #memberSearch {
        flex: 1 1 160px;
        min-width: 140px;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 8px 10px;
        background: #fff;
        font: inherit;
    }
    .sa-member-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        max-height: none;
        overflow: visible;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 10px;
        background: #f8fbfa;
    }
    .sa-member-list .member-row {
        margin: 0;
    }
    .sa-member-list .sa-check strong {
        display: block;
        font-size: 13px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .sa-member-list .sa-check small {
        display: block;
        color: #70818a;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .sa-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--ink);
        border-radius: 10px;
        padding: 9px 14px;
        font-weight: 700;
        font-size: 0.84rem;
        cursor: pointer;
        white-space: nowrap;
    }
    .sa-btn.primary {
        background: #0e7c6b;
        border-color: #0e7c6b;
        color: #fff;
    }
    .sa-btn.primary:hover {
        background: #0b5f52;
        border-color: #0b5f52;
    }
    @media (max-width: 560px) {
        .sa-check-grid,
        .sa-member-list {
            grid-template-columns: 1fr;
        }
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
        z-index: 2;
        color: #8aa0aa;
        font-size: 0.85rem;
        pointer-events: none;
        line-height: 1;
    }

    .sa-chat-search input {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid var(--line);
        background: var(--panel);
        border-radius: 999px;
        padding: 11px 14px 11px 2.75rem;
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
    .sa-chat-contacts.is-hidden { display: none !important; }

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
                <p>Direct messages and group chats for all users</p>
                @if($canCreateGroup)
                <div class="sa-chat-side-actions">
                    <button type="button" class="sa-chat-side-btn primary" id="openNewGroupBtn">
                        <i class="fas fa-users"></i> New Group
                    </button>
                </div>
                @endif
                <div class="sa-chat-tabs" role="tablist">
                    <button type="button" class="sa-chat-tab active" data-tab="private" id="tabPrivate">People</button>
                    <button type="button" class="sa-chat-tab" data-tab="groups" id="tabGroups">Groups</button>
                </div>
                <div class="sa-chat-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchContacts" placeholder="Search people or groups..." autocomplete="off">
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
                        $avatar = (! empty($contact->profile_image) && \App\Support\FilePreview::exists($contact->profile_image))
                            ? \App\Support\FilePreview::storageUrl($contact->profile_image)
                            : $defaultAvatar;
                    @endphp
                    <button type="button"
                        class="sa-contact"
                        data-id="{{ $contact->id }}"
                        data-name="{{ strtolower($contact->name) }}"
                        data-role="{{ strtolower($chatService->getRoleDisplayName($contact->role)) }}"
                        onclick="window.pickSuperAdminContact({{ (int) $contact->id }})">
                        <div class="sa-avatar">
                            <img src="{{ $avatar }}" alt="{{ $contact->name }}" onerror="this.onerror=null;this.src='{{ $defaultAvatar }}';">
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

            <div class="sa-chat-contacts is-hidden" id="groupsList">
                @forelse(($groups ?? collect()) as $group)
                    @php
                        $gInitials = collect(explode(' ', $group->name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                        $memberCount = $group->members_count ?? $group->members->count();
                    @endphp
                    <button type="button"
                        class="sa-group"
                        data-id="{{ $group->id }}"
                        data-name="{{ strtolower($group->name) }}"
                        onclick="window.chat && window.chat.selectGroup({{ (int) $group->id }})">
                        <div class="sa-group-avatar">{{ $gInitials }}</div>
                        <div class="sa-contact-meta">
                            <div class="sa-contact-name">{{ $group->name }}</div>
                            <div class="sa-contact-sub">{{ $memberCount }} members</div>
                            <div class="sa-contact-preview">{{ $group->last_message ? \Illuminate\Support\Str::limit($group->last_message, 42) : 'No messages yet' }}</div>
                        </div>
                        <div class="sa-contact-aside">
                            @if(($group->unread_count ?? 0) > 0)
                                <span class="sa-unread">{{ $group->unread_count }}</span>
                            @endif
                        </div>
                    </button>
                @empty
                    <div class="sa-empty-contacts">
                        <i class="fas fa-users fa-2x mb-2"></i>
                        <p>No groups yet</p>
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
                    <p>Message anyone, or create a group chat with all users.</p>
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

@if($canCreateGroup)
<div class="sa-modal" id="newGroupModal" aria-hidden="true">
    <div class="sa-modal-card" role="dialog" aria-modal="true" aria-labelledby="newGroupTitle">
        <div class="sa-modal-head">
            <h3 id="newGroupTitle"><i class="fas fa-users me-2" style="color:#0e7c6b;"></i>Create group chat</h3>
            <button type="button" class="sa-icon-btn" id="closeNewGroupBtn" aria-label="Close">&times;</button>
        </div>
        <div class="sa-modal-body">
            <form id="createGroupForm" onsubmit="return false;">
                <div class="sa-field">
                    <label for="groupName">Group name *</label>
                    <input type="text" id="groupName" required maxlength="255" placeholder="e.g. All Staff Announcements">
                </div>
                <div class="sa-field">
                    <label for="groupDescription">Description</label>
                    <textarea id="groupDescription" rows="2" maxlength="500" placeholder="Optional description"></textarea>
                </div>
                <div class="sa-field">
                    <label>Allowed roles</label>
                    <div class="sa-check-grid">
                        @foreach(\App\Services\ChatService::ALL_ROLES as $role)
                        <label class="sa-check">
                            <input type="checkbox" value="{{ $role }}" name="allowed_roles[]" checked>
                            <span>{{ \App\Services\ChatService::getRoleDisplayName($role) }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="sa-field">
                    <label>Add members *</label>
                    <div class="sa-member-toolbar">
                        <button type="button" class="sa-link-btn" id="selectAllMembers">Select all</button>
                        <button type="button" class="sa-link-btn" id="deselectAllMembers">Clear</button>
                        <input type="text" id="memberSearch" placeholder="Filter members..." autocomplete="off">
                    </div>
                    <div id="availableMembers" class="sa-member-list">
                        @forelse($contacts as $contact)
                        <label class="sa-check member-row" data-name="{{ strtolower($contact->name) }}" data-role="{{ strtolower($chatService->getRoleDisplayName($contact->role)) }}">
                            <input type="checkbox" class="member-checkbox" value="{{ $contact->id }}">
                            <span>
                                <strong>{{ $contact->name }}</strong>
                                <small>{{ $chatService->getRoleDisplayName($contact->role) }}</small>
                            </span>
                        </label>
                        @empty
                        <div style="grid-column:1/-1;color:#70818a;padding:12px;text-align:center;">No users available</div>
                        @endforelse
                    </div>
                </div>
            </form>
        </div>
        <div class="sa-modal-foot">
            <button type="button" class="sa-btn" id="cancelNewGroupBtn">Cancel</button>
            <button type="button" class="sa-btn primary" id="createGroupBtn">
                <i class="fas fa-plus-circle"></i> Create group
            </button>
        </div>
    </div>
</div>
@endif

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
        this.selectedGroup = null;
        this.activeTab = 'private';
        this.pusher = null;
        this.channel = null;
        var rawContacts = @json($chatContacts);
        this.contacts = Array.isArray(rawContacts) ? rawContacts : Object.values(rawContacts || {});
        var rawGroups = @json($chatGroups);
        this.groups = Array.isArray(rawGroups) ? rawGroups : Object.values(rawGroups || {});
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
            dean: 'Dean',
            sub_admin: 'Sub Admin',
            super_admin: 'Super Admin',
            cbma_student: 'CBMA Student',
            instructor_admin: 'Instructor',
            instructor: 'Instructor',
            guest: 'Guest',
            working: 'Working Student',
            non_working: 'Non-Working Student',
            business: 'Business'
        }[role] || String(role || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    getProfileImageUrl(contact) {
        if (!contact?.profile_image) return @json($defaultAvatar);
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
        if (this._openingId === 'u:' + contactId && now - this._openingAt < 400) {
            return;
        }
        this._openingId = 'u:' + contactId;
        this._openingAt = now;

        const contact = this.contacts.find(c => String(c.id) === contactId);
        if (!contact) {
            this.showError('Contact not found');
            return;
        }

        this.selectedGroup = null;
        this.selectedContact = contact;
        this.selectedContact.role_display = this.getRoleDisplayName(contact.role);
        this.selectedContact.profile_image_url = this.getProfileImageUrl(contact);
        this.switchTab('private');

        this.updateSelectedContactUI();
        this.lastMessageSignature = '';
        await this.loadMessages();
        this.setupPrivateChannel();
        this.startSilentPolling();
        this.clearUnread(contactId);
    }

    async selectGroup(groupId) {
        groupId = String(groupId || '');
        if (!groupId) return;

        const now = Date.now();
        if (this._openingId === 'g:' + groupId && now - this._openingAt < 400) {
            return;
        }
        this._openingId = 'g:' + groupId;
        this._openingAt = now;

        const group = this.groups.find(g => String(g.id) === groupId);
        if (!group) {
            this.showError('Group not found');
            return;
        }

        this.selectedContact = null;
        this.selectedGroup = group;
        this.switchTab('groups');
        this.updateSelectedGroupUI();
        this.lastMessageSignature = '';
        await this.loadMessages();
        this.setupGroupChannel();
        this.startSilentPolling();
        document.querySelector(`.sa-group[data-id="${groupId}"] .sa-unread`)?.remove();
    }

    switchTab(tabName) {
        this.activeTab = tabName;
        document.querySelectorAll('.sa-chat-tab').forEach(tab => {
            tab.classList.toggle('active', tab.dataset.tab === tabName);
        });
        document.getElementById('contactsList')?.classList.toggle('is-hidden', tabName !== 'private');
        document.getElementById('groupsList')?.classList.toggle('is-hidden', tabName !== 'groups');
        const search = document.getElementById('searchContacts');
        if (search) {
            search.placeholder = tabName === 'groups' ? 'Search groups...' : 'Search people...';
        }
    }

    updateSelectedContactUI() {
        document.querySelectorAll('.sa-contact, .sa-group').forEach(el => el.classList.remove('active'));
        document.querySelector(`.sa-contact[data-id="${this.selectedContact.id}"]`)?.classList.add('active');

        document.getElementById('emptyState')?.classList.add('is-hidden');
        document.getElementById('chatHeader')?.classList.remove('is-hidden');
        document.getElementById('messagesContainer')?.classList.remove('is-hidden');
        document.getElementById('composer')?.classList.remove('is-hidden');

        const img = this.selectedContact.profile_image_url || @json($defaultAvatar);
        document.getElementById('chatUserInfo').innerHTML = `
            <div class="sa-avatar" style="width:44px;height:44px;border-radius:12px;">
                <img src="${img}" alt="" onerror="this.onerror=null;this.src='${@json($defaultAvatar)}'">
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

    updateSelectedGroupUI() {
        document.querySelectorAll('.sa-contact, .sa-group').forEach(el => el.classList.remove('active'));
        document.querySelector(`.sa-group[data-id="${this.selectedGroup.id}"]`)?.classList.add('active');

        document.getElementById('emptyState')?.classList.add('is-hidden');
        document.getElementById('chatHeader')?.classList.remove('is-hidden');
        document.getElementById('messagesContainer')?.classList.remove('is-hidden');
        document.getElementById('composer')?.classList.remove('is-hidden');

        document.getElementById('chatUserInfo').innerHTML = `
            <div class="sa-group-avatar" style="width:44px;height:44px;border-radius:12px;">${this.initials(this.selectedGroup.name)}</div>
            <div style="min-width:0">
                <h3>${this.escapeHtml(this.selectedGroup.name)}</h3>
                <small>${Number(this.selectedGroup.members_count || 0)} members · Group chat</small>
            </div>
        `;

        ['messageInput', 'sendMessageBtn', 'attachFileBtn', 'userInfoBtn']
            .forEach(id => {
                const el = document.getElementById(id);
                if (el) el.disabled = false;
            });
        const clearBtn = document.getElementById('clearChatBtn');
        if (clearBtn) clearBtn.disabled = true;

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
        if (!this.selectedContact && !this.selectedGroup) return;
        this.showMessagesLoading();
        try {
            const url = this.selectedGroup
                ? `${this.baseUrl}/chat/groups/${this.selectedGroup.id}/messages`
                : `${this.baseUrl}/chat/messages/${this.selectedContact.id}`;
            const data = await this.fetchJson(url);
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
        if (message.type === 'system') {
            content = `<div style="font-style:italic;opacity:.85;">${this.escapeHtml(message.message || '')}</div>`;
        } else if (message.file_path) {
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
        const senderLabel = (!isSent && this.selectedGroup && message.sender?.name)
            ? `<div style="font-size:0.72rem;font-weight:700;margin-bottom:4px;opacity:.8;">${this.escapeHtml(message.sender.name)}</div>`
            : '';

        wrapper.innerHTML = `
            <div class="sa-bubble">
                ${senderLabel}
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

        if ((!message && !file) || (!this.selectedContact && !this.selectedGroup)) return;

        const formData = new FormData();
        formData.append('_token', this.csrfToken);
        if (this.selectedGroup) {
            formData.append('group_id', this.selectedGroup.id);
        } else {
            formData.append('receiver_id', this.selectedContact.id);
        }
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
        const item = this.selectedGroup
            ? document.querySelector(`.sa-group[data-id="${this.selectedGroup.id}"]`)
            : document.querySelector(`.sa-contact[data-id="${this.selectedContact.id}"]`);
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

    setupGroupChannel() {
        if (!this.pusher || !this.selectedGroup) return;
        if (this.channel) this.channel.unsubscribe();

        this.channel = this.pusher.subscribe(`private-chat.group.${this.selectedGroup.id}`);
        this.channel.bind('message.sent', (data) => {
            if (data.message) {
                this.addMessageToChat(data.message);
            }
        });
    }

    startSilentPolling() {
        if (this.pollTimer) clearInterval(this.pollTimer);
        this.pollTimer = setInterval(() => {
            if ((!this.selectedContact && !this.selectedGroup) || document.hidden || this.isRefreshing) return;
            this.refreshMessagesSilent();
        }, 4000);
    }

    async refreshMessagesSilent() {
        if (!this.selectedContact && !this.selectedGroup) return;
        this.isRefreshing = true;
        try {
            const url = this.selectedGroup
                ? `${this.baseUrl}/chat/groups/${this.selectedGroup.id}/messages`
                : `${this.baseUrl}/chat/messages/${this.selectedContact.id}`;
            const data = await this.fetchJson(url);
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

    openNewGroupModal() {
        document.getElementById('newGroupModal')?.classList.add('open');
        document.getElementById('newGroupModal')?.setAttribute('aria-hidden', 'false');
    }

    closeNewGroupModal() {
        document.getElementById('newGroupModal')?.classList.remove('open');
        document.getElementById('newGroupModal')?.setAttribute('aria-hidden', 'true');
    }

    async createGroup() {
        const groupName = document.getElementById('groupName')?.value.trim() || '';
        if (!groupName) {
            this.showError('Please enter a group name');
            return;
        }

        const selectedMembers = Array.from(document.querySelectorAll('#availableMembers .member-checkbox:checked'))
            .map(cb => Number(cb.value))
            .filter(Boolean);

        if (!selectedMembers.length) {
            this.showError('Please select at least one member');
            return;
        }

        const allowedRoles = Array.from(document.querySelectorAll('input[name="allowed_roles[]"]:checked'))
            .map(cb => cb.value);

        const createBtn = document.getElementById('createGroupBtn');
        if (createBtn) {
            createBtn.disabled = true;
            createBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
        }

        try {
            const data = await this.fetchJson(`${this.baseUrl}/chat/groups/create`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name: groupName,
                    description: document.getElementById('groupDescription')?.value || '',
                    allowed_roles: allowedRoles,
                    members: selectedMembers,
                    _token: this.csrfToken,
                }),
            });

            if (data.success) {
                this.closeNewGroupModal();
                this.showSuccess('Group created successfully');
                setTimeout(() => window.location.reload(), 900);
            } else {
                this.showError(data.error || data.message || 'Failed to create group');
            }
        } catch (error) {
            const msg = error.data?.error
                || error.data?.message
                || (error.data?.errors ? Object.values(error.data.errors).flat().join(' ') : null)
                || error.message
                || 'Failed to create group';
            this.showError(msg);
        } finally {
            if (createBtn) {
                createBtn.disabled = false;
                createBtn.innerHTML = '<i class="fas fa-plus-circle"></i> Create group';
            }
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

        document.querySelectorAll('.sa-chat-tab').forEach(tab => {
            tab.addEventListener('click', () => this.switchTab(tab.dataset.tab));
        });

        document.getElementById('openNewGroupBtn')?.addEventListener('click', () => this.openNewGroupModal());
        document.getElementById('closeNewGroupBtn')?.addEventListener('click', () => this.closeNewGroupModal());
        document.getElementById('cancelNewGroupBtn')?.addEventListener('click', () => this.closeNewGroupModal());
        document.getElementById('createGroupBtn')?.addEventListener('click', () => this.createGroup());
        document.getElementById('selectAllMembers')?.addEventListener('click', () => {
            document.querySelectorAll('#availableMembers .member-row:not([style*="display: none"]) .member-checkbox')
                .forEach(cb => { cb.checked = true; });
        });
        document.getElementById('deselectAllMembers')?.addEventListener('click', () => {
            document.querySelectorAll('#availableMembers .member-checkbox').forEach(cb => { cb.checked = false; });
        });
        document.getElementById('memberSearch')?.addEventListener('input', (e) => {
            const q = e.target.value.trim().toLowerCase();
            document.querySelectorAll('#availableMembers .member-row').forEach(row => {
                const match = !q
                    || (row.dataset.name || '').includes(q)
                    || (row.dataset.role || '').includes(q);
                row.style.display = match ? '' : 'none';
            });
        });
        document.getElementById('newGroupModal')?.addEventListener('click', (e) => {
            if (e.target.id === 'newGroupModal') this.closeNewGroupModal();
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
        const selector = this.activeTab === 'groups' ? '.sa-group' : '.sa-contact';
        document.querySelectorAll(selector).forEach(el => {
            const match = !q
                || (el.dataset.name || '').includes(q)
                || (el.dataset.role || '').includes(q);
            el.style.display = match ? '' : 'none';
        });
    }

    clearChat() {
        if (!this.selectedContact || this.selectedGroup) return;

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
        if (this.selectedGroup) {
            Swal.fire({
                title: this.selectedGroup.name,
                html: `
                    <div style="text-align:left;line-height:1.8">
                        <div><strong>Members:</strong> ${Number(this.selectedGroup.members_count || 0)}</div>
                        <div><strong>Description:</strong> ${this.escapeHtml(this.selectedGroup.description || 'None')}</div>
                    </div>`,
                confirmButtonText: 'Close'
            });
            return;
        }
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
