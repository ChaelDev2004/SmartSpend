@extends('layouts.sub-admin')

@section('title', 'Create Content')
@section('header', 'Create New Content')

@section('content')
<div class="content-create-container">
    <div class="content-header">
        <div class="header-content">
            <h1 class="page-title">Create New Content</h1>
            <a href="{{ route('subadmin.content.index') }}" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Content
            </a>
        </div>
    </div>

    <div class="form-wrapper">
        <form action="{{ route('subadmin.content.store') }}" method="POST" enctype="multipart/form-data" id="contentForm">
            @csrf

            <!-- Alert Messages -->
            @if ($errors->any())
            <div class="alert alert-error">
                <div class="alert-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <div class="alert-content">
                    <h4>Please fix the following errors:</h4>
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="alert-close">&times;</button>
            </div>
            @endif

            @if(session('success'))
            <div class="alert alert-success">
                <div class="alert-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="alert-content">{{ session('success') }}</div>
                <button type="button" class="alert-close">&times;</button>
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-error">
                <div class="alert-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                </div>
                <div class="alert-content">{{ session('error') }}</div>
                <button type="button" class="alert-close">&times;</button>
            </div>
            @endif

            <!-- Form Card -->
            <div class="form-card">
                <!-- Title Field -->
                <div class="form-group">
                    <label for="title" class="form-label">
                        Title
                        <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title') }}"
                        placeholder="Enter content title"
                        required
                    >
                    @error('title')
                    <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Content Field -->
                <div class="form-group">
                    <label for="body" class="form-label">
                        Content
                        <span class="required">*</span>
                    </label>
                    <textarea
                        name="body"
                        id="body"
                        class="form-control textarea-large @error('body') is-invalid @enderror"
                        rows="8"
                        placeholder="Write your content here..."
                        required
                    >{{ old('body') }}</textarea>
                    @error('body')
                    <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Content Type -->
                <div class="form-group">
                    <label for="type" class="form-label">
                        Content Type
                        <span class="required">*</span>
                    </label>
                    <select
                        name="type"
                        id="type"
                        class="form-control form-select @error('type') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Choose Type --</option>
                        @foreach($types as $key => $label)
                        <option value="{{ $key }}" {{ old('type') == $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                    @error('type')
                    <span class="error-message">{{ $message }}</span>
                    @enderror
                    <div class="form-hint">
                        <div class="type-badges">
                            <span class="type-badge" data-type="text">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                </svg>
                                Text Content
                            </span>
                            <span class="type-badge" data-type="image">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                Image
                            </span>
                            <span class="type-badge" data-type="video">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="23 7 16 12 23 17 23 7"></polygon>
                                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                                </svg>
                                Video
                            </span>
                            <span class="type-badge" data-type="pdf">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <path d="M9 13h6M9 17h6"></path>
                                </svg>
                                PDF
                            </span>
                            <span class="type-badge" data-type="document">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                                    <polyline points="13 2 13 9 20 9"></polyline>
                                </svg>
                                Document
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Category Field -->
                <div class="form-group">
                    <label for="category" class="form-label">Category</label>
                    <input
                        type="text"
                        name="category"
                        id="category"
                        class="form-control @error('category') is-invalid @enderror"
                        value="{{ old('category', 'general') }}"
                        placeholder="Enter category"
                    >
                    @error('category')
                    <span class="error-message">{{ $message }}</span>
                    @enderror
                    <span class="form-hint">Default: "general"</span>
                </div>

                <!-- File Upload -->
                <div class="form-group">
                    <label for="file" class="form-label">
                        File Upload
                        <span class="file-size-hint">Max: 40MB</span>
                    </label>
                    <div class="file-upload-wrapper">
                        <input
                            type="file"
                            name="file"
                            id="file"
                            class="file-input"
                            accept="image/*,video/*,.pdf,.doc,.docx"
                        >
                        <label for="file" class="file-label">
                            <div class="file-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                            </div>
                            <div class="file-text">
                                <span class="file-title">Choose file</span>
                                <span class="file-subtitle">or drag and drop here</span>
                            </div>
                        </label>
                        <div class="file-name-display" style="display: none;"></div>
                    </div>
                    @error('file')
                    <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>

                <!-- OR Divider -->
                <div class="divider-section">
                    <div class="divider-line"></div>
                    <span class="divider-text">OR</span>
                    <div class="divider-line"></div>
                </div>

                <!-- Video URL -->
                <div class="form-group">
                    <label for="video_url" class="form-label">Video URL (Optional)</label>
                    <input
                        type="url"
                        name="video_url"
                        id="video_url"
                        class="form-control @error('video_url') is-invalid @enderror"
                        value="{{ old('video_url') }}"
                        placeholder="https://youtube.com/watch?v=..."
                    >
                    @error('video_url')
                    <span class="error-message">{{ $message }}</span>
                    @enderror
                    <span class="form-hint">Paste YouTube or Vimeo URL (optional)</span>
                </div>

                <!-- Progress Bar -->
                <div class="progress-wrapper" id="progressWrapper" style="display: none;">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>
                    <div class="progress-info">
                        <span class="progress-text" id="progressText">Preparing upload...</span>
                        <span class="progress-percent" id="progressPercent">0%</span>
                    </div>
                    <button type="button" class="btn-cancel-upload" id="cancelUpload">Cancel</button>
                </div>

                <!-- Submit Button -->
                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <span class="btn-text">Submit for Approval</span>
                        <svg class="btn-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay" style="display: none;">
        <div class="loading-content">
            <div class="typing-indicator">
                <div class="typing-circle"></div>
                <div class="typing-circle"></div>
                <div class="typing-circle"></div>
                <div class="typing-shadow"></div>
                <div class="typing-shadow"></div>
                <div class="typing-shadow"></div>
            </div>
            <p class="loading-text">Submitting your content...</p>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* Color Palette */
:root {
    --primary-color: #6366f1;
    --primary-hover: #4f46e5;
    --primary-light: #eef2ff;
    --success-color: #10b981;
    --success-light: #d1fae5;
    --error-color: #ef4444;
    --error-light: #fee2e2;
    --text-primary: #1f2937;
    --text-secondary: #6b7280;
    --border-color: #e5e7eb;
    --background: #f9fafb;
    --white: #ffffff;
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

/* Container */
.content-create-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 2rem 1rem;
}

/* Header */
.content-header {
    margin-bottom: 2rem;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.page-title {
    font-size: 1.875rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
}

.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1.25rem;
    background: var(--white);
    color: var(--text-secondary);
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-back:hover {
    background: var(--background);
    border-color: var(--primary-color);
    color: var(--primary-color);
}

/* Form Wrapper */
.form-wrapper {
    background: var(--white);
    border-radius: 1rem;
    box-shadow: var(--shadow-md);
    overflow: hidden;
}

.form-card {
    padding: 2rem;
}

/* Alerts */
.alert {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    position: relative;
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-error {
    background: var(--error-light);
    border-left: 4px solid var(--error-color);
}

.alert-success {
    background: var(--success-light);
    border-left: 4px solid var(--success-color);
}

.alert-icon {
    flex-shrink: 0;
    margin-top: 0.125rem;
}

.alert-error .alert-icon {
    color: var(--error-color);
}

.alert-success .alert-icon {
    color: var(--success-color);
}

.alert-content {
    flex: 1;
    color: var(--text-primary);
}

.alert-content h4 {
    margin: 0 0 0.5rem 0;
    font-weight: 600;
    font-size: 0.875rem;
}

.alert-content ul {
    margin: 0;
    padding-left: 1.25rem;
}

.alert-content li {
    margin-bottom: 0.25rem;
    font-size: 0.875rem;
}

.alert-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 0;
    line-height: 1;
    transition: color 0.2s;
}

.alert-close:hover {
    color: var(--text-primary);
}

/* Form Groups */
.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
    font-size: 0.875rem;
}

.required {
    color: var(--error-color);
    margin-left: 0.25rem;
}

.file-size-hint {
    font-weight: 400;
    color: var(--text-secondary);
    margin-left: 0.5rem;
    font-size: 0.75rem;
}

.form-control {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    font-size: 0.875rem;
    transition: all 0.2s;
    background: var(--white);
    color: var(--text-primary);
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px var(--primary-light);
}

.form-control.is-invalid {
    border-color: var(--error-color);
}

.form-control.is-invalid:focus {
    box-shadow: 0 0 0 3px var(--error-light);
}

.textarea-large {
    resize: vertical;
    min-height: 150px;
    font-family: inherit;
}

.form-select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 16px;
    padding-right: 2.5rem;
    appearance: none;
}

.error-message {
    display: block;
    color: var(--error-color);
    font-size: 0.75rem;
    margin-top: 0.375rem;
}

.form-hint {
    display: block;
    color: var(--text-secondary);
    font-size: 0.75rem;
    margin-top: 0.375rem;
}

/* Type Badges */
.type-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.75rem;
}

.type-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.375rem 0.75rem;
    background: var(--background);
    border: 1px solid var(--border-color);
    border-radius: 0.375rem;
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--text-secondary);
    transition: all 0.2s;
}

.type-badge svg {
    width: 14px;
    height: 14px;
}

/* File Upload */
.file-upload-wrapper {
    position: relative;
}

.file-input {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    overflow: hidden;
}

.file-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    border: 2px dashed var(--border-color);
    border-radius: 0.5rem;
    background: var(--background);
    cursor: pointer;
    transition: all 0.2s;
}

.file-label:hover {
    border-color: var(--primary-color);
    background: var(--primary-light);
}

.file-icon {
    margin-bottom: 0.75rem;
    color: var(--text-secondary);
}

.file-text {
    text-align: center;
}

.file-title {
    display: block;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.file-subtitle {
    display: block;
    font-size: 0.75rem;
    color: var(--text-secondary);
}

.file-name-display {
    margin-top: 0.75rem;
    padding: 0.75rem;
    background: var(--primary-light);
    border: 1px solid var(--primary-color);
    border-radius: 0.375rem;
    font-size: 0.875rem;
    color: var(--primary-color);
    word-break: break-all;
}

/* Divider */
.divider-section {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin: 2rem 0;
}

.divider-line {
    flex: 1;
    height: 1px;
    background: var(--border-color);
}

.divider-text {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-secondary);
}

/* Progress Bar */
.progress-wrapper {
    margin: 1.5rem 0;
    padding: 1rem;
    background: var(--background);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: var(--border-color);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 0.75rem;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-color), var(--primary-hover));
    border-radius: 4px;
    transition: width 0.3s ease;
    width: 0%;
}

.progress-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.progress-text {
    font-size: 0.875rem;
    color: var(--text-primary);
    font-weight: 500;
}

.progress-percent {
    font-size: 0.875rem;
    color: var(--primary-color);
    font-weight: 600;
}

.btn-cancel-upload {
    padding: 0.5rem 1rem;
    background: var(--white);
    border: 1px solid var(--border-color);
    border-radius: 0.375rem;
    font-size: 0.875rem;
    color: var(--text-secondary);
    cursor: pointer;
    transition: all 0.2s;
}

.btn-cancel-upload:hover {
    background: var(--error-light);
    border-color: var(--error-color);
    color: var(--error-color);
}

/* Form Actions */
.form-actions {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid var(--border-color);
}

.btn-submit {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.875rem 2rem;
    background: var(--primary-color);
    color: var(--white);
    border: none;
    border-radius: 0.5rem;
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: var(--shadow-sm);
}

.btn-submit:hover {
    background: var(--primary-hover);
    box-shadow: var(--shadow-md);
    transform: translateY(-1px);
}

.btn-submit:active {
    transform: translateY(0);
}

.btn-icon {
    transition: transform 0.2s;
}

.btn-submit:hover .btn-icon {
    transform: translateX(3px);
}

/* Loading Overlay */
.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.loading-content {
    background: var(--white);
    padding: 2.5rem 3rem;
    border-radius: 1rem;
    box-shadow: var(--shadow-lg);
    text-align: center;
}

.loading-text {
    margin-top: 1.5rem;
    font-size: 1rem;
    font-weight: 500;
    color: var(--text-primary);
}

/* Typing Indicator */
.typing-indicator {
    width: 60px;
    height: 30px;
    position: relative;
    z-index: 4;
    margin: 0 auto;
}

.typing-circle {
    width: 8px;
    height: 8px;
    position: absolute;
    border-radius: 50%;
    background-color: var(--primary-color);
    left: 15%;
    transform-origin: 50%;
    animation: typing-circle7124 0.5s alternate infinite ease;
}

@keyframes typing-circle7124 {
    0% {
        top: 20px;
        height: 5px;
        border-radius: 50px 50px 25px 25px;
        transform: scaleX(1.7);
    }
    40% {
        height: 8px;
        border-radius: 50%;
        transform: scaleX(1);
    }
    100% {
        top: 0%;
    }
}

.typing-circle:nth-child(2) {
    left: 45%;
    animation-delay: 0.2s;
}

.typing-circle:nth-child(3) {
    left: auto;
    right: 15%;
    animation-delay: 0.3s;
}

.typing-shadow {
    width: 5px;
    height: 4px;
    border-radius: 50%;
    background-color: rgba(99, 102, 241, 0.3);
    position: absolute;
    top: 30px;
    transform-origin: 50%;
    z-index: 3;
    left: 15%;
    filter: blur(1px);
    animation: typing-shadow046 0.5s alternate infinite ease;
}

@keyframes typing-shadow046 {
    0% {
        transform: scaleX(1.5);
    }
    40% {
        transform: scaleX(1);
        opacity: 0.7;
    }
    100% {
        transform: scaleX(0.2);
        opacity: 0.4;
    }
}

.typing-shadow:nth-child(4) {
    left: 45%;
    animation-delay: 0.2s;
}

.typing-shadow:nth-child(5) {
    left: auto;
    right: 15%;
    animation-delay: 0.3s;
}

/* Responsive */
@media (max-width: 640px) {
    .content-create-container {
        padding: 1rem 0.75rem;
    }

    .form-card {
        padding: 1.5rem;
    }

    .header-content {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-title {
        font-size: 1.5rem;
    }

    .type-badges {
        flex-direction: column;
    }

    .type-badge {
        width: 100%;
        justify-content: center;
    }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('contentForm');
    const submitBtn = document.getElementById('submitBtn');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const fileInput = document.getElementById('file');
    const fileLabel = document.querySelector('.file-label');
    const fileNameDisplay = document.querySelector('.file-name-display');
    const progressWrapper = document.getElementById('progressWrapper');
    const progressFill = document.getElementById('progressFill');
    const progressText = document.getElementById('progressText');
    const progressPercent = document.getElementById('progressPercent');

    // Alert close functionality
    document.querySelectorAll('.alert-close').forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.alert').style.display = 'none';
        });
    });

    // File input change handler
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            fileNameDisplay.textContent = `Selected: ${file.name} (${formatFileSize(file.size)})`;
            fileNameDisplay.style.display = 'block';
            fileLabel.style.borderColor = 'var(--primary-color)';
            fileLabel.style.background = 'var(--primary-light)';
        } else {
            fileNameDisplay.style.display = 'none';
            fileLabel.style.borderColor = 'var(--border-color)';
            fileLabel.style.background = 'var(--background)';
        }
    });

    // Drag and drop functionality
    fileLabel.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.style.borderColor = 'var(--primary-color)';
        this.style.background = 'var(--primary-light)';
    });

    fileLabel.addEventListener('dragleave', function(e) {
        e.preventDefault();
        if (!fileInput.files.length) {
            this.style.borderColor = 'var(--border-color)';
            this.style.background = 'var(--background)';
        }
    });

    fileLabel.addEventListener('drop', function(e) {
        e.preventDefault();
        const files = e.dataTransfer.files;
        if (files.length) {
            fileInput.files = files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });

    // Form submission handler
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Show loading overlay
        loadingOverlay.style.display = 'flex';
        submitBtn.disabled = true;

        // Simulate progress (replace with actual upload progress if using AJAX)
        const formData = new FormData(form);

        // If you want to use AJAX with progress tracking:
        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percentComplete = Math.round((e.loaded / e.total) * 100);
                progressFill.style.width = percentComplete + '%';
                progressPercent.textContent = percentComplete + '%';

                if (percentComplete < 100) {
                    progressText.textContent = 'Uploading...';
                } else {
                    progressText.textContent = 'Processing...';
                }
            }
        });

        xhr.addEventListener('load', function() {
            if (xhr.status === 200) {
                progressText.textContent = 'Upload complete!';
                setTimeout(() => {
                    window.location.href = "{{ route('subadmin.content.index') }}";
                }, 1000);
            } else {
                loadingOverlay.style.display = 'none';
                submitBtn.disabled = false;
                alert('Upload failed. Please try again.');
            }
        });

        xhr.addEventListener('error', function() {
            loadingOverlay.style.display = 'none';
            submitBtn.disabled = false;
            alert('Upload failed. Please try again.');
        });

        xhr.open('POST', form.action);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        // Comment out the next line if you want to use regular form submission
        // xhr.send(formData);

        // For regular form submission (remove AJAX code above):
        setTimeout(() => {
            form.submit();
        }, 500);
    });

    // Helper function to format file size
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }
});
</script>
@endpush
