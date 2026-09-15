@extends('layouts.sub-admin')

@section('title', 'Announcement Management')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2"><i class="fas fa-bullhorn text-primary"></i> Announcement Management</h2>
                    <p class="text-muted mb-0">Create and manage announcements for users</p>
                </div>
                <a href="{{ route('subadmin.announcements.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Announcement
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 p-3 rounded">
                                <i class="fas fa-list text-primary fa-2x"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Total Announcements</h6>
                            <h3 class="mb-0">{{ $totalAnnouncements }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 p-3 rounded">
                                <i class="fas fa-check-circle text-success fa-2x"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Active</h6>
                            <h3 class="mb-0">{{ $activeAnnouncements }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 p-3 rounded">
                                <i class="fas fa-thumbtack text-warning fa-2x"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Pinned</h6>
                            <h3 class="mb-0">{{ $pinnedAnnouncements }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('subadmin.announcements.index') }}">
                <div class="row g-3">
                    <div class="col-md-3">
                        <input type="text" name="search" class="form-control"
                               placeholder="Search announcements..."
                               value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="type" class="form-select">
                            <option value="all">All Types</option>
                            <option value="info" {{ request('type') === 'info' ? 'selected' : '' }}>Info</option>
                            <option value="warning" {{ request('type') === 'warning' ? 'selected' : '' }}>Warning</option>
                            <option value="success" {{ request('type') === 'success' ? 'selected' : '' }}>Success</option>
                            <option value="danger" {{ request('type') === 'danger' ? 'selected' : '' }}>Danger</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="audience" class="form-select">
                            <option value="all">All Audiences</option>
                            <option value="all" {{ request('audience') === 'all' ? 'selected' : '' }}>All Users</option>
                            <option value="working" {{ request('audience') === 'working' ? 'selected' : '' }}>Working Users</option>
                            <option value="cbma_student" {{ request('audience') === 'cbma_student' ? 'selected' : '' }}>CBMA Students</option>
                            <option value="guest" {{ request('audience') === 'guest' ? 'selected' : '' }}>Guests</option>
                            <option value="sub_admin" {{ request('audience') === 'sub_admin' ? 'selected' : '' }}>Sub Admins</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Actions -->
    <div class="card border-0 shadow-sm mb-3" id="bulkActionsCard" style="display: none;">
        <div class="card-body py-2">
            <div class="d-flex align-items-center justify-content-between">
                <span id="selectedCount">0 items selected</span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-success" onclick="bulkAction('activate')">
                        <i class="fas fa-check"></i> Activate
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" onclick="bulkAction('deactivate')">
                        <i class="fas fa-times"></i> Deactivate
                    </button>
                    <button type="button" class="btn btn-sm btn-info" onclick="bulkAction('pin')">
                        <i class="fas fa-thumbtack"></i> Pin
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="bulkAction('unpin')">
                        <i class="fas fa-thumbtack"></i> Unpin
                    </button>
                    <button type="button" class="btn btn-sm btn-danger" onclick="bulkAction('delete')">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcements List -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @if($announcements->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th width="40">
                                    <input type="checkbox" id="selectAll" class="form-check-input">
                                </th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Audience</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th width="150" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($announcements as $announcement)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="form-check-input announcement-checkbox"
                                               value="{{ $announcement->id }}">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-start">
                                            @if($announcement->is_pinned)
                                                <i class="fas fa-thumbtack text-warning me-2 mt-1"></i>
                                            @endif
                                            <div>
                                                <strong>{{ Str::limit($announcement->title, 60) }}</strong>
                                                <div class="text-muted small">
                                                    {{ Str::limit($announcement->content, 80) }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $announcement->badge_color }}">
                                            <i class="fas {{ $announcement->icon }}"></i>
                                            {{ ucfirst($announcement->type) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ ucfirst(str_replace('_', ' ', $announcement->target_audience)) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($announcement->start_date || $announcement->end_date)
                                            <small class="text-muted">
                                                @if($announcement->start_date)
                                                    {{ $announcement->start_date->format('M d') }}
                                                @endif
                                                @if($announcement->start_date && $announcement->end_date)
                                                    -
                                                @endif
                                                @if($announcement->end_date)
                                                    {{ $announcement->end_date->format('M d') }}
                                                @endif
                                            </small>
                                        @else
                                            <small class="text-muted">Permanent</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($announcement->isValid())
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            {{ $announcement->created_at->format('M d, Y') }}
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('subadmin.announcements.show', $announcement) }}"
                                               class="btn btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('subadmin.announcements.edit', $announcement) }}"
                                               class="btn btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-danger"
                                                    onclick="deleteAnnouncement({{ $announcement->id }})" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="text-muted">
                        Showing {{ $announcements->firstItem() }} to {{ $announcements->lastItem() }} of {{ $announcements->total() }} entries
                    </div>
                    <div>
                        {{ $announcements->links() }}
                    </div>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-bullhorn fa-4x text-muted mb-3"></i>
                    <h4>No Announcements Found</h4>
                    <p class="text-muted">Start by creating your first announcement</p>
                    <a href="{{ route('subadmin.announcements.create') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-plus"></i> Create Announcement
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteAnnouncementForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@push('scripts')
<script>
// Select All
document.getElementById('selectAll')?.addEventListener('change', function() {
    document.querySelectorAll('.announcement-checkbox').forEach(cb => cb.checked = this.checked);
    updateBulkActions();
});

// Individual Checkboxes
document.querySelectorAll('.announcement-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const checked = document.querySelectorAll('.announcement-checkbox:checked');
    const bulkCard = document.getElementById('bulkActionsCard');
    const selectedCount = document.getElementById('selectedCount');

    if (checked.length > 0) {
        bulkCard.style.display = 'block';
        selectedCount.textContent = `${checked.length} item${checked.length > 1 ? 's' : ''} selected`;
    } else {
        bulkCard.style.display = 'none';
    }
}

// Bulk Actions
function bulkAction(action) {
    const checked = Array.from(document.querySelectorAll('.announcement-checkbox:checked'))
        .map(cb => cb.value);

    if (checked.length === 0) {
        alert('Please select at least one announcement');
        return;
    }

    const confirmMsg = action === 'delete'
        ? `Are you sure you want to delete ${checked.length} announcement(s)?`
        : `Are you sure you want to ${action} ${checked.length} announcement(s)?`;

    if (!confirm(confirmMsg)) return;

    fetch('{{ route("subadmin.announcements.bulk-actions") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            action: action,
            announcement_ids: checked
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

// Delete Single
function deleteAnnouncement(id) {
    if (!confirm('Are you sure you want to delete this announcement?')) return;

    const form = document.getElementById('deleteAnnouncementForm');
    form.action = `/subadmin/announcements/${id}`;
    form.submit();
}
</script>
@endpush
