@extends('layouts.nonworking')

@section('title', 'Approved Content')
@section('page-title', 'Approved Content')

@section('page-actions')
    <div class="d-flex gap-2">
        <!-- Search Form -->
        <form method="GET" action="{{ route('nonWorking.content.index') }}" class="d-flex">
            <input type="text"
                   name="search"
                   class="form-control form-control-sm"
                   placeholder="Search content..."
                   value="{{ request('search') }}"
                   style="min-width: 250px;">
            <button type="submit" class="btn btn-sm btn-primary ms-2">
                <i class="fas fa-search"></i>
            </button>
        </form>

        <!-- Filter Dropdown -->
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="fas fa-filter"></i> Filter
            </button>
            <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 250px;">
                <form method="GET" action="{{ route('nonWorking.content.index') }}">
                    @if(request('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif

                    <div class="mb-3">
                        <label class="form-label">Content Type</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="all">All Types</option>
                            @foreach($types as $typeKey => $typeName)
                                <option value="{{ $typeKey }}" {{ request('type') == $typeKey ? 'selected' : '' }}>
                                    {{ $typeName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select form-select-sm">
                            <option value="all">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Sort By</label>
                        <select name="sort" class="form-select form-select-sm">
                            <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Latest First</option>
                            <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                            <option value="title_asc" {{ request('sort') == 'title_asc' ? 'selected' : '' }}>Title A-Z</option>
                            <option value="title_desc" {{ request('sort') == 'title_desc' ? 'selected' : '' }}>Title Z-A</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        <a href="{{ route('nonWorking.content.index') }}" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Approved Content</h5>
                @if(request('search') || request('type') || request('category'))
                    <small class="text-muted">
                        Filtered results
                        <a href="{{ route('nonWorking.content.index') }}" class="ms-2 text-danger">
                            <i class="fas fa-times"></i> Clear all filters
                        </a>
                    </small>
                @endif
            </div>
            <div class="card-body">
                @if($contents->count() > 0)
                    <div class="row">
                        @foreach($contents as $content)
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 shadow-sm">
                                    <!-- Content Preview based on type -->
                                    <div class="content-preview" style="height: 160px; overflow: hidden;">
                                        @if($content->type === 'image' && $content->file_path)
                                            <img src="{{ $content->file_url ?? \App\Support\FilePreview::storageUrl($content->file_path) }}"
                                                 class="card-img-top w-100 h-100"
                                                 alt="{{ $content->title }}"
                                                 style="object-fit: cover;">
                                        @elseif($content->type === 'video' && $content->video_url)
                                            <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                                <i class="fas fa-video fa-3x text-primary"></i>
                                                <span class="ms-2">Video Content</span>
                                            </div>
                                        @elseif($content->type === 'pdf' && $content->file_path)
                                            <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                                <i class="fas fa-file-pdf fa-3x text-danger"></i>
                                                <span class="ms-2">PDF Document</span>
                                            </div>
                                        @else
                                            <div class="bg-light d-flex align-items-center justify-content-center h-100">
                                                <i class="fas fa-newspaper fa-3x text-secondary"></i>
                                                <span class="ms-2">{{ ucfirst($content->type) }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="card-body">
                                        <h5 class="card-title">{{ Str::limit($content->title, 50) }}</h5>

                                        <!-- Content excerpt from body -->
                                        <p class="card-text text-muted small">
                                            {{ Str::limit(strip_tags($content->body), 100) }}
                                        </p>

                                        <div class="d-flex flex-wrap gap-2 mb-2">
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
                                            <span class="badge bg-{{ $typeColor }}">
                                                {{ ucfirst($content->type) }}
                                            </span>

                                            <!-- Category Badge -->
                                            @if($content->category)
                                                <span class="badge bg-secondary">
                                                    {{ $content->category }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                {{ $content->creator->name ?? 'Unknown' }}
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                {{ $content->created_at->format('M d, Y') }}
                                            </small>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-eye me-1"></i>
                                                {{ number_format($content->view_count ?? 0) }} views
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-heart me-1"></i>{{ $content->likes_count ?? 0 }}
                                                <i class="fas fa-comment ms-2 me-1"></i>{{ $content->comments_count ?? 0 }}
                                            </small>
                                        </div>
                                    </div>

                                    <div class="card-footer bg-transparent border-top-0">
                                        <a href="{{ route('nonWorking.content.show', $content->id) }}"
                                           class="btn btn-outline-primary w-100">
                                            <i class="fas fa-eye me-1"></i> Read More
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $contents->withQueryString()->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h5>No content found</h5>
                        <p class="text-muted">
                            @if(request('search') || request('type') || request('category'))
                                No results match your filters.
                                <br>
                                <a href="{{ route('nonWorking.content.index') }}" class="btn btn-link">Clear all filters</a>
                            @else
                                No approved content available at the moment.
                            @endif
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
