@extends('layouts.sub-admin')

@section('title', 'Create Announcement')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2"><i class="fas fa-plus-circle text-primary"></i> Create New Announcement</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.announcements.index') }}">Announcements</a></li>
                            <li class="breadcrumb-item active">Create</li>
                        </ol>
                    </nav>
                </div>
                <a href="{{ route('subadmin.announcements.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-edit text-primary"></i> Announcement Details</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('subadmin.announcements.store') }}" method="POST">
                        @csrf

                        <!-- Title -->
                        <div class="mb-4">
                            <label for="title" class="form-label fw-bold">
                                Title <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control form-control-lg @error('title') is-invalid @enderror"
                                   id="title"
                                   name="title"
                                   value="{{ old('title') }}"
                                   placeholder="Enter announcement title"
                                   required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Content -->
                        <div class="mb-4">
                            <label for="content" class="form-label fw-bold">
                                Content <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control @error('content') is-invalid @enderror"
                                      id="content"
                                      name="content"
                                      rows="6"
                                      placeholder="Enter announcement content"
                                      required>{{ old('content') }}</textarea>
                            @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                <span id="charCount">0</span> characters
                            </small>
                        </div>

                        <!-- Type and Audience Row -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="type" class="form-label fw-bold">
                                    Type <span class="text-danger">*</span>
                                </label>
                                <select class="form-select @error('type') is-invalid @enderror"
                                        id="type"
                                        name="type"
                                        required>
                                    <option value="">Select Type</option>
                                    <option value="info" {{ old('type') === 'info' ? 'selected' : '' }}>
                                        <i class="fas fa-info-circle"></i> Info
                                    </option>
                                    <option value="success" {{ old('type') === 'success' ? 'selected' : '' }}>
                                        Success
                                    </option>
                                    <option value="warning" {{ old('type') === 'warning' ? 'selected' : '' }}>
                                        Warning
                                    </option>
                                    <option value="danger" {{ old('type') === 'danger' ? 'selected' : '' }}>
                                        Danger
                                    </option>
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Choose announcement type</small>
                            </div>

                            <div class="col-md-6">
                                <label for="target_audience" class="form-label fw-bold">
                                    Target Audience <span class="text-danger">*</span>
                                </label>
                                <select class="form-select @error('target_audience') is-invalid @enderror"
                                        id="target_audience"
                                        name="target_audience"
                                        required>
                                    <option value="">Select Audience</option>
                                    <option value="all" {{ old('target_audience') === 'all' ? 'selected' : '' }}>
                                        All Users
                                    </option>
                                    <option value="working" {{ old('target_audience') === 'working' ? 'selected' : '' }}>
                                        Working Users
                                    </option>
                                    <option value="cbma_student" {{ old('target_audience') === 'cbma_student' ? 'selected' : '' }}>
                                        CBMA Students
                                    </option>
                                    <option value="guest" {{ old('target_audience') === 'guest' ? 'selected' : '' }}>
                                        Guests
                                    </option>
                                    <option value="sub_admin" {{ old('target_audience') === 'sub_admin' ? 'selected' : '' }}>
                                        Sub Admins
                                    </option>
                                </select>
                                @error('target_audience')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Who will see this?</small>
                            </div>
                        </div>

                        <!-- Date Range -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label fw-bold">
                                    Start Date (Optional)
                                </label>
                                <input type="datetime-local"
                                       class="form-control @error('start_date') is-invalid @enderror"
                                       id="start_date"
                                       name="start_date"
                                       value="{{ old('start_date') }}">
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">When to start showing</small>
                            </div>

                            <div class="col-md-6">
                                <label for="end_date" class="form-label fw-bold">
                                    End Date (Optional)
                                </label>
                                <input type="datetime-local"
                                       class="form-control @error('end_date') is-invalid @enderror"
                                       id="end_date"
                                       name="end_date"
                                       value="{{ old('end_date') }}">
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">When to stop showing</small>
                            </div>
                        </div>

                        <!-- Status Toggles -->
                        <div class="mb-4">
                            <div class="card bg-light border-0">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <input type="hidden" name="is_active" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       id="is_active"
                                                       name="is_active"
                                                       value="1"
                                                       {{ old('is_active', true) ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold" for="is_active">
                                                    <i class="fas fa-check-circle text-success"></i> Active
                                                </label>
                                            </div>
                                            <small class="text-muted">Show announcement to users</small>
                                        </div>

                                        <div class="col-md-6">
                                            <input type="hidden" name="is_pinned" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       id="is_pinned"
                                                       name="is_pinned"
                                                       value="1"
                                                       {{ old('is_pinned') ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold" for="is_pinned">
                                                    <i class="fas fa-thumbtack text-warning"></i> Pinned
                                                </label>
                                            </div>
                                            <small class="text-muted">Pin to top of list</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex gap-2 pt-3 border-top">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save"></i> Create Announcement
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="fas fa-redo"></i> Reset
                            </button>
                            <a href="{{ route('subadmin.announcements.index') }}" class="btn btn-outline-danger ms-auto">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Preview Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-eye"></i> Live Preview</h6>
                </div>
                <div class="card-body">
                    <div id="previewContainer">
                        <div class="alert alert-primary" id="previewAlert" role="alert">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-info-circle fa-2x me-3" id="previewIcon"></i>
                                <div class="flex-grow-1">
                                    <h5 class="alert-heading mb-2" id="previewTitle">
                                        Your announcement title...
                                    </h5>
                                    <p class="mb-0" id="previewContent">
                                        Your announcement content will appear here...
                                    </p>
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small id="previewAudience">
                                            <i class="fas fa-users"></i> All Users
                                        </small>
                                        <small id="previewDate">
                                            <i class="far fa-clock"></i> Now
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i> This is how users will see the announcement
                    </small>
                </div>
            </div>

            <!-- Guidelines Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-lightbulb"></i> Guidelines</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Be Clear:</strong> Use concise, actionable titles
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Choose Type:</strong> Select appropriate urgency level
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Target Right:</strong> Send to relevant audience only
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Set Duration:</strong> Use dates for temporary notices
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Pin Important:</strong> Pin critical announcements
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Type Reference -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-palette"></i> Announcement Types</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <span class="badge bg-primary mb-2">
                            <i class="fas fa-info-circle"></i> Info
                        </span>
                        <p class="small text-muted mb-0">General information and updates</p>
                    </div>
                    <div class="mb-3">
                        <span class="badge bg-success mb-2">
                            <i class="fas fa-check-circle"></i> Success
                        </span>
                        <p class="small text-muted mb-0">Positive news and achievements</p>
                    </div>
                    <div class="mb-3">
                        <span class="badge bg-warning mb-2">
                            <i class="fas fa-exclamation-triangle"></i> Warning
                        </span>
                        <p class="small text-muted mb-0">Important notices requiring attention</p>
                    </div>
                    <div class="mb-0">
                        <span class="badge bg-danger mb-2">
                            <i class="fas fa-exclamation-circle"></i> Danger
                        </span>
                        <p class="small text-muted mb-0">Critical alerts and urgent issues</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    const contentInput = document.getElementById('content');
    const typeSelect = document.getElementById('type');
    const audienceSelect = document.getElementById('target_audience');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');

    const previewTitle = document.getElementById('previewTitle');
    const previewContent = document.getElementById('previewContent');
    const previewAlert = document.getElementById('previewAlert');
    const previewIcon = document.getElementById('previewIcon');
    const previewAudience = document.getElementById('previewAudience');
    const previewDate = document.getElementById('previewDate');
    const charCount = document.getElementById('charCount');

    // Type configurations
    const typeConfig = {
        info: {
            class: 'alert-primary',
            icon: 'fa-info-circle',
            color: 'primary'
        },
        success: {
            class: 'alert-success',
            icon: 'fa-check-circle',
            color: 'success'
        },
        warning: {
            class: 'alert-warning',
            icon: 'fa-exclamation-triangle',
            color: 'warning'
        },
        danger: {
            class: 'alert-danger',
            icon: 'fa-exclamation-circle',
            color: 'danger'
        }
    };

    // Update preview
    function updatePreview() {
        // Title
        previewTitle.textContent = titleInput.value || 'Your announcement title...';

        // Content
        previewContent.textContent = contentInput.value || 'Your announcement content will appear here...';

        // Character count
        charCount.textContent = contentInput.value.length;

        // Type
        const selectedType = typeSelect.value || 'info';
        const config = typeConfig[selectedType];

        previewAlert.className = `alert ${config.class}`;
        previewIcon.className = `fas ${config.icon} fa-2x me-3`;

        // Audience
        const audienceText = audienceSelect.options[audienceSelect.selectedIndex]?.text || 'All Users';
        previewAudience.innerHTML = `<i class="fas fa-users"></i> ${audienceText}`;

        // Date
        let dateText = 'Now';
        if (startDateInput.value || endDateInput.value) {
            if (startDateInput.value && endDateInput.value) {
                const start = new Date(startDateInput.value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                const end = new Date(endDateInput.value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                dateText = `${start} - ${end}`;
            } else if (startDateInput.value) {
                dateText = 'From ' + new Date(startDateInput.value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            } else if (endDateInput.value) {
                dateText = 'Until ' + new Date(endDateInput.value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }
        }
        previewDate.innerHTML = `<i class="far fa-clock"></i> ${dateText}`;
    }

    // Event listeners
    titleInput.addEventListener('input', updatePreview);
    contentInput.addEventListener('input', updatePreview);
    typeSelect.addEventListener('change', updatePreview);
    audienceSelect.addEventListener('change', updatePreview);
    startDateInput.addEventListener('change', updatePreview);
    endDateInput.addEventListener('change', updatePreview);

    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const title = titleInput.value.trim();
        const content = contentInput.value.trim();
        const type = typeSelect.value;
        const audience = audienceSelect.value;

        if (!title || !content || !type || !audience) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }

        // Validate dates
        if (startDateInput.value && endDateInput.value) {
            if (new Date(startDateInput.value) > new Date(endDateInput.value)) {
                e.preventDefault();
                alert('End date must be after start date.');
                return false;
            }
        }
    });

    // Initialize preview
    updatePreview();
});
</script>
@endpush
