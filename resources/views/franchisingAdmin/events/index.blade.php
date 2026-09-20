@extends('layouts.franchising-admin')

@section('title', 'Event Management')
@section('icon', 'calendar-alt')
@section('subtitle', 'Manage and approve events')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <span class="text-sm font-medium text-gray-500">Event Management</span>
    </li>
@endsection

@section('header-actions')
    <div class="flex space-x-2">
        <a href="{{ route('franchisingAdmin.events.create') }}" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-all">
            <i class="fas fa-plus-circle mr-2"></i>
            Create Event
        </a>
        <a href="{{ route('franchisingAdmin.events.export') }}" class="inline-flex items-center px-4 py-2 border border-green-600 text-green-600 hover:bg-green-50 rounded-lg transition-all">
            <i class="fas fa-file-export mr-2"></i>
            Export Events
        </a>
    </div>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <!-- Stats Header -->
    <div class="px-6 py-4 bg-gradient-to-r from-green-50 to-emerald-50 border-b">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                <div class="text-2xl font-bold text-gray-800">{{ $totalEvents }}</div>
                <div class="text-sm text-gray-600">Total Events</div>
            </div>
            <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                <div class="text-2xl font-bold text-green-600">{{ $upcomingEvents }}</div>
                <div class="text-sm text-gray-600">Upcoming</div>
            </div>
            <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                <div class="text-2xl font-bold text-blue-600">{{ $pastEvents }}</div>
                <div class="text-sm text-gray-600">Past Events</div>
            </div>
            <div class="text-center p-3 bg-white rounded-lg shadow-sm">
                <div class="text-2xl font-bold text-purple-600">{{ $events->count() }}</div>
                <div class="text-sm text-gray-600">This Page</div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="px-6 py-4 border-b">
        <div class="flex flex-col md:flex-row md:items-center justify-between space-y-3 md:space-y-0">
            <form method="GET" action="{{ route('franchisingAdmin.events.index') }}" class="relative flex-1 md:max-w-md">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <input type="text"
                       id="searchInput"
                       name="search"
                       placeholder="Search events..."
                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                       value="{{ request('search') }}">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </form>
            <div class="flex items-center space-x-3">
                <select id="statusFilter" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    <option value="all">All Events</option>
                    <option value="upcoming" {{ request('status') == 'upcoming' ? 'selected' : '' }}>Upcoming Only</option>
                    <option value="past" {{ request('status') == 'past' ? 'selected' : '' }}>Past Events</option>
                    <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Drafts</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>

                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('franchisingAdmin.events.index') }}" class="px-3 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Clear Filters
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if($events->count() > 0)
        <!-- Events Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Event
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Date & Time
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Location
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Status
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Created By
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($events as $event)
                        <tr class="hover:bg-gray-50 transition-colors {{ $event->event_date < now() ? 'bg-gray-50' : '' }}">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    @if($event->image)
                                        <div class="flex-shrink-0 h-12 w-12 mr-3">
                                            <img class="h-12 w-12 rounded-lg object-cover"
                                                 src="{{ asset('storage/' . $event->image) }}"
                                                 alt="{{ $event->title }}">
                                        </div>
                                    @else
                                        <div class="flex-shrink-0 h-12 w-12 mr-3 bg-gradient-to-br from-green-100 to-blue-100 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-calendar text-green-600"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-medium text-gray-900">
                                            <a href="{{ route('franchisingAdmin.events.show', $event) }}" class="hover:text-green-700">
                                                {{ Str::limit($event->title, 40) }}
                                            </a>
                                        </div>
                                        <div class="text-sm text-gray-500 mt-1">
                                            {{ Str::limit($event->description, 60) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    @if($event->event_date)
                                        {{ \Carbon\Carbon::parse($event->event_date)->format('M d, Y') }}
                                    @else
                                        <span class="text-gray-400">Not set</span>
                                    @endif
                                </div>
                                <div class="text-sm text-gray-500">
                                    @if($event->event_date)
                                        {{ \Carbon\Carbon::parse($event->event_date)->format('h:i A') }}
                                    @endif
                                </div>
                                @if($event->event_date < now())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 mt-1">
                                        <i class="fas fa-clock mr-1"></i> Past
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    {{ $event->location ? Str::limit($event->location, 30) : 'Online' }}
                                </div>
                                @if($event->isPaid())
                                    <div class="text-xs text-green-700 mt-1 font-semibold">
                                        <i class="fas fa-qrcode mr-1"></i> ₱{{ number_format($event->payment_amount, 2) }}
                                        · {{ $event->paid_slots }} slots
                                    </div>
                                @elseif($event->max_attendees)
                                    <div class="text-xs text-gray-500 mt-1">
                                        <i class="fas fa-users mr-1"></i> Max: {{ $event->max_attendees }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $statusColors = [
                                        'published' => 'bg-green-100 text-green-800',
                                        'draft' => 'bg-yellow-100 text-yellow-800',
                                        'cancelled' => 'bg-red-100 text-red-800',
                                        'pending' => 'bg-blue-100 text-blue-800'
                                    ];
                                    $statusColor = $statusColors[$event->status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $statusColor }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-8 w-8 bg-gradient-to-br from-purple-100 to-pink-100 rounded-full flex items-center justify-center mr-2">
                                        <span class="text-sm font-medium text-purple-600">
                                            {{ substr($event->creator->name ?? 'U', 0, 1) }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ $event->creator->name ?? 'Unknown' }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ $event->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <!-- View Button -->
                                    <a href="{{ route('franchisingAdmin.events.show', $event) }}"
                                       class="text-blue-600 hover:text-blue-900 p-1 rounded hover:bg-blue-50"
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- Edit Button -->
                                    <a href="{{ route('franchisingAdmin.events.edit', $event) }}"
                                       class="text-yellow-600 hover:text-yellow-900 p-1 rounded hover:bg-yellow-50"
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <!-- Approve/Publish Button (for drafts) -->
                                    @if($event->status === 'draft' || $event->status === 'pending')
                                        <form action="{{ route('franchisingAdmin.events.approve', $event) }}"
                                              method="POST"
                                              class="inline"
                                              onsubmit="return confirm('Publish this event?')">
                                            @csrf
                                            <button type="submit"
                                                    class="text-green-600 hover:text-green-900 p-1 rounded hover:bg-green-50"
                                                    title="Approve & Publish">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Cancel Button (for published events) -->
                                    @if($event->status === 'published' && $event->event_date > now())
                                        <button type="button"
                                                onclick="showCancelModal({{ $event->id }})"
                                                class="text-red-600 hover:text-red-900 p-1 rounded hover:bg-red-50"
                                                title="Cancel Event">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    @endif

                                    <!-- Delete Button -->
                                    <form action="{{ route('franchisingAdmin.events.destroy', $event) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Delete this event? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="text-red-600 hover:text-red-900 p-1 rounded hover:bg-red-50"
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>

                                    <!-- Quick Actions Dropdown -->
                                    <div class="relative inline-block">
                                        <button type="button"
                                                onclick="toggleDropdown({{ $event->id }})"
                                                class="text-gray-400 hover:text-gray-600 p-1 rounded hover:bg-gray-100">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <div id="dropdown-{{ $event->id }}"
                                             class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10 border border-gray-200">
                                            <div class="py-1">
                                                <a href="#"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                   onclick="event.preventDefault(); copyToClipboard('{{ $event->title }}')">
                                                    <i class="fas fa-copy mr-2"></i> Copy Title
                                                </a>
                                                <a href="#"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                   onclick="event.preventDefault(); copyToClipboard('{{ $event->location }}')">
                                                    <i class="fas fa-map-marker-alt mr-2"></i> Copy Location
                                                </a>
                                                @if($event->event_date)
                                                <a href="#"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                   onclick="event.preventDefault(); copyToClipboard('{{ $event->event_date->format('Y-m-d H:i') }}')">
                                                    <i class="fas fa-calendar-alt mr-2"></i> Copy Date
                                                </a>
                                                @endif
                                                <div class="border-t mt-1 pt-1">
                                                    <a href="#"
                                                       class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                                                       onclick="event.preventDefault(); document.getElementById('delete-form-{{ $event->id }}').submit()">
                                                        <i class="fas fa-trash mr-2"></i> Delete Event
                                                    </a>
                                                    <form id="delete-form-{{ $event->id }}"
                                                          action="{{ route('franchisingAdmin.events.destroy', $event) }}"
                                                          method="POST"
                                                          class="hidden">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $events->appends(request()->query())->links() }}
        </div>
    @else
        <!-- Empty State -->
        <div class="text-center py-12">
            <div class="mx-auto w-24 h-24 bg-gradient-to-br from-green-100 to-blue-100 rounded-full flex items-center justify-center mb-6">
                <i class="fas fa-calendar-alt text-green-600 text-3xl"></i>
            </div>
            <h3 class="text-xl font-medium text-gray-900 mb-2">No Events Found</h3>
            <p class="text-gray-500 mb-6">
                @if(request()->hasAny(['search', 'status']))
                    Try adjusting your search or filter criteria
                @else
                    Get started by creating your first event
                @endif
            </p>
            <div class="flex flex-col sm:flex-row justify-center space-y-3 sm:space-y-0 sm:space-x-3">
                <a href="{{ route('franchisingAdmin.events.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                    <i class="fas fa-plus-circle mr-2"></i> Create Event
                </a>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('franchisingAdmin.events.index') }}" class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg">
                        <i class="fas fa-times mr-2"></i> Clear Filters
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>

<!-- Cancel Event Modal -->
<div id="cancelModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
        <div class="p-6 border-b">
            <h3 class="text-lg font-bold text-gray-800">Cancel Event</h3>
        </div>
        <form id="cancelForm" method="POST">
            @csrf
            <div class="p-6">
                <p class="text-gray-600 mb-4">Please provide a reason for cancelling this event:</p>
                <textarea name="cancellation_reason"
                          id="cancellationReason"
                          rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                          placeholder="Enter cancellation reason..."
                          required></textarea>
            </div>
            <div class="p-6 border-t flex justify-end space-x-3">
                <button type="button" onclick="hideCancelModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                    Keep Event
                </button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    Cancel Event
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-hidden">
        <div class="p-6 border-b flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-800" id="quickViewTitle"></h3>
            <button type="button" onclick="hideQuickView()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[70vh]" id="quickViewContent">
            <!-- Content will be loaded here via AJAX -->
        </div>
        <div class="p-6 border-t flex justify-end space-x-3">
            <button type="button" onclick="hideQuickView()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                Close
            </button>
            <a href="#" id="quickViewEditLink" class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700">
                <i class="fas fa-edit mr-2"></i> Edit Event
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Search functionality
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Status filter
document.getElementById('statusFilter')?.addEventListener('change', function() {
    const status = this.value;
    const rows = document.querySelectorAll('tbody tr');

    if (status === 'all') {
        rows.forEach(row => row.style.display = '');
        return;
    }

    if (status === 'upcoming') {
        // Filter for upcoming events (date in future)
        const today = new Date();
        rows.forEach(row => {
            // This is a simplified version - you might want to store the date as data attribute
            row.style.display = '';
        });
        return;
    }

    if (status === 'past') {
        // Filter for past events (date in past)
        const today = new Date();
        rows.forEach(row => {
            // This is a simplified version - you might want to store the date as data attribute
            row.style.display = '';
        });
        return;
    }

    // Filter by status
    rows.forEach(row => {
        const statusElement = row.querySelector('[class*="bg-"]');
        if (statusElement) {
            const statusText = statusElement.textContent.toLowerCase();
            row.style.display = statusText.includes(status) ? '' : 'none';
        }
    });
});

// Cancel modal
let currentCancelEventId = null;

function showCancelModal(eventId) {
    currentCancelEventId = eventId;
    document.getElementById('cancelForm').action = `/franchising/events/${eventId}/cancel`;
    document.getElementById('cancellationReason').value = '';
    document.getElementById('cancelModal').classList.remove('hidden');
    document.getElementById('cancelModal').classList.add('flex');
}

function hideCancelModal() {
    document.getElementById('cancelModal').classList.remove('flex');
    document.getElementById('cancelModal').classList.add('hidden');
    currentCancelEventId = null;
}

// Quick view modal
async function showQuickView(eventId) {
    try {
        const response = await fetch(`/franchising/events/${eventId}/quick-view`);
        const data = await response.json();

        document.getElementById('quickViewTitle').textContent = data.title;
        document.getElementById('quickViewContent').innerHTML = `
            <div class="space-y-4">
                ${data.image ? `
                <div>
                    <img src="{{ asset('storage/') }}/${data.image}"
                         alt="${data.title}"
                         class="w-full h-48 object-cover rounded-lg">
                </div>
                ` : ''}

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Event Details</h4>
                        <dl class="space-y-2">
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Date:</dt>
                                <dd class="text-gray-900">${new Date(data.event_date).toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Time:</dt>
                                <dd class="text-gray-900">${new Date(data.event_date).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Location:</dt>
                                <dd class="text-gray-900">${data.location || 'Online'}</dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Status:</dt>
                                <dd><span class="px-2 py-1 text-xs font-semibold rounded-full ${data.status === 'published' ? 'bg-green-100 text-green-800' : data.status === 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'}">${data.status.charAt(0).toUpperCase() + data.status.slice(1)}</span></dd>
                            </div>
                        </dl>
                    </div>

                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Attendance</h4>
                        <dl class="space-y-2">
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Max Attendees:</dt>
                                <dd class="text-gray-900">${data.max_attendees || 'Unlimited'}</dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Created By:</dt>
                                <dd class="text-gray-900">${data.creator?.name || 'Unknown'}</dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Created:</dt>
                                <dd class="text-gray-900">${new Date(data.created_at).toLocaleDateString()}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div>
                    <h4 class="font-medium text-gray-900 mb-2">Description</h4>
                    <div class="prose max-w-none">
                        <p class="text-gray-700 whitespace-pre-line">${data.description}</p>
                    </div>
                </div>
            </div>
        `;

        // Update edit link
        document.getElementById('quickViewEditLink').href = `/franchising/events/${eventId}/edit`;

        // Show modal
        document.getElementById('quickViewModal').classList.remove('hidden');
        document.getElementById('quickViewModal').classList.add('flex');
    } catch (error) {
        console.error('Error loading event details:', error);
        alert('Failed to load event details.');
    }
}

function hideQuickView() {
    document.getElementById('quickViewModal').classList.remove('flex');
    document.getElementById('quickViewModal').classList.add('hidden');
}

// Toggle dropdown
function toggleDropdown(eventId) {
    const dropdown = document.getElementById(`dropdown-${eventId}`);
    dropdown.classList.toggle('hidden');

    // Close other dropdowns
    document.querySelectorAll('[id^="dropdown-"]').forEach(drop => {
        if (drop.id !== `dropdown-${eventId}`) {
            drop.classList.add('hidden');
        }
    });
}

// Row click for quick view
document.querySelectorAll('tbody tr').forEach(row => {
    row.addEventListener('click', function(e) {
        // Don't trigger if clicking on buttons or links
        if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON' || e.target.closest('a') || e.target.closest('button')) {
            return;
        }

        const eventId = this.querySelector('.content-checkbox')?.value ||
                       this.dataset.eventId ||
                       this.querySelector('a[href*="/events/"]')?.href?.match(/\/events\/(\d+)/)?.[1];

        if (eventId) {
            showQuickView(eventId);
        }
    });
});

// Close modals when clicking outside
document.querySelectorAll('.fixed').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            if (this.id === 'cancelModal') hideCancelModal();
            if (this.id === 'quickViewModal') hideQuickView();
        }
    });
});

// Close dropdowns when clicking elsewhere
document.addEventListener('click', function(e) {
    if (!e.target.closest('.relative.inline-block')) {
        document.querySelectorAll('[id^="dropdown-"]').forEach(drop => {
            drop.classList.add('hidden');
        });
    }
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideCancelModal();
        hideQuickView();
    }

    // Ctrl/Cmd + F for search
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        document.getElementById('searchInput')?.focus();
    }
});

// Initialize tooltips
document.querySelectorAll('[title]').forEach(element => {
    element.addEventListener('mouseenter', function() {
        const tooltip = document.createElement('div');
        tooltip.className = 'fixed z-50 px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 transition-opacity duration-200';
        tooltip.textContent = this.title;
        document.body.appendChild(tooltip);

        const rect = this.getBoundingClientRect();
        tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
        tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';

        this._tooltip = tooltip;

        // Fade in
        setTimeout(() => tooltip.classList.replace('opacity-0', 'opacity-100'), 10);
    });

    element.addEventListener('mouseleave', function() {
        if (this._tooltip) {
            this._tooltip.classList.replace('opacity-100', 'opacity-0');
            setTimeout(() => {
                if (this._tooltip) {
                    this._tooltip.remove();
                    this._tooltip = null;
                }
            }, 200);
        }
    });
});
</script>
@endpush
@endsection
