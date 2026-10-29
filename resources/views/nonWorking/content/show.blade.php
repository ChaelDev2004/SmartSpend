@extends('layouts.nonworking')

@section('title', $content->title)
@section('page-title', $content->title)

@section('page-actions')
    <a href="{{ route('nonWorking.content.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Content
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-8">
        <!-- Main Content Card -->
        <div class="card shadow-sm mb-4">
            @php
                $previewFiles = \App\Support\FilePreview::items(array_merge(
                    \App\Support\FilePreview::fromImages($content->images ?? []),
                    array_filter([\App\Support\FilePreview::fromStorage($content->file_path)])
                ));
            @endphp
            @if(count($previewFiles) || $content->video_url)
                <div class="p-3">
                    <x-content-viewer :files="$previewFiles" :video-url="$content->video_url" heading="Content preview" />
                </div>
            @endif

            <div class="card-body">
                <!-- Metadata Bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom">
                    <div class="d-flex flex-wrap gap-3">
                        <!-- Type Badge -->
                        @php
                            $typeColors = [
                                'text' => 'info',
                                'image' => 'success',
                                'video' => 'warning',
                                'pdf' => 'danger'
                            ];
                            $typeColor = $typeColors[$content->type] ?? 'secondary';
                        @endphp
                        <span class="badge bg-{{ $typeColor }} px-3 py-2">
                            <i class="fas
                                @if($content->type === 'text') fa-file-alt
                                @elseif($content->type === 'image') fa-image
                                @elseif($content->type === 'video') fa-video
                                @elseif($content->type === 'pdf') fa-file-pdf
                                @else fa-file
                                @endif me-1"></i>
                            {{ ucfirst($content->type) }}
                        </span>

                        <!-- Category -->
                        @if($content->category)
                            <span class="badge bg-secondary px-3 py-2">
                                <i class="fas fa-tag me-1"></i> {{ $content->category }}
                            </span>
                        @endif

                        <!-- Status -->
                        <span class="badge bg-success px-3 py-2">
                            <i class="fas fa-check-circle me-1"></i> Approved
                        </span>
                    </div>

                    <div class="text-muted small">
                        <i class="fas fa-eye me-1"></i> {{ number_format($content->view_count ?? 0) }} views
                        <span class="ms-3"><i class="fas fa-heart me-1"></i> {{ number_format($content->likes_count ?? 0) }} likes</span>
                        <span class="ms-3"><i class="fas fa-comment me-1"></i> {{ number_format($content->comments_count ?? 0) }} comments</span>
                    </div>
                </div>

                <!-- Content Body -->
                <div class="content-body">
                    <h2 class="h3 mb-4">{{ $content->title }}</h2>
                    @if($content->body)
                        <div class="content-text">{!! nl2br(e($content->body)) !!}</div>
                    @endif
                </div>
            </div>

            <div class="card-footer bg-transparent">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                            <i class="fas fa-user text-primary"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Published by</small>
                            <strong>{{ $content->creator->name ?? 'Unknown' }}</strong>
                        </div>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block">Published on</small>
                        <strong>{{ $content->created_at->format('F d, Y') }}</strong>
                        <br>
                        <small class="text-muted">{{ $content->created_at->format('h:i A') }}</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <x-content-engagement :content="$content" />
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Author Info Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="mb-0">About the Author</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    @if($content->creator && $content->creator->profile_image)
                        <img src="{{ asset('storage/' . $content->creator->profile_image) }}"
                             alt="{{ $content->creator->name }}"
                             class="rounded-circle mb-2"
                             style="width:72px;height:72px;object-fit:cover;">
                    @else
                        <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex p-3 mb-2">
                            <i class="fas fa-user-circle fa-3x text-primary"></i>
                        </div>
                    @endif
                    <h6>
                        @if($content->creator)
                            <a href="{{ route('nonWorking.members.show', $content->creator) }}">{{ $content->creator->name }}</a>
                        @else
                            Unknown
                        @endif
                    </h6>
                    @if(optional(optional($content->creator)->profile)->bio)
                        <p class="text-muted small mb-0">{{ $content->creator->profile->bio }}</p>
                    @endif
                </div>
                <hr>
                <div class="small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Content:</span>
                        <strong>{{ $content->creator ? $content->creator->contents()->count() : 0 }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Member since:</span>
                        <strong>{{ $content->creator ? $content->creator->created_at->format('M Y') : 'N/A' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Content -->
        @if(isset($relatedContent) && $relatedContent->count() > 0)
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">Related Content</h5>
                </div>
                <div class="card-body">
                    @foreach($relatedContent as $related)
                        <div class="mb-3 pb-3 border-bottom">
                            <h6>
                                <a href="{{ route('nonWorking.content.show', $related->id) }}" class="text-decoration-none">
                                    {{ Str::limit($related->title, 40) }}
                                </a>
                            </h6>
                            <div class="small text-muted">
                                <span class="badge bg-info">{{ ucfirst($related->type) }}</span>
                                <span class="ms-2">
                                    <i class="fas fa-calendar"></i> {{ $related->created_at->format('M d, Y') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<style>
    .content-text {
        line-height: 1.8;
        font-size: 1.1rem;
    }
    .content-text p {
        margin-bottom: 1.5rem;
    }
</style>
@endsection
