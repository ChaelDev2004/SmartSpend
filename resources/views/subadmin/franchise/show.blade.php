{{-- resources/views/subadmin/franchise/show.blade.php --}}
@extends('layouts.sub-admin')

@section('title', 'Franchise Application Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Franchise Application Details</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('subadmin.franchise.applications') }}">Franchise Applications</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Application #{{ $application->id }}</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="{{ route('subadmin.franchise.applications') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Applications
            </a>
        </div>
    </div>

    <!-- Application Status Badge -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-1">Application Status</h5>
                            <p class="card-text text-muted small mb-0">
                                Submitted: {{ $application->created_at->format('M d, Y h:i A') }}
                                @if($application->reviewed_at)
                                    | Last reviewed: {{ $application->reviewed_at->format('M d, Y h:i A') }}
                                @endif
                            </p>
                        </div>
                        <div>
                            @php
                                $statusColors = [
                                    'pending' => 'warning',
                                    'under_review' => 'info',
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    'more_info_required' => 'primary'
                                ];
                            @endphp
                            <span class="badge bg-{{ $statusColors[$application->status] ?? 'secondary' }} fs-6">
                                {{ ucwords(str_replace('_', ' ', $application->status)) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column: Applicant Information -->
        <div class="col-lg-8">
            <!-- Personal Information Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i> Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Full Name</label>
                            <p class="fw-semibold">{{ $application->full_name }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Email Address</label>
                            <p class="fw-semibold">{{ $application->email }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Phone Number</label>
                            <p class="fw-semibold">{{ $application->phone }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Date of Birth</label>
                            <p class="fw-semibold">{{ \Carbon\Carbon::parse($application->date_of_birth)->format('M d, Y') }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Nationality</label>
                            <p class="fw-semibold">{{ $application->nationality }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Residential Address</label>
                            <p class="fw-semibold">{{ $application->address }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Business Information Card -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-briefcase me-2"></i> Business Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Business Name</label>
                            <p class="fw-semibold">{{ $application->business_name }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Preferred Franchise Name</label>
                            <p class="fw-semibold">{{ $application->preferred_franchise_name }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Franchise Type</label>
                            <p class="fw-semibold">{{ ucfirst($application->franchise_type) }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Investment Capacity</label>
                            <p class="fw-semibold">₱{{ number_format($application->investment_capacity, 2) }}</p>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label text-muted">Preferred Locations</label>
                            <p class="fw-semibold">{{ $application->preferred_locations }}</p>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label text-muted">Previous Business Experience</label>
                            <p class="fw-semibold">{{ $application->previous_experience ?: 'None' }}</p>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted">Additional Comments</label>
                            <p class="fw-semibold">{{ $application->additional_comments ?: 'None provided' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial Information Card -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> Financial & Employment Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Employment Status</label>
                            <p class="fw-semibold">{{ ucwords(str_replace('_', ' ', $application->employment_status)) }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Annual Income</label>
                            <p class="fw-semibold">₱{{ number_format($application->annual_income, 2) }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Source of Funds</label>
                            <p class="fw-semibold">{{ $application->source_of_funds }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">Net Worth</label>
                            <p class="fw-semibold">₱{{ number_format($application->net_worth, 2) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Documents Card -->
            @if($documents && count($documents) > 0)
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i> Submitted Documents</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($documents as $type => $path)
                        @if($path)
                        <div class="col-md-6 mb-3">
                            <div class="card document-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">{{ ucwords(str_replace('_', ' ', $type)) }}</h6>
                                            <small class="text-muted">Uploaded Document</small>
                                        </div>
                                        <div class="btn-group">
                                            <a href="{{ route('subadmin.franchise.view-document', [$application->id, $type]) }}"
                                               target="_blank"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <a href="{{ route('subadmin.franchise.download-document', [$application->id, $type]) }}"
                                               class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right Column: Actions & Admin Info -->
        <div class="col-lg-4">
            <!-- Action Buttons Card -->
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-cogs me-2"></i> Application Actions</h5>
                </div>
                <div class="card-body">
                    @if($application->status == 'pending')
                    <form action="{{ route('subadmin.franchise.start-review', $application->id) }}" method="POST" class="mb-3">
                        @csrf
                        <button type="submit" class="btn btn-info w-100 mb-2">
                            <i class="fas fa-search me-1"></i> Start Review
                        </button>
                    </form>
                    @endif

                    @if($application->status == 'pending' || $application->status == 'under_review')
                    <!-- Approve Form -->
                    <button type="button" class="btn btn-success w-100 mb-2" data-bs-toggle="modal" data-bs-target="#approveModal">
                        <i class="fas fa-check-circle me-1"></i> Approve Application
                    </button>

                    <!-- Reject Form -->
                    <button type="button" class="btn btn-danger w-100 mb-2" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fas fa-times-circle me-1"></i> Reject Application
                    </button>

                    <!-- Request More Info Form -->
                    <button type="button" class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#moreInfoModal">
                        <i class="fas fa-question-circle me-1"></i> Request More Info
                    </button>
                    @endif

                    <!-- View User Profile -->
                    <a href="" class="btn btn-outline-secondary w-100 mb-2">
                        <i class="fas fa-user me-1"></i> View User Profile
                    </a>
                </div>
            </div>

            <!-- Admin Notes Card -->
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-sticky-note me-2"></i> Admin Notes</h5>
                </div>
                <div class="card-body">
                    @if($application->admin_notes)
                    <div class="alert alert-info">
                        <p class="mb-0">{{ $application->admin_notes }}</p>
                    </div>
                    @else
                    <p class="text-muted mb-0">No admin notes yet.</p>
                    @endif

                    @if($application->reviewed_by && $application->reviewer)
                    <hr>
                    <div class="mt-3">
                        <small class="text-muted">Reviewed by:</small>
                        <p class="mb-0 fw-semibold">{{ $application->reviewer->name }}</p>
                        <small class="text-muted">
                            {{ $application->reviewed_at ? $application->reviewed_at->format('M d, Y h:i A') : 'N/A' }}
                        </small>
                    </div>
                    @endif
                </div>
            </div>

            <!-- User Information Card -->
            <div class="card mb-4">
                <div class="card-header bg-purple text-white">
                    <h5 class="mb-0"><i class="fas fa-id-card me-2"></i> User Information</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        @if($application->user->profile_image)
                        <img src="{{ asset('storage/' . $application->user->profile_image) }}"
                             alt="Profile"
                             class="rounded-circle me-3"
                             style="width: 60px; height: 60px; object-fit: cover;">
                        @else
                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center me-3"
                             style="width: 60px; height: 60px;">
                            <i class="fas fa-user text-muted fa-lg"></i>
                        </div>
                        @endif
                        <div>
                            <h6 class="mb-0">{{ $application->user->name }}</h6>
                            <small class="text-muted">{{ $application->user->email }}</small>
                            <br>
                            <span class="badge bg-{{ $application->user->is_active ? 'success' : 'danger' }}">
                                {{ $application->user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span>Role</span>
                            <span class="fw-semibold">{{ ucwords(str_replace('_', ' ', $application->user->role)) }}</span>
                        </li>
                        @if($application->user->student_id)
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span>Student ID</span>
                            <span class="fw-semibold">{{ $application->user->student_id }}</span>
                        </li>
                        @endif
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span>Joined</span>
                            <span class="fw-semibold">{{ $application->user->created_at->format('M d, Y') }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Related Applications Card -->
            @if($userApplications && $userApplications->count() > 0)
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-copy me-2"></i> Other Applications by User</h5>
                </div>
                <div class="card-body">
                    @foreach($userApplications as $relatedApp)
                    <div class="card mb-2">
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 small">{{ Str::limit($relatedApp->business_name, 20) }}</h6>
                                    <small class="text-muted">{{ $relatedApp->created_at->format('M d, Y') }}</small>
                                </div>
                                <div>
                                    @php
                                        $statusColors = [
                                            'pending' => 'warning',
                                            'under_review' => 'info',
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            'more_info_required' => 'primary'
                                        ];
                                    @endphp
                                    <span class="badge bg-{{ $statusColors[$relatedApp->status] ?? 'secondary' }} fs-6">
                                        {{ ucfirst($relatedApp->status) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('subadmin.franchise.approve', $application->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i> Approve Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to approve this franchise application?</p>
                    <p><strong>Note:</strong> The applicant stays on their member account. A Super Admin must provision a separate business account before MOP posting unlocks.</p>
                    <div class="mb-3">
                        <label for="approveNotes" class="form-label">Admin Notes (Optional)</label>
                        <textarea class="form-control" id="approveNotes" name="admin_notes" rows="3"
                                  placeholder="Add any notes for the applicant..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Application</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('subadmin.franchise.reject', $application->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i> Reject Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to reject this franchise application?</p>
                    <div class="mb-3">
                        <label for="rejectNotes" class="form-label">Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejectNotes" name="admin_notes" rows="3" required
                                  placeholder="Please provide the reason for rejection..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Application</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Request More Info Modal -->
<div class="modal fade" id="moreInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('subadmin.franchise.request-more-info', $application->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-question-circle me-2"></i> Request More Information</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>What additional information do you need from the applicant?</p>
                    <div class="mb-3">
                        <label for="moreInfoNotes" class="form-label">Information Request <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="moreInfoNotes" name="admin_notes" rows="4" required
                                  placeholder="Specify what additional information or documents you need..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Request Information</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('styles')
<style>
.bg-purple {
    background-color: #6f42c1 !important;
}

.document-card {
    transition: transform 0.2s;
}

.document-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
</style>
@endsection

@section('scripts')
<script>
// Add any JavaScript needed for the page
document.addEventListener('DOMContentLoaded', function() {
    // You can add custom JavaScript here if needed
});
</script>
@endsection
