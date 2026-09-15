<x-layouts.app>


<style>
    /* Attendance Logs Styles */
    .attendance-container {
        padding: 2rem 0;
    }

    .attendance-header {
        font-size: 1.875rem;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 1.5rem;
    }

    .card {
        background: #ffffff;
        border-radius: 0.75rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        overflow: hidden;
    }

    .card-body {
        padding: 1.5rem;
    }

    .attendance-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .attendance-table thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .attendance-table th {
        padding: 1rem 1.5rem;
        text-align: left;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.875rem;
        letter-spacing: 0.05em;
    }

    .attendance-table tbody tr {
        border-bottom: 1px solid #e2e8f0;
        transition: all 0.2s ease;
    }

    .attendance-table tbody tr:hover {
        background-color: #f7fafc;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .attendance-table tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }

    .attendance-table tbody tr:nth-child(even):hover {
        background-color: #edf2f7;
    }

    .attendance-table td {
        padding: 1rem 1.5rem;
        color: #4a5568;
        font-size: 0.95rem;
    }

    .attendance-table td:first-child {
        font-weight: 600;
        color: #2d3748;
    }

    /* Status badges */
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .status-present {
        background-color: #c6f6d5;
        color: #22543d;
    }

    .status-absent {
        background-color: #fed7d7;
        color: #742a2a;
    }

    .status-late {
        background-color: #feebc8;
        color: #744210;
    }

    .status-excused {
        background-color: #c3dafe;
        color: #2c5282;
    }

    /* Empty state */
    .empty-state {
        padding: 3rem 1.5rem;
        text-align: center;
        background: #f8fafc;
        border-radius: 0.5rem;
        margin: 1rem 0;
    }

    .empty-state-icon {
        font-size: 3rem;
        color: #cbd5e0;
        margin-bottom: 1rem;
        display: inline-block;
    }

    .empty-state-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: #4a5568;
        margin-bottom: 0.5rem;
    }

    .empty-state-text {
        color: #718096;
        max-width: 24rem;
        margin: 0 auto;
    }

    /* Pagination */
    .pagination-container {
        display: flex;
        justify-content: flex-end;
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e2e8f0;
    }

    .pagination {
        display: flex;
        list-style: none;
        gap: 0.5rem;
        align-items: center;
    }

    .pagination-item {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .pagination-link {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 2.5rem;
        height: 2.5rem;
        padding: 0 0.75rem;
        border-radius: 0.375rem;
        border: 1px solid #e2e8f0;
        background: white;
        color: #4a5568;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .pagination-link:hover:not(.pagination-disabled) {
        background: #edf2f7;
        border-color: #cbd5e0;
        color: #2d3748;
        transform: translateY(-1px);
    }

    .pagination-active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-color: #667eea;
    }

    .pagination-disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .pagination-ellipsis {
        padding: 0 0.75rem;
        color: #718096;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .attendance-container {
            padding: 1rem;
        }

        .attendance-table {
            display: block;
            overflow-x: auto;
        }

        .attendance-table th,
        .attendance-table td {
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
        }

        .attendance-table th {
            min-width: 120px;
        }

        .pagination-container {
            justify-content: center;
        }

        .pagination {
            flex-wrap: wrap;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .attendance-header {
            font-size: 1.5rem;
        }

        .card-body {
            padding: 1rem;
        }

        .pagination-link {
            min-width: 2.25rem;
            height: 2.25rem;
            padding: 0 0.5rem;
            font-size: 0.875rem;
        }
    }

    /* Loading state */
    .loading-skeleton {
        animation: pulse 1.5s ease-in-out infinite;
    }

    .loading-row {
        height: 3.5rem;
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        margin-bottom: 0.5rem;
        border-radius: 0.375rem;
    }

    @keyframes pulse {
        0% {
            background-position: 200% 0;
        }
        100% {
            background-position: -200% 0;
        }
    }

    /* Date filter */
    .date-filter {
        display: flex;
        gap: 1rem;
        align-items: center;
        margin-bottom: 1.5rem;
        padding: 1rem;
        background: #f7fafc;
        border-radius: 0.5rem;
        border: 1px solid #e2e8f0;
    }

    .date-filter label {
        font-weight: 500;
        color: #4a5568;
        white-space: nowrap;
    }

    .date-filter input {
        padding: 0.5rem 0.75rem;
        border: 1px solid #cbd5e0;
        border-radius: 0.375rem;
        font-size: 0.95rem;
        transition: all 0.2s ease;
    }

    .date-filter input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .filter-btn {
        padding: 0.5rem 1.5rem;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 0.375rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .filter-btn:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }

    .filter-btn:active {
        transform: translateY(0);
    }
</style>

<div class="attendance-container">
    <h2 class="attendance-header">Attendance Logs</h2>

    <!-- Optional Date Filter -->
    <div class="date-filter">
        <label for="date-filter">Filter by Date:</label>
        <input type="date" id="date-filter" name="date">
        <button type="button" class="filter-btn" onclick="filterByDate()">Apply Filter</button>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="attendance-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Instructor</th>
                        <th>Scanned By</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Recorded At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $loop->iteration + ($logs->currentPage()-1) * $logs->perPage() }}</td>
                            <td>
                                <div class="instructor-info">
                                    <strong>{{ $log->instructor->name ?? 'N/A' }}</strong>
                                    @if($log->status)
                                        <span class="status-badge status-{{ strtolower($log->status) }}">
                                            {{ ucfirst($log->status) }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="scanned-by-info">
                                    {{ $log->scannedBy->name ?? 'N/A' }}
                                    @if($log->scanned_by_role)
                                        <small class="role-badge">({{ ucfirst($log->scanned_by_role) }})</small>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="date-display">
                                    {{ \Carbon\Carbon::parse($log->date)->format('F d, Y') }}
                                </span>
                            </td>
                            <td>
                                <span class="time-display">
                                    {{ \Carbon\Carbon::parse($log->time)->format('h:i A') }}
                                </span>
                            </td>
                            <td>
                                <span class="timestamp">
                                    {{ $log->created_at->format('M d, Y h:i A') }}
                                    <small class="time-ago">
                                        ({{ $log->created_at->diffForHumans() }})
                                    </small>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <div class="empty-state-icon">📋</div>
                                    <h3 class="empty-state-title">No Attendance Records</h3>
                                    <p class="empty-state-text">
                                        No attendance logs have been recorded yet. Attendance records will appear here once they are scanned.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination --}}
            @if($logs->hasPages())
                <div class="pagination-container">
                    <nav aria-label="Attendance logs pagination">
                        <ul class="pagination">
                            {{-- Previous Page Link --}}
                            @if($logs->onFirstPage())
                                <li class="pagination-item">
                                    <span class="pagination-link pagination-disabled" aria-label="Previous">
                                        &laquo;
                                    </span>
                                </li>
                            @else
                                <li class="pagination-item">
                                    <a href="{{ $logs->previousPageUrl() }}"
                                       class="pagination-link"
                                       aria-label="Previous">
                                        &laquo;
                                    </a>
                                </li>
                            @endif

                            {{-- Pagination Elements --}}
                            @foreach($logs->getUrlRange(1, $logs->lastPage()) as $page => $url)
                                @if($page == $logs->currentPage())
                                    <li class="pagination-item">
                                        <span class="pagination-link pagination-active" aria-current="page">
                                            {{ $page }}
                                        </span>
                                    </li>
                                @else
                                    <li class="pagination-item">
                                        <a href="{{ $url }}" class="pagination-link">
                                            {{ $page }}
                                        </a>
                                    </li>
                                @endif
                            @endforeach

                            {{-- Next Page Link --}}
                            @if($logs->hasMorePages())
                                <li class="pagination-item">
                                    <a href="{{ $logs->nextPageUrl() }}"
                                       class="pagination-link"
                                       aria-label="Next">
                                        &raquo;
                                    </a>
                                </li>
                            @else
                                <li class="pagination-item">
                                    <span class="pagination-link pagination-disabled" aria-label="Next">
                                        &raquo;
                                    </span>
                                </li>
                            @endif
                        </ul>
                    </nav>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function filterByDate() {
    const dateFilter = document.getElementById('date-filter');
    const selectedDate = dateFilter.value;

    if (selectedDate) {
        // You can implement the filter logic here
        // This is a placeholder for actual filtering functionality
        console.log('Filter by date:', selectedDate);

        // Example: Reload page with date filter
        // window.location.href = window.location.pathname + '?date=' + selectedDate;
    }
}

// Optional: Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+F to focus on filter
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        document.getElementById('date-filter').focus();
    }

    // Escape to clear filter
    if (e.key === 'Escape') {
        document.getElementById('date-filter').value = '';
    }
});

// Optional: Add date range validation
document.getElementById('date-filter').addEventListener('change', function(e) {
    const selectedDate = new Date(e.target.value);
    const today = new Date();

    if (selectedDate > today) {
        alert('Cannot select a future date');
        e.target.value = '';
    }
});
</script>

</x-layouts.app>
