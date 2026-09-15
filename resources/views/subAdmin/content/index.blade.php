@extends('layouts.sub-admin')

@section('title', 'My Contents')
@section('icon', 'file-alt')
@section('subtitle', 'Manage your submitted content')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">My Contents</span>
    </li>
@endsection

@section('header-actions')
    <a href="{{ route('subadmin.content.create') }}" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-all">
        <i class="fas fa-plus mr-2"></i>
        Create New Content
    </a>
@endsection

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Contents
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $contents->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Approved
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $contents->where('status', 'approved')->count() }}
                            </div>
                        </div>
                        <div class="col-auto ">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $contents->where('status', 'pending')->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Views
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $contents->sum('view_count') }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-eye fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Table -->
    <div class="card shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list mr-2"></i>My Submitted Contents
            </h6>
        </div>
        <div class="card-body">
            @if($contents->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No content submitted yet</h4>
                    <p class="text-muted mb-4">Start by creating your first content piece</p>
                    <a href="{{ route('subadmin.content.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus mr-2"></i>Create Your First Content
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover" id="contentsTable">
                        <thead class="thead-light">
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th>Created</th>
                                <th>Files/Images</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($contents as $content)
                                <tr>
                                    <td>
                                        <div class="font-weight-bold">{{ Str::limit($content->title, 40) }}</div>
                                        @if($content->description)
                                            <small class="text-muted">{{ Str::limit($content->description, 50) }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-info">{{ ucfirst($content->type) }}</span>
                                        @if($content->price)
                                            <div class="small text-primary font-weight-bold">RM {{ number_format($content->price, 2) }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $content->category ?? 'Uncategorized' }}</td>
                                    <td>
                                        @if($content->status == 'approved')
                                            <span class="badge badge-success">
                                                <i class="fas fa-check-circle mr-1"></i> Approved
                                            </span>
                                            @if($content->approved_at)
                                                <div class="small text-muted">{{ $content->approved_at->format('M d, Y') }}</div>
                                            @endif
                                        @elseif($content->status == 'pending')
                                            <span class="badge badge-warning">
                                                <i class="fas fa-clock mr-1"></i> Pending Review
                                            </span>
                                        @elseif($content->status == 'rejected')
                                            <span class="badge badge-danger">
                                                <i class="fas fa-times-circle mr-1"></i> Rejected
                                            </span>
                                            @if($content->rejection_reason)
                                                <div class="small text-danger">{{ Str::limit($content->rejection_reason, 30) }}</div>
                                            @endif
                                        @elseif($content->status == 'draft')
                                            <span class="badge badge-secondary">
                                                <i class="fas fa-save mr-1"></i> Draft
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-eye text-muted mr-2"></i>
                                            {{ $content->view_count }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small">{{ $content->created_at->format('M d, Y') }}</div>
                                        <div class="text-muted smaller">{{ $content->created_at->format('h:i A') }}</div>
                                    </td>
                                    <td>
                                        @if($content->images && is_array($content->images) && count($content->images) > 0)
                                            <div class="d-flex">
                                                @foreach(array_slice($content->images, 0, 2) as $image)
                                                    <a href="{{ asset('storage/' . $image) }}" target="_blank" class="mr-1">
                                                        <img src="{{ asset('storage/' . $image) }}"
                                                             class="img-thumbnail"
                                                             style="width: 40px; height: 40px; object-fit: cover;"
                                                             alt="Image {{ $loop->iteration }}">
                                                    </a>
                                                @endforeach
                                                @if(count($content->images) > 2)
                                                    <div class="badge badge-light">+{{ count($content->images) - 2 }}</div>
                                                @endif
                                            </div>
                                        @elseif($content->file_path)
                                            <a href="{{ asset('storage/' . $content->file_path) }}"
                                               target="_blank"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-download"></i> File
                                            </a>
                                        @else
                                            <span class="text-muted small">No files</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group" aria-label="Content Actions">
                                            {{-- View Details Button --}}
                                            <a href="{{ route('subadmin.content.show', $content) }}"
                                               class="btn btn-sm btn-info"
                                               data-toggle="tooltip"
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                                <span class="sr-only">View</span>
                                            </a>

                                            {{-- Edit Button (only for pending, draft, or rejected content) --}}
                                            @if(in_array($content->status, ['pending', 'draft', 'rejected']))
                                                <a href="{{ route('subadmin.content.edit', $content) }}"
                                                   class="btn btn-sm btn-warning"
                                                   data-toggle="tooltip"
                                                   title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                    <span class="sr-only">Edit</span>
                                                </a>
                                            @endif

                                            {{-- Delete Button (only for pending, draft, or rejected content) --}}
                                            @if(in_array($content->status, ['pending', 'draft', 'rejected']))
                                                <form action="{{ route('subadmin.content.delete', $content) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Are you sure you want to delete this content?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-danger"
                                                            data-toggle="tooltip"
                                                            title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                        <span class="sr-only">Delete</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Filter Options -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card border-light">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Filter by Status:</h6>
                                <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                    <a href="{{ route('subadmin.content.index') }}"
                                       class="btn btn-outline-secondary {{ request('status') == '' ? 'active' : '' }}">
                                        All ({{ $contents->count() }})
                                    </a>
                                    <a href="{{ route('subadmin.content.index', ['status' => 'approved']) }}"
                                       class="btn btn-outline-success {{ request('status') == 'approved' ? 'active' : '' }}">
                                        Approved ({{ $contents->where('status', 'approved')->count() }})
                                    </a>
                                    <a href="{{ route('subadmin.content.index', ['status' => 'pending']) }}"
                                       class="btn btn-outline-warning {{ request('status') == 'pending' ? 'active' : '' }}">
                                        Pending ({{ $contents->where('status', 'pending')->count() }})
                                    </a>
                                    <a href="{{ route('subadmin.content.index', ['status' => 'rejected']) }}"
                                       class="btn btn-outline-danger {{ request('status') == 'rejected' ? 'active' : '' }}">
                                        Rejected ({{ $contents->where('status', 'rejected')->count() }})
                                    </a>
                                    <a href="{{ route('subadmin.content.index', ['status' => 'draft']) }}"
                                       class="btn btn-outline-secondary {{ request('status') == 'draft' ? 'active' : '' }}">
                                        Drafts ({{ $contents->where('status', 'draft')->count() }})
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Styles - placed directly in content -->
<style>
    /* Badge styling */
    .badge {
        font-size: 0.85em;
        padding: 0.35em 0.65em;
    }

    /* Table header styling */
    .table th {
        border-top: none;
        font-weight: 600;
    }

    /* Image thumbnail styling */
    .img-thumbnail {
        border-radius: 4px;
        border: 1px solid #dee2e6;
    }

    /* Button group spacing */
    .btn-group .btn {
        margin-right: 2px;
    }

    /* Icon styling */
    .btn i {
        display: inline-block;
        font-style: normal;
        font-variant: normal;
        text-rendering: auto;
        -webkit-font-smoothing: antialiased;
    }

    /* Button alignment */
    .btn-group .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
    }

    .btn-group .btn i {
        margin: 0;
        font-size: 14px;
    }

    /* Tooltip styling */
    .tooltip {
        font-size: 12px;
    }

    /* Responsive table fixes */
    @media (max-width: 768px) {
        .btn-group .btn {
            padding: 0.25rem 0.5rem;
        }
    }

    /* Smaller text utility */
    .smaller {
        font-size: 0.75rem;
    }
</style>

<!-- Scripts - placed directly in content -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables CSS and JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>

<script>
    // Wait for document to be ready
    document.addEventListener('DOMContentLoaded', function() {
        // Check if jQuery is loaded
        if (typeof jQuery !== 'undefined') {
            (function($) {
                // Check if Font Awesome is loaded
                var faTest = $('<i class="fas fa-check"></i>').appendTo('body').css('font-family');
                if (faTest.indexOf('Font Awesome') === -1) {
                    console.warn('Font Awesome may not be loaded properly');
                    // Fallback: Load Font Awesome dynamically if missing
                    if (!$('link[href*="font-awesome"]').length && !$('link[href*="fontawesome"]').length) {
                        var link = document.createElement('link');
                        link.rel = 'stylesheet';
                        link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css';
                        document.head.appendChild(link);
                        console.log('Font Awesome loaded dynamically');
                    }
                } else {
                    console.log('Font Awesome is loaded properly');
                }

                // Remove test element
                $('body').children('i.fas.fa-check').remove();

                // Initialize DataTable if the element exists
                if ($('#contentsTable').length && $.fn.DataTable) {
                    $('#contentsTable').DataTable({
                        pageLength: 10,
                        responsive: true,
                        order: [[5, 'desc']], // Sort by created date descending
                        language: {
                            search: "_INPUT_",
                            searchPlaceholder: "Search contents..."
                        },
                        columnDefs: [
                            { orderable: false, targets: [6, 7] } // Disable sorting on files and actions columns
                        ]
                    });
                }

                // Initialize Bootstrap tooltips
                if ($.fn.tooltip) {
                    $('[data-toggle="tooltip"]').tooltip({
                        trigger: 'hover',
                        placement: 'top'
                    });
                }

                // Handle delete confirmation
                $('form[onsubmit]').on('submit', function(e) {
                    var confirmMessage = $(this).attr('onsubmit').replace('return confirm(\'', '').replace('\')', '');
                    if (!confirm(confirmMessage)) {
                        e.preventDefault();
                        return false;
                    }
                });

                // Handle alert dismissal
                $('.alert .close').on('click', function() {
                    $(this).closest('.alert').fadeOut();
                });

            })(jQuery);
        } else {
            console.error('jQuery is not loaded!');
        }
    });
</script>

<!-- Fallback for jQuery if not loaded -->
<script>
    if (typeof jQuery === 'undefined') {
        console.error('jQuery failed to load. Loading fallback...');
        var script = document.createElement('script');
        script.src = 'https://code.jquery.com/jquery-3.6.0.min.js';
        script.onload = function() {
            console.log('jQuery loaded via fallback');
            // Reload the page to ensure all scripts work properly
            location.reload();
        };
        document.head.appendChild(script);
    }
</script>
@endsection
