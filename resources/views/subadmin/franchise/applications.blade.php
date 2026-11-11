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
                <span class="badge bg-secondary me-2">View only — Super Admin approves</span>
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
                                <a href="{{ route('subadmin.franchise.show', $application->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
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
</script>
@endsection
