
@extends('layouts.sub-admin')

@section('title', 'Change Password: ' . $user->name)
@section('icon', 'key')

@section('header-actions')
    <a href="{{ route('subadmin.users.show', $user->id) }}" class="btn btn-secondary me-2">
        <i class="fas fa-arrow-left me-2"></i> Back
    </a>
    <button type="submit" form="changePasswordForm" class="btn btn-primary">
        <i class="fas fa-save me-2"></i> Update Password
    </button>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Change Password</h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        @if($user->profile_image)
                            <img src="{{ asset('storage/' . $user->profile_image) }}"
                                 alt="{{ $user->name }}"
                                 class="img-fluid rounded-circle mb-3"
                                 style="width: 100px; height: 100px; object-fit: cover;">
                        @else
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
                                 style="width: 100px; height: 100px; font-size: 32px;">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                        @endif
                        <h5>{{ $user->name }}</h5>
                        <p class="text-muted">{{ $user->email }}</p>
                    </div>

                    <form id="changePasswordForm" action="{{ route('subadmin.users.change-password.post', $user->id) }}" method="POST">
                        @csrf

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if(session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="password" class="form-label">New Password *</label>
                            <input type="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   id="password"
                                   name="password"
                                   required>
                            <div class="form-text">
                                Minimum 8 characters with at least one uppercase, one lowercase, one number, and one special character.
                            </div>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirm New Password *</label>
                            <input type="password"
                                   class="form-control @error('password_confirmation') is-invalid @enderror"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   required>
                            @error('password_confirmation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            After changing the password, the user will need to use the new password to log in.
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
