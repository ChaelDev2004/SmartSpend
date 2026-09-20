@extends('layouts.franchising-admin')

@section('title', 'Create Event')
@section('icon', 'plus-circle')
@section('subtitle', 'Create a new event')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <a href="{{ route('franchisingAdmin.events.index') }}" class="text-sm font-medium text-gray-700 hover:text-green-600">
            Events
        </a>
    </li>
    <li aria-current="page">
        <div class="flex items-center">
            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Create Event</span>
        </div>
    </li>
@endsection

@section('header-actions')
    <a href="{{ route('franchisingAdmin.events.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-all">
        <i class="fas fa-arrow-left mr-2"></i>
        Back to Events
    </a>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h2 class="text-xl font-bold text-gray-800">Create New Event</h2>
            <p class="text-gray-600 mt-1">Fill in the details below to create a new event</p>
        </div>

        <form action="{{ route('franchisingAdmin.events.store') }}" method="POST" enctype="multipart/form-data" class="p-6">
            @csrf

            <div class="space-y-6">
                <!-- Event Title -->
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-2">
                        Event Title <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="title"
                           name="title"
                           value="{{ old('title') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent @error('title') border-red-500 @enderror"
                           placeholder="Enter event title"
                           required>
                    @error('title')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Event Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>
                    <textarea id="description"
                              name="description"
                              rows="4"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent @error('description') border-red-500 @enderror"
                              placeholder="Describe your event...">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Event Date -->
                <div>
                    <label for="event_date" class="block text-sm font-medium text-gray-700 mb-2">
                        Event Date <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local"
                           id="event_date"
                           name="event_date"
                           value="{{ old('event_date') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent @error('event_date') border-red-500 @enderror"
                           required>
                    @error('event_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Location -->
                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700 mb-2">
                        Location
                    </label>
                    <input type="text"
                           id="location"
                           name="location"
                           value="{{ old('location') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent @error('location') border-red-500 @enderror"
                           placeholder="e.g., Conference Hall or Online">
                    @error('location')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Event Image -->
                <div>
                    <label for="image" class="block text-sm font-medium text-gray-700 mb-2">
                        Event Image
                    </label>
                    <div class="mt-1 flex items-center">
                        <input type="file"
                               id="image"
                               name="image"
                               accept="image/*"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent @error('image') border-red-500 @enderror"
                               onchange="previewImage(event)">
                        @error('image')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mt-2">
                        <img id="imagePreview" class="hidden max-w-xs h-auto rounded-lg" alt="Image preview">
                    </div>
                    <p class="mt-1 text-sm text-gray-500">Supported formats: JPG, PNG, GIF. Max size: 2MB</p>
                </div>

                <!-- Paid registration -->
                <div class="border border-green-100 rounded-xl p-4 bg-green-50/40 space-y-4">
                    <div class="flex items-start gap-3">
                        <input type="checkbox"
                               id="payment_enabled"
                               name="payment_enabled"
                               value="1"
                               {{ old('payment_enabled') ? 'checked' : '' }}
                               class="mt-1 rounded border-gray-300 text-green-600 focus:ring-green-500"
                               onchange="togglePaymentFields()">
                        <div>
                            <label for="payment_enabled" class="block text-sm font-semibold text-gray-800">
                                Require payment for first N attendees
                            </label>
                            <p class="text-xs text-gray-500 mt-1">
                                Upload your GCash QR. Guests, working, and non-working users will pay and submit proof before getting a ticket code.
                            </p>
                        </div>
                    </div>

                    <div id="paymentFields" class="space-y-4 {{ old('payment_enabled') ? '' : 'hidden' }}">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="payment_amount" class="block text-sm font-medium text-gray-700 mb-2">
                                    Amount (PHP) <span class="text-red-500">*</span>
                                </label>
                                <input type="number"
                                       step="0.01"
                                       min="1"
                                       id="payment_amount"
                                       name="payment_amount"
                                       value="{{ old('payment_amount') }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 @error('payment_amount') border-red-500 @enderror"
                                       placeholder="e.g. 150.00">
                                @error('payment_amount')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="paid_slots" class="block text-sm font-medium text-gray-700 mb-2">
                                    Paid slots (first N)
                                </label>
                                <input type="number"
                                       min="1"
                                       id="paid_slots"
                                       name="paid_slots"
                                       value="{{ old('paid_slots', 50) }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 @error('paid_slots') border-red-500 @enderror">
                                @error('paid_slots')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">Payment method</label>
                                <select id="payment_method" name="payment_method"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                    <option value="gcash" {{ old('payment_method', 'gcash') === 'gcash' ? 'selected' : '' }}>GCash</option>
                                </select>
                            </div>
                            <div>
                                <label for="payment_account_name" class="block text-sm font-medium text-gray-700 mb-2">Account name</label>
                                <input type="text"
                                       id="payment_account_name"
                                       name="payment_account_name"
                                       value="{{ old('payment_account_name') }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                       placeholder="Name on GCash">
                            </div>
                        </div>

                        <div>
                            <label for="payment_account_number" class="block text-sm font-medium text-gray-700 mb-2">Account / mobile number</label>
                            <input type="text"
                                   id="payment_account_number"
                                   name="payment_account_number"
                                   value="{{ old('payment_account_number') }}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                   placeholder="09XXXXXXXXX">
                        </div>

                        <div>
                            <label for="payment_qr" class="block text-sm font-medium text-gray-700 mb-2">
                                GCash QR image <span class="text-red-500">*</span>
                            </label>
                            <input type="file"
                                   id="payment_qr"
                                   name="payment_qr"
                                   accept="image/*"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('payment_qr') border-red-500 @enderror"
                                   onchange="previewPaymentQr(event)">
                            @error('payment_qr')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <div class="mt-2">
                                <img id="paymentQrPreview" class="hidden max-w-xs h-auto rounded-lg border" alt="GCash QR preview">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select id="status"
                            name="status"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent @error('status') border-red-500 @enderror"
                            required>
                        <option value="">Select Status</option>
                        <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ old('status') == 'approved' || !old('status') ? 'selected' : '' }}>Approved</option>
                    </select>
                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Buttons -->
                <div class="pt-6 border-t flex justify-end space-x-3">
                    <a href="{{ route('franchisingAdmin.events.index') }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 inline-flex items-center">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </a>
                    <button type="reset" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 inline-flex items-center">
                        <i class="fas fa-redo mr-2"></i>
                        Reset Form
                    </button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center">
                        <i class="fas fa-save mr-2"></i>
                        Create Event
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function previewImage(event) {
    const input = event.target;
    const preview = document.getElementById('imagePreview');

    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        }

        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '';
        preview.classList.add('hidden');
    }
}

function previewPaymentQr(event) {
    const input = event.target;
    const preview = document.getElementById('paymentQrPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '';
        preview.classList.add('hidden');
    }
}

function togglePaymentFields() {
    const enabled = document.getElementById('payment_enabled').checked;
    document.getElementById('paymentFields').classList.toggle('hidden', !enabled);
}

document.addEventListener('DOMContentLoaded', function() {
    const now = new Date();

    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');

    const minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
    const nextHourDateTime = `${year}-${month}-${day}T${String(now.getHours() + 1).padStart(2, '0')}:${minutes}`;

    const dateInput = document.getElementById('event_date');
    dateInput.min = minDateTime;

    if (!dateInput.value) {
        dateInput.value = nextHourDateTime;
    }

    togglePaymentFields();
});
</script>
@endpush
