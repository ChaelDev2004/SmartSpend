@extends('layouts.sub-admin')



@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Document: {{ $document->title }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('subadmin.documents.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to Documents
                        </a>
                    </div>
                </div>
                <!-- /.card-header -->

                <form action="{{ route('subadmin.documents.update', $document) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="card-body">
                        <!-- Display validation errors -->
                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                                <h5><i class="icon fas fa-ban"></i> Error!</h5>
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Document Info Alert -->
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            Current file: <strong>{{ $document->file_name }}</strong>
                            ({{ number_format($document->file_size / 1024, 2) }} KB)
                            <br>
                            <small>Uploaded on: {{ $document->created_at->format('M d, Y h:i A') }}</small>
                        </div>

                        <div class="row">
                            <!-- Left Column - Basic Info -->
                            <div class="col-md-8">
                                <!-- Title -->
                                <div class="form-group">
                                    <label for="title">Document Title <span class="text-danger">*</span></label>
                                    <input type="text"
                                           class="form-control @error('title') is-invalid @enderror"
                                           id="title"
                                           name="title"
                                           value="{{ old('title', $document->title) }}"
                                           required>
                                    @error('title')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <!-- Description -->
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror"
                                              id="description"
                                              name="description"
                                              rows="4">{{ old('description', $document->description) }}</textarea>
                                    @error('description')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                    <small class="form-text text-muted">Provide a brief description of the document (optional).</small>
                                </div>

                                <!-- Category -->
                                <div class="form-group">
                                    <label for="category">Category</label>
                                    <div class="input-group">
                                        <select class="form-control @error('category') is-invalid @enderror"
                                                id="category_select"
                                                name="category_select">
                                            <option value="">Select Existing Category</option>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat }}" {{ old('category', $document->category) == $cat ? 'selected' : '' }}>
                                                    {{ $cat }}
                                                </option>
                                            @endforeach
                                            <option value="new">+ Add New Category</option>
                                        </select>
                                        <input type="text"
                                               class="form-control @error('category') is-invalid @enderror"
                                               id="category_new"
                                               name="category"
                                               placeholder="Or type new category"
                                               value="{{ old('category', $document->category) }}"
                                               style="display: none;">
                                    </div>
                                    @error('category')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <!-- Replace File -->
                                <div class="form-group">
                                    <label for="file">Replace File (Optional)</label>
                                    <div class="custom-file">
                                        <input type="file"
                                               class="custom-file-input @error('file') is-invalid @enderror"
                                               id="file"
                                               name="file"
                                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar,.jpg,.jpeg,.png,.gif">
                                        <label class="custom-file-label" for="file">Choose new file</label>
                                    </div>
                                    @error('file')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                    <small class="form-text text-muted">
                                        Leave empty to keep current file. Max size: 50MB.
                                        <br>Allowed types: PDF, Word, Excel, PowerPoint, Text, ZIP, RAR, Images
                                    </small>
                                </div>
                            </div>

                            <!-- Right Column - Settings -->
                            <div class="col-md-4">
                                <!-- Status Card -->
                                <div class="card card-primary card-outline">
                                    <div class="card-header">
                                        <h3 class="card-title">Status</h3>
                                    </div>
                                    <div class="card-body">
                                        <!-- Published Checkbox -->
                                        <div class="form-group clearfix">
                                            <div class="icheck-primary d-inline">
                                                <input type="checkbox"
                                                       id="is_published"
                                                       name="is_published"
                                                       value="1"
                                                       {{ old('is_published', $document->is_published) ? 'checked' : '' }}>
                                                <label for="is_published">Published</label>
                                            </div>
                                            <small class="form-text text-muted">Unpublished documents are hidden from users.</small>
                                        </div>

                                        <!-- Featured Checkbox -->
                                        <div class="form-group clearfix">
                                            <div class="icheck-primary d-inline">
                                                <input type="checkbox"
                                                       id="is_featured"
                                                       name="is_featured"
                                                       value="1"
                                                       {{ old('is_featured', $document->is_featured) ? 'checked' : '' }}>
                                                <label for="is_featured">Featured</label>
                                            </div>
                                            <small class="form-text text-muted">Featured documents appear in highlights section.</small>
                                        </div>

                                        <!-- Require Login Checkbox -->
                                        <div class="form-group clearfix">
                                            <div class="icheck-primary d-inline">
                                                <input type="checkbox"
                                                       id="requires_login"
                                                       name="requires_login"
                                                       value="1"
                                                       {{ old('requires_login', $document->requires_login) ? 'checked' : '' }}>
                                                <label for="requires_login">Require Login</label>
                                            </div>
                                            <small class="form-text text-muted">Users must be logged in to view/download.</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Access Control Card -->
                                <div class="card card-primary card-outline">
                                    <div class="card-header">
                                        <h3 class="card-title">Access Control</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Who can view this document? <span class="text-danger">*</span></label>
                                            <div class="select2-purple">
                                                <select class="select2"
                                                        name="viewable_by[]"
                                                        multiple="multiple"
                                                        data-placeholder="Select roles"
                                                        data-dropdown-css-class="select2-purple"
                                                        style="width: 100%;"
                                                        required>
                                                    @php
                                                        $currentRoles = old('viewable_by', json_decode($document->viewable_by, true) ?? []);
                                                        $allRoles = ['admin', 'super_admin', 'sub_admin', 'cbma_student', 'guest', 'working', 'non_working', 'franchising_admin', 'instructor_admin', 'all'];
                                                    @endphp
                                                    @foreach($allRoles as $role)
                                                        <option value="{{ $role }}"
                                                            {{ in_array($role, $currentRoles) ? 'selected' : '' }}>
                                                            {{ ucfirst(str_replace('_', ' ', $role)) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @error('viewable_by')
                                                <span class="text-danger">{{ $message }}</span>
                                            @enderror
                                            <small class="form-text text-muted">
                                                Select all roles that should have access to this document.
                                                <br>Select "all" for public access.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Security Card -->
                                <div class="card card-primary card-outline">
                                    <div class="card-header">
                                        <h3 class="card-title">Security & Expiration</h3>
                                    </div>
                                    <div class="card-body">
                                        <!-- Password Protection -->
                                        <div class="form-group">
                                            <label for="password">Password Protection</label>
                                            <div class="input-group">
                                                <input type="password"
                                                       class="form-control @error('password') is-invalid @enderror"
                                                       id="password"
                                                       name="password"
                                                       placeholder="Leave empty to keep current">
                                                <div class="input-group-append">
                                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            @error('password')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                            <small class="form-text text-muted">Set a password to protect this document.</small>
                                        </div>

                                        <!-- Remove Password Checkbox -->
                                        <div class="form-group clearfix">
                                            <div class="icheck-primary d-inline">
                                                <input type="checkbox"
                                                       id="remove_password"
                                                       name="remove_password"
                                                       value="1">
                                                <label for="remove_password">Remove current password</label>
                                            </div>
                                        </div>

                                        <!-- Expiration Date -->
                                        <div class="form-group">
                                            <label for="expires_at">Expiration Date</label>
                                            <input type="datetime-local"
                                                   class="form-control @error('expires_at') is-invalid @enderror"
                                                   id="expires_at"
                                                   name="expires_at"
                                                   value="{{ old('expires_at', $document->expires_at ? $document->expires_at->format('Y-m-d\TH:i') : '') }}">
                                            @error('expires_at')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                            <small class="form-text text-muted">Document will become inaccessible after this date.</small>
                                        </div>

                                        <!-- Clear Expiration Checkbox -->
                                        <div class="form-group clearfix">
                                            <div class="icheck-primary d-inline">
                                                <input type="checkbox"
                                                       id="remove_expiration"
                                                       name="remove_expiration"
                                                       value="1">
                                                <label for="remove_expiration">Remove expiration</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Current File Preview -->
                        @if(in_array($document->file_type, ['jpg', 'jpeg', 'png', 'gif']))
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h3 class="card-title">Current File Preview</h3>
                                        </div>
                                        <div class="card-body text-center">
                                            <img src="{{ Storage::url($document->file_path) }}"
                                                 alt="{{ $document->title }}"
                                                 class="img-fluid img-thumbnail"
                                                 style="max-height: 400px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @elseif($document->file_type === 'pdf')
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h3 class="card-title">Current File Preview</h3>
                                        </div>
                                        <div class="card-body text-center">
                                            <embed src="{{ Storage::url($document->file_path) }}"
                                                   type="application/pdf"
                                                   width="100%"
                                                   height="600px">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <!-- /.card-body -->

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Document
                        </button>
                        <a href="{{ route('subadmin.documents.show', $document) }}" class="btn btn-info">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a href="{{ route('subadmin.documents.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
            <!-- /.card -->
        </div>
    </div>
</div>

<!-- Select2 CSS -->
<link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
<!-- iCheck for checkboxes -->
<link rel="stylesheet" href="{{ asset('plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
<style>
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #007bff;
        border-color: #006fe6;
        color: #fff;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #fff;
        margin-right: 5px;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #ffc107;
    }
</style>

<!-- Select2 JS -->
<script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
<script>
    $(document).ready(function() {
        // Initialize Select2
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: 'Select roles',
            allowClear: true
        });

        // Category handling
        $('#category_select').change(function() {
            if ($(this).val() === 'new') {
                $('#category_new').show().prop('disabled', false);
                $('#category_select').prop('disabled', true);
            }
        });

        $('#category_new').on('input', function() {
            if ($(this).val() === '') {
                $('#category_select').prop('disabled', false).val('');
                $(this).hide();
            }
        });

        // Custom file input
        $('.custom-file-input').on('change', function() {
            let fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').addClass('selected').html(fileName);
        });

        // Toggle password visibility
        $('#togglePassword').click(function() {
            const passwordField = $('#password');
            const type = passwordField.attr('type') === 'password' ? 'text' : 'password';
            passwordField.attr('type', type);
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });

        // Remove password checkbox disables password input
        $('#remove_password').change(function() {
            if ($(this).is(':checked')) {
                $('#password').prop('disabled', true).val('');
            } else {
                $('#password').prop('disabled', false);
            }
        });

        // Remove expiration checkbox disables date input
        $('#remove_expiration').change(function() {
            if ($(this).is(':checked')) {
                $('#expires_at').prop('disabled', true).val('');
            } else {
                $('#expires_at').prop('disabled', false);
            }
        });

        // If current expiration exists, show it
        @if($document->expires_at)
            $('#remove_expiration').prop('checked', false);
            $('#expires_at').prop('disabled', false);
        @endif

        // If current password exists
        @if($document->password)
            $('#remove_password').prop('checked', false);
            $('#password').prop('disabled', false).attr('placeholder', 'Enter new password to change');
        @endif
    });
</script>
@endsection
