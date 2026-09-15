
@extends('layouts.sub-admin')

@section('title', 'Edit User: ' . $user->name)
@section('icon', 'user-edit')

@section('header-actions')
    <a href="{{ route('subadmin.users.show', $user->id) }}" class="btn btn-secondary me-2">
        <i class="fas fa-arrow-left me-2"></i> Back
    </a>
    <button type="submit" form="editUserForm" class="btn btn-primary">
        <i class="fas fa-save me-2"></i> Save Changes
    </button>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Edit User Information</h6>
                </div>
                <div class="card-body">
                    <form id="editUserForm" action="{{ route('subadmin.users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       id="name"
                                       name="name"
                                       value="{{ old('name', $user->name) }}"
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       id="email"
                                       name="email"
                                       value="{{ old('email', $user->email) }}"
                                       required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Role *</label>
                                <select class="form-select @error('role') is-invalid @enderror"
                                        id="role"
                                        name="role"
                                        required>
                                    <option value="sub_admin" {{ old('role', $user->role) == 'sub_admin' ? 'selected' : '' }}>Sub Admin</option>
                                    <option value="cbma_student" {{ old('role', $user->role) == 'cbma_student' ? 'selected' : '' }}>CBMA Student</option>
                                    <option value="guest" {{ old('role', $user->role) == 'guest' ? 'selected' : '' }}>Guest</option>
                                </select>
                                @error('role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="student_id" class="form-label">Student ID</label>
                                <input type="text"
                                       class="form-control @error('student_id') is-invalid @enderror"
                                       id="student_id"
                                       name="student_id"
                                       value="{{ old('student_id', $user->student_id) }}"
                                       {{ $user->role == 'cbma_student' ? '' : 'disabled' }}>
                                @error('student_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="profile_image" class="form-label">Profile Image</label>
                            <input type="file"
                                   class="form-control @error('profile_image') is-invalid @enderror"
                                   id="profile_image"
                                   name="profile_image"
                                   accept="image/*">
                            <div class="form-text">
                                Maximum file size: 2MB. Allowed formats: JPG, PNG, GIF.
                            </div>
                            @error('profile_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if($user->profile_image)
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $user->profile_image) }}"
                                         alt="Current Profile Image"
                                         class="img-thumbnail"
                                         style="max-width: 150px;">
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="is_active"
                                       name="is_active"
                                       value="1"
                                       {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    Account is Active
                                </label>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Note: To change user password, use the "Change Password" button in the user details page.
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar with Preview -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Preview</h6>
                </div>
                <div class="card-body text-center">
                    <div id="imagePreview" class="mb-3">
                        @if($user->profile_image)
                            <img src="{{ asset('storage/' . $user->profile_image) }}"
                                 alt="Profile Preview"
                                 class="img-fluid rounded-circle"
                                 style="width: 150px; height: 150px; object-fit: cover;">
                        @else
                            <div id="avatarPreview"
                                 class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto"
                                 style="width: 150px; height: 150px; font-size: 48px;">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                        @endif
                    </div>

                    <h5 id="namePreview">{{ $user->name }}</h5>
                    <p class="text-muted" id="emailPreview">{{ $user->email }}</p>

                    <div class="mt-3">
                        <span id="rolePreview" class="badge bg-{{ $user->role == 'sub_admin' ? 'primary' : ($user->role == 'cbma_student' ? 'success' : 'secondary') }}">
                            {{ ucfirst(str_replace('_', ' ', $user->role)) }}
                        </span>

                        <span id="statusPreview" class="badge ms-2 bg-{{ $user->is_active ? 'success' : 'danger' }}">
                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('subadmin.users.show', $user->id) }}" class="btn btn-outline-primary">
                            <i class="fas fa-eye me-2"></i> View User
                        </a>

                        <a href="{{ route('subadmin.users.change-password', $user->id) }}" class="btn btn-outline-warning">
                            <i class="fas fa-key me-2"></i> Change Password
                        </a>

                        @php
                            $canArchive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
                        @endphp
                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteModal"
                                @disabled(!$canArchive || $user->id === auth()->id())>
                            <i class="fas fa-box-archive me-2"></i> Archive User
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Archive Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Archive User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="fas fa-box-archive fa-3x" style="color:#0e7c6b;"></i>
                </div>
                <h5 class="text-center">Move to archive?</h5>
                <p class="text-center">
                    You are about to archive user: <strong>{{ $user->name }}</strong>
                </p>
                <p class="text-center text-muted">
                    They can be restored later, or permanently removed after the retention period.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="{{ route('subadmin.users.delete', $user->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn" style="background:#0e7c6b; color:#fff;">Archive User</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Live preview for name
        $('#name').on('input', function() {
            $('#namePreview').text($(this).val() || '{{ $user->name }}');
            $('#avatarPreview').text($(this).val().charAt(0) || '{{ substr($user->name, 0, 1) }}');
        });

        // Live preview for email
        $('#email').on('input', function() {
            $('#emailPreview').text($(this).val() || '{{ $user->email }}');
        });

        // Live preview for role
        $('#role').on('change', function() {
            const role = $(this).val();
            const roleText = role.charAt(0).toUpperCase() + role.slice(1).replace('_', ' ');
            const roleClass = role === 'sub_admin' ? 'primary' : (role === 'cbma_student' ? 'success' : 'secondary');

            $('#rolePreview').text(roleText)
                            .removeClass('bg-primary bg-success bg-secondary')
                            .addClass('bg-' + roleClass);
        });

        // Live preview for status
        $('#is_active').on('change', function() {
            const isActive = $(this).is(':checked');
            $('#statusPreview').text(isActive ? 'Active' : 'Inactive')
                              .toggleClass('bg-success bg-danger', isActive)
                              .toggleClass('bg-danger bg-success', !isActive);
        });

        // Image preview
        $('#profile_image').on('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#imagePreview').html(
                        '<img src="' + e.target.result + '" class="img-fluid rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">'
                    );
                }
                reader.readAsDataURL(file);
            }
        });

        // Enable/disable student ID based on role
        $('#role').on('change', function() {
            const isStudent = $(this).val() === 'cbma_student';
            $('#student_id').prop('disabled', !isStudent);
        });
    });
</script>
@endpush
