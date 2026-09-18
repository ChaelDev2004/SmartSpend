@extends('layouts.franchising-admin')

@section('title', 'Franchising Dashboard')
@section('icon', 'tachometer-alt')
@section('subtitle', 'Overview of your franchising operations')

@section('header-actions')
    <div class="flex space-x-2">
        <a href="{{ route('franchisingAdmin.content.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-all">
            <i class="fas fa-plus mr-2"></i>
            Create Content / Ad
        </a>
        <a href="{{ route('franchisingAdmin.pending') }}" class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-all">
            <i class="fas fa-clock mr-2"></i>
            Pending Approvals
            @if(($pendingContent ?? 0) > 0)
                <span class="ml-2 bg-white text-yellow-600 text-xs font-bold px-2 py-1 rounded-full">
                    {{ $pendingContent }}
                </span>
            @endif
        </a>
        <a href="{{ route('franchisingAdmin.events.create') }}" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-all">
            <i class="fas fa-calendar-plus mr-2"></i>
            Create Event
        </a>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Stats Cards -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-file-alt text-green-600 text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Pending Content</p>
                <p class="text-2xl font-bold text-gray-800">{{ $pendingContent ?? 0 }}</p>
            </div>
        </div>
        <div class="mt-4">
            <a href="{{ route('franchisingAdmin.pending') }}" class="text-green-600 hover:text-green-700 text-sm font-medium">
                Review Now →
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-calendar-alt text-blue-600 text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Events</p>
                <p class="text-2xl font-bold text-gray-800">{{ $totalEvents ?? 0 }}</p>
            </div>
        </div>
        <div class="mt-4">
            <a href="{{ route('franchisingAdmin.events.index') }}" class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                View All →
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-lg">
                <i class="fas fa-check-circle text-purple-600 text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Approved Content</p>
                <p class="text-2xl font-bold text-gray-800">{{ $approvedContent ?? 0 }}</p>
            </div>
        </div>
        <div class="mt-4">
            <a href="{{ route('franchisingAdmin.content.index') }}" class="text-purple-600 hover:text-purple-700 text-sm font-medium">
                View All →
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-chart-line text-yellow-600 text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Activity Today</p>
                <p class="text-2xl font-bold text-gray-800">
                    {{ ($weeklyActivity[now()->format('Y-m-d')]['content'] ?? 0) + ($weeklyActivity[now()->format('Y-m-d')]['events'] ?? 0) }}
                </p>
            </div>
        </div>
        <div class="mt-4">
            <a href="" class="text-yellow-600 hover:text-yellow-700 text-sm font-medium">
                View Reports →
            </a>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Weekly Activity Chart -->
    <div class="bg-white rounded-xl shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-bold text-gray-800">Weekly Activity</h3>
            <span class="text-sm text-gray-500">Last 7 days</span>
        </div>
        <div class="h-64">
            <canvas id="weeklyActivityChart"></canvas>
        </div>
    </div>

    <!-- Content Status Chart -->
    <div class="bg-white rounded-xl shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-bold text-gray-800">Content Status</h3>
            <span class="text-sm text-gray-500">Distribution</span>
        </div>
        <div class="h-64">
            <canvas id="contentStatusChart"></canvas>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Pending Content -->
    <div class="bg-white rounded-xl shadow-md">
        <div class="p-6 border-b">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800">Recent Pending Content</h3>
                <a href="{{ route('franchisingAdmin.pending') }}" class="text-green-600 hover:text-green-700 text-sm font-medium">
                    View All →
                </a>
            </div>
        </div>
        <div class="p-6">
            @if($recentPendingContent && $recentPendingContent->count() > 0)
                <div class="space-y-4">
                    @foreach($recentPendingContent as $content)
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div>
                                <p class="font-medium text-gray-800">{{ Str::limit($content->title, 40) }}</p>
                                <p class="text-sm text-gray-500 mt-1">
                                    <i class="fas fa-user mr-1"></i> {{ $content->user->name ?? 'Unknown' }}
                                    <span class="mx-2">•</span>
                                    <i class="fas fa-clock mr-1"></i> {{ $content->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex space-x-2">
                                <form action="{{ route('franchising.content.approve', $content) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="p-2 bg-green-100 text-green-600 rounded-lg hover:bg-green-200" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <button onclick="showRejectModal({{ $content->id }})" class="p-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200" title="Reject">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8">
                    <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                    <p class="text-gray-500">No pending content at the moment</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Recent Events -->
    <div class="bg-white rounded-xl shadow-md">
        <div class="p-6 border-b">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800">Recent Events</h3>
                <a href="{{ route('franchisingAdmin.events.index') }}" class="text-green-600 hover:text-green-700 text-sm font-medium">
                    View All →
                </a>
            </div>
        </div>
        <div class="p-6">
            @if($recentEvents && $recentEvents->count() > 0)
                <div class="space-y-4">
                    @foreach($recentEvents as $event)
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium text-gray-800">{{ Str::limit($event->title, 40) }}</p>
                                    <div class="flex items-center mt-2 text-sm text-gray-500">
                                        <i class="fas fa-calendar mr-1"></i>
                                        @if($event->event_date)
                                            {{ \Carbon\Carbon::parse($event->event_date)->format('M d, Y') }}
                                        @else
                                            Date not set
                                        @endif
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                        {{ $event->location ?? 'Location not set' }}
                                    </div>
                                </div>
                                <span class="status-badge status-{{ $event->status }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </div>
                            @if($event->status === 'draft')
                                <div class="mt-3 flex justify-end space-x-2">
                                    <form action="{{ route('franchisingAdmin.events.approve', $event) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 bg-green-100 text-green-700 text-sm rounded hover:bg-green-200">
                                            Approve & Publish
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8">
                    <i class="fas fa-calendar-alt text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500">No events created yet</p>
                    <a href="{{ route('franchisingAdmin.events.create') }}" class="inline-block mt-3 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Create First Event
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Reject Modal (hidden by default) -->
<div id="rejectModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
        <div class="p-6 border-b">
            <h3 class="text-lg font-bold text-gray-800">Reject Content</h3>
        </div>
        <form id="rejectForm" method="POST">
            @csrf
            <div class="p-6">
                <p class="text-gray-600 mb-4">Please provide a reason for rejecting this content:</p>
                <textarea name="rejection_reason" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                          placeholder="Enter rejection reason..." required></textarea>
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
// Initialize charts
document.addEventListener('DOMContentLoaded', function() {
    // Weekly Activity Chart
    const weeklyActivityCtx = document.getElementById('weeklyActivityChart');
    if (weeklyActivityCtx && window.weeklyActivityData) {
        new Chart(weeklyActivityCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(window.weeklyActivityData),
                datasets: [
                    {
                        label: 'Content Created',
                        data: Object.values(window.weeklyActivityData).map(d => d.content),
                        backgroundColor: 'rgba(16, 185, 129, 0.6)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Events Created',
                        data: Object.values(window.weeklyActivityData).map(d => d.events),
                        backgroundColor: 'rgba(59, 130, 246, 0.6)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // Content Status Chart
    const contentStatusCtx = document.getElementById('contentStatusChart');
    if (contentStatusCtx) {
        new Chart(contentStatusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Rejected'],
                datasets: [{
                    data: [
                        {{ $pendingContent ?? 0 }},
                        {{ $approvedContent ?? 0 }},
                        {{ $rejectedContent ?? 0 }}
                    ],
                    backgroundColor: [
                        'rgba(245, 158, 11, 0.6)',
                        'rgba(16, 185, 129, 0.6)',
                        'rgba(239, 68, 68, 0.6)'
                    ],
                    borderColor: [
                        'rgba(245, 158, 11, 1)',
                        'rgba(16, 185, 129, 1)',
                        'rgba(239, 68, 68, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
});

// Reject modal functions
let currentContentId = null;

function showRejectModal(contentId) {
    currentContentId = contentId;
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    form.action = `/franchising/content/${contentId}/reject`;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function hideRejectModal() {
    const modal = document.getElementById('rejectModal');
    modal.classList.remove('flex');
    modal.classList.add('hidden');
    currentContentId = null;
}

// Close modal when clicking outside
document.getElementById('rejectModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        hideRejectModal();
    }
});

// Pass PHP data to JavaScript
window.weeklyActivityData = @json($weeklyActivity ?? []);
</script>
@endpush
@endsection
