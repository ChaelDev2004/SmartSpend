{{-- resources/views/subadmin/franchise/applications.blade.php --}}
@extends('layouts.sub-admin')

@section('title', 'Franchise Applications')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Franchise Applications</h1>
            <p class="text-muted mb-0">Manage and review franchise applications</p>
        </div>
        <div>
            <a href="{{ route('subadmin.dashboard') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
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
                                Total Applications</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_applications'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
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
                                Pending Review</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['pending_applications'] }}</div>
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
                                Under Review</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['under_review'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-search fa-2x text-gray-300"></i>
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
                                Approved</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['approved_applications'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i> Filters</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('subadmin.franchise.applications') }}" method="GET">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search"
                               value="{{ request('search') }}" placeholder="Search applications...">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>All Status</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="under_review" {{ request('status') == 'under_review' ? 'selected' : '' }}>Under Review</option>
                            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                            <option value="more_info_required" {{ request('status') == 'more_info_required' ? 'selected' : '' }}>More Info Required</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="franchise_type" class="form-label">Franchise Type</label>
                        <select class="form-select" id="franchise_type" name="franchise_type">
                            <option value="all" {{ request('franchise_type') == 'all' ? 'selected' : '' }}>All Types</option>
                            @foreach($franchiseTypes as $type)
                                <option value="{{ $type }}" {{ request('franchise_type') == $type ? 'selected' : '' }}>
                                    {{ ucfirst($type) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="employment_status" class="form-label">Employment Status</label>
                        <select class="form-select" id="employment_status" name="employment_status">
                            <option value="all" {{ request('employment_status') == 'all' ? 'selected' : '' }}>All</option>
                            <option value="employed" {{ request('employment_status') == 'employed' ? 'selected' : '' }}>Employed</option>
                            <option value="self_employed" {{ request('employment_status') == 'self_employed' ? 'selected' : '' }}>Self Employed</option>
                            <option value="unemployed" {{ request('employment_status') == 'unemployed' ? 'selected' : '' }}>Unemployed</option>
                            <option value="retired" {{ request('employment_status') == 'retired' ? 'selected' : '' }}>Retired</option>
                            <option value="student" {{ request('employment_status') == 'student' ? 'selected' : '' }}>Student</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="date_from" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="date_from" name="date_from"
                               value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="date_to" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="date_to" name="date_to"
                               value="{{ request('date_to') }}">
                    </div>
                    <div class="col-md-6 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i> Apply Filters
                        </button>
                        <a href="{{ route('subadmin.franchise.applications') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-redo me-1"></i> Clear Filters
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Applications List</h5>
            <div>
                <button type="button" class="btn btn-outline-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#bulkActionsModal">
                    <i class="fas fa-tasks me-1"></i> Bulk Actions
                </button>
                <a href="{{ route('subadmin.franchise.export') }}?{{ http_build_query(request()->query()) }}"
                   class="btn btn-outline-success btn-sm me-2">
                    <i class="fas fa-file-export me-1"></i> Export CSV
                </a>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-info btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-eye me-1"></i> View Options
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Compact View</a></li>
                        <li><a class="dropdown-item" href="#">Detailed View</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="#">Show 10 per page</a></li>
                        <li><a class="dropdown-item" href="#">Show 25 per page</a></li>
                        <li><a class="dropdown-item" href="#">Show 50 per page</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="card-body">
            @if($applications->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAll">
                                </div>
                            </th>
                            <th>ID</th>
                            <th>Applicant</th>
                            <th>Business Name</th>
                            <th>Franchise Type</th>
                            <th>Investment</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($applications as $application)
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input application-checkbox" type="checkbox"
                                           value="{{ $application->id }}" name="selected_applications[]">
                                </div>
                            </td>
                            <td>#{{ str_pad($application->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-3">
                                        @if($application->user && $application->user->profile_image)
                                        <img src="{{ asset('storage/' . $application->user->profile_image) }}"
                                             alt="{{ $application->full_name }}"
                                             class="rounded-circle"
                                             style="width: 36px; height: 36px; object-fit: cover;">
                                        @else
                                        <div class="avatar-placeholder rounded-circle bg-light d-flex align-items-center justify-content-center"
                                             style="width: 36px; height: 36px;">
                                            <i class="fas fa-user text-muted"></i>
                                        </div>
                                        @endif
                                    </div>
                                    <div>
                                        <h6 class="mb-0">{{ $application->full_name }}</h6>
                                        <small class="text-muted">{{ $application->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $application->business_name ?: 'N/A' }}</td>
                            <td>
                                <span class="badge bg-info">
                                    {{ ucfirst($application->franchise_type) }}
                                </span>
                            </td>
                            <td>₱{{ number_format($application->investment_capacity, 2) }}</td>
                            <td>
                                @php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'under_review' => 'info',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'more_info_required' => 'primary'
                                    ];
                                @endphp
                                <span class="badge bg-{{ $statusColors[$application->status] ?? 'secondary' }}">
                                    {{ ucwords(str_replace('_', ' ', $application->status)) }}
                                </span>
                            </td>
                            <td>
                                <small>{{ $application->created_at->format('M d, Y') }}</small><br>
                                <small class="text-muted">{{ $application->created_at->format('h:i A') }}</small>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="{{ route('subadmin.franchise.show', $application->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($application->status == 'pending')
                                    <form action="{{ route('subadmin.franchise.start-review', $application->id) }}"
                                          method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-info" title="Start Review">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </form>
                                    @endif
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('subadmin.franchise.show', $application->id) }}">
                                                    <i class="fas fa-eye me-2"></i> View Details
                                                </a>
                                            </li>
                                            @if($application->user)
                                            <li>
                                                <a class="dropdown-item" href="">
                                                    <i class="fas fa-user me-2"></i> View User
                                                </a>
                                            </li>
                                            @endif
                                            <li><hr class="dropdown-divider"></li>
                                            @if($application->status == 'pending' || $application->status == 'under_review')
                                            <li>
                                                <a class="dropdown-item text-success" href="#"
                                                   onclick="showApproveModal({{ $application->id }})">
                                                    <i class="fas fa-check me-2"></i> Approve
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-danger" href="#"
                                                   onclick="showRejectModal({{ $application->id }})">
                                                    <i class="fas fa-times me-2"></i> Reject
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-primary" href="#"
                                                   onclick="showMoreInfoModal({{ $application->id }})">
                                                    <i class="fas fa-question me-2"></i> Request Info
                                                </a>
                                            </li>
                                            @endif
                                            <li>
                                                <form action="{{ route('subadmin.franchise.delete', $application->id) }}"
                                                      method="POST" class="d-inline"
                                                      onsubmit="return confirm('Are you sure?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="fas fa-trash me-2"></i> Delete
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    <p class="mb-0">
                        Showing {{ $applications->firstItem() }} to {{ $applications->lastItem() }}
                        of {{ $applications->total() }} applications
                    </p>
                </div>
                <div>
                    {{ $applications->links() }}
                </div>
            </div>
            @else
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-clipboard-list fa-4x text-muted"></i>
                </div>
                <h4 class="text-muted">No applications found</h4>
                <p class="text-muted mb-4">No franchise applications match your current filters.</p>
                <a href="{{ route('subadmin.franchise.applications') }}" class="btn btn-primary">
                    <i class="fas fa-redo me-1"></i> Clear Filters
                </a>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Bulk Actions Modal -->
<div class="modal fade" id="bulkActionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Actions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bulkActionsForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="bulkAction" class="form-label">Select Action</label>
                        <select class="form-select" id="bulkAction" name="action" required>
                            <option value="">Choose action...</option>
                            <option value="approve">Approve Selected</option>
                            <option value="reject">Reject Selected</option>
                            <option value="start_review">Start Review</option>
                            <option value="delete">Delete Selected</option>
                        </select>
                    </div>
                    <div class="mb-3" id="adminNotesSection" style="display: none;">
                        <label for="bulkAdminNotes" class="form-label">Admin Notes</label>
                        <textarea class="form-control" id="bulkAdminNotes" name="admin_notes" rows="3"
                                  placeholder="Add notes for the selected applications..."></textarea>
                        <small class="text-muted">Required for Reject action</small>
                    </div>
                    <div id="selectedCount" class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <span id="selectedCountText">0 applications selected</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Apply Action</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Action Modals (Approve/Reject/Request Info) -->
@include('subadmin.franchise.modals.approve')
@include('subadmin.franchise.modals.reject')
@include('subadmin.franchise.modals.request-info')
@endsection

@section('styles')
<style>
.avatar-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
}

.card {
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
}

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.table td, .table th {
    vertical-align: middle;
}

.table-hover tbody tr:hover {
    background-color: rgba(0,0,0,.02);
}
</style>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all checkboxes
    const selectAll = document.getElementById('selectAll');
    const applicationCheckboxes = document.querySelectorAll('.application-checkbox');

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const isChecked = this.checked;
            applicationCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            updateSelectedCount();
        });
    }

    // Update selected count
    applicationCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    function updateSelectedCount() {
        const selected = document.querySelectorAll('.application-checkbox:checked');
        const count = selected.length;
        document.getElementById('selectedCountText').textContent =
            `${count} application${count !== 1 ? 's' : ''} selected`;
    }

    // Bulk action form handling
    const bulkActionSelect = document.getElementById('bulkAction');
    const adminNotesSection = document.getElementById('adminNotesSection');
    const bulkAdminNotes = document.getElementById('bulkAdminNotes');
    const bulkActionsForm = document.getElementById('bulkActionsForm');

    if (bulkActionSelect) {
        bulkActionSelect.addEventListener('change', function() {
            const action = this.value;

            // Show/hide notes section
            if (action === 'reject' || action === 'approve') {
                adminNotesSection.style.display = 'block';
                if (action === 'reject') {
                    bulkAdminNotes.setAttribute('required', 'required');
                } else {
                    bulkAdminNotes.removeAttribute('required');
                }
            } else {
                adminNotesSection.style.display = 'none';
                bulkAdminNotes.removeAttribute('required');
            }
        });
    }

    if (bulkActionsForm) {
        bulkActionsForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const selected = Array.from(document.querySelectorAll('.application-checkbox:checked'))
                .map(cb => cb.value);

            if (selected.length === 0) {
                alert('Please select at least one application.');
                return;
            }

            // Add selected IDs to form
            const formData = new FormData(this);
            selected.forEach(id => {
                formData.append('application_ids[]', id);
            });

            // Submit via AJAX
            fetch('{{ route("subadmin.franchise.bulk-actions") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message || 'An error occurred.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });
    }

    // Filter date range validation
    const dateFrom = document.getElementById('date_from');
    const dateTo = document.getElementById('date_to');

    if (dateFrom && dateTo) {
        dateFrom.addEventListener('change', function() {
            if (dateTo.value && this.value > dateTo.value) {
                dateTo.value = this.value;
            }
        });

        dateTo.addEventListener('change', function() {
            if (dateFrom.value && this.value < dateFrom.value) {
                dateFrom.value = this.value;
            }
        });
    }
});

function showApproveModal(id) {
    // Implementation for quick approve modal
    const modal = new bootstrap.Modal(document.getElementById('quickApproveModal'));
    const form = document.getElementById('quickApproveForm');
    form.action = form.action.replace(':id', id);
    modal.show();
}

function showRejectModal(id) {
    // Implementation for quick reject modal
    const modal = new bootstrap.Modal(document.getElementById('quickRejectModal'));
    const form = document.getElementById('quickRejectForm');
    form.action = form.action.replace(':id', id);
    modal.show();
}

function showMoreInfoModal(id) {
    // Implementation for quick request info modal
    const modal = new bootstrap.Modal(document.getElementById('quickRequestInfoModal'));
    const form = document.getElementById('quickRequestInfoForm');
    form.action = form.action.replace(':id', id);
    modal.show();
}
</script>
@endsection
