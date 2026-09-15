@extends('layouts.sub-admin')

@section('title', 'FAQ Management')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2"><i class="fas fa-question-circle text-primary"></i> FAQ Management</h2>
                    <p class="text-muted mb-0">Manage frequently asked questions</p>
                </div>
                <a href="{{ route('subadmin.faqs.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New FAQ
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 p-3 rounded">
                                <i class="fas fa-list text-primary fa-2x"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Total FAQs</h6>
                            <h3 class="mb-0">{{ $totalFaqs }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 p-3 rounded">
                                <i class="fas fa-check-circle text-success fa-2x"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Active</h6>
                            <h3 class="mb-0">{{ $activeFaqs }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 p-3 rounded">
                                <i class="fas fa-times-circle text-warning fa-2x"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Inactive</h6>
                            <h3 class="mb-0">{{ $inactiveFaqs }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('subadmin.faqs.index') }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" name="search" class="form-control"
                                   placeholder="Search FAQs..."
                                   value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="all">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ request('category') === $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Actions -->
    <div class="card border-0 shadow-sm mb-3" id="bulkActionsCard" style="display: none;">
        <div class="card-body py-2">
            <div class="d-flex align-items-center justify-content-between">
                <span id="selectedCount">0 items selected</span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-success" onclick="bulkAction('activate')">
                        <i class="fas fa-check"></i> Activate
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" onclick="bulkAction('deactivate')">
                        <i class="fas fa-times"></i> Deactivate
                    </button>
                    <button type="button" class="btn btn-sm btn-danger" onclick="bulkAction('delete')">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ List -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @if($faqs->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th width="40">
                                    <input type="checkbox" id="selectAll" class="form-check-input">
                                </th>
                                <th width="60">Order</th>
                                <th>Question</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <th width="150" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="sortable-faqs">
                            @foreach($faqs as $faq)
                                <tr data-id="{{ $faq->id }}">
                                    <td>
                                        <input type="checkbox" class="form-check-input faq-checkbox"
                                               value="{{ $faq->id }}">
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $faq->order }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-start">
                                            <i class="fas fa-grip-vertical text-muted me-2 mt-1"
                                               style="cursor: move;"></i>
                                            <div>
                                                <strong>{{ Str::limit($faq->question, 80) }}</strong>
                                                <div class="text-muted small mt-1">
                                                    {{ Str::limit($faq->answer, 100) }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($faq->category)
                                            <span class="badge bg-info">{{ $faq->category }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form action="{{ route('subadmin.faqs.toggle', $faq) }}"
                                              method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm btn-{{ $faq->is_active ? 'success' : 'secondary' }} border-0">
                                                <i class="fas fa-{{ $faq->is_active ? 'check' : 'times' }}-circle"></i>
                                                {{ $faq->is_active ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        @if($faq->creator)
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                         style="width: 32px; height: 32px; font-size: 0.875rem;">
                                                        {{ strtoupper(substr($faq->creator->name, 0, 1)) }}
                                                    </div>
                                                </div>
                                                <small>{{ $faq->creator->name }}</small>
                                            </div>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            {{ $faq->created_at->format('M d, Y') }}
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('subadmin.faqs.show', $faq) }}"
                                               class="btn btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('subadmin.faqs.edit', $faq) }}"
                                               class="btn btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-danger"
                                                    onclick="deleteFaq({{ $faq->id }})" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="text-muted">
                        Showing {{ $faqs->firstItem() }} to {{ $faqs->lastItem() }} of {{ $faqs->total() }} entries
                    </div>
                    <div>
                        {{ $faqs->links() }}
                    </div>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-question-circle fa-4x text-muted mb-3"></i>
                    <h4>No FAQs Found</h4>
                    <p class="text-muted">Start by creating your first FAQ</p>
                    <a href="{{ route('subadmin.faqs.create') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-plus"></i> Add New FAQ
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteFaqForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script>
// Select All Checkbox
document.getElementById('selectAll')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.faq-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
    updateBulkActions();
});

// Individual Checkboxes
document.querySelectorAll('.faq-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const checked = document.querySelectorAll('.faq-checkbox:checked');
    const bulkCard = document.getElementById('bulkActionsCard');
    const selectedCount = document.getElementById('selectedCount');

    if (checked.length > 0) {
        bulkCard.style.display = 'block';
        selectedCount.textContent = `${checked.length} item${checked.length > 1 ? 's' : ''} selected`;
    } else {
        bulkCard.style.display = 'none';
    }
}

// Bulk Actions
function bulkAction(action) {
    const checked = Array.from(document.querySelectorAll('.faq-checkbox:checked'))
        .map(cb => cb.value);

    if (checked.length === 0) {
        alert('Please select at least one FAQ');
        return;
    }

    const confirmMsg = action === 'delete'
        ? `Are you sure you want to delete ${checked.length} FAQ(s)?`
        : `Are you sure you want to ${action} ${checked.length} FAQ(s)?`;

    if (!confirm(confirmMsg)) return;

    fetch('{{ route("subadmin.faqs.bulk-actions") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            action: action,
            faq_ids: checked
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

// Delete Single FAQ
function deleteFaq(id) {
    if (!confirm('Are you sure you want to delete this FAQ?')) return;

    const form = document.getElementById('deleteFaqForm');
    form.action = `/subadmin/faqs/${id}`;
    form.submit();
}

// Sortable for reordering
const sortable = new Sortable(document.getElementById('sortable-faqs'), {
    handle: '.fa-grip-vertical',
    animation: 150,
    onEnd: function(evt) {
        const faqs = Array.from(document.querySelectorAll('#sortable-faqs tr')).map((row, index) => ({
            id: row.dataset.id,
            order: index
        }));

        fetch('{{ route("subadmin.faqs.reorder") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ faqs: faqs })
        });
    }
});
</script>
@endpush
