@extends('layouts.sub-admin')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">Document Management</h1>
            <p class="text-muted">Upload and manage documents for different user roles</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('subadmin.documents.create') }}" class="btn btn-primary">
                <i class="fas fa-upload"></i> Upload New Document
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Documents</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_documents'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-folder fa-2x text-gray-300"></i>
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
                                Published Documents</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['published_documents'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-eye fa-2x text-gray-300"></i>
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
                                Featured Documents</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['featured_documents'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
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
                                Total Downloads</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_downloads'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-download fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('subadmin.documents.index') }}">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <input type="text" name="search" class="form-control" placeholder="Search documents..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <select name="category" class="form-control">
                            <option value="all">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <select name="file_type" class="form-control">
                            <option value="all">All File Types</option>
                            @foreach($fileTypes as $type)
                                <option value="{{ $type }}" {{ request('file_type') == $type ? 'selected' : '' }}>{{ strtoupper($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <select name="status" class="form-control">
                            <option value="all">All Status</option>
                            <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>Published</option>
                            <option value="unpublished" {{ request('status') == 'unpublished' ? 'selected' : '' }}>Unpublished</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <select name="featured" class="form-control">
                            <option value="all">All</option>
                            <option value="yes" {{ request('featured') == 'yes' ? 'selected' : '' }}>Featured</option>
                            <option value="no" {{ request('featured') == 'no' ? 'selected' : '' }}>Not Featured</option>
                        </select>
                    </div>
                    <div class="col-md-1 mb-3">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Documents Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Documents</h5>
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bulkActionsModal">
                    <i class="fas fa-tasks"></i> Bulk Actions
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>Document</th>
                            <th>Category</th>
                            <th>Viewable By</th>
                            <th>Downloads</th>
                            <th>Status</th>
                            <th>Uploaded</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $document)
                            <tr>
                                <td>
                                    <input type="checkbox" class="document-checkbox" value="{{ $document->id }}">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <i class="{{ $document->file_icon }} fa-2x"></i>
                                        </div>
                                        <div>
                                            <strong>{{ $document->title }}</strong>
                                            <div class="text-muted small">
                                                {{ $document->file_name }}
                                            </div>
                                            <div class="text-muted small">
                                                {{ $document->file_size_formatted }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $document->category ?? 'Uncategorized' }}</td>
                                <td>
                                    @foreach(json_decode($document->viewable_by) as $role)
                                        <span class="badge bg-info">{{ $role }}</span>
                                    @endforeach
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ $document->download_count }}</span>
                                </td>
                                <td>
                                    @if($document->is_featured)
                                        <span class="badge bg-warning">Featured</span>
                                    @endif
                                    @if($document->is_published)
                                        <span class="badge bg-success">Published</span>
                                    @else
                                        <span class="badge bg-secondary">Draft</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="small">{{ $document->created_at->format('M d, Y') }}</div>
                                    <div class="text-muted small">by {{ $document->uploader->name }}</div>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('subadmin.documents.view', $document) }}"
                                           class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('subadmin.documents.download', $document) }}"
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="{{ route('subadmin.documents.edit', $document) }}"
                                           class="btn btn-sm btn-outline-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-document"
                                                data-id="{{ $document->id }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                                    <h5>No documents found</h5>
                                    <p class="text-muted">Upload your first document to get started</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center">
                {{ $documents->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Bulk Actions Modal -->
<div class="modal fade" id="bulkActionsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Actions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Select Action:</label>
                    <select class="form-control" id="bulkAction">
                        <option value="">-- Select Action --</option>
                        <option value="publish">Publish Selected</option>
                        <option value="unpublish">Unpublish Selected</option>
                        <option value="feature">Feature Selected</option>
                        <option value="unfeature">Unfeature Selected</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                </div>
                <div class="alert alert-warning" id="bulkActionWarning" style="display: none;">
                    <i class="fas fa-exclamation-triangle"></i> This action will affect <span id="selectedCount">0</span> document(s)
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="applyBulkAction">Apply Action</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Select all checkbox
    $('#select-all').change(function() {
        $('.document-checkbox').prop('checked', this.checked);
        updateSelectedCount();
    });

    // Update selected count
    function updateSelectedCount() {
        const count = $('.document-checkbox:checked').length;
        $('#selectedCount').text(count);
        $('#bulkActionWarning').toggle(count > 0);
    }

    $('.document-checkbox').change(updateSelectedCount);

    // Bulk actions
    $('#applyBulkAction').click(function() {
        const action = $('#bulkAction').val();
        const selectedIds = $('.document-checkbox:checked').map(function() {
            return $(this).val();
        }).get();

        if (!action) {
            alert('Please select an action');
            return;
        }

        if (selectedIds.length === 0) {
            alert('Please select at least one document');
            return;
        }

        if (action === 'delete' && !confirm('Are you sure you want to delete selected documents? This action cannot be undone.')) {
            return;
        }

        $.ajax({
            url: '',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                action: action,
                document_ids: selectedIds
            },
            success: function(response) {
                alert(response.message);
                location.reload();
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });

    // Delete single document
    $('.delete-document').click(function() {
        const documentId = $(this).data('id');

        if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
            $.ajax({
                url: '{{ url("subadmin/documents") }}/' + documentId,
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    alert(response.success);
                    location.reload();
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                }
            });
        }
    });
});
</script>
@endpush
