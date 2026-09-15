@extends('layouts.franchising-admin')

@section('title', 'Analytics & Reports')
@section('subtitle', 'View content and event analytics, generate reports')
@section('icon', 'chart-line')

@section('header-actions')
    <div class="flex gap-2">
        <button onclick="window.print()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-sm font-semibold transition flex items-center gap-2">
            <i class="fas fa-print"></i> Print Report
        </button>
        <div class="relative">
            <button id="exportBtn" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-xl text-sm font-semibold transition flex items-center gap-2">
                <i class="fas fa-download"></i> Export
            </button>
            <div id="exportDropdown" class="dropdown-panel absolute right-0 mt-2 w-48 hidden" style="z-index: 50;">
                <a href="{{ route('franchisingAdmin.export.content') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-file-alt mr-2"></i> Export Content (CSV)
                </a>
                <a href="{{ route('franchisingAdmin.export.events') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-calendar mr-2"></i> Export Events (CSV)
                </a>
                <div class="border-t my-1"></div>
                <button onclick="generatePDF()" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-file-pdf mr-2"></i> Export as PDF
                </button>
            </div>
        </div>
    </div>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Date Range Filter --}}
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-gray-800">Report Period</h3>
                <p class="text-sm text-gray-500 mt-1">Filter analytics by date range</p>
            </div>
            <div class="flex gap-3">
                <div class="relative">
                    <input type="date" id="startDate" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                </div>
                <span class="text-gray-400 self-center">to</span>
                <div class="relative">
                    <input type="date" id="endDate" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500" value="{{ now()->format('Y-m-d') }}">
                </div>
                <button id="applyDateFilter" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold transition">
                    Apply Filter
                </button>
                <button id="resetFilter" class="px-4 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 rounded-lg text-sm font-semibold transition">
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- Key Metrics Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Content -->
        <div class="stat-card">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-file-alt text-blue-600 text-lg"></i>
                </div>
                <span class="text-xs font-medium text-gray-400">Total</span>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-800">{{ $contentStats['total'] }}</h3>
                <p class="text-sm text-gray-500 mt-1">Total Content Items</p>
            </div>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <div class="flex justify-between text-xs">
                    <span class="text-yellow-600">Pending: {{ $contentStats['pending'] }}</span>
                    <span class="text-green-600">Approved: {{ $contentStats['approved'] }}</span>
                    <span class="text-red-600">Rejected: {{ $contentStats['rejected'] }}</span>
                </div>
            </div>
        </div>

        <!-- Content Approval Rate -->
        <div class="stat-card">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-lg"></i>
                </div>
                <span class="text-xs font-medium text-gray-400">Rate</span>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-800">
                    @php
                        $approvalRate = $contentStats['total'] > 0
                            ? round(($contentStats['approved'] / $contentStats['total']) * 100)
                            : 0;
                    @endphp
                    {{ $approvalRate }}%
                </h3>
                <p class="text-sm text-gray-500 mt-1">Content Approval Rate</p>
            </div>
            <div class="mt-3">
                <div class="progress-bar">
                    <div class="progress-bar-fill" style="width: {{ $approvalRate }}%; background: #16a34a;"></div>
                </div>
            </div>
        </div>

        <!-- Total Events -->
        <div class="stat-card">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-purple-600 text-lg"></i>
                </div>
                <span class="text-xs font-medium text-gray-400">Events</span>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-800">{{ $eventStats['total'] }}</h3>
                <p class="text-sm text-gray-500 mt-1">Total Events</p>
            </div>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <div class="flex justify-between text-xs">
                    <span class="text-blue-600">Upcoming: {{ $eventStats['upcoming'] }}</span>
                    <span class="text-gray-600">Past: {{ $eventStats['past'] }}</span>
                </div>
            </div>
        </div>

        <!-- Active Events -->
        <div class="stat-card">
            <div class="flex items-center justify-between mb-3">
                <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-calendar-check text-orange-600 text-lg"></i>
                </div>
                <span class="text-xs font-medium text-gray-400">Published</span>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-gray-800">{{ $eventStats['published'] }}</h3>
                <p class="text-sm text-gray-500 mt-1">Published Events</p>
            </div>
            <div class="mt-3 pt-3 border-t border-gray-100">
                <div class="flex justify-between text-xs">
                    <span class="text-red-600">Cancelled: {{ $eventStats['cancelled'] }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Monthly Content Chart -->
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-gray-800">Monthly Content Creation</h3>
                    <p class="text-xs text-gray-500 mt-1">Content submitted per month</p>
                </div>
                <div class="flex gap-1">
                    <button class="chart-type-btn active" data-chart="content" data-type="bar">
                        <i class="fas fa-chart-bar text-gray-500"></i>
                    </button>
                    <button class="chart-type-btn" data-chart="content" data-type="line">
                        <i class="fas fa-chart-line text-gray-500"></i>
                    </button>
                </div>
            </div>
            <div style="height: 300px;">
                <canvas id="contentChart"></canvas>
            </div>
        </div>

        <!-- Monthly Events Chart -->
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-gray-800">Monthly Events Created</h3>
                    <p class="text-xs text-gray-500 mt-1">Events created per month</p>
                </div>
                <div class="flex gap-1">
                    <button class="chart-type-btn active" data-chart="events" data-type="bar">
                        <i class="fas fa-chart-bar text-gray-500"></i>
                    </button>
                    <button class="chart-type-btn" data-chart="events" data-type="line">
                        <i class="fas fa-chart-line text-gray-500"></i>
                    </button>
                </div>
            </div>
            <div style="height: 300px;">
                <canvas id="eventsChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Status Distribution Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Content Status Distribution -->
        <div class="card">
            <h3 class="font-bold text-gray-800 mb-4">Content Status Distribution</h3>
            <div style="height: 250px;">
                <canvas id="contentStatusChart"></canvas>
            </div>
            <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                <div>
                    <div class="text-sm font-semibold text-yellow-600">{{ $contentStats['pending'] }}</div>
                    <div class="text-xs text-gray-500">Pending</div>
                </div>
                <div>
                    <div class="text-sm font-semibold text-green-600">{{ $contentStats['approved'] }}</div>
                    <div class="text-xs text-gray-500">Approved</div>
                </div>
                <div>
                    <div class="text-sm font-semibold text-red-600">{{ $contentStats['rejected'] }}</div>
                    <div class="text-xs text-gray-500">Rejected</div>
                </div>
            </div>
        </div>

        <!-- Event Status Distribution -->
        <div class="card">
            <h3 class="font-bold text-gray-800 mb-4">Event Status Distribution</h3>
            <div style="height: 250px;">
                <canvas id="eventStatusChart"></canvas>
            </div>
            <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                <div>
                    <div class="text-sm font-semibold text-blue-600">{{ $eventStats['upcoming'] }}</div>
                    <div class="text-xs text-gray-500">Upcoming</div>
                </div>
                <div>
                    <div class="text-sm font-semibold text-green-600">{{ $eventStats['published'] }}</div>
                    <div class="text-xs text-gray-500">Published</div>
                </div>
                <div>
                    <div class="text-sm font-semibold text-red-600">{{ $eventStats['cancelled'] }}</div>
                    <div class="text-xs text-gray-500">Cancelled</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Activity Tables --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Content Submissions -->
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-800">Recent Content Submissions</h3>
                <a href="{{ route('franchisingAdmin.content.index') }}" class="text-xs text-green-600 hover:text-green-700">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left py-2 text-xs font-semibold text-gray-500">Title</th>
                            <th class="text-left py-2 text-xs font-semibold text-gray-500">Status</th>
                            <th class="text-left py-2 text-xs font-semibold text-gray-500">Date</th>
                        </tr>
                    </thead>
                    <tbody id="recentContentTable">
                        @php
                            $recentContents = App\Models\Content::with('user')->latest()->take(5)->get();
                        @endphp
                        @foreach($recentContents as $content)
                            <tr class="border-b border-gray-50 hover:bg-gray-50 cursor-pointer" data-href="{{ route('franchising.content.show', $content->id) }}">
                                <td class="py-2">
                                    <div class="font-medium text-gray-800">{{ Str::limit($content->title, 30) }}</div>
                                    <div class="text-xs text-gray-400">by {{ $content->user->name ?? 'Unknown' }}</div>
                                </td>
                                <td class="py-2">
                                    <span class="chip {{ $content->status }}">
                                        {{ ucfirst($content->status) }}
                                    </span>
                                </td>
                                <td class="py-2 text-gray-500 text-xs">
                                    {{ $content->created_at->format('M d, Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Upcoming Events -->
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-800">Upcoming Events</h3>
                <a href="{{ route('franchisingAdmin.events.index') }}" class="text-xs text-green-600 hover:text-green-700">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left py-2 text-xs font-semibold text-gray-500">Event</th>
                            <th class="text-left py-2 text-xs font-semibold text-gray-500">Date</th>
                            <th class="text-left py-2 text-xs font-semibold text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody id="upcomingEventsTable">
                        @php
                            $upcomingEventsList = App\Models\Event::where('event_date', '>=', now())
                                ->where('status', 'approved')
                                ->orderBy('event_date', 'asc')
                                ->take(5)
                                ->get();
                        @endphp
                        @foreach($upcomingEventsList as $event)
                            <tr class="border-b border-gray-50 hover:bg-gray-50 cursor-pointer" data-href="{{ route('franchisingAdmin.events.show', $event->id) }}">
                                <td class="py-2">
                                    <div class="font-medium text-gray-800">{{ Str::limit($event->title, 30) }}</div>
                                    <div class="text-xs text-gray-400">{{ $event->location ?? 'No location' }}</div>
                                </td>
                                <td class="py-2 text-gray-500 text-xs">
                                    {{ \Carbon\Carbon::parse($event->event_date)->format('M d, Y') }}
                                </td>
                                <td class="py-2">
                                    <span class="chip {{ $event->status === 'approved' ? 'published' : $event->status }}">
                                        {{ ucfirst($event->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Performance Summary --}}
    <div class="card">
        <h3 class="font-bold text-gray-800 mb-4">Performance Summary</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-3">Content Performance</h4>
                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>Approval Rate</span>
                            <span class="font-semibold">{{ $approvalRate }}%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-bar-fill" style="width: {{ $approvalRate }}%; background: #16a34a;"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>Rejection Rate</span>
                            @php
                                $rejectionRate = $contentStats['total'] > 0
                                    ? round(($contentStats['rejected'] / $contentStats['total']) * 100)
                                    : 0;
                            @endphp
                            <span class="font-semibold">{{ $rejectionRate }}%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-bar-fill" style="width: {{ $rejectionRate }}%; background: #dc2626;"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>Pending Rate</span>
                            @php
                                $pendingRate = $contentStats['total'] > 0
                                    ? round(($contentStats['pending'] / $contentStats['total']) * 100)
                                    : 0;
                            @endphp
                            <span class="font-semibold">{{ $pendingRate }}%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-bar-fill" style="width: {{ $pendingRate }}%; background: #f59e0b;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-3">Event Performance</h4>
                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>Upcoming Events</span>
                            <span class="font-semibold">{{ $eventStats['upcoming'] }}</span>
                        </div>
                        <div class="progress-bar">
                            @php
                                $upcomingPercentage = $eventStats['total'] > 0
                                    ? round(($eventStats['upcoming'] / $eventStats['total']) * 100)
                                    : 0;
                            @endphp
                            <div class="progress-bar-fill" style="width: {{ $upcomingPercentage }}%; background: #3b82f6;"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>Published Events</span>
                            <span class="font-semibold">{{ $eventStats['published'] }}</span>
                        </div>
                        <div class="progress-bar">
                            @php
                                $publishedPercentage = $eventStats['total'] > 0
                                    ? round(($eventStats['published'] / $eventStats['total']) * 100)
                                    : 0;
                            @endphp
                            <div class="progress-bar-fill" style="width: {{ $publishedPercentage }}%; background: #16a34a;"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>Past Events</span>
                            <span class="font-semibold">{{ $eventStats['past'] }}</span>
                        </div>
                        <div class="progress-bar">
                            @php
                                $pastPercentage = $eventStats['total'] > 0
                                    ? round(($eventStats['past'] / $eventStats['total']) * 100)
                                    : 0;
                            @endphp
                            <div class="progress-bar-fill" style="width: {{ $pastPercentage }}%; background: #9ca3af;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Initialize charts
let contentChart, eventsChart, contentStatusChart, eventStatusChart;

// Prepare data from PHP
const monthlyContentData = @json($monthlyContent);
const monthlyEventsData = @json($monthlyEvents);

// Month names
const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

// Prepare content chart data
const contentCounts = [];
for (let i = 1; i <= 12; i++) {
    contentCounts.push(monthlyContentData[i]?.count || 0);
}

// Prepare events chart data
const eventsCounts = [];
for (let i = 1; i <= 12; i++) {
    eventsCounts.push(monthlyEventsData[i]?.count || 0);
}

// Initialize Content Chart
function initContentChart(type = 'bar') {
    if (contentChart) contentChart.destroy();

    const ctx = document.getElementById('contentChart').getContext('2d');
    contentChart = new Chart(ctx, {
        type: type,
        data: {
            labels: monthNames,
            datasets: [{
                label: 'Content Created',
                data: contentCounts,
                backgroundColor: type === 'bar' ? 'rgba(34, 197, 94, 0.5)' : 'rgba(34, 197, 94, 0.1)',
                borderColor: '#22c55e',
                borderWidth: 2,
                tension: 0.4,
                fill: type === 'line'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false } }
            }
        }
    });
}

// Initialize Events Chart
function initEventsChart(type = 'bar') {
    if (eventsChart) eventsChart.destroy();

    const ctx = document.getElementById('eventsChart').getContext('2d');
    eventsChart = new Chart(ctx, {
        type: type,
        data: {
            labels: monthNames,
            datasets: [{
                label: 'Events Created',
                data: eventsCounts,
                backgroundColor: type === 'bar' ? 'rgba(59, 130, 246, 0.5)' : 'rgba(59, 130, 246, 0.1)',
                borderColor: '#3b82f6',
                borderWidth: 2,
                tension: 0.4,
                fill: type === 'line'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false } }
            }
        }
    });
}

// Initialize Content Status Pie Chart
function initContentStatusChart() {
    const ctx = document.getElementById('contentStatusChart').getContext('2d');
    contentStatusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Approved', 'Rejected'],
            datasets: [{
                data: [{{ $contentStats['pending'] }}, {{ $contentStats['approved'] }}, {{ $contentStats['rejected'] }}],
                backgroundColor: ['#f59e0b', '#22c55e', '#ef4444'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: (context) => `${context.label}: ${context.raw} (${Math.round(context.raw / {{ $contentStats['total'] ?: 1 }} * 100)}%)` } }
            }
        }
    });
}

// Initialize Event Status Pie Chart
function initEventStatusChart() {
    const ctx = document.getElementById('eventStatusChart').getContext('2d');
    eventStatusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Upcoming', 'Past', 'Published', 'Cancelled'],
            datasets: [{
                data: [{{ $eventStats['upcoming'] }}, {{ $eventStats['past'] }}, {{ $eventStats['published'] }}, {{ $eventStats['cancelled'] }}],
                backgroundColor: ['#3b82f6', '#9ca3af', '#22c55e', '#ef4444'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: (context) => `${context.label}: ${context.raw} (${Math.round(context.raw / {{ $eventStats['total'] ?: 1 }} * 100)}%)` } }
            }
        }
    });
}

// Chart type switching
document.querySelectorAll('.chart-type-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const chart = this.dataset.chart;
        const type = this.dataset.type;

        // Update active state
        document.querySelectorAll(`.chart-type-btn[data-chart="${chart}"]`).forEach(b => {
            b.classList.remove('active');
            b.classList.remove('bg-green-100');
        });
        this.classList.add('active');
        this.classList.add('bg-green-100');

        // Reinitialize chart with new type
        if (chart === 'content') {
            initContentChart(type);
        } else if (chart === 'events') {
            initEventsChart(type);
        }
    });
});

// Date filter functionality
document.getElementById('applyDateFilter')?.addEventListener('click', function() {
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;

    if (startDate && endDate) {
        // Show loading state
        showToast('Loading reports for selected date range...', 'info');

        // Redirect with date parameters
        window.location.href = `{{ route('franchisingAdmin.reports') }}?start=${startDate}&end=${endDate}`;
    }
});

document.getElementById('resetFilter')?.addEventListener('click', function() {
    window.location.href = `{{ route('franchisingAdmin.reports') }}`;
});

// Export dropdown
const exportBtn = document.getElementById('exportBtn');
const exportDropdown = document.getElementById('exportDropdown');

if (exportBtn) {
    exportBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        exportDropdown.classList.toggle('hidden');
    });

    document.addEventListener('click', () => {
        exportDropdown?.classList.add('hidden');
    });
}

// Generate PDF report
function generatePDF() {
    showToast('Preparing PDF report...', 'info');

    // You can implement PDF generation using libraries like jsPDF or window.print
    window.print();
}

// Filter table rows based on date range
function filterTableByDate() {
    const startDate = document.getElementById('startDate')?.value;
    const endDate = document.getElementById('endDate')?.value;

    if (!startDate || !endDate) return;

    const start = new Date(startDate);
    const end = new Date(endDate);

    // Filter recent content table
    document.querySelectorAll('#recentContentTable tr').forEach(row => {
        const dateText = row.querySelector('td:last-child')?.textContent;
        if (dateText) {
            const rowDate = new Date(dateText);
            if (rowDate >= start && rowDate <= end) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });

    // Filter events table
    document.querySelectorAll('#upcomingEventsTable tr').forEach(row => {
        const dateText = row.querySelector('td:nth-child(2)')?.textContent;
        if (dateText) {
            const rowDate = new Date(dateText);
            if (rowDate >= start && rowDate <= end) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
}

// Initialize all charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initContentChart('bar');
    initEventsChart('bar');
    initContentStatusChart();
    initEventStatusChart();

    // Add active class styling
    const style = document.createElement('style');
    style.textContent = `
        .chart-type-btn.active {
            background: #dcfce7;
            color: #16a34a;
        }
        .chart-type-btn {
            padding: 6px 10px;
            border-radius: 8px;
            transition: all 0.2s;
            cursor: pointer;
        }
        .chart-type-btn:hover {
            background: #f3f4f6;
        }
    `;
    document.head.appendChild(style);

    // Auto-refresh data every 5 minutes
    setInterval(() => {
        location.reload();
    }, 300000);
});

// Make rows clickable
document.querySelectorAll('tr[data-href]').forEach(row => {
    row.style.cursor = 'pointer';
    row.addEventListener('click', () => {
        window.location.href = row.dataset.href;
    });
});
</script>
@endpush

@push('styles')
<style>
    @media print {
        #sidebar, #topbar, .card-tools, .no-print, .alert, button, .dropdown-panel {
            display: none !important;
        }
        #main-content {
            margin: 0 !important;
            padding: 20px !important;
        }
        .card {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        body {
            background: white;
        }
    }
</style>
@endpush
@endsection
