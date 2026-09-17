@extends('layouts.documents')

@section('title', 'Document Library')

@section('content')
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-3">Document Library</h1>
                    <p class="lead mb-4">Access and download official documents, reports, and resources shared by the administration.</p>

                    <!-- Role-Based Welcome Message -->
                    @auth
                        <div class="alert alert-info mb-4">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-user-tag fa-2x me-3"></i>
                                <div>
                                    <h6 class="mb-1">Welcome, {{ auth()->user()->name }}!</h6>
                                    <p class="mb-0">You are logged in as <strong>{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</strong>.
                                    You have access to documents based on your role permissions.</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning mb-4">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-info-circle fa-2x me-3"></i>
                                <div>
                                    <h6 class="mb-1">Viewing as Guest</h6>
                                    <p class="mb-0">You are viewing public documents only.
                                    <a href="{{ route('login') }}" class="alert-link">Login</a> to access more documents based on your role.</p>
                                </div>
                            </div>
                        </div>
                    @endauth

                    <!-- Search Box -->
                    <div class="search-box">
                        <form action="{{ route('nonWorking.documents.public.index') }}" method="GET">
                            <div class="input-group input-group-lg">
                                <input type="text" name="search" class="form-control"
                                       placeholder="Search documents by title, description, or category..."
                                       value="{{ request('search') }}">
                                <button class="btn btn-light" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-4 text-center d-none d-lg-block">
                    <i class="fas fa-file-alt fa-7x opacity-75"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Role-Based Quick Stats -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center mb-3 mb-md-0">
                                <div class="display-6 fw-bold">{{ $userDocumentCount }}</div>
                                <p class="mb-0">Documents Available</p>
                                <small>Based on your role permissions</small>
                            </div>
                            <div class="col-md-4 text-center mb-3 mb-md-0">
                                <div class="display-6 fw-bold">{{ $stats['total_downloads'] ?? 0 }}</div>
                                <p class="mb-0">Total Downloads</p>
                                <small>Across all documents</small>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="display-6 fw-bold">{{ $categories->count() }}</div>
                                <p class="mb-0">Categories</p>
                                <small>Organized content</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Featured Documents -->
    @if($featuredDocuments->count() > 0)
    <section class="py-4">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="fas fa-star text-warning me-2"></i> Featured Documents</h3>
                <a href="{{ route('nonWorking.documents.public.index') }}?featured=true&sort=latest" class="btn btn-outline-primary btn-sm">
                    View All Featured <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4">
                @foreach($featuredDocuments as $document)
                    <div class="col-md-4">
                        <div class="document-card bg-white position-relative">
                            <span class="featured-badge">
                                <i class="fas fa-star me-1"></i> Featured
                            </span>
                            <div class="p-4 text-center">
                                <div class="mb-3">
                                    <i class="{{ $document->file_icon }} document-icon"></i>
                                </div>
                                <h5 class="fw-bold">{{ Str::limit($document->title, 40) }}</h5>
                                @if($document->category)
                                    <span class="category-badge">{{ $document->category }}</span>
                                @endif

                                <!-- Role Access Badges -->
                                <div class="mt-2">
                                    @php
                                        $viewableRoles = json_decode($document->viewable_by, true) ?? [];
                                        $roleCount = count($viewableRoles);
                                    @endphp
                                    @if(in_array('all', $viewableRoles))
                                        <span class="badge bg-success">All Users</span>
                                    @else
                                        <span class="badge bg-info" title="{{ implode(', ', $viewableRoles) }}">
                                            {{ $roleCount }} Role{{ $roleCount > 1 ? 's' : '' }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-3">
                                    <span class="file-size-badge">
                                        <i class="fas fa-database me-1"></i> {{ $document->file_size_formatted }}
                                    </span>
                                    <span class="file-size-badge ms-2">
                                        <i class="fas fa-download me-1"></i> {{ $document->download_count }}
                                    </span>
                                </div>
                                <div class="mt-3">
                                    @if($document->requires_login && !Auth::check())
                                        <button class="btn btn-warning btn-sm" disabled title="Login required">
                                            <i class="fas fa-lock me-1"></i> Login Required
                                        </button>
                                    @elseif($document->password)
                                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#passwordModal{{ $document->id }}">
                                            <i class="fas fa-key me-1"></i> Password Protected
                                        </button>
                                    @else
                                        <a href="{{ route('nonWorking.documents.public.show', $document) }}"
                                           class="btn btn-primary btn-sm me-2">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                        <a href="{{ route('nonWorking.documents.public.download', $document) }}"
                                           class="btn btn-success btn-sm">
                                            <i class="fas fa-download me-1"></i> Download
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Password Modal for Protected Documents -->
                        @if($document->password)
                        <div class="modal fade" id="passwordModal{{ $document->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Enter Password</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="{{ route('nonWorking.documents.public.verify-password', $document) }}" method="POST">
                                        @csrf
                                        <div class="modal-body">
                                            <p class="text-muted">This document is password protected. Please enter the password to access it.</p>
                                            <div class="mb-3">
                                                <label for="password{{ $document->id }}" class="form-label">Password</label>
                                                <input type="password" class="form-control" id="password{{ $document->id }}" name="password" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Access Document</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- Main Content -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Sidebar Filters -->
                <div class="col-lg-3 mb-4">
                    <div class="sidebar-card bg-white rounded p-4">
                        <h5 class="mb-4"><i class="fas fa-filter me-2"></i> Filters</h5>

                        <!-- Sort By -->
                        <div class="mb-4">
                            <h6 class="text-muted mb-3">Sort By</h6>
                            <div class="list-group list-group-flush">
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('sort'), ['sort' => 'latest'])) }}"
                                   class="list-group-item list-group-item-action {{ request('sort') == 'latest' || !request('sort') ? 'active' : '' }}">
                                    <i class="fas fa-clock me-2"></i> Latest
                                </a>
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('sort'), ['sort' => 'downloads'])) }}"
                                   class="list-group-item list-group-item-action {{ request('sort') == 'downloads' ? 'active' : '' }}">
                                    <i class="fas fa-download me-2"></i> Most Downloaded
                                </a>
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('sort'), ['sort' => 'name_asc'])) }}"
                                   class="list-group-item list-group-item-action {{ request('sort') == 'name_asc' ? 'active' : '' }}">
                                    <i class="fas fa-sort-alpha-down me-2"></i> Name (A-Z)
                                </a>
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('sort'), ['sort' => 'name_desc'])) }}"
                                   class="list-group-item list-group-item-action {{ request('sort') == 'name_desc' ? 'active' : '' }}">
                                    <i class="fas fa-sort-alpha-up me-2"></i> Name (Z-A)
                                </a>
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('sort'), ['sort' => 'size_desc'])) }}"
                                   class="list-group-item list-group-item-action {{ request('sort') == 'size_desc' ? 'active' : '' }}">
                                    <i class="fas fa-sort-amount-down me-2"></i> Largest First
                                </a>
                            </div>
                        </div>

                        <!-- Categories -->
                        @if($categories->count() > 0)
                        <div class="mb-4">
                            <h6 class="text-muted mb-3">Categories</h6>
                            <div class="list-group list-group-flush">
                                <a href="{{ route('nonWorking.documents.public.index', request()->except('category')) }}"
                                   class="list-group-item list-group-item-action {{ !request('category') ? 'active' : '' }}">
                                    All Categories
                                </a>
                                @foreach($categories as $category)
                                    <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('category'), ['category' => $category])) }}"
                                       class="list-group-item list-group-item-action {{ request('category') == $category ? 'active' : '' }}">
                                        {{ $category }}
                                        @if(isset($categoryCounts[$category]))
                                            <span class="badge bg-secondary float-end">{{ $categoryCounts[$category] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <!-- File Types -->
                        @if($fileTypes->count() > 0)
                        <div class="mb-4">
                            <h6 class="text-muted mb-3">File Types</h6>
                            <div class="list-group list-group-flush">
                                <a href="{{ route('nonWorking.documents.public.index', request()->except('file_type')) }}"
                                   class="list-group-item list-group-item-action {{ !request('file_type') ? 'active' : '' }}">
                                    All File Types
                                </a>
                                @foreach($fileTypes as $type)
                                    <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('file_type'), ['file_type' => $type])) }}"
                                       class="list-group-item list-group-item-action {{ request('file_type') == $type ? 'active' : '' }}">
                                        <i class="fas {{ $type == 'pdf' ? 'fa-file-pdf text-danger' : ($type == 'doc' || $type == 'docx' ? 'fa-file-word text-primary' : ($type == 'xls' || $type == 'xlsx' ? 'fa-file-excel text-success' : ($type == 'ppt' || $type == 'pptx' ? 'fa-file-powerpoint text-warning' : ($type == 'jpg' || $type == 'jpeg' || $type == 'png' ? 'fa-file-image text-info' : 'fa-file')))) }} me-2"></i>
                                        {{ strtoupper($type) }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <!-- Access Type -->
                        <div class="mb-4">
                            <h6 class="text-muted mb-3">Access Type</h6>
                            <div class="list-group list-group-flush">
                                <a href="{{ route('nonWorking.documents.public.index', request()->except('access_type')) }}"
                                   class="list-group-item list-group-item-action {{ !request('access_type') ? 'active' : '' }}">
                                    All Access Types
                                </a>
                                @if(Auth::check())
                                    <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('access_type'), ['access_type' => 'requires_login'])) }}"
                                       class="list-group-item list-group-item-action {{ request('access_type') == 'requires_login' ? 'active' : '' }}">
                                        <i class="fas fa-lock me-2"></i> Login Required
                                    </a>
                                @endif
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('access_type'), ['access_type' => 'password_protected'])) }}"
                                   class="list-group-item list-group-item-action {{ request('access_type') == 'password_protected' ? 'active' : '' }}">
                                    <i class="fas fa-key me-2"></i> Password Protected
                                </a>
                                <a href="{{ route('nonWorking.documents.public.index', array_merge(request()->except('access_type'), ['access_type' => 'public'])) }}"
                                   class="list-group-item list-group-item-action {{ request('access_type') == 'public' ? 'active' : '' }}">
                                    <i class="fas fa-unlock me-2"></i> Public Access
                                </a>
                            </div>
                        </div>

                        <!-- Reset Filters -->
                        <a href="{{ route('nonWorking.documents.public.index') }}" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-redo me-1"></i> Reset Filters
                        </a>
                    </div>

                    <!-- Quick Stats -->
                    <div class="sidebar-card bg-white rounded p-4 mt-4">
                        <h5 class="mb-4"><i class="fas fa-chart-bar me-2"></i> Quick Stats</h5>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="stat-icon text-primary">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="stat-number">{{ $userDocumentCount }}</div>
                                    <small class="text-muted">Available to You</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="stat-card">
                                    <div class="stat-icon text-success">
                                        <i class="fas fa-download"></i>
                                    </div>
                                    <div class="stat-number">{{ $stats['total_downloads'] ?? 0 }}</div>
                                    <small class="text-muted">Total Downloads</small>
                                </div>
                            </div>
                        </div>
                        @auth
                            <hr>
                            <div class="text-center">
                                <small class="text-muted">
                                    <i class="fas fa-user-tag me-1"></i>
                                    Your Role: <strong>{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</strong>
                                </small>
                            </div>
                        @endauth
                    </div>

                    <!-- Role Access Information -->
                    @if(Auth::check())
                    <div class="sidebar-card bg-white rounded p-4 mt-4">
                        <h5 class="mb-4"><i class="fas fa-shield-alt me-2"></i> Your Access Level</h5>
                        <div class="alert alert-info">
                            <div class="d-flex">
                                <i class="fas fa-check-circle fa-2x me-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">Verified Access</h6>
                                    <p class="mb-0 small">You have access to documents based on your <strong>{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</strong> role.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Document Grid -->
                <div class="col-lg-9">
                    <!-- Results Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="mb-0">Documents</h4>
                            <p class="text-muted mb-0">
                                Showing {{ $documents->firstItem() ?? 0 }}-{{ $documents->lastItem() ?? 0 }} of {{ $userDocumentCount }} documents available to you
                            </p>
                        </div>
                        <div class="d-flex align-items-center">
                            @if(Auth::check() && in_array(auth()->user()->role, ['super_admin', 'admin', 'sub_admin']))
                                <a href="{{ route('subadmin.documents.index') }}" class="btn btn-sm btn-outline-primary me-2">
                                    <i class="fas fa-cog me-1"></i> Manage
                                </a>
                            @endif
                            <span class="me-2">View:</span>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary active" id="gridView">
                                    <i class="fas fa-th-large"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="listView">
                                    <i class="fas fa-list"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Active Filters -->
                    @if(request('search') || request('category') || request('file_type') || request('sort') || request('access_type'))
                        <div class="alert alert-info mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Active Filters:</strong>
                                    @if(request('search'))
                                        <span class="badge bg-primary me-2">
                                            Search: "{{ request('search') }}"
                                        </span>
                                    @endif
                                    @if(request('category') && request('category') !== 'all')
                                        <span class="badge bg-success me-2">
                                            Category: {{ request('category') }}
                                        </span>
                                    @endif
                                    @if(request('file_type') && request('file_type') !== 'all')
                                        <span class="badge bg-warning me-2">
                                            Type: {{ strtoupper(request('file_type')) }}
                                        </span>
                                    @endif
                                    @if(request('access_type'))
                                        <span class="badge bg-info me-2">
                                            Access: {{ ucfirst(str_replace('_', ' ', request('access_type'))) }}
                                        </span>
                                    @endif
                                    @if(request('sort'))
                                        <span class="badge bg-dark">
                                            Sort: {{ ucfirst(str_replace('_', ' ', request('sort'))) }}
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('nonWorking.documents.public.index') }}" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-times"></i> Clear All
                                </a>
                            </div>
                        </div>
                    @endif

                    <!-- No Results -->
                    @if($documents->count() == 0)
                        <div class="text-center py-5">
                            <i class="fas fa-file-search fa-4x text-muted mb-3"></i>
                            <h4>No documents found</h4>
                            <p class="text-muted mb-4">Try adjusting your search or filter criteria</p>
                            @if(!Auth::check())
                                <div class="alert alert-warning mb-4">
                                    <p class="mb-0">Some documents may require login. <a href="{{ route('login') }}" class="alert-link">Login</a> to access more documents.</p>
                                </div>
                            @endif
                            <a href="{{ route('nonWorking.documents.public.index') }}" class="btn btn-primary">
                                <i class="fas fa-redo me-1"></i> Reset Search
                            </a>
                        </div>
                    @else
                        <!-- Grid View -->
                        <div class="row g-4" id="documentsGrid">
                            @foreach($documents as $document)
                                <div class="col-md-6 col-lg-4">
                                    <div class="document-card bg-white position-relative">
                                        @if($document->is_featured)
                                            <span class="featured-badge">
                                                <i class="fas fa-star me-1"></i> Featured
                                            </span>
                                        @endif
                                        @if($document->is_expired)
                                            <span class="expired-badge" style="position: absolute; top: 10px; left: 10px; background: #dc3545; color: white; padding: 3px 10px; border-radius: 15px; font-size: 0.8rem;">
                                                <i class="fas fa-clock me-1"></i> Expired
                                            </span>
                                        @endif
                                        <div class="p-3">
                                            <div class="d-flex align-items-start">
                                                <div class="me-3">
                                                    <i class="{{ $document->file_icon }} fa-2x text-primary"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <h6 class="fw-bold mb-1">{{ Str::limit($document->title, 50) }}</h6>
                                                    @if($document->category)
                                                        <div class="mb-2">
                                                            <span class="category-badge">{{ $document->category }}</span>
                                                        </div>
                                                    @endif

                                                    <!-- Access Indicators -->
                                                    <div class="mb-2">
                                                        @if($document->requires_login)
                                                            <span class="badge bg-warning me-1">
                                                                <i class="fas fa-lock"></i> Login Required
                                                            </span>
                                                        @endif
                                                        @if($document->password)
                                                            <span class="badge bg-danger me-1">
                                                                <i class="fas fa-key"></i> Password
                                                            </span>
                                                        @endif
                                                        @if($document->is_expired)
                                                            <span class="badge bg-secondary me-1">
                                                                <i class="fas fa-clock"></i> Expired
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="file-size-badge">
                                                            {{ $document->file_size_formatted }}
                                                        </span>
                                                        <span class="file-size-badge">
                                                            <i class="fas fa-download me-1"></i> {{ $document->download_count }}
                                                        </span>
                                                    </div>
                                                    <div class="mt-3">
                                                        <div class="btn-group w-100" role="group">
                                                            @if($document->is_expired)
                                                                <button class="btn btn-outline-secondary btn-sm w-100" disabled>
                                                                    <i class="fas fa-ban me-1"></i> Expired
                                                                </button>
                                                            @elseif($document->requires_login && !Auth::check())
                                                                <a href="{{ route('login') }}" class="btn btn-outline-warning btn-sm w-100">
                                                                    <i class="fas fa-lock me-1"></i> Login Required
                                                                </a>
                                                            @elseif($document->password)
                                                                <button type="button" class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#passwordModalList{{ $document->id }}">
                                                                    <i class="fas fa-key me-1"></i> Enter Password
                                                                </button>
                                                            @else
                                                                <a href="{{ route('nonWorking.documents.public.show', $document) }}"
                                                                   class="btn btn-outline-primary btn-sm"
                                                                   title="View Details">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('nonWorking.documents.public.view', $document) }}"
                                                                   class="btn btn-outline-info btn-sm"
                                                                   title="Preview"
                                                                   target="_blank">
                                                                    <i class="fas fa-external-link-alt"></i>
                                                                </a>
                                                                <a href="{{ route('nonWorking.documents.public.download', $document) }}"
                                                                   class="btn btn-outline-success btn-sm"
                                                                   title="Download">
                                                                    <i class="fas fa-download"></i>
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Password Modal for List View -->
                                    @if($document->password)
                                    <div class="modal fade" id="passwordModalList{{ $document->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Enter Password</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="{{ route('nonWorking.documents.public.verify-password', $document) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <p class="text-muted">This document is password protected. Please enter the password to access it.</p>
                                                        <div class="mb-3">
                                                            <label for="passwordList{{ $document->id }}" class="form-label">Password</label>
                                                            <input type="password" class="form-control" id="passwordList{{ $document->id }}" name="password" required>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Access Document</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- List View (Hidden by Default) -->
                        <div class="d-none" id="documentsList">
                            <div class="list-group">
                                @foreach($documents as $document)
                                    <div class="list-group-item list-group-item-action">
                                        <div class="row align-items-center">
                                            <div class="col-auto">
                                                <i class="{{ $document->file_icon }} fa-2x"></i>
                                            </div>
                                            <div class="col">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1">{{ $document->title }}</h6>
                                                        <div class="mb-2">
                                                            @if($document->category)
                                                                <span class="category-badge me-2">{{ $document->category }}</span>
                                                            @endif
                                                            <span class="file-size-badge me-2">
                                                                <i class="fas fa-database me-1"></i> {{ $document->file_size_formatted }}
                                                            </span>
                                                            <span class="file-size-badge">
                                                                <i class="fas fa-download me-1"></i> {{ $document->download_count }} downloads
                                                            </span>
                                                        </div>

                                                        <!-- Access Indicators in List View -->
                                                        <div class="mb-2">
                                                            @if($document->requires_login)
                                                                <span class="badge bg-warning me-1">
                                                                    <i class="fas fa-lock"></i> Login Required
                                                                </span>
                                                            @endif
                                                            @if($document->password)
                                                                <span class="badge bg-danger me-1">
                                                                    <i class="fas fa-key"></i> Password Protected
                                                                </span>
                                                            @endif
                                                            @if($document->is_expired)
                                                                <span class="badge bg-secondary me-1">
                                                                    <i class="fas fa-clock"></i> Expired
                                                                </span>
                                                            @endif
                                                            @if($document->is_featured)
                                                                <span class="badge bg-warning me-1">
                                                                    <i class="fas fa-star"></i> Featured
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <p class="text-muted small mb-0">
                                                            {{ Str::limit($document->description, 100) }}
                                                        </p>
                                                    </div>
                                                    <div class="btn-group ms-3">
                                                        @if($document->is_expired)
                                                            <button class="btn btn-outline-secondary btn-sm" disabled>
                                                                <i class="fas fa-ban"></i>
                                                            </button>
                                                        @elseif($document->requires_login && !Auth::check())
                                                            <a href="{{ route('login') }}" class="btn btn-outline-warning btn-sm">
                                                                <i class="fas fa-lock"></i>
                                                            </a>
                                                        @elseif($document->password)
                                                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#passwordModalList{{ $document->id }}">
                                                                <i class="fas fa-key"></i>
                                                            </button>
                                                        @else
                                                            <a href="{{ route('nonWorking.documents.public.show', $document) }}"
                                                               class="btn btn-outline-primary btn-sm">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="{{ route('nonWorking.documents.public.download', $document) }}"
                                                               class="btn btn-outline-success btn-sm">
                                                                <i class="fas fa-download"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Pagination -->
                        @if($documents->hasPages())
                            <div class="mt-4">
                                {{ $documents->appends(request()->query())->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-5 bg-light">
        <div class="container text-center">
            <h2 class="mb-3">Can't Find What You're Looking For?</h2>
            <p class="text-muted mb-4">Contact the administration for specific document requests or assistance.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="mailto:support@example.com" class="btn btn-primary btn-lg">
                    <i class="fas fa-envelope me-2"></i> Contact Support
                </a>
                @if(!Auth::check())
                    <a href="{{ route('login') }}" class="btn btn-success btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i> Login for More Access
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('styles')
<style>
    .expired-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        background: #dc3545;
        color: white;
        padding: 3px 10px;
        border-radius: 15px;
        font-size: 0.8rem;
        z-index: 1;
    }

    .access-badge {
        font-size: 0.7rem;
        padding: 2px 8px;
        border-radius: 10px;
    }

    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        border: 1px solid #e0e0e0;
    }

    .stat-card .stat-icon {
        font-size: 1.5rem;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .stat-card .stat-number {
        font-size: 1.8rem;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .document-card.disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .document-card.disabled:hover {
        transform: none;
        box-shadow: none;
    }
</style>
@endpush

@push('scripts')
<script>
    $(document).ready(function() {
        // Toggle between grid and list view
        $('#gridView').click(function() {
            $(this).addClass('active');
            $('#listView').removeClass('active');
            $('#documentsGrid').removeClass('d-none');
            $('#documentsList').addClass('d-none');
            localStorage.setItem('documentView', 'grid');
        });

        $('#listView').click(function() {
            $(this).addClass('active');
            $('#gridView').removeClass('active');
            $('#documentsList').removeClass('d-none');
            $('#documentsGrid').addClass('d-none');
            localStorage.setItem('documentView', 'list');
        });

        // Load saved view preference
        const savedView = localStorage.getItem('documentView');
        if (savedView === 'list') {
            $('#listView').trigger('click');
        }

        // Quick download with progress indicator
        $('.quick-download').click(function(e) {
            e.preventDefault();
            const url = $(this).attr('href');
            const button = $(this);
            const originalHtml = button.html();

            button.html('<i class="fas fa-spinner fa-spin me-1"></i> Downloading...');
            button.prop('disabled', true);

            // Simulate download progress
            setTimeout(function() {
                window.location.href = url;
                setTimeout(function() {
                    button.html(originalHtml);
                    button.prop('disabled', false);
                }, 1000);
            }, 500);
        });

        // Auto-submit password forms
        $('.password-form').submit(function(e) {
            e.preventDefault();
            const form = $(this);
            const button = form.find('button[type="submit"]');
            const originalHtml = button.html();

            button.html('<i class="fas fa-spinner fa-spin me-1"></i> Verifying...');
            button.prop('disabled', true);

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.redirect;
                    } else {
                        alert('Invalid password. Please try again.');
                        button.html(originalHtml);
                        button.prop('disabled', false);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    button.html(originalHtml);
                    button.prop('disabled', false);
                }
            });
        });

        // Show/hide expired documents
        $('#toggleExpired').change(function() {
            const showExpired = $(this).is(':checked');
            $('.expired-document').toggle(showExpired);
        });

        // Document card hover effects
        $('.document-card:not(.disabled)').hover(
            function() {
                $(this).css('transform', 'translateY(-5px)');
            },
            function() {
                $(this).css('transform', 'translateY(0)');
            }
        );
    });
</script>
@endpush
