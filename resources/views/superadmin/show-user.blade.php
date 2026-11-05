<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
<x-layouts.app>


<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user mr-2"></i>User Details
        </h1>
        <div>
            <a href="{{ route('user-management') }}" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Back to Users
            </a>
            @if(auth()->user()->role === 'super_admin')
                <a href="{{ route('superadmin.user.profile.edit', $user) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit mr-1"></i> Edit User
                </a>
            @endif
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="row">
        <!-- Left Column: Profile Overview -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <!-- Profile Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-id-card mr-1"></i> Profile Overview
                    </h6>
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
                           data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                             aria-labelledby="dropdownMenuLink">
                            <a class="dropdown-item" href="{{ route('superadmin.user.profile.edit', $user) }}">
                                <i class="fas fa-edit fa-sm fa-fw mr-2 text-gray-400"></i> Edit Profile
                            </a>
                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#changePasswordModal">
                                <i class="fas fa-key fa-sm fa-fw mr-2 text-gray-400"></i> Change Password
                            </a>
                            <div class="dropdown-divider"></div>
                            <form action="{{ route('superadmin.user.toggle-status', $user) }}" method="POST" id="toggleStatusForm">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="fas fa-{{ $user->is_active ? 'user-times' : 'user-check' }} fa-sm fa-fw mr-2 text-gray-400"></i>
                                    {{ $user->is_active ? 'Deactivate User' : 'Activate User' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="card-body text-center">
                    <!-- Profile Image -->
                    <div class="mb-4 position-relative">
                        @if($user->profile_image)
                            <img src="{{ asset('storage/' . $user->profile_image) }}"
                                 alt="{{ $user->name }}"
                                 class="rounded-circle shadow-sm border"
                                 style="width: 150px; height: 150px; object-fit: cover;">
                            <a href="{{ asset('storage/' . $user->profile_image) }}"
                               target="_blank"
                               class="btn btn-sm btn-light rounded-circle position-absolute"
                               style="bottom: 0; right: 30%;">
                                <i class="fas fa-expand"></i>
                            </a>
                        @else
                            <div class="rounded-circle bg-gradient-primary d-inline-flex align-items-center justify-content-center shadow-sm"
                                 style="width: 150px; height: 150px;">
                                <span class="display-4 text-white font-weight-bold">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- User Info -->
                    <h4 class="font-weight-bold text-gray-900 mb-1">{{ $user->name }}</h4>
                    <p class="text-muted mb-2">
                        <i class="fas fa-envelope mr-1"></i> {{ $user->email }}
                    </p>

                    <!-- Role Badge -->
                    @php
                        $roleColors = [
                            'super_admin' => 'danger',
                            'instructor_admin' => 'warning',
                            'cbma_student' => 'info',
                            'guest' => 'secondary'
                        ];

                        $roleIcons = [
                            'super_admin' => 'user-shield',
                            'instructor_admin' => 'chalkboard-teacher',
                            'cbma_student' => 'user-graduate',
                            'guest' => 'user'
                        ];
                    @endphp
                    <div class="mb-3">
                        <span class="badge badge-{{ $roleColors[$user->role] ?? 'secondary' }} badge-pill px-3 py-2">
                            <i class="fas fa-{{ $roleIcons[$user->role] ?? 'user' }} mr-1"></i>
                            {{ $user->role_label }}
                        </span>
                    </div>

                    <!-- Status -->
                    <div class="d-flex justify-content-center align-items-center mb-4">
                        <div class="mr-3">
                            @if($user->is_active)
                                <span class="badge badge-success badge-pill px-3 py-2">
                                    <i class="fas fa-check-circle mr-1"></i> Active
                                </span>
                            @else
                                <span class="badge badge-danger badge-pill px-3 py-2">
                                    <i class="fas fa-times-circle mr-1"></i> Inactive
                                </span>
                            @endif
                        </div>
                        <div class="text-muted small">
                            <i class="fas fa-calendar-alt mr-1"></i> Joined {{ $user->created_at->format('M d, Y') }}
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="row text-center">
                        <div class="col-4 mb-3">
                            <div class="h5 font-weight-bold text-primary mb-1">
                                {{ $user->notifications()->count() }}
                            </div>
                            <div class="text-xs text-uppercase text-gray-500">Notifications</div>
                        </div>
                        <div class="col-4 mb-3">
                            <div class="h5 font-weight-bold text-warning mb-1">
                                {{ $user->notifications()->whereNull('read_at')->count() }}
                            </div>
                            <div class="text-xs text-uppercase text-gray-500">Unread</div>
                        </div>
                        <div class="col-4 mb-3">
                            <div class="h5 font-weight-bold text-info mb-1">
                                {{ (int) abs(round($user->created_at->diffInDays(now()))) }}
                            </div>
                            <div class="text-xs text-uppercase text-gray-500">Days</div>
                        </div>
                    </div>

                    <!-- Contact Actions -->
                    <div class="mt-4">
                        @if($user->phone)
                            <a href="tel:{{ $user->phone }}" class="btn btn-sm btn-outline-primary mr-2">
                                <i class="fas fa-phone"></i> Call
                            </a>
                        @endif
                        <a href="mailto:{{ $user->email }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-envelope"></i> Email
                        </a>
                    </div>
                </div>
            </div>

            <!-- Account Information Card -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-cog mr-1"></i> Account Information
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <i class="fas fa-calendar-plus text-primary mr-2"></i>
                                <span class="font-weight-bold">Created</span>
                            </div>
                            <span class="text-muted">{{ $user->created_at->format('Y-m-d H:i') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <i class="fas fa-calendar-check text-primary mr-2"></i>
                                <span class="font-weight-bold">Last Updated</span>
                            </div>
                            <span class="text-muted">{{ $user->updated_at->format('Y-m-d H:i') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <i class="fas fa-user-clock text-primary mr-2"></i>
                                <span class="font-weight-bold">Last Login</span>
                            </div>
                            <span class="text-muted">{{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->format('Y-m-d H:i') : 'Never' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <i class="fas fa-id-badge text-primary mr-2"></i>
                                <span class="font-weight-bold">User ID</span>
                            </div>
                            <span class="badge badge-secondary">{{ $user->id }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right Column: Details & Activity -->
        <div class="col-xl-8 col-lg-7">
            <!-- Personal Information Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle mr-1"></i> Personal Information
                    </h6>
                    <a href="{{ route('superadmin.user.profile.edit', $user) }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit fa-sm"></i> Edit
                    </a>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Contact Information -->
                        <div class="col-md-6">
                            <h6 class="font-weight-bold text-primary mb-3">
                                <i class="fas fa-address-book mr-2"></i>Contact Information
                            </h6>

                            <div class="mb-3">
                                <div class="small text-gray-500">Email Address</div>
                                <div class="font-weight-bold">
                                    <i class="fas fa-envelope text-gray-400 mr-2"></i>
                                    {{ $user->email }}
                                </div>
                            </div>

                            @if($user->phone)
                            <div class="mb-3">
                                <div class="small text-gray-500">Phone Number</div>
                                <div class="font-weight-bold">
                                    <i class="fas fa-phone text-gray-400 mr-2"></i>
                                    {{ $user->phone }}
                                </div>
                            </div>
                            @endif

                            @if($user->address)
                            <div class="mb-3">
                                <div class="small text-gray-500">Address</div>
                                <div class="font-weight-bold">
                                    <i class="fas fa-map-marker-alt text-gray-400 mr-2"></i>
                                    {{ $user->address }}
                                </div>
                            </div>
                            @endif

                            @if($user->date_of_birth)
                            <div class="mb-3">
                                <div class="small text-gray-500">Date of Birth</div>
                                <div class="font-weight-bold">
                                    <i class="fas fa-birthday-cake text-gray-400 mr-2"></i>
                                    {{ \Carbon\Carbon::parse($user->date_of_birth)->format('F d, Y') }}
                                    <small class="text-muted ml-2">
                                        ({{ \Carbon\Carbon::parse($user->date_of_birth)->age }} years old)
                                    </small>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Additional Information -->
                        <div class="col-md-6">
                            <h6 class="font-weight-bold text-primary mb-3">
                                <i class="fas fa-user-circle mr-2"></i>Additional Information
                            </h6>

                            @if($user->bio)
                            <div class="mb-3">
                                <div class="small text-gray-500">Bio / About</div>
                                <div class="font-weight-bold">
                                    <i class="fas fa-quote-left text-gray-400 mr-2"></i>
                                    {{ $user->bio }}
                                </div>
                            </div>
                            @endif

                            <!-- Role-Specific Information -->
                            @if($user->role === 'cbma_student')
                                @if($user->student_id)
                                <div class="mb-3">
                                    <div class="small text-gray-500">Student ID</div>
                                    <div class="font-weight-bold">
                                        <i class="fas fa-id-card text-gray-400 mr-2"></i>
                                        {{ $user->student_id }}
                                    </div>
                                </div>
                                @endif

                                @if($user->course)
                                <div class="mb-3">
                                    <div class="small text-gray-500">Course</div>
                                    <div class="font-weight-bold">
                                        <i class="fas fa-graduation-cap text-gray-400 mr-2"></i>
                                        {{ $user->course }}
                                    </div>
                                </div>
                                @endif

                                @if($user->year_level)
                                <div class="mb-3">
                                    <div class="small text-gray-500">Year Level</div>
                                    <div class="font-weight-bold">
                                        <i class="fas fa-calendar-alt text-gray-400 mr-2"></i>
                                        Year {{ $user->year_level }}
                                    </div>
                                </div>
                                @endif

                            @elseif($user->role === 'instructor_admin')
                                @if($user->employee_id)
                                <div class="mb-3">
                                    <div class="small text-gray-500">Employee ID</div>
                                    <div class="font-weight-bold">
                                        <i class="fas fa-id-badge text-gray-400 mr-2"></i>
                                        {{ $user->employee_id }}
                                    </div>
                                </div>
                                @endif

                                @if($user->department)
                                <div class="mb-3">
                                    <div class="small text-gray-500">Department</div>
                                    <div class="font-weight-bold">
                                        <i class="fas fa-building text-gray-400 mr-2"></i>
                                        {{ $user->department }}
                                    </div>
                                </div>
                                @endif

                                @if($user->position)
                                <div class="mb-3">
                                    <div class="small text-gray-500">Position</div>
                                    <div class="font-weight-bold">
                                        <i class="fas fa-briefcase text-gray-400 mr-2"></i>
                                        {{ $user->position }}
                                    </div>
                                </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-history mr-1"></i> Recent Activity
                    </h6>
                    <a href="" class="btn btn-sm btn-primary">
                        View All Activities
                    </a>
                </div>
                <div class="card-body">
                    @if($recentActivity && $recentActivity->count() > 0)
                        <div class="timeline">
                            @foreach($recentActivity as $activity)
                            <div class="timeline-item mb-3">
                                <div class="d-flex">
                                    <div class="timeline-icon mr-3 d-flex align-items-center">
                                        <div class="rounded-circle bg-{{ $activity['color'] }} p-2">
                                            <i class="fas fa-{{ $activity['icon'] }} text-white"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <h6 class="font-weight-bold mb-1">{{ $activity['title'] }}</h6>
                                            <small class="text-muted">{{ $activity['time'] }}</small>
                                        </div>
                                        <p class="mb-1 text-gray-600">{{ $activity['message'] }}</p>
                                        @if(isset($activity['link']) && $activity['link'])
                                            <a href="{{ $activity['link'] }}" class="btn btn-sm btn-link p-0">
                                                View Details <i class="fas fa-arrow-right fa-xs ml-1"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-history fa-3x text-gray-300 mb-3"></i>
                            <h5 class="text-gray-500">No Recent Activity</h5>
                            <p class="text-muted">This user hasn't performed any recent activities.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Danger Zone Card -->
            @if(auth()->user()->role === 'super_admin' && auth()->user()->id !== $user->id)
            <div class="card shadow border-left-danger">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold" style="color:#0e7c6b;">
                        <i class="fas fa-box-archive mr-1"></i> Archive
                    </h6>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">
                        Archive removes the user from management lists. They can be restored later, and will auto-restore if they log in again.
                    </p>

                    @php
                        $canArchive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
                    @endphp

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                        <div>
                            <h6 class="font-weight-bold mb-1" style="color:#0e7c6b;">Archive User Account</h6>
                            <p class="text-muted small mb-0">
                                @if($canArchive)
                                    Move this inactive account to the archive.
                                @else
                                    Deactivate this user first before archiving.
                                @endif
                            </p>
                        </div>
                        <button type="button"
                                class="btn mt-2 mt-md-0"
                                style="background:#0e7c6b; color:#fff;"
                                data-toggle="modal"
                                data-target="#deleteUserModal"
                                @disabled(!$canArchive)>
                            <i class="fas fa-box-archive mr-1"></i> Archive Account
                        </button>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" role="dialog" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">
                    <i class="fas fa-key mr-2"></i>Change Password for {{ $user->name }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('superadmin.user.send-reset', $user) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        This will generate a new random password and email it to the user. The user's current password will be invalidated.
                    </div>

                    <div class="form-group">
                        <label for="confirmEmail">Confirm User Email</label>
                        <input type="email" class="form-control" id="confirmEmail"
                               value="{{ $user->email }}" readonly>
                    </div>

                    <p class="text-muted small">
                        <i class="fas fa-info-circle mr-1"></i>
                        The new password will be sent to: <strong>{{ $user->email }}</strong>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane mr-1"></i> Send New Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Archive User Modal -->
@if(auth()->user()->role === 'super_admin' && auth()->user()->id !== $user->id)
<div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:#0e7c6b;">
                <h5 class="modal-title" id="deleteUserModalLabel">
                    <i class="fas fa-box-archive mr-2"></i>Confirm Archive
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('user-management.destroy', $user) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <div class="alert" style="background:rgba(14,124,107,.08); border-color:rgba(14,124,107,.25);">
                        <i class="fas fa-box-archive fa-2x float-left mr-3" style="color:#0e7c6b;"></i>
                        <h5 class="alert-heading mb-2">Move this account to archive</h5>
                        <p class="mb-0">The user can be restored later, or permanently removed after the retention period. Logging in again restores and activates them automatically.</p>
                    </div>

                    <div class="border p-3 mb-3 rounded">
                        <div class="d-flex align-items-center mb-2">
                            <div class="rounded-circle text-white d-flex align-items-center justify-content-center mr-3"
                                 style="width: 40px; height: 40px; background:#0e7c6b;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <h6 class="mb-0 font-weight-bold">{{ $user->name }}</h6>
                                <small class="text-muted">{{ $user->email }}</small>
                            </div>
                        </div>

                        <ul class="list-unstyled mt-3">
                            <li class="mb-1">
                                <i class="fas fa-user-tag mr-2 text-muted"></i>
                                <strong>Role:</strong> {{ $user->role_label }}
                            </li>
                            <li class="mb-1">
                                <i class="fas fa-calendar-alt mr-2 text-muted"></i>
                                <strong>Created:</strong> {{ $user->created_at->format('M d, Y') }}
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn" style="background:#0e7c6b; color:#fff;">
                        <i class="fas fa-box-archive mr-1"></i> Archive Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<style>
.timeline {
    position: relative;
    padding-left: 1rem;
}
.timeline-item {
    position: relative;
    padding-left: 1.5rem;
    border-left: 3px solid #e3e6f0;
}
.timeline-item:before {
    content: '';
    position: absolute;
    left: -8px;
    top: 0;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: #e3e6f0;
}
.timeline-icon .rounded-circle {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Card hover effects */
.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.15) !important;
}

/* Status badges */
.badge-pill {
    font-size: 0.85rem;
}

/* Gradient background for profile */
.bg-gradient-primary {
    background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
}
</style>

<script>
// Toggle status confirmation
document.getElementById('toggleStatusForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const isActive = {{ $user->is_active ? 'true' : 'false' }};
    const action = isActive ? 'deactivate' : 'activate';

    if (confirm(`Are you sure you want to ${action} this user?`)) {
        this.submit();
    }
});

// Initialize tooltips
$(function () {
    $('[data-toggle="tooltip"]').tooltip();
});
</script>


</x-layouts.app>
