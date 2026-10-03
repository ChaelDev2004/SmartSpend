@extends('layouts.franchising-admin')

@section('title', 'Pending Content Approval')
@section('icon', 'clock')
@section('subtitle', 'Review and approve pending content submissions')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <a href="{{ route('franchisingAdmin.content.index') }}" class="text-sm font-medium text-gray-700 hover:text-green-600">
            Content Management
        </a>
    </li>
    <li aria-current="page">
        <div class="flex items-center">
            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Pending Approval</span>
        </div>
    </li>
@endsection

@section('header-actions')
    <div class="flex space-x-2">
        @if($pendingCount > 0)
            <form action="{{ route('franchising.content.bulk.approve') }}" method="POST" id="bulkApproveForm" class="inline">
                @csrf
                <input type="hidden" name="content_ids" id="bulkApproveIds">
                <button type="button" onclick="bulkApprove()" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-all">
                    <i class="fas fa-check-circle mr-2"></i>
                    Approve All Selected
                </button>
            </form>
            <button type="button" onclick="showBulkRejectModal()" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-all">
                <i class="fas fa-times-circle mr-2"></i>
                Reject Selected
            </button>
        @endif
        <a href="{{ route('franchisingAdmin.content.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-all">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to All Content
        </a>
    </div>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Pending Content for Approval</h2>
                <p class="text-gray-600 mt-1">{{ $pendingCount }} items awaiting review</p>
            </div>
            <div class="mt-3 md:mt-0">
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <input type="text"
                               id="searchInput"
                               placeholder="Search pending content..."
                               class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent w-full md:w-64">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                    <select id="filterType" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        <option value="all">All Types</option>
                        <option value="article">Articles</option>
                        <option value="advertisement">Advertisements</option>
                        <option value="notice">Notices</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    @if($contents->count() > 0)
        <!-- Bulk Actions Bar -->
        <div id="bulkActionsBar" class="hidden px-6 py-3 bg-green-50 border-b border-green-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input type="checkbox" id="selectAllCheckbox" class="w-4 h-4 text-green-600 border-gray-300 rounded focus:ring-green-500">
                    <label for="selectAllCheckbox" class="ml-2 text-sm text-gray-700">
                        <span id="selectedCount">0</span> items selected
                    </label>
                </div>
                <div class="flex space-x-2">
                    <button type="button" onclick="bulkApprove()" class="px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700">
                        Approve Selected
                    </button>
                    <button type="button" onclick="showBulkRejectModal()" class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                        Reject Selected
                    </button>
                </div>
            </div>
        </div>

        <!-- Content Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <input type="checkbox" id="headerCheckbox" class="w-4 h-4 text-green-600 border-gray-300 rounded focus:ring-green-500">
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Content
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Submitted By
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Type
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Date
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($contents as $content)
                        <tr class="hover:bg-gray-50 transition-colors" data-content-id="{{ $content->id }}" data-type="{{ $content->type }}">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input type="checkbox"
                                       class="content-checkbox w-4 h-4 text-green-600 border-gray-300 rounded focus:ring-green-500"
                                       value="{{ $content->id }}">
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    @if($content->image)
                                        <div class="flex-shrink-0 h-10 w-10 mr-3">
                                            <img class="h-10 w-10 rounded-lg object-cover"
                                                 src="{{ asset('storage/' . $content->image) }}"
                                                 alt="{{ $content->title }}">
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-medium text-gray-900">
                                            {{ Str::limit($content->title, 50) }}
                                        </div>
                                        <div class="text-sm text-gray-500 mt-1">
                                            {{ Str::limit($content->description, 70) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $content->user->name ?? 'Unknown' }}</div>
                                <div class="text-sm text-gray-500">{{ $content->user->email ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                    {{ $content->type == 'article' ? 'bg-blue-100 text-blue-800' :
                                       ($content->type == 'advertisement' ? 'bg-purple-100 text-purple-800' :
                                       'bg-yellow-100 text-yellow-800') }}">
                                    {{ ucfirst($content->type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $content->created_at->format('M d, Y') }}<br>
                                <span class="text-gray-400">{{ $content->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <!-- View Button -->
                                    <button type="button"
                                            onclick="showContentModal({{ $content->id }})"
                                            class="text-blue-600 hover:text-blue-900 p-1 rounded hover:bg-blue-50"
                                            title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>

                                    <!-- Approve Button -->
                                    <form action="{{ route('franchising.content.approve', $content) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Approve this content?')">
                                        @csrf
                                        <button type="submit"
                                                class="text-green-600 hover:text-green-900 p-1 rounded hover:bg-green-50"
                                                title="Approve">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>

                                    <!-- Reject Button -->
                                    <button type="button"
                                            onclick="showRejectModal({{ $content->id }})"
                                            class="text-red-600 hover:text-red-900 p-1 rounded hover:bg-red-50"
                                            title="Reject">
                                        <i class="fas fa-times"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <form action="{{ route('franchisingAdmin.content.destroy', $content) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Delete this content/ad permanently?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="text-rose-600 hover:text-rose-900 p-1 rounded hover:bg-rose-50"
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>

                                    <!-- Quick Actions Dropdown -->
                                    <div class="relative inline-block">
                                        <button type="button"
                                                onclick="toggleDropdown({{ $content->id }})"
                                                class="text-gray-400 hover:text-gray-600 p-1 rounded hover:bg-gray-100">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <div id="dropdown-{{ $content->id }}"
                                             class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10 border border-gray-200">
                                            <div class="py-1">
                                                <a href="#"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                   onclick="event.preventDefault(); copyToClipboard('{{ $content->title }}')">
                                                    <i class="fas fa-copy mr-2"></i> Copy Title
                                                </a>
                                                <a href="#"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                   onclick="event.preventDefault(); document.getElementById('view-form-{{ $content->id }}').submit()">
                                                    <i class="fas fa-external-link-alt mr-2"></i> View Full Page
                                                </a>
                                                <form id="view-form-{{ $content->id }}"
                                                      action="{{ route('franchising.content.show', $content) }}"
                                                      method="GET"
                                                      class="hidden">
                                                </form>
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
            {{ $contents->links() }}
        </div>
    @else
        <!-- Empty State -->
        <div class="text-center py-12">
            <div class="mx-auto w-24 h-24 bg-green-100 rounded-full flex items-center justify-center mb-6">
                <i class="fas fa-check-circle text-green-600 text-3xl"></i>
            </div>
            <h3 class="text-xl font-medium text-gray-900 mb-2">No Pending Content</h3>
            <p class="text-gray-500 mb-6">All content has been reviewed and approved.</p>
            <div class="flex justify-center space-x-3">
                <a href="{{ route('franchisingAdmin.content.index') }}" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                    <i class="fas fa-list mr-2"></i> View All Content
                </a>
                <a href="{{ route('franchisingAdmin.dashboard') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg">
                    <i class="fas fa-tachometer-alt mr-2"></i> Go to Dashboard
                </a>
            </div>
        </div>
    @endif
</div>

<!-- Content View Modal -->
<div id="contentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <div class="p-6 border-b flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-800" id="modalTitle"></h3>
            <button type="button" onclick="hideContentModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[70vh]" id="modalContent">
            <!-- Content will be loaded here via AJAX -->
        </div>
        <div class="p-6 border-t flex justify-end space-x-3">
            <button type="button" onclick="hideContentModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                Close
            </button>
            <form id="modalApproveForm" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    Approve Content
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Single Reject Modal -->
<div id="rejectModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
        <div class="p-6 border-b">
            <h3 class="text-lg font-bold text-gray-800">Reject Content</h3>
        </div>
        <form id="rejectForm" method="POST">
            @csrf
            <div class="p-6">
                <p class="text-gray-600 mb-4">Please provide a reason for rejecting this content:</p>
                <textarea name="rejection_reason"
                          id="rejectionReason"
                          rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                          placeholder="Enter rejection reason..."
                          required></textarea>
            </div>
            <div class="p-6 border-t flex justify-end space-x-3">
                <button type="button" onclick="hideRejectModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    Reject Content
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Reject Modal -->
<div id="bulkRejectModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
        <div class="p-6 border-b">
            <h3 class="text-lg font-bold text-gray-800">Reject Selected Content</h3>
        </div>
        <form action="" method="POST" id="bulkRejectForm">
            @csrf
            <input type="hidden" name="content_ids" id="bulkRejectIds">
            <div class="p-6">
                <p class="text-gray-600 mb-2"><span id="rejectCount">0</span> items will be rejected.</p>
                <p class="text-gray-600 mb-4">Please provide a reason for rejecting these items:</p>
                <textarea name="rejection_reason"
                          rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                          placeholder="Enter rejection reason..."
                          required></textarea>
            </div>
            <div class="p-6 border-t flex justify-end space-x-3">
                <button type="button" onclick="hideBulkRejectModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    Reject Selected
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Bulk selection
let selectedContentIds = [];

function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.content-checkbox:checked');
    selectedContentIds = Array.from(checkboxes).map(cb => cb.value);

    // Update selected count
    document.getElementById('selectedCount').textContent = selectedContentIds.length;

    // Show/hide bulk actions bar
    const bulkActionsBar = document.getElementById('bulkActionsBar');
    if (selectedContentIds.length > 0) {
        bulkActionsBar.classList.remove('hidden');
    } else {
        bulkActionsBar.classList.add('hidden');
    }

    // Update hidden inputs
    document.getElementById('bulkApproveIds').value = JSON.stringify(selectedContentIds);
    document.getElementById('bulkRejectIds').value = JSON.stringify(selectedContentIds);
}

// Select all functionality
document.getElementById('headerCheckbox')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.content-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
    updateBulkActions();
});

document.getElementById('selectAllCheckbox')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.content-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
    updateBulkActions();
});

// Individual checkbox changes
document.querySelectorAll('.content-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkActions);
});

// Bulk approve
function bulkApprove() {
    if (selectedContentIds.length === 0) {
        alert('Please select at least one item to approve.');
        return;
    }

    if (confirm(`Approve ${selectedContentIds.length} selected item(s)?`)) {
        document.getElementById('bulkApproveForm').submit();
    }
}

// Bulk reject
function showBulkRejectModal() {
    if (selectedContentIds.length === 0) {
        alert('Please select at least one item to reject.');
        return;
    }

    document.getElementById('rejectCount').textContent = selectedContentIds.length;
    document.getElementById('bulkRejectModal').classList.remove('hidden');
    document.getElementById('bulkRejectModal').classList.add('flex');
}

function hideBulkRejectModal() {
    document.getElementById('bulkRejectModal').classList.remove('flex');
    document.getElementById('bulkRejectModal').classList.add('hidden');
}

// Single content modal
async function showContentModal(contentId) {
    try {
        const response = await fetch(`/franchising/content/${contentId}/preview`);
        const data = await response.json();

        document.getElementById('modalTitle').textContent = data.title;
        document.getElementById('modalContent').innerHTML = `
            <div class="space-y-4">
                ${data.image ? `
                <div>
                    <img src="{{ asset('storage/') }}/${data.image}"
                         alt="${data.title}"
                         class="w-full h-64 object-cover rounded-lg">
                </div>
                ` : ''}

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Content Details</h4>
                        <dl class="space-y-2">
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Type:</dt>
                                <dd class="text-gray-900">${data.type}</dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Status:</dt>
                                <dd><span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span></dd>
                            </div>
                            <div class="flex">
                                <dt class="w-32 text-gray-500">Submitted:</dt>
                                <dd class="text-gray-900">${new Date(data.created_at).toLocaleDateString()}</dd>
                            </div>
                        </dl>
                    </div>

                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Submitted By</h4>
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center mr-3">
                                <span class="font-medium">${data.user?.name?.charAt(0) || 'U'}</span>
                            </div>
                            <div>
                                <div class="font-medium">${data.user?.name || 'Unknown'}</div>
                                <div class="text-sm text-gray-500">${data.user?.email || 'N/A'}</div>
                            </div>
                        </div>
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

        // Update approve form action
        document.getElementById('modalApproveForm').action = `/franchising/content/${contentId}/approve`;

        // Show modal
        document.getElementById('contentModal').classList.remove('hidden');
        document.getElementById('contentModal').classList.add('flex');
    } catch (error) {
        console.error('Error loading content:', error);
        alert('Failed to load content details.');
    }
}

function hideContentModal() {
    document.getElementById('contentModal').classList.remove('flex');
    document.getElementById('contentModal').classList.add('hidden');
}

// Single reject modal
let currentRejectContentId = null;

function showRejectModal(contentId) {
    currentRejectContentId = contentId;
    document.getElementById('rejectForm').action = `/franchising/content/${contentId}/reject`;
    document.getElementById('rejectionReason').value = '';
    document.getElementById('rejectModal').classList.remove('hidden');
    document.getElementById('rejectModal').classList.add('flex');
}

function hideRejectModal() {
    document.getElementById('rejectModal').classList.remove('flex');
    document.getElementById('rejectModal').classList.add('hidden');
    currentRejectContentId = null;
}

// Toggle dropdown
function toggleDropdown(contentId) {
    const dropdown = document.getElementById(`dropdown-${contentId}`);
    dropdown.classList.toggle('hidden');

    // Close other dropdowns
    document.querySelectorAll('[id^="dropdown-"]').forEach(drop => {
        if (drop.id !== `dropdown-${contentId}`) {
            drop.classList.add('hidden');
        }
    });
}

// Search and filter
document.getElementById('searchInput')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

document.getElementById('filterType')?.addEventListener('change', function() {
    const filterType = this.value;
    const rows = document.querySelectorAll('tbody tr');

    rows.forEach(row => {
        if (filterType === 'all') {
            row.style.display = '';
        } else {
            const type = row.dataset.type;
            row.style.display = type === filterType ? '' : 'none';
        }
    });
});

// Close modals when clicking outside
document.querySelectorAll('.fixed').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            if (this.id === 'contentModal') hideContentModal();
            if (this.id === 'rejectModal') hideRejectModal();
            if (this.id === 'bulkRejectModal') hideBulkRejectModal();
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
</script>
@endpush
@endsection
