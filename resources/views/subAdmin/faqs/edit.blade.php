@extends('layouts.sub-admin')

@section('title', 'Edit FAQ')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2"><i class="fas fa-edit text-primary"></i> Edit FAQ</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.faqs.index') }}">FAQs</a></li>
                            <li class="breadcrumb-item active">Edit</li>
                        </ol>
                    </nav>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('subadmin.faqs.show', $faq) }}" class="btn btn-outline-info">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="{{ route('subadmin.faqs.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-edit text-primary"></i> FAQ Information</h5>
                        <span class="badge bg-{{ $faq->is_active ? 'success' : 'secondary' }}">
                            {{ $faq->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('subadmin.faqs.update', $faq) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Question -->
                        <div class="mb-4">
                            <label for="question" class="form-label fw-bold">
                                Question <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control form-control-lg @error('question') is-invalid @enderror"
                                   id="question"
                                   name="question"
                                   value="{{ old('question', $faq->question) }}"
                                   placeholder="Enter the question"
                                   required>
                            @error('question')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                <span id="questionCount">{{ strlen($faq->question) }}</span>/500 characters
                            </small>
                        </div>

                        <!-- Answer -->
                        <div class="mb-4">
                            <label for="answer" class="form-label fw-bold">
                                Answer <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control @error('answer') is-invalid @enderror"
                                      id="answer"
                                      name="answer"
                                      rows="8"
                                      placeholder="Enter the detailed answer"
                                      required>{{ old('answer', $faq->answer) }}</textarea>
                            @error('answer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                <span id="charCount">{{ strlen($faq->answer) }}</span> characters
                            </small>
                        </div>

                        <!-- Category -->
                        <div class="mb-4">
                            <label for="category" class="form-label fw-bold">Category</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                <input type="text"
                                       class="form-control @error('category') is-invalid @enderror"
                                       id="category"
                                       name="category"
                                       value="{{ old('category', $faq->category) }}"
                                       list="categoryList"
                                       placeholder="e.g., General, Account, Billing">
                                <datalist id="categoryList">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}">
                                    @endforeach
                                </datalist>
                            </div>
                            @error('category')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Choose existing or create new category</small>
                        </div>

                        <!-- Order -->
                        <div class="mb-4">
                            <label for="order" class="form-label fw-bold">Display Order</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-sort-numeric-down"></i></span>
                                <input type="number"
                                       class="form-control @error('order') is-invalid @enderror"
                                       id="order"
                                       name="order"
                                       value="{{ old('order', $faq->order) }}"
                                       min="0"
                                       placeholder="0">
                            </div>
                            @error('order')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Lower numbers appear first (0 = highest priority)</small>
                        </div>

                        <!-- Status -->
                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="is_active"
                                       name="is_active"
                                       {{ old('is_active', $faq->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="is_active">
                                    Active
                                </label>
                            </div>
                            <small class="text-muted">Only active FAQs will be displayed on the website</small>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex gap-2 pt-3 border-top">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save"></i> Update FAQ
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="fas fa-redo"></i> Reset
                            </button>
                            <a href="{{ route('subadmin.faqs.index') }}" class="btn btn-outline-danger ms-auto">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Audit Information -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Audit Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong>Created By:</strong><br>
                                @if($faq->creator)
                                    <span class="text-muted">{{ $faq->creator->name }}</span>
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </p>
                            <p class="mb-0">
                                <strong>Created At:</strong><br>
                                <span class="text-muted">{{ $faq->created_at->format('M d, Y g:i A') }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong>Last Updated:</strong><br>
                                <span class="text-muted">{{ $faq->updated_at->format('M d, Y g:i A') }}</span>
                            </p>
                            <p class="mb-0">
                                <strong>FAQ ID:</strong><br>
                                <span class="text-muted">#{{ $faq->id }}</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <!-- Toggle Status -->
                        <form action="{{ route('subadmin.faqs.toggle', $faq) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-{{ $faq->is_active ? 'warning' : 'success' }} w-100">
                                <i class="fas fa-{{ $faq->is_active ? 'eye-slash' : 'eye' }}"></i>
                                {{ $faq->is_active ? 'Deactivate' : 'Activate' }} FAQ
                            </button>
                        </form>

                        <!-- Delete FAQ -->
                        <button type="button"
                                class="btn btn-danger"
                                onclick="deleteFaq({{ $faq->id }})">
                            <i class="fas fa-trash"></i> Delete FAQ
                        </button>

                        <!-- View Public -->
                        <a href="{{ route('subadmin.faqs.show', $faq) }}"
                           class="btn btn-outline-info">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>

            <!-- Preview Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-eye"></i> Live Preview</h6>
                </div>
                <div class="card-body">
                    <div class="faq-preview-item">
                        <div class="faq-preview-question p-3 bg-light rounded mb-2" style="cursor: pointer;">
                            <div class="d-flex justify-content-between align-items-start">
                                <strong id="previewQuestion" class="text-dark">
                                    {{ $faq->question }}
                                </strong>
                                <i class="fas fa-chevron-down text-muted ms-2"></i>
                            </div>
                        </div>
                        <div class="faq-preview-answer p-3 bg-white border rounded" style="display: none;">
                            <p id="previewAnswer" class="mb-0 text-muted">
                                {{ $faq->answer }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i> This is how your FAQ will appear to users
                        </small>
                    </div>
                </div>
            </div>

            <!-- Category Suggestions -->
            @if($categories->count() > 0)
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-tags"></i> Existing Categories</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($categories as $cat)
                            <span class="badge bg-{{ $cat === $faq->category ? 'primary' : 'secondary' }} cursor-pointer category-badge"
                                  onclick="document.getElementById('category').value='{{ $cat }}'">
                                {{ $cat }}
                            </span>
                        @endforeach
                    </div>
                    <small class="text-muted d-block mt-2">
                        Click a category to use it
                    </small>
                </div>
            </div>
            @endif

            <!-- Change History (if you implement it later) -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-history"></i> Recent Changes</h6>
                </div>
                <div class="card-body">
                    <div class="timeline-sm">
                        <div class="timeline-item">
                            <div class="timeline-marker bg-primary"></div>
                            <div class="timeline-content">
                                <small class="text-muted">{{ $faq->updated_at->diffForHumans() }}</small>
                                <p class="mb-0 small">FAQ updated</p>
                            </div>
                        </div>
                        <div class="timeline-item">
                            <div class="timeline-marker bg-success"></div>
                            <div class="timeline-content">
                                <small class="text-muted">{{ $faq->created_at->diffForHumans() }}</small>
                                <p class="mb-0 small">FAQ created</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteFaqForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@push('styles')
<style>
    .category-badge {
        cursor: pointer;
        transition: all 0.3s;
    }
    .category-badge:hover {
        transform: scale(1.1);
        opacity: 0.8;
    }
    .faq-preview-question {
        transition: all 0.3s;
    }
    .faq-preview-question:hover {
        background-color: #e9ecef !important;
    }
    .timeline-sm .timeline-item {
        position: relative;
        padding-left: 30px;
        padding-bottom: 15px;
    }
    .timeline-sm .timeline-item:last-child {
        padding-bottom: 0;
    }
    .timeline-sm .timeline-marker {
        position: absolute;
        left: 0;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        top: 5px;
    }
    .timeline-sm .timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 4px;
        top: 15px;
        width: 2px;
        height: calc(100% - 5px);
        background: #dee2e6;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const questionInput = document.getElementById('question');
    const answerInput = document.getElementById('answer');
    const previewQuestion = document.getElementById('previewQuestion');
    const previewAnswer = document.getElementById('previewAnswer');
    const charCount = document.getElementById('charCount');
    const questionCount = document.getElementById('questionCount');
    const faqPreviewQuestion = document.querySelector('.faq-preview-question');
    const faqPreviewAnswer = document.querySelector('.faq-preview-answer');

    // Update preview in real-time
    questionInput.addEventListener('input', function() {
        previewQuestion.textContent = this.value || 'Your question will appear here...';
        questionCount.textContent = this.value.length;

        if (this.value.length > 500) {
            questionCount.classList.add('text-danger');
        } else {
            questionCount.classList.remove('text-danger');
        }
    });

    answerInput.addEventListener('input', function() {
        previewAnswer.textContent = this.value || 'Your answer will appear here...';
        charCount.textContent = this.value.length;
    });

    // Toggle preview answer
    faqPreviewQuestion.addEventListener('click', function() {
        const isVisible = faqPreviewAnswer.style.display !== 'none';
        faqPreviewAnswer.style.display = isVisible ? 'none' : 'block';
        const icon = this.querySelector('i');
        icon.className = isVisible ? 'fas fa-chevron-down text-muted ms-2' : 'fas fa-chevron-up text-primary ms-2';
    });

    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const question = questionInput.value.trim();
        const answer = answerInput.value.trim();

        if (!question || !answer) {
            e.preventDefault();
            alert('Please fill in both question and answer fields.');
            return false;
        }

        if (question.length > 500) {
            e.preventDefault();
            alert('Question must not exceed 500 characters.');
            return false;
        }
    });
});

// Delete FAQ
function deleteFaq(id) {
    if (!confirm('Are you sure you want to delete this FAQ? This action cannot be undone.')) {
        return;
    }

    const form = document.getElementById('deleteFaqForm');
    form.action = `/subadmin/faqs/${id}`;
    form.submit();
}
</script>
@endpush
