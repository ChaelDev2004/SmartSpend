@extends('layouts.working')

@section('title', 'Browse Content')
@section('page-title', 'Browse Content & Ads')
@section('page-description', 'Explore all available content and advertisements')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Content</span>
@endsection

@section('page-actions')
<a href="{{ route('working.ads.saved') }}" class="btn btn-outline">
    <i class="fas fa-bookmark" aria-hidden="true"></i>
    <span>Saved Items</span>
    <span class="wa-count-badge" id="waSavedCount">{{ Auth::user()->savedContents()->count() }}</span>
</a>
@endsection

@section('content')
<style>
    /* ============ FILTER BAR ============ */
    .wa-filters {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.25rem;
        margin-bottom: 1.75rem;
    }

    .wa-filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
        gap: 0.85rem;
        align-items: end;
    }

    .wa-field { display: flex; flex-direction: column; gap: 0.4rem; min-width: 0; }

    .wa-field label {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .wa-input-wrap { position: relative; display: flex; }

    .wa-input-wrap > .wa-input-icon {
        position: absolute;
        left: 0.9rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: 0.82rem;
        pointer-events: none;
    }

    .wa-input,
    .wa-select {
        font-family: 'DM Sans', sans-serif;
        font-size: 0.88rem;
        color: var(--text-primary);
        background: var(--white);
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-md);
        padding: 0.62rem 0.95rem;
        width: 100%;
        min-width: 0;
        outline: none;
        transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease);
    }

    .wa-input.has-icon { padding-left: 2.4rem; }
    .wa-input::placeholder { color: var(--text-muted); }

    .wa-input:focus,
    .wa-select:focus {
        border-color: var(--ink);
        box-shadow: 0 0 0 3px rgba(13, 15, 26, 0.07);
    }

    .wa-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%239295a8'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.85rem center;
        background-size: 14px;
        padding-right: 2.2rem;
        cursor: pointer;
    }

    .wa-filter-submit { width: 100%; justify-content: center; }

    @media (min-width: 768px) {
        .wa-field-wide { grid-column: span 2; }
    }

    /* ============ CARD GRID ============ */
    .wa-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr));
        gap: 1.35rem;
    }

    .wa-card {
        display: flex;
        flex-direction: column;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xs);
        overflow: hidden;
        min-width: 0;
        transition: transform 0.28s var(--ease), box-shadow 0.28s var(--ease), border-color 0.28s var(--ease);
    }

    .wa-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }

    /* ---- Media ---- */
    .wa-media {
        position: relative;
        aspect-ratio: 16 / 10;
        background: var(--surface-2);
        overflow: hidden;
    }

    .wa-media img {
        display: block;
        width: 100%;
        max-width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.45s var(--ease);
    }

    .wa-card:hover .wa-media img { transform: scale(1.06); }

    .wa-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.4rem;
        color: var(--white);
    }

    .wa-placeholder i { opacity: 0.65; }
    .wa-ph-image { background: linear-gradient(135deg, #667eea, #764ba2); }
    .wa-ph-video { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .wa-ph-pdf   { background: linear-gradient(135deg, #ff9a9e, #fad0c4); }
    .wa-ph-text  { background: linear-gradient(135deg, var(--accent-3), var(--accent-2)); }

    .wa-play {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 54px;
        height: 54px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        color: var(--white);
        background: rgba(13, 15, 26, 0.55);
        backdrop-filter: blur(3px);
        box-shadow: var(--shadow-md);
        transition: transform 0.28s var(--ease), background 0.28s var(--ease);
    }

    .wa-card:hover .wa-play { transform: translate(-50%, -50%) scale(1.08); background: rgba(13, 15, 26, 0.72); }
    .wa-play.is-youtube { background: #ff0000; }
    .wa-play.is-vimeo   { background: #1ab7ea; }

    .wa-media-top {
        position: absolute;
        inset: 0.7rem 0.7rem auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.4rem;
        pointer-events: none;
    }

    .wa-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        padding: 0.28rem 0.6rem;
        border-radius: var(--radius-pill);
        background: rgba(255, 255, 255, 0.92);
        color: var(--ink);
        box-shadow: var(--shadow-xs);
        white-space: nowrap;
    }

    .wa-tag.is-image { color: #065f46; }
    .wa-tag.is-video { color: #9b1c1c; }
    .wa-tag.is-pdf   { color: #92400e; }
    .wa-tag.is-text  { color: #1e40af; }

    .wa-tag.is-views { background: rgba(13, 15, 26, 0.72); color: var(--white); }

    /* ---- Body ---- */
    .wa-body { padding: 1.15rem 1.15rem 0.9rem; display: flex; flex-direction: column; gap: 0.6rem; flex: 1; }

    .wa-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.02rem;
        line-height: 1.35;
        letter-spacing: -0.4px;
        color: var(--ink);
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .wa-excerpt {
        font-size: 0.85rem;
        color: var(--text-secondary);
        line-height: 1.6;
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .wa-pills { display: flex; flex-wrap: wrap; gap: 0.4rem; }

    .wa-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--text-secondary);
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-pill);
        padding: 0.22rem 0.6rem;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wa-pill i { opacity: 0.7; font-size: 0.68rem; }

    .wa-author {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin-top: auto;
        padding-top: 0.55rem;
        min-width: 0;
    }

    .wa-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        flex-shrink: 0;
        object-fit: cover;
        background: var(--surface-2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        font-size: 0.85rem;
    }

    .wa-author-meta { min-width: 0; line-height: 1.3; }
    .wa-author-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); }
    .wa-author-name {
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--text-primary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .wa-media-meta { display: flex; flex-wrap: wrap; gap: 0.75rem; font-size: 0.74rem; color: var(--text-muted); }
    .wa-media-meta span { display: inline-flex; align-items: center; gap: 0.3rem; }

    /* ---- Footer ---- */
    .wa-footer {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.85rem 1.15rem 1.15rem;
    }

    .wa-btn-view {
        flex: 1 1 auto;
        justify-content: center;
        padding: 0.55rem 1rem;
        font-size: 0.83rem;
        min-width: 0;
    }

    .wa-save {
        flex: 0 0 auto;
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: var(--radius-md);
        border: 1.5px solid var(--border-strong);
        background: var(--white);
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s var(--ease);
    }

    .wa-save:hover { border-color: var(--ink); color: var(--ink); background: var(--surface); }
    .wa-save[aria-pressed="true"] { background: var(--accent); border-color: var(--accent); color: var(--white); }
    .wa-save[aria-pressed="true"]:hover { background: #e6421f; border-color: #e6421f; color: var(--white); }
    .wa-save:disabled { opacity: 0.6; cursor: progress; }

    .wa-count-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        padding: 0 6px;
        height: 20px;
        border-radius: var(--radius-pill);
        background: var(--ink);
        color: var(--white);
        font-size: 0.7rem;
        font-weight: 700;
    }

    /* ============ PAGINATION ============ */
    .wa-pagination { margin-top: 2rem; }
    .wa-pagination nav { display: flex; justify-content: center; }
    .wa-pagination .pagination { flex-wrap: wrap; justify-content: center; gap: 0.35rem; margin: 0; }
    .wa-pagination .page-item .page-link {
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        color: var(--text-secondary);
        font-size: 0.85rem;
        font-weight: 600;
        padding: 0.45rem 0.8rem;
        background: var(--white);
        transition: all 0.2s var(--ease);
    }
    .wa-pagination .page-item .page-link:hover { color: var(--ink); border-color: var(--border-strong); background: var(--surface); }
    .wa-pagination .page-item.active .page-link { background: var(--ink); border-color: var(--ink); color: var(--white); }
    .wa-pagination .page-item.disabled .page-link { opacity: 0.45; }
    .wa-pagination p, .wa-pagination .text-sm { font-size: 0.82rem; color: var(--text-muted); }

    /* ============ EMPTY STATE ============ */
    .wa-empty { text-align: center; padding: 3rem 1rem; }

    .wa-empty-icon {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: var(--surface);
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.7rem;
        margin: 0 auto 1.25rem;
    }

    .wa-empty h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.15rem;
        letter-spacing: -0.4px;
        color: var(--ink);
        margin-bottom: 0.4rem;
    }

    .wa-empty p { font-size: 0.9rem; color: var(--text-secondary); max-width: 420px; margin: 0 auto 1.5rem; }

    @media (max-width: 575.98px) {
        .wa-filters { padding: 1rem; }
        .wa-grid { gap: 1rem; }
        .wa-footer { flex-wrap: wrap; }
        .wa-btn-view { flex: 1 1 100%; }
        .wa-save { width: 100%; }
    }
</style>

<!-- Search and Filter -->
<form class="wa-filters" action="{{ route('working.ads.index') }}" method="GET" role="search">
    <div class="wa-filter-grid">
        <div class="wa-field wa-field-wide">
            <label for="waSearch">Search</label>
            <div class="wa-input-wrap">
                <i class="fas fa-search wa-input-icon" aria-hidden="true"></i>
                <input type="text" id="waSearch" name="search" class="wa-input has-icon"
                       placeholder="Search by title or content..." value="{{ request('search') }}">
            </div>
        </div>

        <div class="wa-field">
            <label for="waType">Type</label>
            <select name="type" id="waType" class="wa-select">
                <option value="">All Types</option>
                @php
                    $types = [
                        'text' => 'Text Content',
                        'image' => 'Image',
                        'video' => 'Video',
                        'pdf' => 'PDF Document'
                    ];
                @endphp
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" {{ request('type') == $key ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="wa-field">
            <label for="waCategory">Category</label>
            <input type="text" id="waCategory" name="category" class="wa-input"
                   placeholder="Category..." value="{{ request('category') }}">
        </div>

        <div class="wa-field">
            <button type="submit" class="btn btn-primary wa-filter-submit">
                <i class="fas fa-filter" aria-hidden="true"></i> Filter
            </button>
        </div>
    </div>
</form>

<!-- Content Grid -->
@if($ads->count() > 0)
<div class="wa-grid">
    @foreach($ads as $ad)
        @php
            $typeKey  = in_array($ad->type, ['image', 'video', 'pdf']) ? $ad->type : 'text';
            $typeIcon = ['image' => 'image', 'video' => 'video', 'pdf' => 'file-pdf', 'text' => 'file-alt'][$typeKey];
            $isSaved  = Auth::user()->savedContents()->where('content_id', $ad->id)->exists();

            $thumbnail = null;
            $thumbnailType = null;

            // Check for images in file_path
            if($ad->file_path && in_array(strtolower(pathinfo($ad->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $thumbnail = \App\Support\FilePreview::storageUrl($ad->file_path);
                $thumbnailType = 'image';
            }
            // Check for video URL thumbnail
            elseif($ad->type == 'video' && $ad->video_url) {
                // Extract YouTube video ID for thumbnail
                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $ad->video_url, $youtubeMatch);
                if($youtubeMatch) {
                    $thumbnail = 'https://img.youtube.com/vi/' . $youtubeMatch[1] . '/mqdefault.jpg';
                    $thumbnailType = 'youtube';
                }

                // Extract Vimeo thumbnail (requires API call, using placeholder for now)
                preg_match('/(?:vimeo\.com\/)(\d+)/i', $ad->video_url, $vimeoMatch);
                if($vimeoMatch) {
                    $thumbnail = asset('images/vimeo-placeholder.jpg');
                    $thumbnailType = 'vimeo';
                }
            }
            // Check for any other file types that might have thumbnails
            elseif($ad->type == 'pdf') {
                $thumbnail = asset('images/pdf-thumbnail.jpg');
                $thumbnailType = 'pdf';
            }
        @endphp

        <article class="wa-card">
            <!-- Thumbnail Section -->
            <div class="wa-media">
                @if($thumbnail)
                    <img src="{{ $thumbnail }}" alt="Cover image for {{ $ad->title }}" loading="lazy"
                         onerror="this.onerror=null; this.src='{{ asset('images/placeholder.jpg') }}';">

                    <!-- Type-specific overlay icons -->
                    @if($thumbnailType == 'youtube')
                        <span class="wa-play is-youtube" aria-hidden="true"><i class="fab fa-youtube"></i></span>
                    @elseif($thumbnailType == 'vimeo')
                        <span class="wa-play is-vimeo" aria-hidden="true"><i class="fab fa-vimeo-v"></i></span>
                    @endif
                @else
                    <!-- Default thumbnail based on content type -->
                    <div class="wa-placeholder wa-ph-{{ $typeKey }}" role="img"
                         aria-label="No cover image for {{ $ad->title }}">
                        <i class="fas fa-{{ $typeIcon }}" aria-hidden="true"></i>
                    </div>

                    @if($ad->type == 'video')
                        <span class="wa-play" aria-hidden="true"><i class="fas fa-play"></i></span>
                    @endif
                @endif

                <div class="wa-media-top">
                    <span class="wa-tag is-{{ $typeKey }}">
                        <i class="fas fa-{{ $typeIcon }}" aria-hidden="true"></i>
                        {{ ucfirst($ad->type ?? 'text') }}
                    </span>
                    <span class="wa-tag is-views">
                        <i class="fas fa-eye" aria-hidden="true"></i> {{ $ad->view_count ?? 0 }}
                    </span>
                    <span class="wa-tag is-views">
                        <i class="fas fa-heart" aria-hidden="true"></i> {{ $ad->likes_count ?? 0 }}
                    </span>
                </div>
            </div>

            <!-- Card Body -->
            <div class="wa-body">
                <h3 class="wa-title">{{ Str::limit($ad->title, 50) }}</h3>

                <p class="wa-excerpt">{{ Str::limit(strip_tags($ad->body ?? ''), 100) }}</p>

                <!-- Metadata -->
                <div class="wa-pills">
                    @if($ad->category && $ad->category !== 'general')
                        <span class="wa-pill">
                            <i class="fas fa-tag" aria-hidden="true"></i>{{ $ad->category }}
                        </span>
                    @endif

                    @if($ad->created_at)
                        <span class="wa-pill">
                            <i class="fas fa-calendar" aria-hidden="true"></i>{{ $ad->created_at->format('M d, Y') }}
                        </span>
                    @endif
                    <span class="wa-pill">
                        <i class="fas fa-heart" aria-hidden="true"></i>{{ $ad->likes_count ?? 0 }}
                    </span>
                    <span class="wa-pill">
                        <i class="fas fa-comment" aria-hidden="true"></i>{{ $ad->comments_count ?? 0 }}
                    </span>

                    @if($ad->file_path)
                        @php $ext = strtoupper(pathinfo($ad->file_path, PATHINFO_EXTENSION)); @endphp
                        <span class="wa-pill">
                            <i class="fas fa-file" aria-hidden="true"></i>{{ $ext }}
                        </span>
                    @endif
                </div>

                <!-- File/Media Indicators -->
                @if($ad->file_path || $ad->video_url)
                    <div class="wa-media-meta">
                        @if($ad->file_path)
                            @php
                                $fileExt = strtolower(pathinfo($ad->file_path, PATHINFO_EXTENSION));
                                $fileIcon = in_array($fileExt, ['mp4', 'webm', 'ogg']) ? 'video' :
                                           (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif']) ? 'image' : 'file');
                            @endphp
                            <span>
                                <i class="fas fa-{{ $fileIcon }}" aria-hidden="true"></i>
                                {{ strtoupper($fileExt) }}
                            </span>
                        @endif

                        @if($ad->video_url)
                            <span>
                                <i class="fab fa-youtube" style="color:#ff0000" aria-hidden="true"></i>
                                Video URL
                            </span>
                        @endif
                    </div>
                @endif

                <!-- Author Info -->
                <div class="wa-author">
                    @if($ad->creator && $ad->creator->profile_image)
                        <img src="{{ \App\Support\FilePreview::storageUrl($ad->creator->profile_image) }}"
                             alt="Profile photo of {{ $ad->creator->name }}" class="wa-avatar" loading="lazy">
                    @else
                        <span class="wa-avatar" aria-hidden="true"><i class="fas fa-user"></i></span>
                    @endif
                    <div class="wa-author-meta">
                        <div class="wa-author-label">Posted by</div>
                        <div class="wa-author-name">{{ $ad->creator->name ?? 'Unknown' }}</div>
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="wa-footer">
                <a href="{{ route('working.ads.show', $ad->id) }}" class="btn btn-primary wa-btn-view">
                    <i class="fas fa-eye" aria-hidden="true"></i> View Details
                </a>

                <button type="button"
                        class="wa-save toggle-save"
                        data-ad-id="{{ $ad->id }}"
                        data-saved="{{ $isSaved ? 'true' : 'false' }}"
                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                        aria-label="{{ $isSaved ? 'Remove ' . $ad->title . ' from saved items' : 'Save ' . $ad->title . ' to your saved items' }}">
                    <i class="{{ $isSaved ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i>
                </button>
            </div>
        </article>
    @endforeach
</div>

<!-- Pagination -->
<div class="wa-pagination">
    {{ $ads->appends(request()->query())->links('pagination::bootstrap-5') }}
</div>

@else
<div class="wa-empty">
    <div class="wa-empty-icon"><i class="fas fa-newspaper" aria-hidden="true"></i></div>
    <h3>No content found</h3>
    <p>Try adjusting your search criteria or check back later for new content.</p>
    <a href="{{ route('working.ads.index') }}" class="btn btn-primary">
        <i class="fas fa-redo" aria-hidden="true"></i> Clear Filters
    </a>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle save ad functionality
    document.querySelectorAll('.toggle-save').forEach(button => {
        button.addEventListener('click', function() {
            const adId = this.dataset.adId;
            const icon = this.querySelector('i');

            // Disable button during request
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
                    // Update button state
                    this.dataset.saved = data.saved ? 'true' : 'false';
                    this.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                    this.setAttribute('aria-label', data.saved ? 'Remove from saved items' : 'Save to your saved items');

                    // Update icon
                    icon.classList.toggle('fa-solid', !!data.saved);
                    icon.classList.toggle('fa-regular', !data.saved);

                    // Update saved count in header
                    const savedCountBadge = document.getElementById('waSavedCount');
                    if (savedCountBadge && typeof data.count !== 'undefined') {
                        savedCountBadge.textContent = data.count;
                    }

                    // Show success message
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
    });

    // Toast notification function
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'wa-toast';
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

    // Auto-submit form when select changes
    const typeSelect = document.querySelector('select[name="type"]');
    if (typeSelect) {
        typeSelect.addEventListener('change', function() {
            this.closest('form').submit();
        });
    }

    const categoryInput = document.querySelector('input[name="category"]');
    if (categoryInput) {
        categoryInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                this.closest('form').submit();
            }
        });
    }
});
</script>
@endpush
