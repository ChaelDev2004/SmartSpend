{{-- resources/views/working/chat.blade.php --}}
@php
    $chatLayout = $chatLayout ?? 'layouts.working';
    $chatApiBase = $chatApiBase ?? '/working/chat';
@endphp
@extends($chatLayout)

@section('title', 'Chat')

@section('breadcrumb')
    @if(in_array(($chatLayout ?? 'layouts.working'), ['layouts.nonworking', 'layouts.student'], true))
        <li class="breadcrumb-item active" aria-current="page">Chat</li>
    @else
        <span class="sep">/</span>
        <span class="current">Chat</span>
    @endif
@endsection

@section('page-title', 'Messages')
@section('page-description', 'Direct conversations and group chats with everyone you are allowed to reach.')

@section('content')
<style>
    /* ==========================================================
       working/chat — every rule scoped behind .wch-
    ========================================================== */
    .wch-shell {
        --ink: #0d0f1a;
        --white: #ffffff;
        --surface: #f4f5f8;
        --surface-2: #eceef3;
        --accent: #667eea;
        --text-primary: #0d0f1a;
        --text-secondary: #5a5f7a;
        --text-muted: #9295a8;
        --border: rgba(13,15,26,0.08);
        --border-strong: rgba(13,15,26,0.15);
        --radius-sm: 8px;
        --radius-lg: 20px;
        --radius-pill: 999px;
        --shadow-md: 0 8px 24px rgba(13,15,26,0.10);
        --shadow-lg: 0 16px 48px rgba(13,15,26,0.13);
        --ease: cubic-bezier(0.23, 1, 0.32, 1);
        display: grid;
        grid-template-columns: 1fr;
        height: clamp(520px, calc(100vh - 280px), 780px);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        background: var(--white);
        overflow: hidden;
        min-width: 0;
    }

    /* ── Conversation list pane ───────────────────────────── */
    .wch-list-pane {
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
        background: var(--surface);
        border-right: 1px solid var(--border);
    }

    .wch-pane-head {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 1.1rem 1.15rem 0.85rem;
    }

    .wch-pane-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        letter-spacing: -0.4px;
        color: var(--ink);
        margin: 0;
    }

    .wch-total {
        flex-shrink: 0;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: var(--radius-pill);
        background: var(--accent);
        color: var(--white);
    }

    .wch-search {
        flex-shrink: 0;
        padding: 0 1.15rem 0.85rem;
    }

    .wch-search-field { position: relative; }

    .wch-search input {
        width: 100%;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.85rem;
        color: var(--text-primary);
        padding: 0.55rem 0.9rem 0.55rem 2.3rem;
        border: 1.5px solid transparent;
        border-radius: var(--radius-pill);
        background: var(--white);
        outline: none;
        transition: border-color 0.2s var(--ease);
    }

    .wch-search input::placeholder { color: var(--text-muted); }
    .wch-search input:focus { border-color: var(--ink); }

    .wch-search i {
        position: absolute;
        left: 0.85rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.8rem;
        color: var(--text-muted);
        pointer-events: none;
    }

    .wch-list-scroll {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 0 0.6rem 0.6rem;
        scrollbar-gutter: stable;
    }

    .wch-group-label {
        display: block;
        padding: 0.75rem 0.75rem 0.4rem;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .wch-list { list-style: none; margin: 0 0 0.5rem; padding: 0; }

    .wch-item {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 0.7rem;
        padding: 0.55rem 0.7rem;
        border: none;
        border-radius: var(--radius-md);
        background: transparent;
        text-align: left;
        cursor: pointer;
        color: inherit;
        font-family: 'DM Sans', sans-serif;
        transition: background 0.15s var(--ease);
        min-width: 0;
    }

    .wch-item:hover { background: var(--surface-2); }
    .wch-item:focus-visible { outline: 2px solid var(--accent); outline-offset: -2px; }
    .wch-item.is-active { background: var(--white); box-shadow: var(--shadow-xs); }
    .wch-item.is-unread .wch-item-name { font-weight: 700; }

    /* ── Avatars ──────────────────────────────────────────── */
    .wch-avatar {
        position: relative;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: visible;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.78rem;
        background: linear-gradient(135deg, var(--accent-3), var(--accent-2));
        color: var(--ink);
    }

    .wch-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .wch-avatar.is-group { background: linear-gradient(135deg, var(--ink), var(--ink-soft)); color: var(--white); }

    .wch-dot {
        position: absolute;
        right: -1px;
        bottom: -1px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #cbd0dd;
        border: 2px solid var(--surface);
    }

    .wch-dot.is-online { background: #2ecc71; }
    .wch-item.is-active .wch-dot { border-color: var(--white); }
    .wch-thread-head .wch-dot { border-color: var(--white); }

    .wch-item-body { flex: 1; min-width: 0; }

    .wch-item-name {
        display: block;
        font-size: 0.87rem;
        font-weight: 600;
        color: var(--ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wch-item-meta {
        display: block;
        font-size: 0.74rem;
        color: var(--text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wch-badge {
        flex-shrink: 0;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: var(--radius-pill);
        background: var(--accent);
        color: var(--white);
        font-size: 0.68rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .wch-list-empty {
        padding: 1rem 0.85rem 1.25rem;
        font-size: 0.8rem;
        color: var(--text-muted);
        line-height: 1.6;
    }

    /* ── Thread pane ──────────────────────────────────────── */
    .wch-thread-pane {
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        height: 100%;
        overflow: hidden;
        background: var(--white);
    }

    .wch-thread-head {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.8rem 1.15rem;
        border-bottom: 1px solid var(--border);
        background: var(--white);
        min-width: 0;
    }

    .wch-back {
        display: none;
        flex-shrink: 0;
        width: 34px;
        height: 34px;
        align-items: center;
        justify-content: center;
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-sm);
        background: var(--white);
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s var(--ease);
    }

    .wch-back:hover { border-color: var(--ink); color: var(--ink); }

    .wch-thread-title {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex: 1;
        min-width: 0;
    }

    .wch-head-text {
        min-width: 0;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.98rem;
        letter-spacing: -0.3px;
        color: var(--ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wch-head-sub {
        display: block;
        font-family: 'DM Sans', sans-serif;
        font-weight: 400;
        font-size: 0.75rem;
        letter-spacing: 0;
        color: var(--text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* ── Messages ─────────────────────────────────────────── */
    .wch-messages {
        flex: 1 1 0%;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 1.25rem;
        background:
            radial-gradient(circle at 12% 8%, rgba(255,85,51,0.04) 0%, transparent 45%),
            radial-gradient(circle at 88% 92%, rgba(0,195,163,0.04) 0%, transparent 45%),
            var(--surface);
    }

    .wch-daysep {
        align-self: center;
        margin: 0.9rem 0 0.5rem;
        padding: 3px 12px;
        border-radius: var(--radius-pill);
        background: rgba(13,15,26,0.06);
        font-size: 0.7rem;
        font-weight: 600;
        color: var(--text-secondary);
    }

    .wch-msg {
        display: flex;
        align-items: flex-end;
        gap: 0.55rem;
        max-width: 78%;
        margin-top: 0.65rem;
    }

    .wch-msg.is-grouped { margin-top: 0.15rem; }
    .wch-msg.received { align-self: flex-start; }
    .wch-msg.sent { align-self: flex-end; flex-direction: row-reverse; }

    .wch-msg-avatar {
        width: 30px;
        height: 30px;
        flex-shrink: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.64rem;
        background: var(--surface-2);
        color: var(--text-secondary);
    }

    .wch-msg-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .wch-msg.sent .wch-msg-avatar { background: var(--ink); color: var(--white); }
    .wch-msg.is-grouped .wch-msg-avatar { visibility: hidden; }

    .wch-msg-body {
        min-width: 0;
        padding: 0.55rem 0.9rem 0.45rem;
        border-radius: var(--radius-md);
        background: var(--white);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-xs);
    }

    .wch-msg.received .wch-msg-body { border-bottom-left-radius: var(--radius-sm); }

    .wch-msg.sent .wch-msg-body {
        background: var(--ink);
        border-color: var(--ink);
        border-bottom-right-radius: var(--radius-sm);
    }

    .wch-msg-name {
        display: block;
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--accent);
        margin-bottom: 0.15rem;
        overflow-wrap: anywhere;
    }

    .wch-msg.sent .wch-msg-name { color: rgba(255,255,255,0.7); }

    .wch-msg-text {
        margin: 0;
        font-size: 0.88rem;
        line-height: 1.55;
        color: var(--text-primary);
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .wch-msg.sent .wch-msg-text { color: var(--white); }

    .wch-msg-image {
        display: block;
        max-width: min(240px, 70vw);
        max-height: 240px;
        width: auto;
        height: auto;
        border-radius: 12px;
        margin: 0 0 6px;
        cursor: pointer;
        object-fit: cover;
    }

    .wch-msg-file {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        color: inherit;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        margin-bottom: 4px;
    }

    .wch-msg.sent .wch-msg-file { color: var(--white); }

    .wch-msg-time {
        display: block;
        margin-top: 0.15rem;
        font-size: 0.66rem;
        color: var(--text-muted);
        text-align: right;
    }

    .wch-msg.sent .wch-msg-time { color: rgba(255,255,255,0.6); }

    /* ── Empty state ──────────────────────────────────────── */
    .wch-empty {
        margin: auto;
        text-align: center;
        padding: 1.5rem;
        max-width: 24rem;
    }

    .wch-empty-icon {
        width: 62px;
        height: 62px;
        margin: 0 auto 1rem;
        border-radius: 50%;
        background: var(--surface-2);
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }

    .wch-empty-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        color: var(--ink);
        margin: 0 0 0.35rem;
    }

    .wch-empty-text { font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6; margin: 0; }

    /* ── Composer ─────────────────────────────────────────── */
    .wch-composer-wrap {
        flex-shrink: 0;
        border-top: 1px solid var(--border);
        background: var(--white);
    }

    .wch-file-chip {
        display: none;
        align-items: center;
        gap: 0.6rem;
        margin: 0.7rem 1.15rem 0;
        padding: 0.45rem 0.55rem;
        border: 1.5px solid var(--border-strong);
        border-radius: 14px;
        background: var(--surface);
        min-width: 0;
    }

    .wch-file-chip.is-visible { display: flex; }

    .wch-file-chip img {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        object-fit: cover;
        flex-shrink: 0;
        background: var(--border);
    }

    .wch-file-chip span {
        flex: 1;
        min-width: 0;
        font-size: 0.8rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .wch-file-chip button {
        border: 0;
        background: none;
        color: var(--text-muted);
        cursor: pointer;
        font-size: 1.1rem;
        line-height: 1;
        padding: 0.2rem;
    }

    .wch-composer {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.85rem 1.15rem;
    }

    .wch-attach {
        flex-shrink: 0;
        width: 44px;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid var(--border-strong);
        border-radius: 50%;
        background: var(--surface);
        color: var(--ink);
        cursor: pointer;
    }

    .wch-attach:hover:not(:disabled) { border-color: var(--ink); background: var(--white); }
    .wch-attach:disabled { opacity: 0.55; cursor: not-allowed; }

    .wch-composer input[type="file"] { display: none; }

    .wch-composer input[type="text"] {
        flex: 1;
        min-width: 0;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.88rem;
        color: var(--text-primary);
        padding: 0.7rem 1.1rem;
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-pill);
        background: var(--surface);
        outline: none;
        transition: all 0.2s var(--ease);
    }

    .wch-composer input::placeholder { color: var(--text-muted); }
    .wch-composer input:focus { border-color: var(--ink); background: var(--white); }
    .wch-composer input:disabled { opacity: 0.6; cursor: not-allowed; }

    .wch-send {
        flex-shrink: 0;
        width: 44px;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        border-radius: 50%;
        background: var(--ink);
        color: var(--white);
        cursor: pointer;
        transition: all 0.2s var(--ease);
    }

    .wch-send:hover:not(:disabled) { background: var(--accent); transform: translateY(-1px); box-shadow: var(--shadow-md); }
    .wch-send:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .wch-send:disabled { opacity: 0.55; cursor: not-allowed; }

    /* ── Toast ────────────────────────────────────────────── */
    .wch-toast {
        position: fixed;
        left: 50%;
        bottom: 1.5rem;
        z-index: 1080;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.7rem 1.25rem;
        border-radius: var(--radius-pill);
        background: var(--ink);
        color: var(--white);
        font-size: 0.85rem;
        font-weight: 600;
        box-shadow: var(--shadow-lg);
        transform: translateX(-50%) translateY(14px);
        opacity: 0;
        transition: opacity 0.25s var(--ease), transform 0.25s var(--ease);
    }

    .wch-toast.is-visible { opacity: 1; transform: translateX(-50%) translateY(0); }
    .wch-toast.is-error { background: #e02f45; }

    /* ── Responsive ───────────────────────────────────────── */
    @media (max-width: 767.98px) {
        .wch-shell { height: calc(100vh - 240px); min-height: 440px; }
        .wch-list-pane { border-right: none; }
        .wch-thread-pane { display: none; }
        .wch-shell.is-thread-open .wch-list-pane { display: none; }
        .wch-shell.is-thread-open .wch-thread-pane { display: flex; }
        .wch-shell.is-thread-open .wch-back { display: inline-flex; }
        .wch-msg { max-width: 90%; }
    }

    @media (min-width: 768px) {
        .wch-shell { grid-template-columns: minmax(260px, 320px) 1fr; }
    }

    @media (prefers-reduced-motion: reduce) {
        .wch-send, .wch-item, .wch-toast, .wch-composer input { transition: none; }
    }
</style>

@php
    $wchUnreadTotal = $contacts->sum('unread_count') + $groups->sum('unread_count');
@endphp

<div class="wch-shell" id="wch-shell">

    {{-- ══════════ Conversation list ══════════ --}}
    <aside class="wch-list-pane" aria-label="Conversations">
        <div class="wch-pane-head">
            <h2 class="wch-pane-title">Conversations</h2>
            @if($wchUnreadTotal > 0)
                <span class="wch-total">{{ $wchUnreadTotal > 99 ? '99+' : $wchUnreadTotal }} new</span>
            @endif
        </div>

        <div class="wch-search">
            <label for="wch-filter" class="visually-hidden">Search conversations</label>
            <div class="wch-search-field">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="wch-filter" placeholder="Search people or groups" autocomplete="off">
            </div>
        </div>

        <div class="wch-list-scroll">
            <span class="wch-group-label" id="wch-direct-label">Private messages</span>
            <ul class="wch-list" id="contacts-list" aria-labelledby="wch-direct-label">
                @forelse($contacts as $contact)
                    @php
                        $isOnline = $contact->last_login_at && $contact->last_login_at->gt(now()->subMinutes(5));
                    @endphp
                    <li class="wch-row" data-search="{{ Str::lower($contact->name . ' ' . $contact->role_label) }}">
                        <button type="button"
                                class="wch-item contact-item {{ $contact->unread_count > 0 ? 'is-unread' : '' }}"
                                data-user-id="{{ $contact->id }}"
                                data-chat-name="{{ $contact->name }}"
                                data-chat-meta="{{ $contact->role_label }}{{ $isOnline ? ' · Online now' : '' }}"
                                data-avatar="{{ $contact->avatar_url ?? '' }}"
                                data-initials="{{ $contact->initials }}"
                                data-online="{{ $isOnline ? '1' : '0' }}">
                            <span class="wch-avatar">
                                @if($contact->avatar_url)
                                    <img src="{{ $contact->avatar_url }}" alt="">
                                @else
                                    <span aria-hidden="true">{{ $contact->initials }}</span>
                                @endif
                                <span class="wch-dot {{ $isOnline ? 'is-online' : '' }}"></span>
                                <span class="visually-hidden">{{ $isOnline ? 'Online' : 'Offline' }}</span>
                            </span>
                            <span class="wch-item-body">
                                <span class="wch-item-name">{{ $contact->name }}</span>
                                <span class="wch-item-meta">{{ $contact->role_label }}</span>
                            </span>
                            @if($contact->unread_count > 0)
                                <span class="wch-badge">
                                    {{ $contact->unread_count > 9 ? '9+' : $contact->unread_count }}
                                    <span class="visually-hidden">unread messages</span>
                                </span>
                            @endif
                        </button>
                    </li>
                @empty
                    <li class="wch-list-empty">No contacts available. Your role permissions decide who you can message.</li>
                @endforelse
            </ul>

            <span class="wch-group-label" id="wch-groups-label">Group chats</span>
            <ul class="wch-list" id="groups-list" aria-labelledby="wch-groups-label">
                @forelse($groups as $group)
                    @php $memberCount = $group->members->count(); @endphp
                    <li class="wch-row" data-search="{{ Str::lower($group->name) }}">
                        <button type="button"
                                class="wch-item group-item {{ $group->unread_count > 0 ? 'is-unread' : '' }}"
                                data-group-id="{{ $group->id }}"
                                data-chat-name="{{ $group->name }}"
                                data-chat-meta="{{ $memberCount }} member{{ $memberCount !== 1 ? 's' : '' }}"
                                data-avatar=""
                                data-initials=""
                                data-group="1">
                            <span class="wch-avatar is-group" aria-hidden="true"><i class="fas fa-users"></i></span>
                            <span class="wch-item-body">
                                <span class="wch-item-name">{{ $group->name }}</span>
                                <span class="wch-item-meta">{{ $memberCount }} member{{ $memberCount !== 1 ? 's' : '' }}</span>
                            </span>
                            @if($group->unread_count > 0)
                                <span class="wch-badge">
                                    {{ $group->unread_count > 9 ? '9+' : $group->unread_count }}
                                    <span class="visually-hidden">unread messages</span>
                                </span>
                            @endif
                        </button>
                    </li>
                @empty
                    <li class="wch-list-empty">You are not a member of any group chat yet.</li>
                @endforelse
            </ul>

            <p class="wch-list-empty" id="wch-no-results" hidden>No conversation matches that search.</p>
        </div>
    </aside>

    {{-- ══════════ Message thread ══════════ --}}
    <section class="wch-thread-pane" aria-label="Message thread">
        <div class="wch-thread-head">
            <button type="button" class="wch-back" id="wch-back" aria-label="Back to conversations">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
            </button>
            <div class="wch-thread-title" id="chat-header">
                <span class="wch-head-text">Select a conversation</span>
            </div>
        </div>

        <div class="wch-messages" id="chat-messages" role="log" aria-live="polite" aria-relevant="additions" tabindex="0">
            <div class="wch-empty">
                <div class="wch-empty-icon" aria-hidden="true"><x-icon-message /></div>
                <p class="wch-empty-title">No conversation selected</p>
                <p class="wch-empty-text">Pick a person or a group on the left and the conversation will load right here.</p>
            </div>
        </div>

        <div class="wch-composer-wrap">
            <div class="wch-file-chip" id="wch-file-chip" hidden>
                <img id="wch-file-thumb" alt="">
                <span id="wch-file-name"></span>
                <button type="button" id="wch-file-clear" aria-label="Remove attachment">&times;</button>
            </div>
            <div class="wch-composer">
                <input type="file" id="file-input" accept="image/*,image/webp,.pdf,.doc,.docx,.txt" hidden>
                <button type="button" class="wch-attach" id="attach-button" aria-label="Attach image" title="Send an image" disabled>
                    <i class="fas fa-image" aria-hidden="true"></i>
                </button>
                <label for="message-input" class="visually-hidden">Type your message</label>
                <input type="text" id="message-input" placeholder="Type a message or send an image..." autocomplete="off" disabled>
                <button type="button" class="wch-send" id="send-button" aria-label="Send message" disabled>
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </section>

</div>

<div class="wch-toast" id="wch-toast" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
@include('partials.chat-send-sound')
<script>
(function () {
    'use strict';

    let currentChatType = null;
    let currentChatId = null;
    let lastSignature = '';
    let pollTimer = null;
    let isRefreshing = false;
    let isSending = false;

    const authId = {{ $currentUser->id }};
    const chatShell = document.getElementById('wch-shell');
    const messageInput = document.getElementById('message-input');
    const sendButton = document.getElementById('send-button');
    const attachButton = document.getElementById('attach-button');
    const fileInput = document.getElementById('file-input');
    const fileChip = document.getElementById('wch-file-chip');
    const fileThumb = document.getElementById('wch-file-thumb');
    const fileNameEl = document.getElementById('wch-file-name');
    const container = document.getElementById('chat-messages');
    const chatApiBase = @json($chatApiBase);

    /* ── Helpers ─────────────────────────────────────────── */
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function fileUrl(path) {
        const value = String(path || '');
        if (!value) return '';
        if (/^https?:\/\//i.test(value) || value.startsWith('/storage/')) return value;
        if (value.startsWith('storage/')) return '/' + value;
        return '/storage/' + value;
    }

    function isImageMessage(message) {
        if ((message.type || '') === 'image') return true;
        return /\.(jpe?g|png|gif|webp|bmp|heic|heif)$/i.test(String(message.file_path || '').split('?')[0]);
    }

    function attachmentHtml(message) {
        if (!message.file_path) {
            return message.message ? `<p class="wch-msg-text">${escapeHtml(message.message)}</p>` : '';
        }

        const url = escapeHtml(fileUrl(message.file_path));
        const caption = message.message ? `<p class="wch-msg-text">${escapeHtml(message.message)}</p>` : '';

        if (isImageMessage(message)) {
            return `<img class="wch-msg-image" src="${url}" alt="${escapeHtml(message.message || 'Image')}" onclick="window.open('${url}', '_blank')">${caption}`;
        }

        return `<a class="wch-msg-file" href="${url}" target="_blank" rel="noopener"><i class="fas fa-paperclip" aria-hidden="true"></i> ${escapeHtml(message.message || 'View attachment')}</a>`;
    }

    function clearAttachment() {
        if (fileInput) fileInput.value = '';
        if (fileThumb) {
            if (fileThumb.dataset.objectUrl) URL.revokeObjectURL(fileThumb.dataset.objectUrl);
            fileThumb.removeAttribute('src');
            delete fileThumb.dataset.objectUrl;
            fileThumb.style.display = '';
        }
        if (fileChip) {
            fileChip.hidden = true;
            fileChip.classList.remove('is-visible');
        }
    }

    function initials(name) {
        const parts = String(name || 'U').trim().split(/\s+/).filter(Boolean);
        if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
        return String(name || 'U').trim().slice(0, 2).toUpperCase();
    }

    function dayKey(date) {
        return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
    }

    function dayLabel(date) {
        const today = new Date();
        const yesterday = new Date();
        yesterday.setDate(today.getDate() - 1);

        if (dayKey(date) === dayKey(today)) return 'Today';
        if (dayKey(date) === dayKey(yesterday)) return 'Yesterday';

        return date.toLocaleDateString([], {
            month: 'short',
            day: 'numeric',
            year: date.getFullYear() === today.getFullYear() ? undefined : 'numeric'
        });
    }

    /* ── Toast ───────────────────────────────────────────── */
    const toastEl = document.getElementById('wch-toast');
    let toastTimer = null;

    function showToast(icon, text) {
        if (!toastEl) return;
        clearTimeout(toastTimer);
        toastEl.textContent = text;
        toastEl.classList.toggle('is-error', icon === 'error');
        toastEl.classList.add('is-visible');
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), icon === 'error' ? 4000 : 1800);
    }

    /* ── Conversation search ─────────────────────────────── */
    const filterInput = document.getElementById('wch-filter');
    const noResults = document.getElementById('wch-no-results');

    filterInput?.addEventListener('input', function () {
        const query = this.value.trim().toLowerCase();
        let visible = 0;

        document.querySelectorAll('.wch-row').forEach(row => {
            const match = !query || (row.dataset.search || '').includes(query);
            row.hidden = !match;
            if (match) visible++;
        });

        if (noResults) noResults.hidden = visible > 0;
    });

    /* ── Selecting a conversation ────────────────────────── */
    function activateItem(item) {
        document.querySelectorAll('.contact-item, .group-item')
            .forEach(el => el.classList.remove('is-active'));
        item.classList.add('is-active');
        item.classList.remove('is-unread');

        const badge = item.querySelector('.wch-badge');
        if (badge) badge.remove();

        const header = document.getElementById('chat-header');
        if (header) {
            const name = item.dataset.chatName || 'Conversation';
            const avatar = item.dataset.avatar;
            const isGroup = item.dataset.group === '1';
            const online = item.dataset.online === '1';

            const face = isGroup
                ? '<span class="wch-avatar is-group" aria-hidden="true"><i class="fas fa-users"></i></span>'
                : `<span class="wch-avatar">
                       ${avatar ? `<img src="${escapeHtml(avatar)}" alt="">` : `<span aria-hidden="true">${escapeHtml(item.dataset.initials || initials(name))}</span>`}
                       <span class="wch-dot ${online ? 'is-online' : ''}"></span>
                   </span>`;

            header.innerHTML = `
                ${face}
                <span class="wch-head-text">
                    ${escapeHtml(name)}
                    <span class="wch-head-sub">${escapeHtml(item.dataset.chatMeta || '')}</span>
                </span>
            `;
        }

        if (messageInput) {
            messageInput.disabled = false;
            messageInput.value = '';
        }
        if (sendButton) sendButton.disabled = false;
        if (attachButton) attachButton.disabled = false;
        clearAttachment();

        chatShell?.classList.add('is-thread-open');
    }

    document.querySelectorAll('.contact-item').forEach(item => {
        item.addEventListener('click', function () {
            currentChatType = 'private';
            currentChatId = this.dataset.userId;
            lastSignature = '';
            activateItem(this);
            loadMessages();
            startPolling();
            messageInput?.focus();
        });
    });

    document.querySelectorAll('.group-item').forEach(item => {
        item.addEventListener('click', function () {
            currentChatType = 'group';
            currentChatId = this.dataset.groupId;
            lastSignature = '';
            activateItem(this);
            loadGroupMessages();
            startPolling();
            messageInput?.focus();
        });
    });

    const openUserId = new URLSearchParams(window.location.search).get('user');
    if (openUserId) {
        const openItem = document.querySelector(`.contact-item[data-user-id="${openUserId}"]`);
        openItem?.click();
    }

    document.getElementById('wch-back')?.addEventListener('click', function () {
        chatShell?.classList.remove('is-thread-open');
    });

    /* ── Loading ─────────────────────────────────────────── */
    function handlePayload(data, silent) {
        const messages = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : []);
        const signature = messages.map(m => m.id).sort((a, b) => a - b).join(',');
        if (silent && signature === lastSignature) return;
        lastSignature = signature;
        displayMessages(messages, silent);
    }

    function loadMessages(silent = false) {
        return fetch(`${chatApiBase}/messages/${currentChatId}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(response => response.json())
            .then(data => handlePayload(data, silent))
            .catch(() => {
                if (!silent) showToast('error', 'Failed to load messages');
            });
    }

    function loadGroupMessages(silent = false) {
        return fetch(`${chatApiBase}/group/messages/${currentChatId}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(response => response.json())
            .then(data => handlePayload(data, silent))
            .catch(() => {
                if (!silent) showToast('error', 'Failed to load messages');
            });
    }

    /* ── Rendering ───────────────────────────────────────── */
    function displayMessages(messages, silent = false) {
        const nearBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 80;
        const draft = messageInput?.value ?? '';

        container.innerHTML = '';

        const sorted = (messages || []).slice()
            .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));

        if (!sorted.length) {
            container.innerHTML = `
                <div class="wch-empty">
                    <div class="wch-empty-icon" aria-hidden="true"><i class="fas fa-paper-plane"></i></div>
                    <p class="wch-empty-title">No messages yet</p>
                    <p class="wch-empty-text">Say hello — your first message will start this conversation.</p>
                </div>
            `;
        }

        let lastDay = null;
        let lastSender = null;
        let lastStamp = null;

        sorted.forEach(message => {
            const stamp = new Date(message.created_at);
            const isMine = message.sender_id == authId;
            const name = message.sender?.name || 'User';

            // Day separator
            if (dayKey(stamp) !== lastDay) {
                const sep = document.createElement('div');
                sep.className = 'wch-daysep';
                sep.textContent = dayLabel(stamp);
                container.appendChild(sep);
                lastDay = dayKey(stamp);
                lastSender = null;
            }

            // Group consecutive messages from the same sender within 5 minutes
            const grouped = lastSender === message.sender_id
                && lastStamp
                && (stamp - lastStamp) < 5 * 60 * 1000;

            const messageDiv = document.createElement('div');
            messageDiv.className = `message wch-msg ${isMine ? 'sent' : 'received'}${grouped ? ' is-grouped' : ''}`;
            messageDiv.innerHTML = `
                <span class="wch-msg-avatar" aria-hidden="true">${escapeHtml(initials(name))}</span>
                <div class="wch-msg-body">
                    ${grouped ? '' : `<strong class="wch-msg-name">${escapeHtml(isMine ? 'You' : name)}</strong>`}
                    ${attachmentHtml(message)}
                    <small class="wch-msg-time" title="${escapeHtml(stamp.toLocaleString())}">${escapeHtml(stamp.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }))}</small>
                </div>
            `;
            container.appendChild(messageDiv);

            lastSender = message.sender_id;
            lastStamp = stamp;
        });

        if (!silent || nearBottom) {
            container.scrollTop = container.scrollHeight;
        }

        if (messageInput && draft && silent) messageInput.value = draft;
    }

    /* ── Polling ─────────────────────────────────────────── */
    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(() => {
            if (!currentChatId || document.hidden || isRefreshing) return;
            isRefreshing = true;
            const loader = currentChatType === 'private' ? loadMessages(true) : loadGroupMessages(true);
            Promise.resolve(loader).finally(() => { isRefreshing = false; });
        }, 4000);
    }

    /* ── Sending ─────────────────────────────────────────── */
    sendButton.addEventListener('click', sendMessage);
    attachButton?.addEventListener('click', () => fileInput?.click());
    document.getElementById('wch-file-clear')?.addEventListener('click', clearAttachment);
    fileInput?.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) {
            clearAttachment();
            return;
        }
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (fileThumb) {
            if (fileThumb.dataset.objectUrl) URL.revokeObjectURL(fileThumb.dataset.objectUrl);
            if (file.type.startsWith('image/')) {
                const objectUrl = URL.createObjectURL(file);
                fileThumb.dataset.objectUrl = objectUrl;
                fileThumb.src = objectUrl;
                fileThumb.style.display = '';
            } else {
                fileThumb.removeAttribute('src');
                fileThumb.style.display = 'none';
            }
        }
        if (fileChip) {
            fileChip.hidden = false;
            fileChip.classList.add('is-visible');
        }
    });
    messageInput.addEventListener('keypress', function (e) {
        if (e.key === 'Enter') sendMessage();
    });

    function sendMessage() {
        if (isSending) return;

        if (!currentChatId || !currentChatType) {
            showToast('error', 'Please select a conversation first');
            return;
        }

        const message = (messageInput.value || '').trim();
        const file = fileInput?.files[0];
        if (!message && !file) return;

        const formData = new FormData();
        if (message) formData.append('message', message);
        if (file) formData.append('file', file);
        if (currentChatType === 'private') formData.append('receiver_id', currentChatId);
        else formData.append('group_id', currentChatId);

        isSending = true;
        sendButton.disabled = true;
        if (attachButton) attachButton.disabled = true;

        fetch(`${chatApiBase}/send`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: formData,
            credentials: 'same-origin'
        })
        .then(async response => {
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.success) {
                throw new Error(payload.error || payload.message || 'Failed to send message');
            }
            messageInput.value = '';
            clearAttachment();
            playChatSendSound();
            if (currentChatType === 'private') await loadMessages();
            else await loadGroupMessages();
        })
        .catch(err => showToast('error', err.message || 'Failed to send message'))
        .finally(() => {
            isSending = false;
            sendButton.disabled = false;
            if (attachButton) attachButton.disabled = false;
            messageInput.focus();
        });
    }
})();
</script>
@endpush

