@extends('layouts.franchising-admin')

@section('title', 'Review Content - ' . $content->title)

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Content Review</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('franchising-admin.content.index') }}">Content Management</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Review</li>
                        </ol>
                    </nav>
                </div>
                <a href="{{ route('franchising-admin.content.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Content Details</h5>
                        <span class="badge bg-{{ $content->status == 'approved' ? 'success' : ($content->status == 'rejected' ? 'danger' : 'warning') }}">
                            {{ ucfirst($content->status) }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <h3 class="mb-3">{{ $content->title }}</h3>

                    <div class="mb-4">
                        <div class="row mb-2">
                            <div class="col-md-4 text-muted">Author:</div>
                            <div class="col-md-8">{{ $content->user->name ?? 'Unknown' }}</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-4 text-muted">Type:</div>
                            <div class="col-md-8">{{ $content->type ?? 'Article' }}</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-4 text-muted">Submitted:</div>
                            <div class="col-md-8">{{ $content->created_at->format('F d, Y \a\t h:i A') }}</div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-4 text-muted">Last Updated:</div>
                            <div class="col-md-8">{{ $content->updated_at->format('F d, Y \a\t h:i A') }}</div>
                        </div>
                    </div>

                    <hr>

                    <div class="mt-4">
                        <h5>Content</h5>
                        <div class="content-body mt-3 p-3 border rounded bg-light">
                            {!! $content->body ?? $content->content !!}
                        </div>
                    </div>

                    @php
                        $previewFiles = \App\Support\FilePreview::items(array_merge(
                            array_filter([\App\Support\FilePreview::fromStorage($content->file_path)]),
                            array_filter([\App\Support\FilePreview::fromStorage($content->image_path ?? null)]),
                            \App\Support\FilePreview::fromImages($content->images ?? [])
                        ));
                    @endphp
                    @if(count($previewFiles) || ($content->video_url ?? null))
                        <div class="mt-4">
                            <x-content-viewer :files="$previewFiles" :video-url="$content->video_url ?? null" heading="Attached media" />
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Review Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        @if($content->status == 'pending')
                            <form action="{{ route('franchising-admin.content.approve', $content) }}" method="POST" class="d-grid">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success btn-lg"
                                        onclick="return confirm('Approve this content?')">
                                    <i class="bi bi-check-lg"></i> Approve Content
                                </button>
                            </form>

                            <form action="{{ route('franchising-admin.content.reject', $content) }}" method="POST" class="d-grid">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-danger btn-lg"
                                        onclick="return confirm('Reject this content?')">
                                    <i class="bi bi-x-lg"></i> Reject Content
                                </button>
                            </form>
                        @elseif($content->status == 'approved')
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i>
                                This content was approved on {{ $content->updated_at->format('M d, Y') }}
                            </div>
                        @elseif($content->status == 'rejected')
                            <div class="alert alert-danger">
                                <i class="bi bi-x-circle"></i>
                                This content was rejected on {{ $content->updated_at->format('M d, Y') }}
                            </div>
                        @endif

                        <hr>

                        <a href="{{ route('franchising-admin.content.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-list"></i> View All Submissions
                        </a>
                    </div>
                </div>
            </div>

            <div class="card shadow mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Quick Stats</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="p-3">
                                <h3 class="text-primary">{{ \App\Models\Content::where('status', 'pending')->count() }}</h3>
                                <small class="text-muted">Pending</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3">
                                <h3 class="text-success">{{ \App\Models\Content::where('status', 'approved')->count() }}</h3>
                                <small class="text-muted">Approved</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
