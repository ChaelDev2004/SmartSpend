@extends('layouts.franchising-admin')

@section('title', 'Content Management')
@section('icon', 'file-alt')
@section('subtitle', 'Create, edit, delete, and publish content & ads')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <span class="text-sm font-medium text-gray-500">Content Management</span>
    </li>
@endsection

@section('header-actions')
    <div class="flex space-x-2">
        <a href="{{ route('franchisingAdmin.content.create') }}" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-all">
            <i class="fas fa-plus mr-2"></i>
            Create Content / Ad
        </a>
        <a href="{{ route('franchisingAdmin.pending') }}" class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-all">
            <i class="fas fa-clock mr-2"></i>
            Pending Approvals
            @if(($pendingCount ?? 0) > 0)
                <span class="ml-2 bg-white text-yellow-600 text-xs font-bold px-2 py-1 rounded-full">
                    {{ $pendingCount }}
                </span>
            @endif
        </a>
    </div>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <!-- Header -->
    <div class="px-6 py-4 border-b">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Content Management</h2>
                <p class="text-gray-600 mt-1">Create, edit, delete, and publish content &amp; ads</p>
            </div>
            <div class="mt-3 md:mt-0">
                <div class="flex items-center space-x-3">
                    <form method="GET" action="{{ route('franchisingAdmin.content.index') }}" class="relative">
                        <input type="text"
                               id="searchInput"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search content..."
                               class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent w-full md:w-64">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </form>
                    <div class="relative">
                        <button type="button"
                                id="filterDropdownButton"
                                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                            <i class="fas fa-filter mr-2"></i>
                            Filter
                            @if(request('status'))
                                <span class="ml-2 bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">
                                    {{ ucfirst(request('status')) }}
                                </span>
                            @endif
                        </button>
                        <div id="filterDropdown"
                             class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg z-50 border border-gray-200">
                            <div class="p-2">
                                <a href="{{ route('franchisingAdmin.content.index') }}"
                                   class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded {{ !request('status') ? 'bg-green-50 text-green-700' : '' }}">
                                    <i class="fas fa-layer-group mr-2"></i> All Content
                                </a>
                                <a href="{{ route('franchisingAdmin.content.index', ['status' => 'pending']) }}"
                                   class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded {{ request('status') == 'pending' ? 'bg-yellow-50 text-yellow-700' : '' }}">
                                    <i class="fas fa-clock mr-2"></i> Pending
                                </a>
                                <a href="{{ route('franchisingAdmin.content.index', ['status' => 'approved']) }}"
                                   class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded {{ request('status') == 'approved' ? 'bg-green-50 text-green-700' : '' }}">
                                    <i class="fas fa-check-circle mr-2"></i> Approved
                                </a>
                                <a href="{{ route('franchisingAdmin.content.index', ['status' => 'rejected']) }}"
                                   class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded {{ request('status') == 'rejected' ? 'bg-red-50 text-red-700' : '' }}">
                                    <i class="fas fa-times-circle mr-2"></i> Rejected
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($contents->count() > 0)
        <!-- Content Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Content
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Author
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Type
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Submitted
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Engagement
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Status
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($contents as $content)
                        <tr class="hover:bg-gray-50 transition-colors">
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
                                            <a href="{{ route('franchising.content.show', $content) }}"
                                               class="hover:text-green-700">
                                                {{ Str::limit($content->title, 50) }}
                                            </a>
                                        </div>
                                        <div class="text-sm text-gray-500 mt-1">
                                            {{ Str::limit($content->description, 70) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-8 w-8 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center mr-2">
                                        <span class="text-sm font-medium text-blue-600">
                                            {{ substr($content->user->name ?? 'U', 0, 1) }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ $content->user->name ?? 'Unknown' }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ $content->user->email ?? 'N/A' }}
                                        </div>
                                    </div>
                                </div>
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
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-600">
                                        <i class="fas fa-heart text-[10px]"></i>{{ $content->likes_count ?? 0 }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-600">
                                        <i class="fas fa-comment text-[10px]"></i>{{ $content->comments_count ?? 0 }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $statusConfig = [
                                        'pending' => ['color' => 'bg-yellow-100 text-yellow-800', 'icon' => 'fa-clock'],
                                        'approved' => ['color' => 'bg-green-100 text-green-800', 'icon' => 'fa-check-circle'],
                                        'rejected' => ['color' => 'bg-red-100 text-red-800', 'icon' => 'fa-times-circle'],
                                    ];
                                    $config = $statusConfig[$content->status] ?? ['color' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-question-circle'];
                                @endphp
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $config['color'] }}">
                                    <i class="fas {{ $config['icon'] }} mr-1"></i>
                                    {{ ucfirst($content->status) }}
                                </span>
                                @if($content->approved_at && $content->status == 'approved')
                                    <div class="text-xs text-gray-500 mt-1">
                                        Approved: {{ \Illuminate\Support\Carbon::parse($content->approved_at)->format('M d') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <!-- View Button -->
                                    <a href="{{ route('franchising.content.show', $content) }}"
                                       class="text-blue-600 hover:text-blue-900 p-1 rounded hover:bg-blue-50"
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- Approve Button (for pending content) -->
                                    @if($content->status === 'pending')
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
                                    @endif

                                    <!-- Reject Button (for pending content) -->
                                    @if($content->status === 'pending')
                                        <button type="button"
                                                onclick="showRejectModal({{ $content->id }})"
                                                class="text-red-600 hover:text-red-900 p-1 rounded hover:bg-red-50"
                                                title="Reject">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    @endif

                                    <!-- Edit Button -->
                                    <a href="{{ route('franchisingAdmin.content.edit', $content) }}"
                                       class="text-yellow-600 hover:text-yellow-900 p-1 rounded hover:bg-yellow-50"
                                       title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>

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
                                                <a href="{{ route('franchisingAdmin.content.edit', $content) }}"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                    <i class="fas fa-edit mr-2"></i> Edit Content / Ad
                                                </a>
                                                <a href="#"
                                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                   onclick="event.preventDefault(); copyToClipboard('{{ $content->title }}')">
                                                    <i class="fas fa-copy mr-2"></i> Copy Title
                                                </a>
                                                @if($content->status === 'approved')
                                                    <a href="#"
                                                       class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                                                       onclick="event.preventDefault(); document.getElementById('mark-pending-{{ $content->id }}').submit()">
                                                        <i class="fas fa-clock mr-2"></i> Mark as Pending
                                                    </a>
                                                    <form id="mark-pending-{{ $content->id }}"
                                                          action=""
                                                          method="POST"
                                                          class="hidden">
                                                        @csrf
                                                        <input type="hidden" name="rejection_reason" value="Marked as pending for review">
                                                    </form>
                                                @endif
                                                <div class="border-t mt-1 pt-1">
                                                    <a href="#"
                                                       class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                                                       onclick="event.preventDefault(); if(confirm('Delete this content?')) { document.getElementById('delete-form-{{ $content->id }}').submit(); }">
                                                        <i class="fas fa-trash mr-2"></i> Delete Content
                                                    </a>
                                                    <form id="delete-form-{{ $content->id }}"
                                                          action="{{ route('franchisingAdmin.content.destroy', $content) }}"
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
            {{ $contents->appends(request()->query())->links() }}
        </div>
    @else
        <!-- Empty State -->
        <div class="text-center py-12">
            <div class="mx-auto w-24 h-24 bg-gradient-to-br from-green-100 to-blue-100 rounded-full flex items-center justify-center mb-6">
                <i class="fas fa-file-alt text-green-600 text-3xl"></i>
            </div>
            <h3 class="text-xl font-medium text-gray-900 mb-2">No Content Found</h3>
            <p class="text-gray-500 mb-6">
                @if(request()->hasAny(['search', 'status']))
                    Try adjusting your search or filter criteria
                @else
                    There are no content submissions to review at this time
                @endif
            </p>
            <div class="flex flex-col sm:flex-row justify-center space-y-3 sm:space-y-0 sm:space-x-3">
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('franchisingAdmin.content.index') }}" class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg">
                        <i class="fas fa-times mr-2"></i> Clear Filters
                    </a>
                @endif
                <a href="{{ route('franchisingAdmin.content.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                    <i class="fas fa-plus mr-2"></i> Create Content / Ad
                </a>
            </div>
        </div>
    @endif
</div>

<!-- Reject Modal -->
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

// Filter dropdown
document.getElementById('filterDropdownButton')?.addEventListener('click', function(e) {
    e.stopPropagation();
    const dropdown = document.getElementById('filterDropdown');
    dropdown.classList.toggle('hidden');
});

// Close filter dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('#filterDropdownButton') && !e.target.closest('#filterDropdown')) {
        document.getElementById('filterDropdown')?.classList.add('hidden');
    }
});

// Reject modal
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

// Close modals when clicking outside
document.querySelectorAll('.fixed').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            if (this.id === 'rejectModal') hideRejectModal();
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

// Confirm delete
document.querySelectorAll('form[onsubmit*="confirm"]').forEach(form => {
    const originalOnsubmit = form.onsubmit;
    form.onsubmit = function(e) {
        const message = this.getAttribute('data-confirm') || 'Are you sure?';
        if (!confirm(message)) {
            e.preventDefault();
            return false;
        }
        return originalOnsubmit ? originalOnsubmit.call(this, e) : true;
    };
});
</script>
@endpush
@endsection
