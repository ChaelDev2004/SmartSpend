@extends('layouts.nonworking')

@section('title', 'Change Password')
@section('page-title', 'Change Password')

@section('page-actions')
    <a href="{{ route('nonWorking.profile') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Profile
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Update Password</h5>
                <small class="text-muted">Ensure your account is using a long, random password to stay secure.</small>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('nonWorking.password.update') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password *</label>
                        <div class="input-group">
                            <input type="password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   id="current_password"
                                   name="current_password"
                                   required>
                            <button type="button"
                                    class="btn btn-outline-secondary toggle-password"
                                    data-target="current_password">
                                <i class="fas fa-eye"></i>
                            </button>
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">New Password *</label>
                        <div class="input-group">
                            <input type="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   id="password"
                                   name="password"
                                   required>
                            <button type="button"
                                    class="btn btn-outline-secondary toggle-password"
                                    data-target="password">
                                <i class="fas fa-eye"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Password must be at least 8 characters long.
                        </small>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm New Password *</label>
                        <div class="input-group">
                            <input type="password"
                                   class="form-control"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   required>
                            <button type="button"
                                    class="btn btn-outline-secondary toggle-password"
                                    data-target="password_confirmation">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        After changing your password, you'll remain logged in on this device.
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('nonWorking.profile') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Password Requirements Card -->
        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-lightbulb me-2 text-warning"></i> Password Requirements</h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Minimum 8 characters</strong> - Longer passwords are more secure
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Mix of characters</strong> - Use uppercase, lowercase, numbers, and symbols
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-times-circle text-danger me-2"></i>
                        <strong>Avoid personal information</strong> - Don't use names, birthdays, or common words
                    </li>
                    <li class="mb-0">
                        <i class="fas fa-times-circle text-danger me-2"></i>
                        <strong>No password reuse</strong> - Use unique passwords for each account
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Toggle password visibility
        $('.toggle-password').click(function() {
            const targetId = $(this).data('target');
            const target = $('#' + targetId);
            const icon = $(this).find('i');

            if (target.attr('type') === 'password') {
                target.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                target.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // Password strength indicator
        $('#password').on('keyup', function() {
            const password = $(this).val();
            const strength = checkPasswordStrength(password);
            updateStrengthIndicator(strength);
        });

        function checkPasswordStrength(password) {
            let strength = 0;

            // Length check
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;

            // Character variety checks
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/\d/)) strength++;
            if (password.match(/[^a-zA-Z\d]/)) strength++;

            return Math.min(strength, 5); // Max 5 strength levels
        }

        function updateStrengthIndicator(strength) {
            const indicator = $('#password-strength');
            if (!indicator.length) {
                // Create indicator if it doesn't exist
                $('#password').after('<div class="mt-2"><small>Password strength: <span id="password-strength" class="fw-bold"></span></small></div>');
            }

            const strengthText = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'][strength];
            const strengthColor = ['text-danger', 'text-danger', 'text-warning', 'text-info', 'text-success', 'text-success'][strength];

            $('#password-strength').text(strengthText).removeClass().addClass('fw-bold ' + strengthColor);
        }
    });
</script>
@endsection
