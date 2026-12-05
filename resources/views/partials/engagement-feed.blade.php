{{--
  Shared scroll feed: content + events + documents with media, likes, comments.

  Required: $feed
  Optional $feedRoutes:
    content_show, content_label, event_show,
    document_show, document_view, document_download,
    document_unlock (nullable), document_session_prefix
--}}
@php
    $r = array_merge([
        'content_show' => 'guest.contents.show',
        'content_label' => 'Content',
        'event_show' => 'guest.events.show',
        'document_show' => 'guest.documents.show',
        'document_view' => 'guest.documents.view',
        'document_download' => 'guest.documents.download',
        'document_unlock' => 'guest.documents.verify-password',
        'document_session_prefix' => 'guest_document_access_',
    ], $feedRoutes ?? []);
@endphp

@once
<style>
.ef-wrap { max-width: 680px; margin: 0 auto; display: grid; gap: 1.25rem; }
.ef-card {
    background: var(--g-surface, #fff); border: 1px solid var(--g-line, rgba(16,32,24,.08)); border-radius: 18px;
    box-shadow: 0 10px 28px rgba(16,32,24,.05); overflow: hidden; color: var(--g-ink, #12332c);
}
.ef-head { padding: 1.15rem 1.25rem .65rem; }
.ef-badge {
    display: inline-flex; align-items: center; gap: .4rem;
    font-size: .68rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
    border-radius: 999px; padding: .28rem .65rem;
}
.ef-badge.is-content { background: rgba(14,124,107,.1); color: #0e7c6b; }
.ef-badge.is-event { background: rgba(14,116,144,.1); color: #0e7490; }
.ef-badge.is-doc { background: rgba(180,120,20,.12); color: #a16207; }
.ef-title {
    margin: .55rem 0 0; font-size: 1.2rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.25;
}
.ef-title a { color: var(--g-ink, #12332c); text-decoration: none; }
.ef-title a:hover { color: var(--g-accent, #0e7c6b); }
.ef-meta { margin: .35rem 0 0; font-size: .78rem; color: var(--g-soft, #7a8b85); }
.ef-body {
    padding: 0 1.25rem .9rem; font-size: .92rem; color: var(--g-muted, #334640); line-height: 1.55;
    white-space: pre-wrap; word-break: break-word;
}
.ef-media { padding: 0 1rem 1rem; }
.ef-engage { padding: 1rem 1.25rem 1.25rem; border-top: 1px solid var(--g-line, rgba(16,32,24,.06)); }
.ef-lock {
    margin: 0 1.25rem 1rem; padding: .85rem 1rem; border-radius: 14px;
    background: #fff1f2; border: 1px solid #fecdd3; color: #be123c;
    font-size: .88rem; font-weight: 700;
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
}
.ef-lock a { color: inherit; }
.ef-empty {
    text-align: center; padding: 3.5rem 1.5rem; border: 1.5px dashed var(--g-line, rgba(16,32,24,.14));
    border-radius: 18px; background: var(--g-surface, #fff); color: var(--g-ink, #12332c);
}
.ef-empty strong { display: block; font-size: 1.05rem; margin-bottom: .35rem; }
.ef-empty span { color: var(--g-soft, #7a8b85); font-size: .9rem; }
</style>
@endonce

<div class="ef-wrap">
    @forelse(($feed ?? collect()) as $item)
        @if($item->feed_type === 'content')
            @php
                $previewFiles = \App\Support\FilePreview::items(array_merge(
                    array_filter([\App\Support\FilePreview::fromStorage($item->file_path)]),
                    array_filter([\App\Support\FilePreview::fromStorage($item->image_path ?? null)]),
                    \App\Support\FilePreview::fromImages($item->images ?? [])
                ));
            @endphp
            <article class="ef-card">
                <div class="ef-head">
                    <span class="ef-badge is-content"><i class="fas fa-newspaper"></i> {{ $r['content_label'] }}</span>
                    <h2 class="ef-title"><a href="{{ route($r['content_show'], $item) }}">{{ $item->title }}</a></h2>
                    <p class="ef-meta">{{ $item->category ?? $item->type ?? 'Post' }} · {{ optional($item->created_at)->diffForHumans() }}</p>
                </div>

                @if(filled($item->body ?? $item->description ?? $item->content ?? null))
                    <div class="ef-body">{{ \Illuminate\Support\Str::limit(strip_tags($item->description ?? $item->body ?? $item->content ?? ''), 420) }}</div>
                @endif

                @if(count($previewFiles) || ($item->video_url ?? null))
                    <div class="ef-media">
                        <x-content-viewer
                            :files="$previewFiles"
                            :video-url="$item->video_url ?? null"
                            heading=""
                        />
                    </div>
                @endif

                <div class="ef-engage">
                    <x-content-engagement :content="$item" />
                </div>
            </article>

        @elseif($item->feed_type === 'event')
            @php
                $eventPreview = \App\Support\FilePreview::items(array_filter([
                    \App\Support\FilePreview::fromStorage(
                        $item->image ?? null,
                        basename((string) ($item->image ?? 'event-image')),
                        null,
                        $item->image_url
                    ),
                ]));
            @endphp
            <article class="ef-card">
                <div class="ef-head">
                    <span class="ef-badge is-event"><i class="fas fa-calendar-alt"></i> Event</span>
                    <h2 class="ef-title"><a href="{{ route($r['event_show'], $item) }}">{{ $item->title }}</a></h2>
                    <p class="ef-meta">
                        {{ optional($item->event_date)->format('M j, Y · g:i A') }}
                        · {{ $item->location ?? 'Online' }}
                        · {{ $item->creator->name ?? 'Organizer' }}
                    </p>
                </div>

                @if(count($eventPreview))
                    <div class="ef-media">
                        <x-content-viewer :files="$eventPreview" heading="" />
                    </div>
                @endif

                @if(filled($item->description))
                    <div class="ef-body">{{ \Illuminate\Support\Str::limit(strip_tags($item->description), 420) }}</div>
                @endif

                <div class="ef-engage">
                    <x-event-engagement :event="$item" />
                </div>
            </article>

        @elseif($item->feed_type === 'document')
            @php
                $sessionKey = ($r['document_session_prefix'] ?? 'guest_document_access_').$item->id;
                $unlocked = !$item->password || session()->has($sessionKey);
                $canPreviewDoc = !empty($item->file_path) && $unlocked;
                $viewUrl = !empty($r['document_view']) ? route($r['document_view'], $item) : null;
                $downloadUrl = !empty($r['document_download']) ? route($r['document_download'], $item) : null;
                $docPreview = $canPreviewDoc
                    ? [\App\Support\FilePreview::fromStorage(
                        $item->file_path,
                        $item->file_name,
                        $item->file_type,
                        $viewUrl,
                        $downloadUrl
                    )]
                    : [];
            @endphp
            <article class="ef-card">
                <div class="ef-head">
                    <span class="ef-badge is-doc"><i class="fas fa-file-alt"></i> Document</span>
                    <h2 class="ef-title"><a href="{{ route($r['document_show'], $item) }}">{{ $item->title }}</a></h2>
                    <p class="ef-meta">
                        {{ $item->category ?? 'Document' }}
                        @if(!empty($item->file_type)) · {{ strtoupper($item->file_type) }} @endif
                        · {{ optional($item->created_at)->diffForHumans() }}
                    </p>
                </div>

                @if(filled($item->description))
                    <div class="ef-body">{{ \Illuminate\Support\Str::limit(strip_tags($item->description), 280) }}</div>
                @endif

                @if($canPreviewDoc)
                    <div class="ef-media">
                        <x-content-viewer :files="$docPreview" heading="" />
                    </div>
                @elseif($item->password)
                    <div class="ef-lock">
                        <span><i class="fas fa-lock me-1"></i> Password required to preview</span>
                        <a href="{{ route($r['document_unlock'] ?: $r['document_show'], $item) }}">Unlock</a>
                    </div>
                @endif

                <div class="ef-engage">
                    <x-document-engagement :document="$item" />
                </div>
            </article>
        @endif
    @empty
        <div class="ef-empty">
            <strong>Nothing in the feed yet</strong>
            <span>Approved content, events, and documents will appear here.</span>
        </div>
    @endforelse
</div>
