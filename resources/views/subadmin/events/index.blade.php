@extends('layouts.sub-admin')

@section('title', 'Event Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-calendar-alt"></i> Event Management
        </h1>
        <div>

            <a href="{{ route ('subadmin.events.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Event
            </a>
            <a href="" class="btn btn-success">
                <i class="fas fa-file-export"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card-counter primary">
                <i class="fas fa-calendar"></i>
                <span class="count-numbers">{{ $totalEvents }}</span>
                <span class="count-name">Total Events</span>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card-counter success">
                <i class="fas fa-calendar-check"></i>
                <span class="count-numbers">{{ $upcomingEvents }}</span>
                <span class="count-name">Upcoming</span>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card-counter warning">
                <i class="fas fa-calendar-times"></i>
                <span class="count-numbers">{{ $pastEvents }}</span>
                <span class="count-name">Past Events</span>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card-counter info">
                <i class="fas fa-calendar-day"></i>
                <span class="count-numbers">{{ $events->count() }}</span>
                <span class="count-name">This Page</span>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form action="{{ route('subadmin.events') }}" method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search events..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Events</option>
                        <option value="upcoming" {{ request('status') == 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                        <option value="past" {{ request('status') == 'past' ? 'selected' : '' }}>Past Events</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="From date">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="To date">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Events Table -->
    <div class="card shadow">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Events</h6>
            @if(request()->filled('search') || request()->filled('status') || request()->filled('date_from') || request()->filled('date_to'))
                <a href="{{ route('subadmin.events') }}" class="btn btn-sm btn-outline-secondary">
                    Clear Filters
                </a>
            @endif
        </div>
        <div class="card-body">
            @if($events->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>Title</th>
                                <th>Date & Time</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="event-checkbox" value="{{ $event->id }}">
                                    </td>
                                    <td>
                                        <a href=""
                                           class="text-decoration-none">
                                            {{ Str::limit($event->title, 50) }}
                                        </a>
                                        @if($event->image)
                                            <i class="fas fa-image text-info ms-2"
                                               title="Has image"></i>
                                        @endif
                                    </td>
                                 <td>
    @if($event->event_date)
        <div>{{ $event->event_date->format('M d, Y') }}</div>
        <small class="text-muted">
            {{ $event->event_date->format('h:i A') }}
        </small>
    @else
        <span class="text-muted">No date set</span>
    @endif
</td>
                                    <td>{{ Str::limit($event->location, 30) }}</td>
                                    <td>
                                        <span class="event-status-badge status-{{ $event->status }}">
                                            {{ ucfirst($event->status) }}
                                        </span>
                                        @if($event->date < now())
                                            <span class="badge bg-secondary ms-1">Past</span>
                                        @endif
                                    </td>
                                    <td>{{ $event->creator->name ?? 'N/A' }}</td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('subadmin.events.show', $event->id) }}"
                                               class="btn btn-info"
                                               title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('subadmin.events.edit', $event->id) }}"
                                               class="btn btn-warning"
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('subadmin.events.delete', $event->id) }}"
                                                  method="POST"
                                                  class="d-inline delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                        class="btn btn-danger delete-confirm"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Bulk Actions -->
                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAllBottom">
                        <label class="form-check-label" for="selectAllBottom">
                            Select All
                        </label>
                    </div>
                    <div>
                        <select id="bulkAction" class="form-select form-select-sm d-inline w-auto">
                            <option value="">Bulk Actions</option>
                            <option value="delete">Delete Selected</option>
                            <option value="publish">Mark as Published</option>
                            <option value="draft">Mark as Draft</option>
                        </select>
                        <button type="button" id="applyBulkAction" class="btn btn-sm btn-primary">
                            Apply
                        </button>
                    </div>
                </div>

                <!-- Pagination -->
                <div class="mt-4">
                    {{ $events->appends(request()->query())->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h4>No events found</h4>
                    <p class="text-muted">
                        @if(request()->has('search') || request()->has('status'))
                            Try adjusting your search or filter criteria
                        @else
                            Get started by creating your first event
                        @endif
                    </p>
                    <a href="{{ route('subadmin.events.create') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-plus"></i> Create Event
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(document).ready(function() {
        // Select All functionality
        $('#selectAll, #selectAllBottom').on('change', function() {
            const isChecked = $(this).is(':checked');
            $('.event-checkbox').prop('checked', isChecked);
        });

        // Bulk action
        $('#applyBulkAction').on('click', function() {
            const action = $('#bulkAction').val();
            const selectedEvents = $('.event-checkbox:checked').map(function() {
                return $(this).val();
            }).get();

            if (selectedEvents.length === 0) {
                alert('Please select at least one event.');
                return;
            }

            if (!action) {
                alert('Please select a bulk action.');
                return;
            }

            if (action === 'delete') {
                if (confirm(`Are you sure you want to delete ${selectedEvents.length} event(s)?`)) {
                    $.ajax({
                        url: '',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            event_ids: selectedEvents
                        },
                        success: function(response) {
                            location.reload();
                        }
                    });
                }
            }
        });
    });
</script>
@endpush
@endsection
