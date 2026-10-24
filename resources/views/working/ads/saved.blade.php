@extends('layouts.nonworking')

@section('title', 'Saved Ads')
@section('page-title', 'Saved Ads')
@section('page-description', 'View your saved advertisements')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Saved Ads</span>
@endsection

@section('page-actions')
<a href="{{ route('nonWorking.content.index') }}" class="btn btn-outline">
    <i class="fas fa-bullhorn" aria-hidden="true"></i> Browse All Ads
</a>
@endsection

@section('content')
<style>
    .wsv-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr));
        gap: 1.35rem;
    }

    .wsv-card {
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

    .wsv-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }

    .wsv-media {
        position: relative;
        aspect-ratio: 16 / 10;
        background: var(--surface-2);
        overflow: hidden;
    }

    .wsv-media img {
        display: block;
        width: 100%;
        max-width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.45s var(--ease);
    }

    .wsv-card:hover .wsv-media img { transform: scale(1.06); }

    .wsv-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.4rem;
        color: var(--white);
        background: linear-gradient(135deg, var(--accent-3), var(--accent-2));
    }

    .wsv-placeholder i { opacity: 0.65; }

    .wsv-media-top {
        position: absolute;
        inset: 0.7rem 0.7rem auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.4rem;
        pointer-events: none;
    }

    .wsv-tag {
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

    .wsv-tag.is-saved { background: var(--accent); color: var(--white); }

    .wsv-body { padding: 1.15rem 1.15rem 0.9rem; display: flex; flex-direction: column; gap: 0.6rem; flex: 1; }

    .wsv-title {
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

    .wsv-excerpt {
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

    .wsv-price {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        color: var(--accent);
        margin: 0;
    }

    .wsv-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-top: auto;
        padding-top: 0.3rem;
    }

    .wsv-pill {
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

    .wsv-pill i { opacity: 0.7; font-size: 0.68rem; }

    .wsv-footer {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.85rem 1.15rem 1.15rem;
    }

    .wsv-btn-view {
        flex: 1 1 auto;
        justify-content: center;
        padding: 0.55rem 1rem;
        font-size: 0.83rem;
        min-width: 0;
    }

    .wsv-remove {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        min-width: 40px;
        height: 40px;
        padding: 0 0.85rem;
        border-radius: var(--radius-md);
        border: 1.5px solid var(--border-strong);
        background: var(--accent);
        color: var(--white);
        border-color: var(--accent);
        font-family: 'DM Sans', sans-serif;
        font-size: 0.83rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s var(--ease);
    }

    .wsv-remove:hover { background: #e6421f; border-color: #e6421f; color: var(--white); }
    .wsv-remove:disabled { opacity: 0.6; cursor: progress; }

    .wsv-pagination { margin-top: 2rem; }
    .wsv-pagination nav { display: flex; justify-content: center; }
    .wsv-pagination .pagination { flex-wrap: wrap; justify-content: center; gap: 0.35rem; margin: 0; }
    .wsv-pagination .page-item .page-link {
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        color: var(--text-secondary);
        font-size: 0.85rem;
        font-weight: 600;
        padding: 0.45rem 0.8rem;
        background: var(--white);
        transition: all 0.2s var(--ease);
    }
    .wsv-pagination .page-item .page-link:hover { color: var(--ink); border-color: var(--border-strong); background: var(--surface); }
    .wsv-pagination .page-item.active .page-link { background: var(--ink); border-color: var(--ink); color: var(--white); }
    .wsv-pagination .page-item.disabled .page-link { opacity: 0.45; }
    .wsv-pagination p, .wsv-pagination .text-sm { font-size: 0.82rem; color: var(--text-muted); }

    .wsv-empty { text-align: center; padding: 3rem 1rem; }

    .wsv-empty-icon {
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

    .wsv-empty h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.15rem;
        letter-spacing: -0.4px;
        color: var(--ink);
        margin-bottom: 0.4rem;
    }

    .wsv-empty p { font-size: 0.9rem; color: var(--text-secondary); max-width: 420px; margin: 0 auto 1.5rem; }

    @media (max-width: 575.98px) {
        .wsv-grid { gap: 1rem; }
        .wsv-footer { flex-wrap: wrap; }
        .wsv-btn-view, .wsv-remove { flex: 1 1 100%; }
    }
</style>

@php
    // Safely get saved ads
    $savedAds = $savedAds ?? collect();
@endphp

@if($savedAds->count() > 0)
<div class="wsv-grid">
    @foreach($savedAds as $saved)
        @php
            $ad = $saved->content ?? $saved;
        @endphp

        @if($ad && $ad->status == 'approved')
        <article class="wsv-card wsv-item">
            <div class="wsv-media">
                @if($ad->first_image)
                <img src="{{ \Illuminate\Support\Str::startsWith((string) $ad->first_image, ['http://', 'https://', '/media/', '/storage/']) ? $ad->first_image : \App\Support\FilePreview::storageUrl($ad->first_image) }}" alt="Cover image for {{ $ad->title }}" loading="lazy">
                @else
                <div class="wsv-placeholder" role="img" aria-label="No cover image for {{ $ad->title }}">
                    <i class="fas fa-bullhorn" aria-hidden="true"></i>
                </div>
                @endif

                <div class="wsv-media-top">
                    <span class="wsv-tag">{{ $ad->type }}</span>
                    <span class="wsv-tag is-saved">
                        <i class="fas fa-bookmark" aria-hidden="true"></i> Saved
                    </span>
                </div>
            </div>

            <div class="wsv-body">
                <h3 class="wsv-title">{{ Str::limit($ad->title, 40) }}</h3>

                <p class="wsv-excerpt">{{ Str::limit(strip_tags($ad->description ?? $ad->body ?? ''), 100) }}</p>

                @if($ad->price)
                <p class="wsv-price">{{ $ad->formatted_price }}</p>
                @endif

                <div class="wsv-meta">
                    <span class="wsv-pill">
                        <i class="fas fa-user" aria-hidden="true"></i>{{ $ad->user->name ?? 'Unknown' }}
                    </span>
                    @if($ad->created_at)
                    <span class="wsv-pill">
                        <i class="fas fa-clock" aria-hidden="true"></i>{{ $ad->created_at->diffForHumans() }}
                    </span>
                    @endif
                    <span class="wsv-pill">
                        <i class="fas fa-eye" aria-hidden="true"></i>{{ $ad->view_count ?? 0 }} views
                    </span>
                </div>
            </div>

            <div class="wsv-footer">
                <a href="{{ route('nonWorking.content.show', $ad->id) }}" class="btn btn-primary wsv-btn-view">
                    <i class="fas fa-eye" aria-hidden="true"></i> View Details
                </a>

                <button type="button" class="wsv-remove remove-saved"
                        data-ad-id="{{ $ad->id }}"
                        aria-pressed="true"
                        aria-label="Remove {{ $ad->title }} from saved items">
                    <i class="fas fa-trash" aria-hidden="true"></i> Remove
                </button>
            </div>
        </article>
        @endif
    @endforeach
</div>

<!-- Pagination -->
@if(method_exists($savedAds, 'links'))
<div class="wsv-pagination">
    {{ $savedAds->links('pagination::bootstrap-5') }}
</div>
@endif

@else
<div class="wsv-empty">
    <div class="wsv-empty-icon"><i class="fas fa-bookmark" aria-hidden="true"></i></div>
    <h3>No saved ads</h3>
    <p>You haven't saved any ads yet. Browse the content library and bookmark anything you want to revisit later.</p>
    <a href="{{ route('nonWorking.content.index') }}" class="btn btn-primary">
        <i class="fas fa-search" aria-hidden="true"></i> Browse Ads
    </a>
</div>
@endif
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Remove saved ad
    $('.remove-saved').click(function() {
        const button = $(this);
        const adId = button.data('ad-id');

        if (!confirm('Are you sure you want to remove this ad from saved items?')) {
            return;
        }

        $.ajax({
            url: '{{ route("working.ads.save", ":id") }}'.replace(':id', adId),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            beforeSend: function() {
                button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Removing...');
            },
            success: function(response) {
                if (response.success) {
                    // Remove the card
                    button.closest('.wsv-item').fadeOut(300, function() {
                        $(this).remove();

                        // Show message if no more saved items
                        if ($('.remove-saved').length === 0) {
                            location.reload();
                        }
                    });

                    showToast('Ad removed from saved items', 'success');
                } else {
                    showToast(response.message || 'Something went wrong', 'error');
                }
            },
            error: function() {
                showToast('Something went wrong!', 'error');
            },
            complete: function() {
                button.prop('disabled', false).html('<i class="fas fa-trash" aria-hidden="true"></i> Remove');
            }
        });
    });

    function showToast(message, type) {
        const toast = $('<div role="status"></div>').css({
            position: 'fixed',
            bottom: '1.5rem',
            left: '50%',
            transform: 'translateX(-50%)',
            background: type === 'success' ? '#0d0f1a' : '#ef4444',
            color: '#fff',
            padding: '0.75rem 1.5rem',
            borderRadius: '999px',
            fontFamily: "'DM Sans', sans-serif",
            fontSize: '0.85rem',
            fontWeight: '600',
            boxShadow: '0 8px 24px rgba(0,0,0,0.18)',
            zIndex: 9999,
            maxWidth: 'calc(100vw - 2rem)'
        }).text(message);

        $('body').append(toast);

        setTimeout(() => {
            toast.fadeOut(250, function() { $(this).remove(); });
        }, 3000);
    }
});
</script>
@endpush
