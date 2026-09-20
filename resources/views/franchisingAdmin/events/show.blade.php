@extends('layouts.franchising-admin')

@section('title', 'Event Details')

@section('content')
<div class="event-details-container">
    {{-- Status Alert for Cancelled Events --}}
    @if($event->status == 'cancelled')
    <div class="alert alert-danger">
        <div class="alert-header">
            <span class="alert-icon">⚠️</span>
            <h5>Event Cancelled!</h5>
        </div>
        <p>This event has been cancelled. Reason: {{ $event->cancellation_reason ?? 'No reason provided' }}</p>
        <small>Cancelled by: {{ $event->cancelled_by ? App\Models\User::find($event->cancelled_by)->name : 'N/A' }} on {{ $event->cancelled_at ? \Carbon\Carbon::parse($event->cancelled_at)->format('M d, Y H:i') : 'N/A' }}</small>
    </div>
    @endif

    <div class="details-card">
        <div class="card-header">
            <h3>Event Details: {{ $event->title }}</h3>
            <div class="header-actions">
                <a href="{{ route('franchisingAdmin.events.index') }}" class="btn btn-secondary">
                    ← Back to Events
                </a>
                <a href="{{ route('franchisingAdmin.events.edit', $event->id) }}" class="btn btn-primary">
                    ✏️ Edit Event
                </a>
                @if($event->isPaid())
                <a href="{{ route('franchisingAdmin.events.attendance', $event) }}" class="btn btn-secondary">
                    🎫 Registrations
                </a>
                @endif
                @if($event->status != 'cancelled')
                <button type="button" class="btn btn-danger" onclick="openModal('cancelEventModal')">
                    ✖️ Cancel Event
                </button>
                @endif
                @if($event->status == 'pending')
                <button type="button" class="btn btn-success" onclick="openModal('approveEventModal')">
                    ✓ Approve Event
                </button>
                @endif
                <button type="button" class="btn btn-danger" onclick="openModal('deleteEventModal')">
                    🗑️ Delete
                </button>
            </div>
        </div>

        <div class="card-body">
            <div class="details-grid">
                {{-- Event Image --}}
                <div class="info-card">
                    <div class="info-card-header">
                        <h5>Event Image</h5>
                    </div>
                    <div class="info-card-body image-container">
                        @if($event->image)
                            <img src="{{ asset('storage/' . $event->image) }}"
                                 alt="{{ $event->title }}"
                                 class="event-image">
                        @else
                            <div class="no-image">
                                <span class="no-image-icon">🖼️</span>
                                <p>No image uploaded for this event</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Event Details --}}
                <div class="info-card">
                    <div class="info-card-header">
                        <h5>Event Information</h5>
                    </div>
                    <div class="info-card-body">
                        <table class="details-table">
                            <tr>
                                <th>Title:</th>
                                <td>{{ $event->title }}</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    @if($event->status == 'approved')
                                        <span class="status-badge status-approved">Approved</span>
                                    @elseif($event->status == 'pending')
                                        <span class="status-badge status-pending">Pending</span>
                                    @elseif($event->status == 'cancelled')
                                        <span class="status-badge status-cancelled">Cancelled</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Event Date:</th>
                                <td>
                                    <span class="date-time">
                                        <span class="date">📅 {{ \Carbon\Carbon::parse($event->event_date)->format('F d, Y') }}</span>
                                        <span class="time">🕐 {{ \Carbon\Carbon::parse($event->event_date)->format('h:i A') }}</span>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Location:</th>
                                <td>
                                    <span class="location">📍 {{ $event->location ?? 'No location specified' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Description:</th>
                                <td>{{ $event->description ?? 'No description provided' }}</td>
                            </tr>
                            @if($event->isPaid())
                            <tr>
                                <th>Payment:</th>
                                <td>
                                    ₱{{ number_format($event->payment_amount, 2) }} via {{ strtoupper($event->payment_method ?? 'gcash') }}
                                    · First {{ $event->paid_slots }} slots
                                    · {{ $event->paidSlotsRemaining() }} remaining
                                    <div style="margin-top:0.5rem;">
                                        <a href="{{ route('franchisingAdmin.events.attendance', $event) }}" class="btn btn-primary" style="font-size:0.8rem;">
                                            Review Registrations
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @if($event->payment_qr_url)
                            <tr>
                                <th>GCash QR:</th>
                                <td><img src="{{ $event->payment_qr_url }}" alt="GCash QR" style="max-height:140px;border-radius:8px;border:1px solid #e5e7eb;"></td>
                            </tr>
                            @endif
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            {{-- Metadata Grid --}}
            <div class="metadata-grid">
                <div class="info-card">
                    <div class="info-card-header">
                        <h5>Creation Details</h5>
                    </div>
                    <div class="info-card-body">
                        <table class="metadata-table">
                            <tr>
                                <th>Created By:</th>
                                <td>{{ $event->creator->name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Created At:</th>
                                <td>{{ $event->created_at ? $event->created_at->format('F d, Y h:i A') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Last Updated:</th>
                                <td>{{ $event->updated_at ? $event->updated_at->format('F d, Y h:i A') : 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="info-card">
                    <div class="info-card-header">
                        <h5>Approval Details</h5>
                    </div>
                    <div class="info-card-body">
                        <table class="metadata-table">
                            <tr>
                                <th>Approved By:</th>
                                <td>{{ $event->approved_by ? App\Models\User::find($event->approved_by)->name : 'Not approved yet' }}</td>
                            </tr>
                            <tr>
                                <th>Approved At:</th>
                                <td>{{ $event->approved_at ? \Carbon\Carbon::parse($event->approved_at)->format('F d, Y h:i A') : 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Additional Information --}}
            @if($event->status == 'cancelled' && $event->cancellation_reason)
            <div class="info-card cancellation-card">
                <div class="info-card-header">
                    <h5 class="text-danger">Cancellation Details</h5>
                </div>
                <div class="info-card-body">
                    <p><strong>Reason:</strong> {{ $event->cancellation_reason }}</p>
                    <p><small>Cancelled by: {{ $event->cancelled_by ? App\Models\User::find($event->cancelled_by)->name : 'N/A' }} on {{ $event->cancelled_at ? \Carbon\Carbon::parse($event->cancelled_at)->format('F d, Y h:i A') : 'N/A' }}</small></p>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Approve Event Modal --}}
@if($event->status == 'pending')
<div class="modal" id="approveEventModal">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Approve Event</h5>
                <button type="button" class="modal-close" onclick="closeModal('approveEventModal')">&times;</button>
            </div>
            <form action="{{ route('franchisingAdmin.events.approve', $event->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <p>Are you sure you want to approve this event?</p>
                    <p class="text-success">Once approved, this event will be published and visible to everyone.</p>

                    <div class="form-group">
                        <label for="approval_remarks">Approval Remarks (Optional)</label>
                        <textarea class="form-control" id="approval_remarks" name="approval_remarks" rows="3" placeholder="Add any remarks about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('approveEventModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Event</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Cancel Event Modal --}}
@if($event->status != 'cancelled')
<div class="modal" id="cancelEventModal">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Cancel Event</h5>
                <button type="button" class="modal-close" onclick="closeModal('cancelEventModal')">&times;</button>
            </div>
            <form action="{{ route('franchisingAdmin.events.cancel', $event->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <p>Are you sure you want to cancel this event?</p>
                    <p class="text-danger">This action cannot be undone. The event will be marked as cancelled.</p>

                    <div class="form-group">
                        <label for="cancellation_reason">Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="3" required placeholder="Please provide a reason for cancellation..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('cancelEventModal')">No, Keep Event</button>
                    <button type="submit" class="btn btn-danger">Yes, Cancel Event</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Delete Event Modal --}}
<div class="modal" id="deleteEventModal">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Delete Event</h5>
                <button type="button" class="modal-close" onclick="closeModal('deleteEventModal')">&times;</button>
            </div>
            <form action="{{ route('franchisingAdmin.events.destroy', $event->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>Are you sure you want to delete this event?</p>
                    <p class="text-danger">This action cannot be undone. All data associated with this event will be permanently deleted.</p>

                    <div class="event-summary">
                        <strong>Event:</strong> {{ $event->title }}<br>
                        <strong>Date:</strong> {{ \Carbon\Carbon::parse($event->event_date)->format('F d, Y h:i A') }}
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteEventModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .event-details-container {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 1.5rem;
    }

    .alert {
        background-color: #fee2e2;
        border-left: 4px solid #dc2626;
        padding: 1rem 1.5rem;
        border-radius: 0.5rem;
        margin-bottom: 2rem;
    }

    .alert-header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .alert-header h5 {
        margin: 0;
        color: #991b1b;
        font-weight: 600;
    }

    .alert-icon {
        font-size: 1.25rem;
    }

    .details-card {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .card-header {
        background: #f9fafb;
        padding: 1.5rem;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .card-header h3 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: #111827;
    }

    .header-actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        cursor: pointer;
        border: none;
        font-size: 0.875rem;
    }

    .btn-primary {
        background-color: #2563eb;
        color: white;
    }

    .btn-primary:hover {
        background-color: #1d4ed8;
    }

    .btn-secondary {
        background-color: #6b7280;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #4b5563;
    }

    .btn-success {
        background-color: #059669;
        color: white;
    }

    .btn-success:hover {
        background-color: #047857;
    }

    .btn-danger {
        background-color: #dc2626;
        color: white;
    }

    .btn-danger:hover {
        background-color: #b91c1c;
    }

    .card-body {
        padding: 1.5rem;
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .info-card {
        background: #f9fafb;
        border-radius: 0.75rem;
        overflow: hidden;
    }

    .info-card-header {
        background: #f3f4f6;
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .info-card-header h5 {
        margin: 0;
        font-weight: 600;
        color: #374151;
    }

    .info-card-body {
        padding: 1.5rem;
    }

    .image-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 250px;
    }

    .event-image {
        max-height: 300px;
        width: auto;
        border-radius: 0.5rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .no-image {
        text-align: center;
        padding: 2rem;
        background: white;
        border-radius: 0.5rem;
        width: 100%;
    }

    .no-image-icon {
        font-size: 3rem;
        display: block;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .details-table,
    .metadata-table {
        width: 100%;
        border-collapse: collapse;
    }

    .details-table th,
    .metadata-table th {
        width: 120px;
        text-align: left;
        padding: 0.75rem;
        background-color: #f3f4f6;
        font-weight: 500;
        color: #4b5563;
    }

    .details-table td,
    .metadata-table td {
        padding: 0.75rem;
        color: #111827;
    }

    .details-table tr,
    .metadata-table tr {
        border-bottom: 1px solid #e5e7eb;
    }

    .details-table tr:last-child,
    .metadata-table tr:last-child {
        border-bottom: none;
    }

    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: capitalize;
    }

    .status-approved {
        background: #d1fae5;
        color: #065f46;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .date-time {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .metadata-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-top: 1.5rem;
    }

    .cancellation-card {
        margin-top: 1.5rem;
        background: #fee2e2;
    }

    .text-danger {
        color: #dc2626;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1000;
    }

    .modal.show {
        display: block;
    }

    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: white;
        border-radius: 0.75rem;
        width: 90%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }

    .modal-header {
        padding: 1.25rem;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h5 {
        margin: 0;
        font-weight: 600;
        color: #111827;
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6b7280;
        padding: 0;
        line-height: 1;
    }

    .modal-close:hover {
        color: #111827;
    }

    .modal-body {
        padding: 1.5rem;
    }

    .modal-footer {
        padding: 1.25rem;
        border-top: 1px solid #e5e7eb;
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
    }

    .form-group {
        margin-top: 1rem;
    }

    .form-group label {
        display: block;
        font-weight: 500;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .form-control {
        width: 100%;
        padding: 0.625rem 0.875rem;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        font-size: 0.875rem;
    }

    .form-control:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .event-summary {
        background: #f9fafb;
        padding: 1rem;
        border-radius: 0.5rem;
        margin-top: 1rem;
    }

    .text-success {
        color: #059669;
    }

    .text-danger {
        color: #dc2626;
    }

    @media (max-width: 768px) {
        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .header-actions {
            width: 100%;
        }

        .btn {
            flex: 1;
            justify-content: center;
        }

        .details-grid,
        .metadata-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .modal-content {
            width: 95%;
            margin: 1rem;
        }
    }
</style>

<script>
    function openModal(modalId) {
        document.getElementById(modalId).classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('show');
        document.body.style.overflow = '';
    }

    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal-overlay')) {
            const modals = document.querySelectorAll('.modal.show');
            modals.forEach(modal => {
                modal.classList.remove('show');
            });
            document.body.style.overflow = '';
        }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const modals = document.querySelectorAll('.modal.show');
            modals.forEach(modal => {
                modal.classList.remove('show');
            });
            document.body.style.overflow = '';
        }
    });
</script>
@endsection
