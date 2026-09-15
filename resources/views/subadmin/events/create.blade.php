@extends('layouts.sub-admin')

@section('title', 'Create Event')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-plus-circle"></i> Create New Event
        </h1>
        <a href="{{ route('subadmin.events.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Events
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Event Details</h6>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('subadmin.events.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="title" class="form-label">Event Title *</label>
                            <input type="text"
                                   class="form-control @error('title') is-invalid @enderror"
                                   id="title"
                                   name="title"
                                   value="{{ old('title') }}"
                                   required
                                   placeholder="Enter event title">
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description"
                                      name="description"
                                      rows="4"
                                      placeholder="Enter event description">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="event_date" class="form-label">Event Date & Time *</label>
                                <input type="datetime-local"
                                       class="form-control @error('event_date') is-invalid @enderror"
                                       id="event_date"
                                       name="event_date"
                                       value="{{ old('event_date') }}"
                                       required>
                                @error('event_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Select the date and time of the event</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location</label>
                                <input type="text"
                                       class="form-control @error('location') is-invalid @enderror"
                                       id="location"
                                       name="location"
                                       value="{{ old('location') }}"
                                       placeholder="Enter event location">
                                @error('location')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Event Image Upload -->
                        <div class="mb-3">
                            <label for="image" class="form-label">Event Image</label>
                            <input type="file"
                                   class="form-control @error('image') is-invalid @enderror"
                                   id="image"
                                   name="image"
                                   accept="image/*"
                                   onchange="previewImage(event)">
                            @error('image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Supported formats: JPG, PNG, GIF. Max size: 2MB</small>

                            <!-- Image Preview -->
                            <div class="mt-2" id="imagePreviewContainer" style="display: none;">
                                <img id="imagePreview" class="img-fluid rounded" style="max-height: 200px;" alt="Image preview">
                                <button type="button" class="btn btn-sm btn-danger mt-2" onclick="removeImage()">
                                    <i class="fas fa-trash"></i> Remove Image
                                </button>
                            </div>
                        </div>

                        <!-- Status Selection -->
                        <div class="mb-3">
                            <label for="status" class="form-label">Status *</label>
                            <select class="form-control @error('status') is-invalid @enderror"
                                    id="status"
                                    name="status"
                                    required>
                                <option value="">Select Status</option>
                                <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="approved" {{ old('status') == 'approved' || !old('status') ? 'selected' : '' }}>Approved</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Create Event
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Debug Info (remove in production) -->
            @if(config('app.debug'))
            <div class="card shadow mt-4">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Debug Information</h6>
                </div>
                <div class="card-body">
                    <h6>Form Data Preview:</h6>
                    <div id="formPreview" class="border p-3">
                        <p><strong>Title:</strong> <span id="previewTitle">-</span></p>
                        <p><strong>Date & Time:</strong> <span id="previewDate">-</span></p>
                        <p><strong>Location:</strong> <span id="previewLocation">-</span></p>
                        <p><strong>Status:</strong> <span id="previewStatus">-</span></p>
                        <p><strong>Image:</strong> <span id="previewImage">No image selected</span></p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(document).ready(function() {
        // Set minimum date time to current
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');

        const minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
        const nextHourDateTime = `${year}-${month}-${day}T${String(now.getHours() + 1).padStart(2, '0')}:${minutes}`;

        $('#event_date').attr('min', minDateTime);

        // Set default value to next hour if no existing value
        if (!$('#event_date').val()) {
            $('#event_date').val(nextHourDateTime);
        }

        // Live form preview
        function updatePreview() {
            const title = $('#title').val() || 'Not set';
            const eventDate = $('#event_date').val() ? new Date($('#event_date').val()).toLocaleString() : 'Not set';
            const location = $('#location').val() || 'Not set';
            const status = $('#status').val() ? $('#status option:selected').text() : 'Not set';
            const imageFile = $('#image')[0].files[0];
            const imageName = imageFile ? imageFile.name : 'No image selected';

            $('#previewTitle').text(title);
            $('#previewDate').text(eventDate);
            $('#previewLocation').text(location);
            $('#previewStatus').text(status);
            $('#previewImage').text(imageName);
        }

        // Update preview on input
        $('#title, #event_date, #location, #description, #status, #image').on('input change', updatePreview);

        // Initial preview
        updatePreview();

        // Form validation
        $('form').on('submit', function(e) {
            const title = $('#title').val().trim();
            const eventDate = $('#event_date').val();
            const status = $('#status').val();

            if (!title) {
                alert('Please enter an event title');
                e.preventDefault();
                return false;
            }

            if (!eventDate) {
                alert('Please select an event date and time');
                e.preventDefault();
                return false;
            }

            if (!status) {
                alert('Please select a status');
                e.preventDefault();
                return false;
            }

            // Check if date is in the past
            const selectedDate = new Date(eventDate);
            const now = new Date();

            if (selectedDate < now) {
                if (!confirm('You have selected a past date and time. Are you sure you want to continue?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    });

    // Image preview function
    function previewImage(event) {
        const input = event.target;
        const preview = document.getElementById('imagePreview');
        const container = document.getElementById('imagePreviewContainer');

        if (input.files && input.files[0]) {
            const reader = new FileReader();

            reader.onload = function(e) {
                preview.src = e.target.result;
                container.style.display = 'block';
            }

            reader.readAsDataURL(input.files[0]);
        } else {
            preview.src = '';
            container.style.display = 'none';
        }
    }

    // Remove image function
    function removeImage() {
        const input = document.getElementById('image');
        const preview = document.getElementById('imagePreview');
        const container = document.getElementById('imagePreviewContainer');

        input.value = '';
        preview.src = '';
        container.style.display = 'none';
    }
</script>
@endpush
@endsection
