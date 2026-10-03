@extends('layouts.franchising-admin')

@section('title', 'Edit Event')

@section('content')
<div class="edit-event-container">
    <div class="page-header">
        <div class="header-content">
            <h2>Edit Event</h2>
            <div style="display:flex; gap:.75rem; flex-wrap:wrap; align-items:center;">
                <a href="{{ route('franchisingAdmin.events.index') }}" class="btn btn-secondary">
                    ← Back to Events
                </a>
                <form action="{{ route('franchisingAdmin.events.destroy', $event) }}"
                      method="POST"
                      onsubmit="return confirm('Delete this event? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        🗑️ Delete Event
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="form-card">
        <form action="{{ route('franchisingAdmin.events.update', $event->id) }}" method="POST" enctype="multipart/form-data" class="event-form">
            @csrf
            @method('PUT')

            {{-- Display current event image if exists --}}
            @if($event->image)
            <div class="current-image-section">
                <label class="section-label">Current Event Image</label>
                <div class="image-preview">
                    <img src="{{ asset('storage/' . $event->image) }}"
                         alt="{{ $event->title }}"
                         class="preview-img">
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remove_image" value="1">
                            <span class="checkbox-text text-danger">Remove current image</span>
                        </label>
                    </div>
                </div>
            </div>
            @endif

            {{-- Title --}}
            <div class="form-group">
                <label for="title" class="form-label required-field">
                    Event Title <span class="text-danger">*</span>
                </label>
                <input type="text"
                       class="form-control @error('title') is-invalid @enderror"
                       id="title"
                       name="title"
                       value="{{ old('title', $event->title) }}"
                       required>
                @error('title')
                    <span class="error-message" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            {{-- Description --}}
            <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control @error('description') is-invalid @enderror"
                          id="description"
                          name="description"
                          rows="5">{{ old('description', $event->description) }}</textarea>
                @error('description')
                    <span class="error-message" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            <div class="form-row">
                {{-- Event Date --}}
                <div class="form-col">
                    <div class="form-group">
                        <label for="event_date" class="form-label required-field">
                            Event Date and Time <span class="text-danger">*</span>
                        </label>
                        <input type="datetime-local"
                               class="form-control @error('event_date') is-invalid @enderror"
                               id="event_date"
                               name="event_date"
                               value="{{ old('event_date', \Carbon\Carbon::parse($event->event_date)->format('Y-m-d\TH:i')) }}"
                               required>
                        @error('event_date')
                            <span class="error-message" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>

                {{-- Location --}}
                <div class="form-col">
                    <div class="form-group">
                        <label for="location" class="form-label">Location</label>
                        <input type="text"
                               class="form-control @error('location') is-invalid @enderror"
                               id="location"
                               name="location"
                               value="{{ old('location', $event->location) }}">
                        @error('location')
                            <span class="error-message" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="form-row">
                {{-- Status --}}
                <div class="form-col">
                    <div class="form-group">
                        <label for="status" class="form-label required-field">
                            Status <span class="text-danger">*</span>
                        </label>
                        <select class="form-control @error('status') is-invalid @enderror"
                                id="status"
                                name="status"
                                required>
                            <option value="pending" {{ old('status', $event->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ old('status', $event->status) == 'approved' ? 'selected' : '' }}>Approved</option>
                        </select>
                        @error('status')
                            <span class="error-message" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>

                {{-- New Image Upload --}}
                <div class="form-col">
                    <div class="form-group">
                        <label for="image" class="form-label">New Event Image</label>
                        <div class="file-input-group">
                            <input type="file"
                                   class="file-input @error('image') is-invalid @enderror"
                                   id="image"
                                   name="image"
                                   accept="image/*">
                            <label for="image" class="file-label">
                                <span class="file-text">Choose file</span>
                                <span class="file-button">Browse</span>
                            </label>
                        </div>
                        <small class="help-text">
                            Allowed types: jpeg, png, jpg, gif. Max size: 2MB
                        </small>
                        @error('image')
                            <span class="error-message" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Paid registration --}}
            <div class="payment-card">
                <label class="checkbox-label" style="margin-bottom: 1rem;">
                    <input type="checkbox"
                           id="payment_enabled"
                           name="payment_enabled"
                           value="1"
                           {{ old('payment_enabled', $event->payment_enabled) ? 'checked' : '' }}
                           onchange="togglePaymentFields()">
                    <span class="checkbox-text"><strong>Require payment for first N attendees</strong></span>
                </label>

                <div id="paymentFields" style="{{ old('payment_enabled', $event->payment_enabled) ? '' : 'display:none;' }}">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="payment_amount" class="form-label">Amount (PHP) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="1" class="form-control @error('payment_amount') is-invalid @enderror"
                                       id="payment_amount" name="payment_amount"
                                       value="{{ old('payment_amount', $event->payment_amount) }}">
                                @error('payment_amount')<span class="error-message">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="paid_slots" class="form-label">Paid slots (first N)</label>
                                <input type="number" min="1" class="form-control @error('paid_slots') is-invalid @enderror"
                                       id="paid_slots" name="paid_slots"
                                       value="{{ old('paid_slots', $event->paid_slots ?? 50) }}">
                                @error('paid_slots')<span class="error-message">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="payment_method" class="form-label">Payment method</label>
                                <select class="form-control" id="payment_method" name="payment_method">
                                    <option value="gcash" {{ old('payment_method', $event->payment_method ?? 'gcash') === 'gcash' ? 'selected' : '' }}>GCash</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="payment_account_name" class="form-label">Account name</label>
                                <input type="text" class="form-control" id="payment_account_name" name="payment_account_name"
                                       value="{{ old('payment_account_name', $event->payment_account_name) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="payment_account_number" class="form-label">Account / mobile number</label>
                        <input type="text" class="form-control" id="payment_account_number" name="payment_account_number"
                               value="{{ old('payment_account_number', $event->payment_account_number) }}">
                    </div>

                    @if($event->payment_qr_path)
                        <div class="current-image-section" style="margin-bottom: 1rem;">
                            <label class="section-label">Current GCash QR</label>
                            <div class="image-preview">
                                <img src="{{ $event->payment_qr_url }}" alt="GCash QR" class="preview-img">
                                <div class="checkbox-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="remove_payment_qr" value="1">
                                        <span class="checkbox-text text-danger">Remove current QR</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="form-group">
                        <label for="payment_qr" class="form-label">
                            GCash QR image @if(!$event->payment_qr_path)<span class="text-danger">*</span>@endif
                        </label>
                        <input type="file" class="form-control @error('payment_qr') is-invalid @enderror"
                               id="payment_qr" name="payment_qr" accept="image/*">
                        @error('payment_qr')<span class="error-message">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            {{-- Event Metadata (Read-only) --}}
            <div class="info-card">
                <div class="info-header">
                    <h5>Event Information</h5>
                </div>
                <div class="info-content">
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Created By:</strong>
                            <span>{{ $event->creator->name ?? 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <strong>Created At:</strong>
                            <span>{{ $event->created_at ? $event->created_at->format('M d, Y H:i') : 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <strong>Last Updated:</strong>
                            <span>{{ $event->updated_at ? $event->updated_at->format('M d, Y H:i') : 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <strong>Current Status:</strong>
                            <span>
                                @if($event->status == 'approved')
                                    <span class="status-badge status-approved">Approved</span>
                                @elseif($event->status == 'pending')
                                    <span class="status-badge status-pending">Pending</span>
                                @elseif($event->status == 'cancelled')
                                    <span class="status-badge status-cancelled">Cancelled</span>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    💾 Update Event
                </button>
                <a href="{{ route('franchisingAdmin.events.index') }}" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>

        <div class="danger-zone">
            <h3>Danger zone</h3>
            <p>Deleting removes this event permanently, including its image and payment QR.</p>
            <form action="{{ route('franchisingAdmin.events.destroy', $event) }}"
                  method="POST"
                  onsubmit="return confirm('Delete this event? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    🗑️ Delete Event
                </button>
            </form>
        </div>
    </div>
</div>

<style>
    .edit-event-container {
        max-width: 1000px;
        margin: 2rem auto;
        padding: 0 1.5rem;
    }

    .page-header {
        margin-bottom: 2rem;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .header-content h2 {
        font-size: 1.875rem;
        font-weight: 600;
        color: #111827;
        margin: 0;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.625rem 1.25rem;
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

    .btn-danger {
        background-color: #dc2626;
        color: white;
    }

    .btn-danger:hover {
        background-color: #b91c1c;
    }

    .danger-zone {
        margin-top: 1.5rem;
        padding: 1.5rem;
        border: 1px solid #fecaca;
        border-radius: 0.75rem;
        background: #fff1f2;
    }

    .danger-zone h3 {
        margin: 0 0 0.35rem;
        font-size: 1.05rem;
        color: #b91c1c;
    }

    .danger-zone p {
        margin: 0 0 1rem;
        color: #9f1239;
        font-size: 0.9rem;
    }

    .form-card {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .event-form {
        padding: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        display: block;
        font-weight: 500;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .required-field .text-danger {
        color: #dc2626;
    }

    .form-control {
        width: 100%;
        padding: 0.625rem 0.875rem;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        transition: border-color 0.15s;
    }

    .form-control:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .form-control.is-invalid {
        border-color: #dc2626;
    }

    textarea.form-control {
        resize: vertical;
        min-height: 120px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 0.5rem;
    }

    .error-message {
        display: block;
        color: #dc2626;
        font-size: 0.75rem;
        margin-top: 0.25rem;
    }

    .current-image-section {
        background: #f9fafb;
        border-radius: 0.5rem;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .section-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 1rem;
    }

    .image-preview {
        display: flex;
        align-items: center;
        gap: 2rem;
        flex-wrap: wrap;
    }

    .preview-img {
        max-height: 200px;
        width: auto;
        border-radius: 0.5rem;
        border: 1px solid #e5e7eb;
    }

    .checkbox-group {
        background: white;
        padding: 1rem;
        border-radius: 0.5rem;
        border: 1px solid #e5e7eb;
    }

    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
    }

    .checkbox-label input[type="checkbox"] {
        width: 1rem;
        height: 1rem;
    }

    .text-danger {
        color: #dc2626;
    }

    .file-input-group {
        position: relative;
    }

    .file-input {
        position: absolute;
        width: 0.1px;
        height: 0.1px;
        opacity: 0;
        overflow: hidden;
        z-index: -1;
    }

    .file-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.625rem 0.875rem;
        background: #f9fafb;
        border: 1px dashed #d1d5db;
        border-radius: 0.5rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .file-label:hover {
        background: #f3f4f6;
        border-color: #2563eb;
    }

    .file-text {
        color: #6b7280;
        font-size: 0.875rem;
    }

    .file-button {
        background: #e5e7eb;
        padding: 0.25rem 0.75rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        color: #374151;
    }

    .help-text {
        display: block;
        color: #6b7280;
        font-size: 0.75rem;
        margin-top: 0.5rem;
    }

    .info-card {
        background: #f9fafb;
        border-radius: 0.5rem;
        margin: 2rem 0;
        overflow: hidden;
    }

    .info-header {
        background: #f3f4f6;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .info-header h5 {
        margin: 0;
        font-weight: 600;
        color: #374151;
    }

    .info-content {
        padding: 1.5rem;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .info-item strong {
        font-size: 0.75rem;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .info-item span:not(.status-badge) {
        font-size: 0.875rem;
        color: #111827;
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

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e5e7eb;
    }

    .payment-card {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 0.75rem;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
            gap: 0;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .header-content {
            flex-direction: column;
            align-items: flex-start;
        }

        .form-actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<script>
    document.getElementById('image').addEventListener('change', function(e) {
        const fileName = e.target.files[0] ? e.target.files[0].name : 'Choose file';
        const fileLabel = document.querySelector('.file-text');
        if (fileLabel) {
            fileLabel.textContent = fileName;
        }
    });

    function togglePaymentFields() {
        const enabled = document.getElementById('payment_enabled').checked;
        document.getElementById('paymentFields').style.display = enabled ? '' : 'none';
    }

    (function() {
        const form = document.querySelector('form');
        let formChanged = false;

        form.addEventListener('change', function() {
            formChanged = true;
        });

        form.addEventListener('submit', function() {
            formChanged = false;
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
    })();
</script>
@endsection
