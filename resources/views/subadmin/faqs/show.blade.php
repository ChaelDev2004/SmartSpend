@extends('layouts.sub-admin')

@section('title', 'View FAQ')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2">
                        <i class="fas fa-question-circle text-primary"></i> FAQ Details
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.faqs.index') }}">FAQs</a></li>
                            <li class="breadcrumb-item active">View</li>
                        </ol>
                    </nav>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('subadmin.faqs.edit', $faq) }}" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="{{ route('subadmin.faqs.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- FAQ Content Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-{{ $faq->is_active ? 'success' : 'secondary' }}">
                                    <i class="fas fa-{{ $faq->is_active ? 'check' : 'times' }}-circle"></i>
                                    {{ $faq->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($faq->category)
                                    <span class="badge bg-info">
                                        <i class="fas fa-tag"></i> {{ $faq->category }}
                                    </span>
                                @endif
                                <span class="badge bg-secondary">
                                    <i class="fas fa-sort-numeric-down"></i> Order: {{ $faq->order }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <!-- Question -->
                    <div class="mb-4">
                        <h6 class="text-muted text-uppercase mb-2">
                            <i class="fas fa-question-circle"></i> Question
                        </h6>
                        <h4 class="mb-0">{{ $faq->question }}</h4>
                    </div>

                    <!-- Answer -->
                    <div class="mb-0">
                        <h6 class="text-muted text-uppercase mb-3">
                            <i class="fas fa-comment-dots"></i> Answer
                        </h6>
                        <div class="answer-content p-4 bg-light rounded">
                            <p class="mb-0" style="white-space: pre-wrap;">{{ $faq->answer }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Preview Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-eye"></i> Public Preview</h6>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">This is how users will see this FAQ on the website:</p>

                    <div class="faq-preview-wrapper">
                        <div class="faq-item border rounded">
                            <div class="faq-question p-3 bg-light d-flex justify-content-between align-items-start"
                                 style="cursor: pointer;"
                                 onclick="togglePreview()">
                                <strong class="text-dark">{{ $faq->question }}</strong>
                                <i class="fas fa-chevron-down text-muted ms-2" id="previewIcon"></i>
                            </div>
                            <div class="faq-answer p-3 bg-white" id="previewAnswer" style="display: none;">
                                <p class="mb-0" style="white-space: pre-wrap;">{{ $faq->answer }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Metadata -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Additional Information</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-item">
                                <label class="text-muted small mb-1">Created By</label>
                                <div class="d-flex align-items-center">
                                    @if($faq->creator)
                                        <div class="avatar-sm me-2">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                 style="width: 32px; height: 32px;">
                                                {{ strtoupper(substr($faq->creator->name, 0, 1)) }}
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fw-bold">{{ $faq->creator->name }}</div>
                                            <small class="text-muted">{{ $faq->creator->email }}</small>
                                        </div>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <label class="text-muted small mb-1">FAQ ID</label>
                                <div class="fw-bold">#{{ $faq->id }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <label class="text-muted small mb-1">Created At</label>
                                <div class="fw-bold">
                                    <i class="far fa-calendar text-muted me-1"></i>
                                    {{ $faq->created_at->format('M d, Y') }}
                                </div>
                                <small class="text-muted">{{ $faq->created_at->format('g:i A') }}</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <label class="text-muted small mb-1">Last Updated</label>
                                <div class="fw-bold">
                                    <i class="far fa-clock text-muted me-1"></i>
                                    {{ $faq->updated_at->format('M d, Y') }}
                                </div>
                                <small class="text-muted">{{ $faq->updated_at->diffForHumans() }}</small>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="info-item">
                                <label class="text-muted small mb-1">Character Count</label>
                                <div class="d-flex gap-3">
                                    <div>
                                        <span class="fw-bold text-primary">{{ strlen($faq->question) }}</span>
                                        <small class="text-muted"> chars (Question)</small>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-success">{{ strlen($faq->answer) }}</span>
                                        <small class="text-muted"> chars (Answer)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <!-- Edit -->
                        <a href="{{ route('subadmin.faqs.edit', $faq) }}" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Edit FAQ
                        </a>

                        <!-- Toggle Status -->
                        <form action="{{ route('subadmin.faqs.toggle', $faq) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-{{ $faq->is_active ? 'warning' : 'success' }} w-100">
                                <i class="fas fa-{{ $faq->is_active ? 'eye-slash' : 'eye' }}"></i>
                                {{ $faq->is_active ? 'Deactivate' : 'Activate' }} FAQ
                            </button>
                        </form>

                        <!-- Delete -->
                        <button type="button"
                                class="btn btn-danger"
                                onclick="deleteFaq({{ $faq->id }})">
                            <i class="fas fa-trash"></i> Delete FAQ
                        </button>

                        <!-- Divider -->
                        <hr class="my-2">

                        <!-- Back to List -->
                        <a href="{{ route('subadmin.faqs.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-list"></i> All FAQs
                        </a>
                    </div>
                </div>
            </div>

            <!-- Status Card -->
            <div class="card border-0 shadow-sm mb-4 border-start border-{{ $faq->is_active ? 'success' : 'secondary' }} border-4">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-{{ $faq->is_active ? 'success' : 'secondary' }} bg-opacity-10 p-3 rounded">
                                <i class="fas fa-{{ $faq->is_active ? 'check' : 'times' }}-circle fa-2x text-{{ $faq->is_active ? 'success' : 'secondary' }}"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">FAQ Status</h6>
                            <h4 class="mb-0 text-{{ $faq->is_active ? 'success' : 'secondary' }}">
                                {{ $faq->is_active ? 'Active' : 'Inactive' }}
                            </h4>
                            <small class="text-muted">
                                {{ $faq->is_active ? 'Visible to users' : 'Hidden from users' }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Info -->
            @if($faq->category)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-tag"></i> Category</h6>
                </div>
                <div class="card-body">
                    <span class="badge bg-info fs-6">{{ $faq->category }}</span>
                    <hr>
                    <small class="text-muted">
                        <a href="{{ route('subadmin.faqs.index', ['category' => $faq->category]) }}"
                           class="text-decoration-none">
                            View all FAQs in this category →
                        </a>
                    </small>
                </div>
            </div>
            @endif

            <!-- Display Order -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-sort-numeric-down"></i> Display Order</h6>
                </div>
                <div class="card-body text-center">
                    <div class="display-4 fw-bold text-primary">{{ $faq->order }}</div>
                    <small class="text-muted">
                        Lower numbers appear first on the FAQ page
                    </small>
                </div>
            </div>

            <!-- Statistics (Optional - can implement later) -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-chart-line"></i> Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Views</span>
                        <span class="fw-bold">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Helpful Votes</span>
                        <span class="fw-bold">-</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Days Active</span>
                        <span class="fw-bold">{{ $faq->created_at->diffInDays(now()) }}</span>
                    </div>
                    <hr>
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        Statistics tracking coming soon
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteFaqForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@push('styles')
<style>
    .faq-question {
        transition: all 0.3s;
    }
    .faq-question:hover {
        background-color: #e9ecef !important;
    }
    .answer-content {
        line-height: 1.8;
        font-size: 1.05rem;
    }
    .info-item {
        padding: 0.5rem 0;
    }
</style>
@endpush

@push('scripts')
<script>
function togglePreview() {
    const answer = document.getElementById('previewAnswer');
    const icon = document.getElementById('previewIcon');

    if (answer.style.display === 'none') {
        answer.style.display = 'block';
        icon.className = 'fas fa-chevron-up text-primary ms-2';
    } else {
        answer.style.display = 'none';
        icon.className = 'fas fa-chevron-down text-muted ms-2';
    }
}

function deleteFaq(id) {
    if (!confirm('Are you sure you want to delete this FAQ? This action cannot be undone.')) {
        return;
    }

    const form = document.getElementById('deleteFaqForm');
    form.action = `/subadmin/faqs/${id}`;
    form.submit();
}
</script>
@endpush
