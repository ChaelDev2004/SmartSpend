{{-- resources/views/subadmin/users/show.blade.php --}}
@extends('layouts.sub-admin')

@section('title', $user->name)
@section('icon', 'user')

@section('header-actions')
    <a href="{{ route('subadmin.users.index') }}" class="btn btn-secondary me-2">
        <i class="fas fa-arrow-left me-2"></i> Back
    </a>
    <a href="{{ route('subadmin.users.edit', $user->id) }}" class="btn btn-primary me-2">
        <i class="fas fa-edit me-2"></i> Edit
    </a>
    <a href="{{ route('subadmin.users.change-password', $user->id) }}" class="btn btn-warning me-2">
        <i class="fas fa-key me-2"></i> Change Password
    </a>
    <form action="{{ route('subadmin.users.delete', $user->id) }}" method="POST" class="d-inline">
        @csrf
        @method('DELETE')
        @php
            $canArchive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
        @endphp
        <button type="submit"
                class="btn btn-outline-secondary"
                @disabled(!$canArchive || $user->id === auth()->id())
                onclick="return confirm('Archive this user? They will move to the Archive page.')">
            <i class="fas fa-box-archive me-2"></i> Archive
        </button>
    </form>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <!-- Left Column: User Details -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">User Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            @if($user->profile_image)
                                <img src="{{ asset('storage/' . $user->profile_image) }}"
                                     alt="{{ $user->name }}"
                                     class="img-fluid rounded-circle mb-3"
                                     style="width: 150px; height: 150px; object-fit: cover;">
                                <form action="{{ route('subadmin.users.remove-image', $user->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Remove profile image?')">
                                        <i class="fas fa-trash"></i> Remove Image
                                    </button>
                                </form>
                            @else
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
                                     style="width: 150px; height: 150px; font-size: 48px;">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                            @endif
                        </div>

                        <div class="col-md-8">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Name</th>
                                    <td>{{ $user->name }}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>{{ $user->email }}</td>
                                </tr>
                                <tr>
                                    <th>Role</th>
                                    <td>
                                        <span class="badge bg-{{ $user->role == 'sub_admin' ? 'primary' : ($user->role == 'cbma_student' ? 'success' : 'secondary') }}">
                                            {{ ucfirst(str_replace('_', ' ', $user->role)) }}
                                        </span>
                                    </td>
                                </tr>
                                @if($user->student_id)
                                <tr>
                                    <th>Student ID</th>
                                    <td>{{ $user->student_id }}</td>
                                </tr>
                                @endif
                                @if($user->employee_id)
                                <tr>
                                    <th>Employee ID</th>
                                    <td>{{ $user->employee_id }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <th>Status</th>
                                    <td>
                                        <span class="badge bg-{{ $user->is_active ? 'success' : 'danger' }}">
                                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Created At</th>
                                    <td>{{ $user->created_at->format('F d, Y h:i A') }}</td>
                                </tr>
                                <tr>
                                    <th>Last Updated</th>
                                    <td>{{ $user->updated_at->format('F d, Y h:i A') }}</td>
                                </tr>
                                <tr>
                                    <th>Last Login</th>
                                    <td>
                                        @if($user->last_login_at)
                                            {{ $user->last_login_at->format('F d, Y h:i A') }}
                                            <small class="text-muted">({{ $user->last_login_at->diffForHumans() }})</small>
                                        @else
                                            <span class="text-muted">Never logged in</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Activities/Events -->
            @if($user->events && $user->events->count() > 0)
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">User Events</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Event Title</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($user->events as $event)
                                <tr>
                                    <td>
                                        <a href="{{ route('subadmin.events.show', $event->id) }}">
                                            {{ $event->title }}
                                        </a>
                                    </td>
                                    <td>{{ $event->event_date->format('M d, Y') }}</td>
                                    <td>
                                        <span class="badge bg-{{
                                            $event->status == 'approved' ? 'success' :
                                            ($event->status == 'pending' ? 'warning' : 'secondary')
                                        }}">
                                            {{ ucfirst($event->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $event->created_at->format('M d, Y') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right Column: Quick Actions & Stats -->
        <div class="col-lg-4">
            <!-- Status Toggle Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Account Status</h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <span class="badge bg-{{ $user->is_active ? 'success' : 'danger' }} p-3" style="font-size: 1.2rem;">
                            {{ $user->is_active ? 'ACTIVE ACCOUNT' : 'INACTIVE ACCOUNT' }}
                        </span>
                    </div>

                    <form action="{{ route('subadmin.users.toggle-status', $user->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit"
                                class="btn btn-{{ $user->is_active ? 'danger' : 'success' }} btn-lg"
                                onclick="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} this user?')">
                            <i class="fas fa-{{ $user->is_active ? 'ban' : 'check' }} me-2"></i>
                            {{ $user->is_active ? 'Deactivate User' : 'Activate User' }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Password Reset Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Password Management</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('subadmin.users.change-password', $user->id) }}" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i> Change Password
                        </a>

                        <form action="{{ route('subadmin.users.send-reset', $user->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="btn btn-info w-100"
                                    onclick="return confirm('Send password reset email to {{ $user->email }}?')">
                                <i class="fas fa-envelope me-2"></i> Send Reset Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Account Statistics Card -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Account Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-calendar-alt text-primary me-2"></i>
                                <span>Account Age</span>
                            </div>
                            <span class="badge bg-primary rounded-pill">
                                {{ $user->created_at->diffForHumans() }}
                            </span>
                        </div>

                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-sign-in-alt text-success me-2"></i>
                                <span>Last Login</span>
                            </div>
                            <span class="badge bg-success rounded-pill">
                                @if($user->last_login_at)
                                    {{ $user->last_login_at->diffForHumans() }}
                                @else
                                    Never
                                @endif
                            </span>
                        </div>

                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-calendar-check text-info me-2"></i>
                                <span>Events Created</span>
                            </div>
                            <span class="badge bg-info rounded-pill">
                                {{ $user->events ? $user->events->count() : 0 }}
                            </span>
                        </div>

                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-history text-secondary me-2"></i>
                                <span>Last Updated</span>
                            </div>
                            <span class="badge bg-secondary rounded-pill">
                                {{ $user->updated_at->diffForHumans() }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Activity Log Modal -->
<div class="modal fade" id="activityModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">User Activity Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <i class="fas fa-history fa-3x text-muted mb-3"></i>
                    <h5>Activity Log</h5>
                    <p class="text-muted">User activity tracking will be available soon.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize any JavaScript functionality here
    });
</script>
@endpush
