@extends('layouts.sub-admin')

@section('title', 'Create FAQ')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2"><i class="fas fa-plus-circle text-primary"></i> Create New FAQ</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('subadmin.faqs.index') }}">FAQs</a></li>
                            <li class="breadcrumb-item active">Create</li>
                        </ol>
                    </nav>
                </div>
                <a href="{{ route('subadmin.faqs.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-edit text-primary"></i> FAQ Information</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('subadmin.faqs.store') }}" method="POST">
                        @csrf

                        <!-- Question -->
                        <div class="mb-4">
                            <label for="question" class="form-label fw-bold">
                                Question <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control form-control-lg @error('question') is-invalid @enderror"
                                   id="question"
                                   name="question"
                                   value="{{ old('question') }}"
                                   placeholder="Enter the question"
                                   required>
                            @error('question')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Maximum 500 characters</small>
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
                                      required>{{ old('answer') }}</textarea>
                            @error('answer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                <span id="charCount">0</span> characters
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
                                       value="{{ old('category') }}"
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
                                       value="{{ old('order', 0) }}"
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
                                       {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="is_active">
                                    Active
                                </label>
                            </div>
                            <small class="text-muted">Only active FAQs will be displayed on the website</small>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex gap-2 pt-3 border-top">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save"></i> Create FAQ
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
        </div>

        <!-- Help Sidebar -->
        <div class="col-lg-4">
            <!-- Tips Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-lightbulb"></i> Tips for Creating FAQs</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Be Clear:</strong> Write questions as users would ask them
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Be Concise:</strong> Keep answers brief but complete
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Use Categories:</strong> Group related FAQs together
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Set Order:</strong> Put most important FAQs first
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Update Regularly:</strong> Keep information current
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Preview Card -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-eye"></i> Live Preview</h6>
                </div>
                <div class="card-body">
                    <div class="faq-preview-item">
                        <div class="faq-preview-question p-3 bg-light rounded mb-2" style="cursor: pointer;">
                            <div class="d-flex justify-content-between align-items-start">
                                <strong id="previewQuestion" class="text-dark">
                                    Your question will appear here...
                                </strong>
                                <i class="fas fa-chevron-down text-muted ms-2"></i>
                            </div>
                        </div>
                        <div class="faq-preview-answer p-3 bg-white border rounded" style="display: none;">
                            <p id="previewAnswer" class="mb-0 text-muted">
                                Your answer will appear here...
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
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-tags"></i> Existing Categories</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($categories as $cat)
                            <span class="badge bg-secondary cursor-pointer category-badge"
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
        </div>
    </div>
</div>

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
    const faqPreviewQuestion = document.querySelector('.faq-preview-question');
    const faqPreviewAnswer = document.querySelector('.faq-preview-answer');

    // Update preview in real-time
    questionInput.addEventListener('input', function() {
        previewQuestion.textContent = this.value || 'Your question will appear here...';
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

    // Character count on load
    charCount.textContent = answerInput.value.length;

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

    // Auto-save draft (optional - you can implement this later)
    let autoSaveTimer;
    function autoSaveDraft() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            const draftData = {
                question: questionInput.value,
                answer: answerInput.value,
                category: document.getElementById('category').value,
                order: document.getElementById('order').value
            };
            localStorage.setItem('faq_draft', JSON.stringify(draftData));
            console.log('Draft saved');
        }, 2000);
    }

    // Restore draft on page load
    const savedDraft = localStorage.getItem('faq_draft');
    if (savedDraft && !questionInput.value && !answerInput.value) {
        if (confirm('Would you like to restore your saved draft?')) {
            const draft = JSON.parse(savedDraft);
            questionInput.value = draft.question || '';
            answerInput.value = draft.answer || '';
            document.getElementById('category').value = draft.category || '';
            document.getElementById('order').value = draft.order || 0;

            // Update preview
            previewQuestion.textContent = draft.question || 'Your question will appear here...';
            previewAnswer.textContent = draft.answer || 'Your answer will appear here...';
            charCount.textContent = draft.answer?.length || 0;
        }
    }

    // Attach auto-save to inputs
    questionInput.addEventListener('input', autoSaveDraft);
    answerInput.addEventListener('input', autoSaveDraft);

    // Clear draft on successful submit
    form.addEventListener('submit', function() {
        localStorage.removeItem('faq_draft');
    });
});
</script>
@endpush
