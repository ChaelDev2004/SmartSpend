@extends('layouts.nonworking')

@section('title', 'My Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="row">
    <div class="col-lg-4 mb-4">
        <!-- Profile Card -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Profile Picture</h5>
            </div>
            <div class="card-body text-center">
                <img id="profile-preview"
                     src="{{ Auth::user()->profile_picture ? asset('storage/' . Auth::user()->profile_picture) : 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->name) . '&background=3498db&color=fff&size=200' }}"
                     alt="Profile"
                     class="rounded-circle img-fluid mb-3"
                     style="width: 150px; height: 150px; object-fit: cover;">

                <div class="d-grid gap-2">
                    <label for="profile_picture" class="btn btn-outline-primary">
                        <i class="fas fa-camera me-1"></i> Change Photo
                    </label>
                    @if(Auth::user()->profile_picture)
                        <button type="button"
                                class="btn btn-outline-danger remove-photo"
                                data-bs-toggle="modal"
                                data-bs-target="#removePhotoModal">
                            <i class="fas fa-trash me-1"></i> Remove Photo
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Account Info Card -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Account Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <i class="fas fa-user-tag text-primary me-2"></i>
                        <strong>Role:</strong> Non-Working User
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-calendar-plus text-primary me-2"></i>
                        <strong>Member Since:</strong>
                        <div class="text-muted">{{ Auth::user()->created_at->format('F d, Y') }}</div>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-clock text-primary me-2"></i>
                        <strong>Last Updated:</strong>
                        <div class="text-muted">{{ Auth::user()->updated_at->diffForHumans() }}</div>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Profile Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('nonWorking.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <input type="file" id="profile_picture" name="profile_picture" class="d-none" accept="image/*">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   id="name"
                                   name="name"
                                   value="{{ old('name', Auth::user()->name) }}"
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
                                   value="{{ old('email', Auth::user()->email) }}"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone', Auth::user()->phone) }}">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="address" class="form-label">Address</label>
                            <input type="text"
                                   class="form-control @error('address') is-invalid @enderror"
                                   id="address"
                                   name="address"
                                   value="{{ old('address', Auth::user()->address) }}">
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('nonWorking.dashboard') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i> Cancel
                        </a>
                        <div>
                            <a href="{{ route('nonWorking.change-password') }}" class="btn btn-outline-warning me-2">
                                <i class="fas fa-key me-1"></i> Change Password
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Update Profile
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Danger Zone Card -->
        <div class="card mt-4 border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0">Danger Zone</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">Delete Account</h6>
                        <p class="text-muted small mb-0">
                            Once you delete your account, there is no going back. Please be certain.
                        </p>
                    </div>
                    <button type="button"
                            class="btn btn-outline-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#deleteAccountModal">
                        <i class="fas fa-trash me-1"></i> Delete Account
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Remove Photo Modal -->
<div class="modal fade" id="removePhotoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Remove Profile Picture</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to remove your profile picture?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="removeProfilePicture()">
                    Remove Photo
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger">Delete Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Warning:</strong> This action cannot be undone. All your data will be permanently deleted.
                </div>
                <p>Please type <strong>DELETE</strong> to confirm:</p>
                <input type="text" class="form-control" id="deleteConfirmation" placeholder="Type DELETE here">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete" disabled>
                    <i class="fas fa-trash me-1"></i> Delete Account
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Profile picture preview
    document.getElementById('profile_picture').addEventListener('change', function(e) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profile-preview').src = e.target.result;
        }
        reader.readAsDataURL(this.files[0]);
    });

    // Remove profile picture
    function removeProfilePicture() {
        // This would need to be implemented with AJAX
        // For now, just close the modal
        $('#removePhotoModal').modal('hide');
        alert('Profile picture removal feature needs to be implemented.');
    }

    // Delete account confirmation
    $(document).ready(function() {
        $('#deleteConfirmation').on('keyup', function() {
            $('#confirmDelete').prop('disabled', $(this).val() !== 'DELETE');
        });

        $('#confirmDelete').click(function() {
            // This would need to be implemented with AJAX
            alert('Account deletion feature needs to be implemented.');
            $('#deleteAccountModal').modal('hide');
        });
    });
</script>
@endsection
