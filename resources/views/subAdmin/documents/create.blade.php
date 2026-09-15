@extends('layouts.sub-admin')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <h1 class="h3 mb-0">
                @if(isset($document))
                    Edit Document: {{ $document->title }}
                @else
                    Upload New Document
                @endif
            </h1>
            <p class="text-muted">Upload documents and specify who can view them</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST"
                          action="{{ isset($document) ? route('subadmin.documents.update', $document) : route('subadmin.documents.store') }}"
                          enctype="multipart/form-data">
                        @csrf
                        @if(isset($document))
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="title" class="form-label">Document Title *</label>
                            <input type="text" class="form-control" id="title" name="title"
                                   value="{{ old('title', $document->title ?? '') }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $document->description ?? '') }}</textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="category" name="category"
                                       value="{{ old('category', $document->category ?? '') }}"
                                       list="category-list">
                                <datalist id="category-list">
                                    @foreach($categories as $category)
                                        <option value="{{ $category }}">
                                    @endforeach
                                </datalist>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Viewable By *</label>
                                <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="all"
                                               id="view_all" name="viewable_by[]"
                                               {{ isset($document) && in_array('all', json_decode($document->viewable_by ?? '[]')) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="view_all">
                                            All Users
                                        </label>
                                    </div>
                                    @foreach($userRoles as $role)
                                        @if($role !== 'all')
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="{{ $role }}"
                                                       id="view_{{ $role }}" name="viewable_by[]"
                                                       {{ isset($document) && in_array($role, json_decode($document->viewable_by ?? '[]')) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="view_{{ $role }}">
                                                    {{ ucfirst(str_replace('_', ' ', $role)) }}
                                                </label>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        @if(!isset($document))
                        <div class="mb-3">
                            <label for="file" class="form-label">Document File *</label>
                            <input type="file" class="form-control" id="file" name="file"
                                   accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar,.jpg,.jpeg,.png,.gif" required>
                            <div class="form-text">
                                Max file size: 50MB. Allowed formats: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, TXT, ZIP, RAR, JPG, JPEG, PNG, GIF
                            </div>
                        </div>
                        @else
                        <div class="mb-3">
                            <label class="form-label">Current File</label>
                            <div class="border rounded p-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="{{ $document->file_icon }} fa-2x"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <strong>{{ $document->file_name }}</strong>
                                        <div class="text-muted small">
                                            {{ $document->file_size_formatted }} • {{ strtoupper($document->file_type) }}
                                        </div>
                                    </div>
                                    <div>
                                        <a href="{{ route('subadmin.documents.download', $document) }}"
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="file" class="form-label">Replace File (Optional)</label>
                            <input type="file" class="form-control" id="file" name="file"
                                   accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar,.jpg,.jpeg,.png,.gif">
                            <div class="form-text">
                                Leave empty to keep current file. Max 50MB.
                            </div>
                        </div>
                        @endif

                        <!-- Security Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-shield-alt me-2"></i> Security Settings</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="requires_login"
                                                   name="requires_login" value="1"
                                                   {{ old('requires_login', $document->requires_login ?? false) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="requires_login">
                                                Requires Login
                                                <small class="d-block text-muted">Users must be logged in to access</small>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="is_published"
                                                   name="is_published" value="1"
                                                   {{ old('is_published', $document->is_published ?? true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_published">
                                                Publish Document
                                                <small class="d-block text-muted">Make document visible to users</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password Protection -->
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password Protection (Optional)</label>
                                    <input type="password" class="form-control" id="password" name="password"
                                           placeholder="Leave empty for no password"
                                           value="{{ old('password') }}">
                                    <div class="form-text">
                                        If set, users will need to enter this password to access the document
                                    </div>
                                    @if(isset($document) && $document->password)
                                        <div class="mt-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remove_password"
                                                       name="remove_password" value="1">
                                                <label class="form-check-label text-danger" for="remove_password">
                                                    Remove password protection
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Expiration Date -->
                                <div class="mb-3">
                                    <label for="expires_at" class="form-label">Expiration Date (Optional)</label>
                                    <input type="datetime-local" class="form-control" id="expires_at" name="expires_at"
                                           value="{{ old('expires_at', isset($document) && $document->expires_at ? $document->expires_at->format('Y-m-d\TH:i') : '') }}">
                                    <div class="form-text">
                                        Document will become inaccessible after this date
                                    </div>
                                    @if(isset($document) && $document->expires_at)
                                        <div class="mt-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remove_expiration"
                                                       name="remove_expiration" value="1">
                                                <label class="form-check-label text-danger" for="remove_expiration">
                                                    Remove expiration date
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Featured Status -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-star me-2"></i> Document Features</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_featured"
                                           name="is_featured" value="1"
                                           {{ old('is_featured', $document->is_featured ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_featured">
                                        Mark as Featured
                                        <small class="d-block text-muted">Featured documents appear prominently in the library</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                {{ isset($document) ? 'Update Document' : 'Upload Document' }}
                            </button>
                            <a href="{{ route('subadmin.documents.index') }}" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Document Guidelines</h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle"></i> Important Notes</h6>
                        <ul class="mb-0">
                            <li>Ensure documents don't contain sensitive personal information</li>
                            <li>Use clear, descriptive titles for better searchability</li>
                            <li>Choose appropriate categories for organization</li>
                            <li>Set view permissions carefully based on document sensitivity</li>
                            <li>Featured documents appear prominently in the document library</li>
                            <li>Password protection adds an extra layer of security</li>
                            <li>Set expiration dates for time-sensitive documents</li>
                        </ul>
                    </div>

                    @if(isset($document))
                    <div class="mt-3">
                        <h6>Document Statistics</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Downloads:</span>
                                <strong>{{ $document->download_count }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Views:</span>
                                <strong>{{ $document->view_count ?? 0 }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Uploaded:</span>
                                <strong>{{ $document->created_at->format('M d, Y') }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Last Updated:</span>
                                <strong>{{ $document->updated_at->format('M d, Y') }}</strong>
                            </li>
                            @if($document->expires_at)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Expires:</span>
                                    <strong class="{{ $document->is_expired ? 'text-danger' : 'text-success' }}">
                                        {{ $document->expires_at->format('M d, Y') }}
                                        @if($document->is_expired)
                                            <span class="badge bg-danger">Expired</span>
                                        @endif
                                    </strong>
                                </li>
                            @endif
                            @if($document->password)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Security:</span>
                                    <span class="badge bg-warning">Password Protected</span>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <!-- Quick Actions -->
                    <div class="mt-3">
                        <h6>Quick Actions</h6>
                        <div class="d-grid gap-2">
                            <a href="{{ route('subadmin.documents.download', $document) }}"
                               class="btn btn-outline-success">
                                <i class="fas fa-download me-2"></i> Download
                            </a>
                            <a href="{{ route('subadmin.documents.view', $document) }}"
                               class="btn btn-outline-primary" target="_blank">
                                <i class="fas fa-eye me-2"></i> Preview
                            </a>
                            @if($document->is_published)
                                <form action="{{ route('subadmin.documents.toggle-status', $document) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning w-100">
                                        <i class="fas fa-eye-slash me-2"></i> Unpublish
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('subadmin.documents.toggle-status', $document) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success w-100">
                                        <i class="fas fa-eye me-2"></i> Publish
                                    </button>
                                </form>
                            @endif
                            @if($document->is_featured)
                                <form action="{{ route('subadmin.documents.toggle-featured', $document) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-star me-2"></i> Remove Featured
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('subadmin.documents.toggle-featured', $document) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning w-100">
                                        <i class="fas fa-star me-2"></i> Make Featured
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Role Information -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-users me-2"></i> Role Information</h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted">Available user roles in the system:</p>
                    <div class="row">
                        @php
                            $roles = [
                                'admin' => 'System Administrator',
                                'super_admin' => 'Super Administrator',
                                'sub_admin' => 'Sub Administrator',
                                'cbma_student' => 'CBMA Student',
                                'instructor_admin' => 'Instructor/Admin',
                                'working' => 'Working Professional',
                                'non_working' => 'Non-Working',
                                'franchising_admin' => 'Franchising Admin',
                                'guest' => 'Guest User',
                            ];
                        @endphp
                        @foreach(array_chunk($roles, ceil(count($roles)/2), true) as $roleChunk)
                            <div class="col-6">
                                @foreach($roleChunk as $roleKey => $roleName)
                                    <div class="mb-1">
                                        <span class="badge bg-info">{{ $roleKey }}</span>
                                        <small class="text-muted d-block">{{ $roleName }}</small>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Custom styles for the document form */
    .form-check-label small {
        font-size: 0.8rem;
        opacity: 0.8;
    }

    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .list-group-item {
        border: none;
        padding: 0.5rem 0;
    }

    .badge {
        font-size: 0.75em;
    }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Auto-check "All Users" when all roles are selected
    $('input[name="viewable_by[]"]').change(function() {
        const allCheckbox = $('#view_all');
        const roleCheckboxes = $('input[name="viewable_by[]"]').not(allCheckbox);

        if ($(this).val() === 'all') {
            if (allCheckbox.is(':checked')) {
                roleCheckboxes.prop('checked', false).prop('disabled', true);
            } else {
                roleCheckboxes.prop('disabled', false);
            }
        } else {
            const allRolesChecked = roleCheckboxes.length === roleCheckboxes.filter(':checked').length;
            if (allRolesChecked) {
                allCheckbox.prop('checked', true);
                roleCheckboxes.prop('checked', false).prop('disabled', true);
            } else {
                allCheckbox.prop('checked', false);
            }
        }
    });

    // File size validation
    $('#file').change(function() {
        const file = this.files[0];
        const maxSize = 50 * 1024 * 1024; // 50MB in bytes

        if (file && file.size > maxSize) {
            alert('File size exceeds 50MB limit. Please choose a smaller file.');
            $(this).val('');
        }

        // Validate file extension
        const allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif'];
        const fileExtension = file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(fileExtension)) {
            alert('File type not allowed. Please choose a valid file format.');
            $(this).val('');
        }
    });

    // Set minimum datetime for expiration date (current time)
    const now = new Date();
    const timezoneOffset = now.getTimezoneOffset() * 60000; // Offset in milliseconds
    const localISOTime = new Date(now - timezoneOffset).toISOString().slice(0, 16);
    $('#expires_at').attr('min', localISOTime);

    // Toggle password field based on requires_login
    $('#requires_login').change(function() {
        if ($(this).is(':checked')) {
            $('#password').closest('.mb-3').fadeIn();
        }
    });

    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();

    // Character counter for description
    $('#description').on('input', function() {
        const maxLength = 1000;
        const currentLength = $(this).val().length;
        const remaining = maxLength - currentLength;

        if (!$(this).next('.form-text').hasClass('char-count')) {
            $(this).after('<div class="form-text char-count"></div>');
        }

        const $counter = $(this).next('.char-count');
        $counter.text(`${currentLength} / ${maxLength} characters`);

        if (remaining < 0) {
            $counter.addClass('text-danger');
        } else if (remaining < 50) {
            $counter.addClass('text-warning');
        } else {
            $counter.removeClass('text-danger text-warning');
        }
    });

    // Trigger character counter on page load if there's text
    if ($('#description').val().length > 0) {
        $('#description').trigger('input');
    }

    // Preview file info before upload
    $('#file').change(function() {
        const file = this.files[0];
        if (file) {
            const fileSize = (file.size / (1024*1024)).toFixed(2); // MB
            const fileName = file.name;
            const fileType = file.name.split('.').pop().toUpperCase();

            if (!$(this).next('.form-text').hasClass('file-preview')) {
                $(this).after('<div class="alert alert-info mt-2 file-preview"></div>');
            }

            const $preview = $(this).next('.file-preview');
            $preview.html(`
                <strong>File Preview:</strong><br>
                Name: ${fileName}<br>
                Type: ${fileType}<br>
                Size: ${fileSize} MB
            `);
        }
    });
});
</script>
@endpush
