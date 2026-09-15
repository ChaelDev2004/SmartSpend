<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
@extends('layouts.sub-admin')

@section('title', $event->title)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-alt"></i> Event Details
                        </h5>
                        <div class="btn-group">
                            <a href="{{ route('subadmin.events.index') }}" class="btn btn-sm btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                            <a href="{{ route('subadmin.events.edit', $event->id) }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    {{-- Event Image --}}
                    @if($event->hasImage)
                        <div class="text-center mb-4">
                            <img src="{{ $event->image_url }}"
                                 alt="{{ $event->title }}"
                                 class="img-fluid rounded"
                                 style="max-height: 400px; object-fit: cover;">
                        </div>
                    @endif

                    <div class="row">
                        {{-- Event Details --}}
                        <div class="col-md-8">
                            <h3 class="mb-3">{{ $event->title }}</h3>

                            <div class="mb-4">
                                <p class="text-muted mb-2">
                                    <i class="fas fa-align-left"></i> Description
                                </p>
                                <p>{{ $event->description ?: 'No description provided.' }}</p>
                            </div>

                            <hr>

                            {{-- Quick Stats --}}
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-info">
                                            <i class="fas fa-calendar-day"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Event Date</span>
                                            <span class="info-box-number">
                                                {{ $event->event_date->format('F j, Y') }}
                                            </span>
                                            <small class="text-muted">
                                                {{ $event->event_date->format('l, g:i A') }}
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-success">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Location</span>
                                            <span class="info-box-number">
                                                {{ $event->location ?: 'Location not specified' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Sidebar - Event Info & Actions --}}
                        <div class="col-md-4">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Event Information</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>
                                                <span class="badge badge-{{
                                                    $event->status == 'approved' ? 'success' :
                                                    ($event->status == 'pending' ? 'warning' :
                                                    ($event->status == 'cancelled' ? 'danger' : 'secondary'))
                                                }}">
                                                    {{ ucfirst($event->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Featured:</strong></td>
                                            <td>
                                                @if($event->is_featured)
                                                    <span class="badge badge-success">Yes</span>
                                                @else
                                                    <span class="badge badge-secondary">No</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Created By:</strong></td>
                                            <td>{{ $event->creator->name ?? 'Unknown' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Created On:</strong></td>
                                            <td>{{ $event->created_at->format('M j, Y g:i A') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Last Updated:</strong></td>
                                            <td>{{ $event->updated_at->format('M j, Y g:i A') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            {{-- Quick Actions --}}
                            <div class="card border-info mt-3">
                                <div class="card-header bg-info text-white">
                                    <h6 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        @if($event->status == 'pending')
                                            <form action="{{ route('subadmin.events.approve', $event->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-block">
                                                    <i class="fas fa-check"></i> Approve Event
                                                </button>
                                            </form>
                                        @endif

                                        @if($event->status == 'approved')
                                            <button type="button" class="btn btn-warning btn-block" data-toggle="modal" data-target="#cancelModal">
                                                <i class="fas fa-times"></i> Cancel Event
                                            </button>
                                        @endif

                                        <button type="button" class="btn btn-primary btn-block" onclick="copyEventLink()">
                                            <i class="fas fa-link"></i> Copy Event Link
                                        </button>

                                        <button type="button" class="btn btn-danger btn-block" data-toggle="modal" data-target="#deleteModal">
                                            <i class="fas fa-trash"></i> Delete Event
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Additional Information --}}
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-history"></i> Event Timeline</h6>
                                </div>
                                <div class="card-body">
                                    <ul class="timeline">
                                        <li>
                                            <i class="fas fa-calendar-plus bg-blue"></i>
                                            <div class="timeline-item">
                                                <span class="time"><i class="fas fa-clock"></i> {{ $event->created_at->diffForHumans() }}</span>
                                                <h3 class="timeline-header">Event Created</h3>
                                                <div class="timeline-body">
                                                    Event was created by {{ $event->creator->name ?? 'Unknown' }}
                                                </div>
                                            </div>
                                        </li>

                                        @if($event->status == 'approved')
                                            <li>
                                                <i class="fas fa-check-circle bg-green"></i>
                                                <div class="timeline-item">
                                                    <span class="time"><i class="fas fa-clock"></i> {{ $event->updated_at->diffForHumans() }}</span>
                                                    <h3 class="timeline-header">Event Approved</h3>
                                                    <div class="timeline-body">
                                                        Event was approved and is now visible to users
                                                    </div>
                                                </div>
                                            </li>
                                        @endif

                                        <li>
                                            <i class="fas fa-clock bg-gray"></i>
                                            <div class="timeline-item">
                                                <h3 class="timeline-header">Event Date</h3>
                                                <div class="timeline-body">
                                                    @php
                                                        $daysLeft = $event->event_date->diffInDays(now());
                                                    @endphp
                                                    @if($event->event_date->isFuture())
                                                        <span class="text-success">
                                                            <i class="fas fa-hourglass-start"></i>
                                                            {{ $daysLeft }} {{ Str::plural('day', $daysLeft) }} remaining
                                                        </span>
                                                    @else
                                                        <span class="text-muted">
                                                            <i class="fas fa-hourglass-end"></i>
                                                            Event has passed
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card Footer with Stats --}}
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-3 col-6 text-center">
                            <span class="text-muted d-block">Views</span>
                            <span class="h4">0</span>
                        </div>
                        <div class="col-md-3 col-6 text-center">
                            <span class="text-muted d-block">Registrations</span>
                            <span class="h4">0</span>
                        </div>
                        <div class="col-md-3 col-6 text-center">
                            <span class="text-muted d-block">Attendees</span>
                            <span class="h4">0</span>
                        </div>
                        <div class="col-md-3 col-6 text-center">
                            <span class="text-muted d-block">Rating</span>
                            <span class="h4">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Cancel Event Modal --}}
<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cancel Event</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('subadmin.events.cancel', $event->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="cancel_reason">Reason for Cancellation</label>
                        <textarea class="form-control"
                                  id="cancel_reason"
                                  name="cancel_reason"
                                  rows="3"
                                  placeholder="Optional: Provide a reason for cancellation"></textarea>
                    </div>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> Cancelling this event will notify all registered participants.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning">Confirm Cancellation</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Event Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Delete Event</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span class="text-white">&times;</span>
                </button>
            </div>
            <form action="{{ route('subadmin.events.delete', $event->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-exclamation-triangle fa-3x text-danger"></i>
                    </div>
                    <h5 class="text-center">Are you sure you want to delete this event?</h5>
                    <p class="text-center text-muted">
                        Event: <strong>"{{ $event->title }}"</strong>
                    </p>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <strong>This action cannot be undone!</strong> All event data will be permanently deleted.
                    </div>
                    <div class="form-group">
                        <label for="delete_confirmation">Type "DELETE" to confirm</label>
                        <input type="text"
                               class="form-control"
                               id="delete_confirmation"
                               name="delete_confirmation"
                               placeholder="Type DELETE here"
                               required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="deleteButton" disabled>
                        <i class="fas fa-trash"></i> Delete Event
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.info-box {
    display: flex;
    align-items: center;
    padding: 0.5rem;
    background: #f8f9fa;
    border-radius: 0.25rem;
    margin-bottom: 0.5rem;
}
.info-box-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    border-radius: 0.25rem;
    margin-right: 1rem;
    color: white;
}
.info-box-content {
    flex: 1;
}
.info-box-text {
    display: block;
    font-size: 0.875rem;
    color: #6c757d;
}
.info-box-number {
    display: block;
    font-weight: 600;
    font-size: 1.25rem;
}
.timeline {
    position: relative;
    margin: 0;
    padding: 0;
    list-style: none;
}
.timeline:before {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    width: 4px;
    background: #dee2e6;
    left: 31px;
    margin: 0;
    border-radius: 2px;
}
.timeline > li {
    position: relative;
    margin-right: 10px;
    margin-bottom: 20px;
}
.timeline > li:before,
.timeline > li:after {
    content: " ";
    display: table;
}
.timeline > li:after {
    clear: both;
}
.timeline > li > .timeline-item {
    margin-left: 60px;
    margin-top: 0;
    padding: 10px 15px;
    background: #f8f9fa;
    border-radius: 0.25rem;
    position: relative;
}
.timeline > li > .timeline-item > .time {
    float: right;
    color: #999;
    font-size: 12px;
}
.timeline > li > .timeline-item > .timeline-header {
    margin: 0;
    font-size: 16px;
    line-height: 1.1;
}
.timeline > li > i {
    width: 30px;
    height: 30px;
    font-size: 15px;
    line-height: 30px;
    position: absolute;
    left: 18px;
    top: 0;
    border-radius: 50%;
    text-align: center;
    color: #fff;
    z-index: 100;
}
.timeline > li .bg-blue {
    background-color: #007bff;
}
.timeline > li .bg-green {
    background-color: #28a745;
}
.timeline > li .bg-gray {
    background-color: #6c757d;
}
</style>
@endpush

@push('scripts')
<script>
// Copy event link to clipboard
function copyEventLink() {
    const eventLink = "{{ route('subadmin.events.show', $event->id) }}";

    navigator.clipboard.writeText(eventLink).then(() => {
        // Show success message
        alert('Event link copied to clipboard!');
    }).catch(err => {
        console.error('Failed to copy: ', err);
        alert('Failed to copy link. Please try again.');
    });
}

// Enable/disable delete button based on confirmation text
document.getElementById('delete_confirmation').addEventListener('input', function(e) {
    const deleteButton = document.getElementById('deleteButton');
    if (e.target.value.toUpperCase() === 'DELETE') {
        deleteButton.disabled = false;
    } else {
        deleteButton.disabled = true;
    }
});

// Format event date countdown
function updateCountdown() {
    const eventDate = new Date("{{ $event->event_date->format('Y-m-d H:i:s') }}");
    const now = new Date();
    const diffTime = eventDate - now;

    if (diffTime > 0) {
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        const countdownElement = document.querySelector('.timeline-body .text-success');
        if (countdownElement) {
            countdownElement.innerHTML = `
                <i class="fas fa-hourglass-start"></i>
                ${diffDays} ${diffDays === 1 ? 'day' : 'days'} remaining
            `;
        }
    }
}

// Update countdown every minute
setInterval(updateCountdown, 60000);
updateCountdown();
</script>
@endpush
