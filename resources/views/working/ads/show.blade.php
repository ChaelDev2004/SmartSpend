@extends('layouts.working')

@section('title', $ad->title)
@section('page-title', $ad->title)
@section('page-description', 'Posted ' . ($ad->created_at ? $ad->created_at->format('M d, Y') : '') . ($ad->creator ? ' by ' . $ad->creator->name : ''))

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<a href="{{ route('working.ads.index') }}">Content</a>
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">{{ Str::limit($ad->title, 30) }}</span>
@endsection

@section('page-actions')
<a href="{{ route('working.ads.index') }}" class="btn btn-outline">
    <i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Content
</a>
@endsection

@section('content')
<style>
    /* ============ LAYOUT ============ */
    .was-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.75rem;
        align-items: start;
    }

    @media (min-width: 992px) {
        .was-layout { grid-template-columns: minmax(0, 1fr) minmax(250px, 290px); }
        /* The layout card uses overflow:hidden, which disables sticky positioning.
           overflow:clip keeps the rounded clipping without creating a scroll container. */
        .content-card { overflow: clip; }
        .was-rail { position: sticky; top: calc(var(--nav-h) + 2rem); }
    }

    .was-main { min-width: 0; display: flex; flex-direction: column; gap: 1.5rem; }
    .was-rail { min-width: 0; display: flex; flex-direction: column; gap: 1.25rem; }

    /* ============ HERO ============ */
    .was-hero {
        background: var(--surface);
        border: 1px solid var(--border);
        border-left: 3px solid var(--accent);
        border-radius: var(--radius-lg);
        padding: 1.35rem 1.5rem;
    }

    .was-hero h1 {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.5rem;
        line-height: 1.25;
        letter-spacing: -0.6px;
        color: var(--ink);
        margin: 0 0 0.85rem;
        overflow-wrap: anywhere;
    }

    .was-pills { display: flex; flex-wrap: wrap; gap: 0.45rem; }

    .was-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--text-secondary);
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-pill);
        padding: 0.25rem 0.7rem;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .was-pill i { opacity: 0.75; font-size: 0.7rem; }
    .was-pill.is-type { background: var(--ink); border-color: var(--ink); color: var(--white); text-transform: capitalize; }
    .was-pill.is-type i { opacity: 1; }

    /* ============ BLOCKS ============ */
    .was-block {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xs);
        overflow: hidden;
    }

    .was-block-head {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 1rem 1.35rem;
        border-bottom: 1px solid var(--border);
    }

    .was-block-head h2,
    .was-block-head h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.95rem;
        letter-spacing: -0.2px;
        color: var(--ink);
        margin: 0;
    }

    .was-block-head i { color: var(--accent); font-size: 0.9rem; }
    .was-block-body { padding: 1.35rem; }

    .was-subhead {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.8rem;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: var(--text-muted);
        margin: 0 0 0.85rem;
    }

    .was-subhead + .was-subhead-gap { margin-top: 1.75rem; }

    /* ============ BODY COPY ============ */
    .was-body-copy {
        font-size: 0.95rem;
        line-height: 1.85;
        color: var(--text-secondary);
        max-width: 68ch;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .was-body-copy p { margin-bottom: 1rem; }

    /* ============ MEDIA ============ */
    .was-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(160px, 100%), 1fr));
        gap: 0.85rem;
    }

    .was-thumb {
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        overflow: hidden;
        background: var(--surface);
        display: flex;
        flex-direction: column;
    }

    .was-thumb-img {
        position: relative;
        aspect-ratio: 4 / 3;
        border: none;
        padding: 0;
        background: var(--surface-2);
        cursor: pointer;
        overflow: hidden;
    }

    .was-thumb-img img {
        display: block;
        width: 100%;
        max-width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s var(--ease);
    }

    .was-thumb:hover .was-thumb-img img { transform: scale(1.06); }

    .was-thumb-foot { padding: 0.5rem; display: flex; justify-content: center; border-top: 1px solid var(--border); }

    .was-mini-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--text-secondary);
        background: transparent;
        border: 1px solid var(--border-strong);
        border-radius: var(--radius-sm);
        padding: 0.3rem 0.7rem;
        text-decoration: none;
        transition: all 0.2s var(--ease);
    }

    .was-mini-btn:hover { color: var(--ink); border-color: var(--ink); background: var(--surface); }

    .was-file-frame {
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--surface);
        padding: 1rem;
    }

    .was-file-preview { text-align: center; }
    .was-file-preview img {
        max-width: 100%;
        max-height: 420px;
        height: auto;
        border-radius: var(--radius-sm);
        cursor: pointer;
    }

    .was-file-preview video { width: 100%; max-width: 100%; max-height: 420px; border-radius: var(--radius-sm); background: #000; }

    .was-embed {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        border-radius: var(--radius-sm);
        overflow: hidden;
        background: var(--ink);
    }

    .was-embed iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }

    .was-pdf-frame { width: 100%; height: min(70vh, 520px); border: 0; border-radius: var(--radius-sm); background: var(--white); }

    .was-file-generic { text-align: center; padding: 1.5rem 0.5rem; }
    .was-file-generic i { font-size: 2.75rem; margin-bottom: 0.85rem; }
    .was-file-generic h4 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--ink);
        margin: 0;
        overflow-wrap: anywhere;
    }

    .was-file-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 1rem;
        padding-top: 0.85rem;
        border-top: 1px solid var(--border);
    }

    .was-file-name {
        font-size: 0.78rem;
        color: var(--text-muted);
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .was-link-row { display: flex; align-items: center; gap: 0.55rem; min-width: 0; }
    .was-link-row a { color: var(--text-primary); font-size: 0.88rem; font-weight: 500; overflow-wrap: anywhere; }
    .was-link-row a:hover { color: var(--accent); }

    /* ============ INFO GRID ============ */
    .was-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
        gap: 1rem;
    }

    .was-info-item { display: flex; align-items: flex-start; gap: 0.75rem; min-width: 0; }

    .was-info-icon {
        width: 38px;
        height: 38px;
        border-radius: var(--radius-md);
        background: var(--surface);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.9rem;
        color: var(--text-secondary);
    }

    .was-info-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); }
    .was-info-value { font-size: 0.9rem; font-weight: 600; color: var(--text-primary); overflow-wrap: anywhere; }

    /* ============ RAIL: ACTIONS ============ */
    .was-actions { display: flex; flex-direction: column; gap: 0.55rem; padding: 1.1rem; }

    .was-action {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 100%;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.86rem;
        font-weight: 600;
        padding: 0.65rem 1rem;
        border-radius: var(--radius-md);
        border: 1.5px solid var(--border-strong);
        background: var(--white);
        color: var(--text-secondary);
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s var(--ease);
    }

    .was-action:hover { border-color: var(--ink); color: var(--ink); background: var(--surface); }
    .was-action.is-primary { background: var(--ink); border-color: var(--ink); color: var(--white); }
    .was-action.is-primary:hover { background: var(--ink-soft); border-color: var(--ink-soft); color: var(--white); }
    .was-action[aria-pressed="true"] { background: var(--accent); border-color: var(--accent); color: var(--white); }
    .was-action[aria-pressed="true"]:hover { background: #e6421f; border-color: #e6421f; color: var(--white); }
    .was-action:disabled { opacity: 0.6; cursor: progress; }

    /* ============ RAIL: AUTHOR ============ */
    .was-author { text-align: center; padding: 1.5rem 1.25rem; }

    .was-author-avatar {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        margin: 0 auto 0.85rem;
        background: var(--surface);
        color: var(--text-secondary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }

    .was-author h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        color: var(--ink);
        margin: 0 0 0.2rem;
        overflow-wrap: anywhere;
    }

    .was-author p { font-size: 0.8rem; color: var(--text-muted); margin: 0 0 1rem; }

    /* ============ RAIL: TAGS / RELATED ============ */
    .was-tags { display: flex; flex-wrap: wrap; gap: 0.4rem; }

    .was-related-item {
        display: block;
        padding: 0.85rem 1.15rem;
        border-bottom: 1px solid var(--border);
        text-decoration: none;
        transition: background 0.18s var(--ease);
    }

    .was-related-item:last-child { border-bottom: none; }
    .was-related-item:hover { background: var(--surface); }

    .was-related-title {
        font-size: 0.86rem;
        font-weight: 600;
        color: var(--text-primary);
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .was-related-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin-top: 0.3rem;
        font-size: 0.72rem;
        color: var(--text-muted);
    }

    .was-related-meta span { display: inline-flex; align-items: center; gap: 0.28rem; }

    /* ============ MODALS ============ */
    .was-modal .modal-content { border: 1px solid var(--border); border-radius: var(--radius-lg); overflow: hidden; }
    .was-modal .modal-header, .was-modal .modal-footer { border-color: var(--border); }
    .was-modal .modal-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1rem; color: var(--ink); }
    .was-modal .form-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); }
    .was-modal .form-control {
        font-family: 'DM Sans', sans-serif;
        font-size: 0.88rem;
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-sm);
        background: var(--surface);
        padding: 0.6rem 0.85rem;
    }
    .was-modal .form-control:focus { border-color: var(--ink); background: var(--white); box-shadow: none; }
    .was-modal-img { max-width: 100%; height: auto; border-radius: var(--radius-sm); }

    @media print {
        .was-rail, .breadcrumb-wrap { display: none; }
    }
</style>

<div class="was-layout">

    <!-- ============ MAIN COLUMN ============ -->
    <div class="was-main">

        <!-- Title & Type -->
        <header class="was-hero">
            <h1>{{ $ad->title }}</h1>
            <div class="was-pills">
                <span class="was-pill is-type">
                    <i class="fas fa-layer-group" aria-hidden="true"></i>{{ ucfirst($ad->type ?? 'text') }}
                </span>
                @if($ad->category)
                    <span class="was-pill"><i class="fas fa-tag" aria-hidden="true"></i>{{ $ad->category }}</span>
                @endif
                <span class="was-pill"><i class="fas fa-eye" aria-hidden="true"></i>{{ $ad->view_count ?? 0 }} views</span>
                <span class="was-pill"><i class="fas fa-heart" aria-hidden="true"></i>{{ $ad->likes_count ?? 0 }} likes</span>
                <span class="was-pill"><i class="fas fa-comment" aria-hidden="true"></i>{{ $ad->comments_count ?? 0 }} comments</span>
                @if($ad->created_at)
                    <span class="was-pill"><i class="fas fa-calendar" aria-hidden="true"></i>{{ $ad->created_at->format('M d, Y') }}</span>
                @endif
            </div>
        </header>

        <!-- Content Body -->
        <section class="was-block">
            <div class="was-block-head">
                <i class="fas fa-align-left" aria-hidden="true"></i>
                <h2>Description</h2>
            </div>
            <div class="was-block-body">
                <div class="was-body-copy">{{ $ad->body }}</div>
            </div>
        </section>

        @php
            $previewFiles = \App\Support\FilePreview::items(array_merge(
                \App\Support\FilePreview::fromImages($ad->images ?? []),
                array_filter([\App\Support\FilePreview::fromStorage($ad->file_path)])
            ));
        @endphp

        @if(count($previewFiles) || $ad->video_url)
            <section class="was-block">
                <div class="was-block-body">
                    <x-content-viewer :files="$previewFiles" :video-url="$ad->video_url" heading="Attachments & Media" />
                </div>
            </section>
        @endif

        <section class="was-block">
            <div class="was-block-head">
                <i class="fas fa-heart" aria-hidden="true"></i>
                <h2>Likes & comments</h2>
            </div>
            <div class="was-block-body">
                <x-content-engagement :content="$ad" />
            </div>
        </section>

        <!-- Contact Information -->
        @if($ad->contact_info || $ad->location || $ad->price)
            <section class="was-block">
                <div class="was-block-head">
                    <i class="fas fa-address-card" aria-hidden="true"></i>
                    <h2>Contact Information</h2>
                </div>
                <div class="was-block-body">
                    <div class="was-info-grid">
                        @if($ad->contact_info)
                            <div class="was-info-item">
                                <span class="was-info-icon"><i class="fas fa-phone-alt" aria-hidden="true"></i></span>
                                <div>
                                    <div class="was-info-label">Contact</div>
                                    <div class="was-info-value">{{ $ad->contact_info }}</div>
                                </div>
                            </div>
                        @endif

                        @if($ad->location)
                            <div class="was-info-item">
                                <span class="was-info-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                                <div>
                                    <div class="was-info-label">Location</div>
                                    <div class="was-info-value">{{ $ad->location }}</div>
                                </div>
                            </div>
                        @endif

                        @if($ad->price)
                            <div class="was-info-item">
                                <span class="was-info-icon"><i class="fas fa-tag" aria-hidden="true"></i></span>
                                <div>
                                    <div class="was-info-label">Price</div>
                                    <div class="was-info-value">&#8369;{{ number_format($ad->price, 2) }}</div>
                                </div>
                            </div>
                        @endif

                        @if($ad->creator)
                            <div class="was-info-item">
                                <span class="was-info-icon"><i class="fas fa-user" aria-hidden="true"></i></span>
                                <div>
                                    <div class="was-info-label">Posted by</div>
                                    <div class="was-info-value">{{ $ad->creator->name ?? 'Unknown' }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>

    <!-- ============ SIDE RAIL ============ -->
    <aside class="was-rail">

        <!-- Actions -->
        <div class="was-block">
            <div class="was-actions">
                @if(isset($isSaved))
                    <button type="button"
                            class="was-action save-ad-btn"
                            data-ad-id="{{ $ad->id }}"
                            data-saved="{{ $isSaved ? 'true' : 'false' }}"
                            aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
                        <i class="{{ $isSaved ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i>
                        <span>{{ $isSaved ? 'Saved' : 'Save' }}</span>
                    </button>
                @endif

                @if($ad->creator)
                    <button type="button" class="was-action is-primary"
                            data-bs-toggle="modal" data-bs-target="#contactModal">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                        <span>Contact Poster</span>
                    </button>
                @endif

                @if($ad->file_path)
                    <a href="{{ \App\Support\FilePreview::storageUrl($ad->file_path) }}"
                       download="{{ basename($ad->file_path) }}" class="was-action">
                        <i class="fas fa-download" aria-hidden="true"></i>
                        <span>Download File</span>
                    </a>
                @endif

                <button type="button" class="was-action" onclick="window.print()">
                    <i class="fas fa-print" aria-hidden="true"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        <!-- Author Card -->
        @if($ad->creator)
            <div class="was-block">
                <div class="was-author">
                    @if($ad->creator->profile_image)
                        <img src="{{ asset('storage/' . $ad->creator->profile_image) }}"
                             alt="{{ $ad->creator->name }}"
                             class="was-author-avatar"
                             style="object-fit:cover;border-radius:50%;">
                    @else
                        <div class="was-author-avatar" aria-hidden="true"><i class="fas fa-user"></i></div>
                    @endif
                    <h3>
                        <a href="{{ route('nonWorking.members.show', $ad->creator) }}">{{ $ad->creator->name }}</a>
                    </h3>
                    <p>Member since {{ $ad->creator->created_at ? $ad->creator->created_at->format('M Y') : 'N/A' }}</p>
                    @if(optional($ad->creator->profile)->bio)
                        <p>{{ $ad->creator->profile->bio }}</p>
                    @endif
                </div>
            </div>
        @endif

        <!-- Tags Card -->
        @php
            $adTags = $ad->tags;
            if (is_string($adTags)) {
                $adTags = json_decode($adTags, true);
            }
            $adTags = is_iterable($adTags) ? $adTags : [];
        @endphp

        @if(count($adTags) > 0)
            <div class="was-block">
                <div class="was-block-head">
                    <i class="fas fa-hashtag" aria-hidden="true"></i>
                    <h3>Tags</h3>
                </div>
                <div class="was-block-body">
                    <div class="was-tags">
                        @foreach($adTags as $tag)
                            <span class="was-pill">{{ $tag }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- Related Ads -->
        @if($relatedAds && $relatedAds->count() > 0)
            <div class="was-block">
                <div class="was-block-head">
                    <i class="fas fa-layer-group" aria-hidden="true"></i>
                    <h3>Related Content</h3>
                </div>
                <div>
                    @foreach($relatedAds as $related)
                        <a href="{{ route('working.ads.show', $related) }}" class="was-related-item">
                            <div class="was-related-title">{{ $related->title }}</div>
                            <div class="was-related-meta">
                                <span><i class="fas fa-eye" aria-hidden="true"></i>{{ $related->view_count ?? 0 }} views</span>
                                @if($related->created_at)
                                    <span><i class="fas fa-clock" aria-hidden="true"></i>{{ $related->created_at->diffForHumans() }}</span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>

<!-- Image Modal -->
<div class="modal fade was-modal was-modal-portal" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalLabel">Image Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalImage" class="was-modal-img" alt="Enlarged preview of the selected image">
            </div>
            <div class="modal-footer">
                <a href="" id="modalDownloadBtn" class="btn btn-primary" download>
                    <i class="fas fa-download" aria-hidden="true"></i> Download
                </a>
                <a href="" id="modalOpenBtn" class="btn btn-outline" target="_blank" rel="noopener">
                    <i class="fas fa-external-link-alt" aria-hidden="true"></i> Open in New Tab
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Contact Modal -->
<div class="modal fade was-modal was-modal-portal" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contactModalLabel">Contact Poster</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('working.ads.contact', $ad) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="message" class="form-label">Your Message</label>
                        <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number (Optional)</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email (Optional)</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ Auth::user()->email }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openImageModal(imageSrc) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const modalDownloadBtn = document.getElementById('modalDownloadBtn');
    const modalOpenBtn = document.getElementById('modalOpenBtn');

    modalImage.src = imageSrc;
    modalDownloadBtn.href = imageSrc;
    modalOpenBtn.href = imageSrc;

    bootstrap.Modal.getOrCreateInstance(modal).show();
}

document.addEventListener('DOMContentLoaded', function() {
    // Move modals to <body>: the layout's .content-card is overflow:hidden and
    // transformed, which would clip fixed-position modals.
    document.querySelectorAll('.was-modal-portal').forEach(modal => document.body.appendChild(modal));

    // Save/Unsave ad functionality
    const saveBtn = document.querySelector('.save-ad-btn');
    if (saveBtn) {
        saveBtn.addEventListener('click', function() {
            const adId = this.dataset.adId;
            const icon = this.querySelector('i');
            const label = this.querySelector('span');

            this.disabled = true;

            fetch(`/working/ads/${adId}/toggle-save`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.dataset.saved = data.saved ? 'true' : 'false';
                    this.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                    icon.classList.toggle('fa-solid', !!data.saved);
                    icon.classList.toggle('fa-regular', !data.saved);
                    label.textContent = data.saved ? 'Saved' : 'Save';

                    showToast(data.message, 'success');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'error');
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    }

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.setAttribute('role', 'status');
        toast.style.cssText = `
            position:fixed; bottom:1.5rem; left:50%; transform:translateX(-50%) translateY(20px);
            background:${type === 'success' ? '#0d0f1a' : '#ef4444'}; color:#fff;
            padding:0.75rem 1.5rem; border-radius:999px; font-family:'DM Sans',sans-serif;
            font-size:0.85rem; font-weight:600; box-shadow:0 8px 24px rgba(0,0,0,0.18);
            z-index:9999; opacity:0; transition:all 0.3s cubic-bezier(0.23,1,0.32,1);
            display:flex; align-items:center; gap:0.5rem; max-width:calc(100vw - 2rem);
        `;
        toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle" aria-hidden="true"></i><span></span>`;
        toast.querySelector('span').textContent = message;
        document.body.appendChild(toast);

        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(-50%) translateY(0)';
        });

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-50%) translateY(20px)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
});
</script>
@endpush
