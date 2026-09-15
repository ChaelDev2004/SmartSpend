@extends('layouts.sub-admin')

@section('title', 'Content Approval')
@section('icon', 'check-circle')

@section('header-actions')
    <a href="{{ route('subadmin.content.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i> Back to All Content
    </a>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-counter warning">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                        <div>
                            <div class="count-numbers">{{ $pendingContentCount }}</div>
                            <div class="count-name">Pending Review</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-counter success">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                        <div>
                            <div class="count-numbers">{{ App\Models\Content::where('status', 'approved')->count() }}</div>
                            <div class="count-name">Approved</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-counter danger">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                        <div>
                            <div class="count-numbers">{{ App\Models\Content::where('status', 'rejected')->count() }}</div>
                            <div class="count-name">Rejected</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-counter primary">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-file-alt fa-2x"></i>
                        </div>
                        <div>
                            <div class="count-numbers">{{ App\Models\Content::count() }}</div>
                            <div class="count-name">Total Content</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Content Table -->
    <div class="card shadow">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Pending Content for Approval</h6>
            <span class="badge bg-warning">{{ $contents->total() }} items</span>
        </div>
        <div class="card-body">
            @if($contents->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Submitted By</th>
                                <th>Date Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($contents as $content)
                                <tr>
                                    <td>
                                        <div class="fw-bold">{{ $content->title }}</div>
                                        <small class="text-muted">{{ Str::limit($content->description, 100) }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            {{ ucfirst($content->type) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div>{{ $content->user->name ?? 'N/A' }}</div>
                                        <small class="text-muted">{{ $content->user->email ?? '' }}</small>
                                    </td>
                                    <td>
                                        <div>{{ $content->created_at->format('M d, Y') }}</div>
                                        <small class="text-muted">{{ $content->created_at->format('h:i A') }}</small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <!-- View Button -->
                                            <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#viewModal{{ $content->id }}">
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            <!-- Approve Button -->
                                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal{{ $content->id }}">
                                                <i class="fas fa-check"></i>
                                            </button>

                                            <!-- Reject Button -->
                                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $content->id }}">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-4">
                    {{ $contents->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h4>No Pending Content</h4>
                    <p class="text-muted">All content has been reviewed and approved.</p>
                    <a href="{{ route('subadmin.content.index') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-list me-2"></i> View All Content
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modals placed outside the table structure -->
@foreach($contents as $content)
    <!-- View Modal -->
    <div class="modal fade" id="viewModal{{ $content->id }}" tabindex="-1" aria-labelledby="viewModalLabel{{ $content->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel{{ $content->id }}">{{ $content->title }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h6>Content Details</h6>
                            <p><strong>Type:</strong> {{ ucfirst($content->type) }}</p>
                            <p><strong>Submitted By:</strong> {{ $content->user->name ?? 'N/A' }}</p>
                            <p><strong>Email:</strong> {{ $content->user->email ?? 'N/A' }}</p>
                            <p><strong>Date:</strong> {{ $content->created_at->format('M d, Y h:i A') }}</p>
                        </div>
                        <div class="col-md-8">
                            <h6>Description</h6>
                            <p>{{ $content->description }}</p>

                            @if($content->image)
                                <h6 class="mt-3">Image</h6>
                                <img src="{{ asset('storage/' . $content->image) }}"
                                     alt="{{ $content->title }}"
                                     class="img-fluid rounded">
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div class="modal fade" id="approveModal{{ $content->id }}" tabindex="-1" aria-labelledby="approveModalLabel{{ $content->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="approveModalLabel{{ $content->id }}">Approve Content</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('subadmin.content.approve', $content) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p>Are you sure you want to approve this content?</p>
                        <div class="mb-3">
                            <label for="remarks{{ $content->id }}" class="form-label">Remarks (Optional)</label>
                            <textarea class="form-control" id="remarks{{ $content->id }}" name="remarks" rows="3" placeholder="Add any remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Approve</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal{{ $content->id }}" tabindex="-1" aria-labelledby="rejectModalLabel{{ $content->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel{{ $content->id }}">Reject Content</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('subadmin.content.reject', $content) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p>Are you sure you want to reject this content?</p>
                        <div class="mb-3">
                            <label for="rejection_reason{{ $content->id }}" class="form-label">Rejection Reason *</label>
                            <textarea class="form-control" id="rejection_reason{{ $content->id }}" name="rejection_reason" rows="3" required placeholder="Please provide a reason for rejection..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- Script placed directly in the content section -->
<script>
$(document).ready(function() {
    // Form validation for reject modals
    $('form').on('submit', function(e) {
        const form = $(this);
        if (form.find('textarea[name="rejection_reason"]').length) {
            const reason = form.find('textarea[name="rejection_reason"]').val().trim();
            if (!reason) {
                e.preventDefault();
                alert('Please provide a rejection reason.');
                return false;
            }
        }
    });

    // Optional: Add debugging
    console.log('Script loaded and ready');
});
</script>
@endsection
