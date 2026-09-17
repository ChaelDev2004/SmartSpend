@extends('layouts.documents')

@section('title', $document->title)

@section('content')
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="py-3 bg-light">
        <div class="container">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('nonWorking.documents.public.index') }}">
                        <i class="fas fa-home me-1"></i> Document Library
                    </a>
                </li>
                @if($document->category)
                    <li class="breadcrumb-item">
                        <a href="{{ route('nonWorking.documents.public.index', ['category' => $document->category]) }}">
                            {{ $document->category }}
                        </a>
                    </li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ Str::limit($document->title, 40) }}</li>
            </ol>
        </div>
    </nav>

    <!-- Document Details -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Document Info -->
                <div class="col-lg-8 mb-4">
                    <div class="document-detail-card p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                @if($document->is_featured)
                                    <span class="featured-badge">
                                        <i class="fas fa-star me-1"></i> Featured
                                    </span>
                                @endif
                                <h1 class="h3 fw-bold mb-2">{{ $document->title }}</h1>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="me-3">
                                        <i class="{{ $document->file_icon }} fa-3x text-primary"></i>
                                    </div>
                                    <div>
                                        <div class="mb-1">
                                            <span class="badge bg-secondary">{{ strtoupper($document->file_type) }}</span>
                                            <span class="badge bg-light text-dark ms-2">{{ $document->file_size_formatted }}</span>
                                        </div>
                                        <div class="text-muted">
                                            <small>
                                                <i class="fas fa-download me-1"></i> {{ $document->download_count }} downloads
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-calendar me-1"></i> {{ $document->created_at->format('M d, Y') }}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary dropdown-toggle" type="button"
                                        data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('nonWorking.documents.public.download', $document) }}">
                                            <i class="fas fa-download me-2"></i> Download
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item copy-link"
                                           href="{{ route('nonWorking.documents.public.show', $document) }}">
                                            <i class="fas fa-link me-2"></i> Copy Link
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="mailto:?subject={{ urlencode($document->title) }}&body={{ urlencode(route('nonWorking.documents.public.show', $document)) }}">
                                            <i class="fas fa-share-alt me-2"></i> Share via Email
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Document Description -->
                        @if($document->description)
                            <div class="mb-4">
                                <h5 class="mb-3"><i class="fas fa-align-left me-2"></i> Description</h5>
                                <div class="p-3 bg-light rounded">
                                    {!! nl2br(e($document->description)) !!}
                                </div>
                            </div>
                        @endif

                        @auth
                            <div class="mb-4">
                                <h5 class="mb-3"><i class="fas fa-heart me-2"></i> Engagement</h5>
                                <x-document-engagement :document="$document" />
                            </div>
                        @endauth

                        <!-- Document Details -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded h-100">
                                    <h6 class="mb-3 text-muted"><i class="fas fa-info-circle me-2"></i> Document Details</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <th width="40%">Category:</th>
                                            <td>{{ $document->category ?? 'Uncategorized' }}</td>
                                        </tr>
                                        <tr>
                                            <th>File Name:</th>
                                            <td class="text-monospace">{{ $document->file_name }}</td>
                                        </tr>
                                        <tr>
                                            <th>File Type:</th>
                                            <td>{{ strtoupper($document->file_type) }}</td>
                                        </tr>
                                        <tr>
                                            <th>File Size:</th>
                                            <td>{{ $document->file_size_formatted }}</td>
                                        </tr>
                                        <tr>
                                            <th>Uploaded:</th>
                                            <td>{{ $document->created_at->format('F d, Y \a\t h:i A') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Uploaded By:</th>
                                            <td>{{ $document->uploader->name ?? 'System Admin' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded h-100">
                                    <h6 class="mb-3 text-muted"><i class="fas fa-users me-2"></i> Access Information</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <th width="40%">Viewable By:</th>
                                            <td>
                                                @foreach(json_decode($document->viewable_by) as $role)
                                                    <span class="badge bg-info me-1 mb-1">{{ ucfirst(str_replace('_', ' ', $role)) }}</span>
                                                @endforeach
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Status:</th>
                                            <td>
                                                @if($document->is_published)
                                                    <span class="badge bg-success">Published</span>
                                                @else
                                                    <span class="badge bg-warning">Draft</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Last Updated:</th>
                                            <td>{{ $document->updated_at->format('F d, Y') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center mb-4">
                            <a href="{{ route('nonWorking.documents.public.download', $document) }}"
                               class="btn btn-success btn-lg download-btn">
                                <i class="fas fa-download me-2"></i> Download Document
                            </a>
                        </div>

                        <div class="mt-4">
                            <x-content-viewer
                                :files="[\App\Support\FilePreview::fromStorage(
                                    $document->file_path,
                                    $document->file_name,
                                    $document->file_type,
                                    route('nonWorking.documents.public.view', $document),
                                    route('nonWorking.documents.public.download', $document)
                                )]"
                                heading="Document preview"
                            />
                        </div>
                    </div>

                    <!-- Related Documents -->
                    @if($relatedDocuments->count() > 0)
                        <div class="document-detail-card p-4">
                            <h5 class="mb-4"><i class="fas fa-file-alt me-2"></i> Related Documents</h5>
                            <div class="row g-3">
                                @foreach($relatedDocuments as $related)
                                    <div class="col-md-6">
                                        <div class="p-3 border rounded d-flex align-items-center">
                                            <div class="me-3">
                                                <i class="{{ $related->file_icon }} fa-2x text-muted"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">{{ Str::limit($related->title, 40) }}</h6>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="badge bg-light text-dark">{{ strtoupper($related->file_type) }}</span>
                                                    <a href="{{ route('nonWorking.documents.public.show', $related) }}"
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Quick Actions Card -->
                    <div class="sidebar-card bg-white rounded p-4 mb-4">
                        <h5 class="mb-4"><i class="fas fa-bolt me-2"></i> Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="{{ route('nonWorking.documents.public.download', $document) }}"
                               class="btn btn-success btn-lg download-btn mb-3">
                                <i class="fas fa-download me-2"></i> Download Now
                            </a>

                            <div class="btn-group" role="group">
                                <a href="mailto:?subject={{ urlencode('Check out: ' . $document->title) }}&body={{ urlencode('I found this document interesting: ' . route('nonWorking.documents.public.show', $document)) }}"
                                   class="btn btn-outline-primary">
                                    <i class="fas fa-envelope"></i>
                                </a>
                                <a href="#" class="btn btn-outline-primary copy-link"
                                   data-url="{{ route('nonWorking.documents.public.show', $document) }}">
                                    <i class="fas fa-link"></i>
                                </a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('nonWorking.documents.public.show', $document)) }}"
                                   class="btn btn-outline-primary" target="_blank">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('nonWorking.documents.public.show', $document)) }}&text={{ urlencode($document->title) }}"
                                   class="btn btn-outline-primary" target="_blank">
                                    <i class="fab fa-twitter"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Document Statistics -->
                    <div class="sidebar-card bg-white rounded p-4 mb-4">
                        <h5 class="mb-4"><i class="fas fa-chart-line me-2"></i> Document Statistics</h5>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="stat-icon text-primary">
                                        <i class="fas fa-download"></i>
                                    </div>
                                    <div class="stat-number">{{ $document->download_count }}</div>
                                    <small class="text-muted">Total Downloads</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="stat-icon text-success">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="stat-number">{{ $document->file_size_formatted }}</div>
                                    <small class="text-muted">File Size</small>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="text-center">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i> Last downloaded:
                                {{ $document->updated_at->diffForHumans() }}
                            </small>
                        </div>
                    </div>

                    <!-- Security Info -->
                    <div class="sidebar-card bg-white rounded p-4 mb-4">
                        <h5 class="mb-4"><i class="fas fa-shield-alt me-2"></i> Security Information</h5>
                        <div class="alert alert-success">
                            <div class="d-flex">
                                <i class="fas fa-check-circle fa-2x me-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">Verified Document</h6>
                                    <p class="mb-0 small">This document has been verified by the administration and is safe to download.</p>
                                </div>
                            </div>
                        </div>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                <small>Scanned for viruses</small>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                <small>Authentic source</small>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                <small>Latest version available</small>
                            </li>
                        </ul>
                    </div>

                    <!-- Need Help? -->
                    <div class="sidebar-card bg-white rounded p-4">
                        <h5 class="mb-4"><i class="fas fa-question-circle me-2"></i> Need Help?</h5>
                        <p class="text-muted small mb-3">Having trouble viewing or downloading this document?</p>
                        <div class="d-grid gap-2">
                            <a href="mailto:support@example.com" class="btn btn-outline-primary">
                                <i class="fas fa-envelope me-2"></i> Contact Support
                            </a>
                            <a href="{{ route('nonWorking.documents.public.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i> Back to Library
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Similar Documents -->
    @if($similarDocuments->count() > 0)
        <section class="py-5 bg-light">
            <div class="container">
                <h3 class="mb-4"><i class="fas fa-folder me-2"></i> Similar Documents</h3>
                <div class="row g-4">
                    @foreach($similarDocuments as $similar)
                        <div class="col-md-6 col-lg-3">
                            <div class="document-card bg-white">
                                <div class="p-3">
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="{{ $similar->file_icon }} fa-2x me-3"></i>
                                        <div>
                                            <h6 class="fw-bold mb-0">{{ Str::limit($similar->title, 40) }}</h6>
                                            <small class="text-muted">{{ $similar->category ?? 'Uncategorized' }}</small>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="file-size-badge">{{ $similar->file_size_formatted }}</span>
                                        <div class="btn-group">
                                            <a href="{{ route('nonWorking.documents.public.show', $similar) }}"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('nonWorking.documents.public.download', $similar) }}"
                                               class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Copy link functionality
        $('.copy-link').click(function(e) {
            e.preventDefault();
            let url = $(this).data('url') || window.location.href;

            // Create a temporary input element
            const tempInput = $('<input>');
            $('body').append(tempInput);
            tempInput.val(url).select();

            // Copy to clipboard
            document.execCommand('copy');
            tempInput.remove();

            // Show success message
            const button = $(this);
            const originalHtml = button.html();
            button.html('<i class="fas fa-check me-1"></i> Copied!');
            button.removeClass('btn-outline-primary').addClass('btn-success');

            setTimeout(function() {
                button.html(originalHtml);
                button.removeClass('btn-success').addClass('btn-outline-primary');
            }, 2000);
        });

        // Download button animation
        $('.download-btn').click(function(e) {
            const button = $(this);
            const originalHtml = button.html();

            button.html('<i class="fas fa-spinner fa-spin me-2"></i> Downloading...');
            button.prop('disabled', true);

            // Re-enable button after 3 seconds (in case download doesn't trigger page change)
            setTimeout(function() {
                button.html(originalHtml);
                button.prop('disabled', false);
            }, 3000);
        });

        // Smooth scroll to sections
        $('a[href^="#"]').on('click', function(event) {
            if (this.hash !== "") {
                event.preventDefault();
                const hash = this.hash;
                $('html, body').animate({
                    scrollTop: $(hash).offset().top - 70
                }, 800);
            }
        });

        // Share buttons
        $('.share-btn').click(function(e) {
            e.preventDefault();
            const platform = $(this).data('platform');
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent('{{ $document->title }}');

            let shareUrl;
            switch(platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                    break;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}`;
                    break;
                case 'linkedin':
                    shareUrl = `https://www.linkedin.com/shareArticle?mini=true&url=${url}&title=${title}`;
                    break;
                default:
                    return;
            }

            window.open(shareUrl, '_blank', 'width=600,height=400');
        });
    });
</script>
@endpush
