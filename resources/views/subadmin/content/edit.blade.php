
@extends('layouts.sub-admin')

@section('title', 'Edit Content: ' . $content->title)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Content</h3>
                    <div class="card-tools">
                        <a href="{{ route('subadmin.content.show', $content) }}" class="btn btn-sm btn-info">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a href="{{ route('subadmin.content.pending') }}" class="btn btn-sm btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Pending
                        </a>
                    </div>
                </div>
                <form action="{{ route('subadmin.content.update', $content) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                {{-- Title --}}
                                <div class="form-group">
                                    <label for="title">Title <span class="text-danger">*</span></label>
                                    <input type="text"
                                           class="form-control @error('title') is-invalid @enderror"
                                           id="title"
                                           name="title"
                                           value="{{ old('title', $content->title) }}"
                                           required>
                                    @error('title')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Content Body --}}
                                <div class="form-group">
                                    <label for="body">Content <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('body') is-invalid @enderror"
                                              id="body"
                                              name="body"
                                              rows="10"
                                              required>{{ old('body', $content->body) }}</textarea>
                                    @error('body')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Attachments --}}
                                <div class="form-group">
                                    <label for="attachments">Additional Attachments</label>
                                    <input type="file"
                                           class="form-control-file @error('attachments') is-invalid @enderror"
                                           id="attachments"
                                           name="attachments[]"
                                           multiple>
                                    <small class="form-text text-muted">You can upload multiple files (Max: 10MB each)</small>
                                    @error('attachments')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Current Attachments --}}
                                @if($content->attachments && count($content->attachments) > 0)
                                    <div class="form-group">
                                        <label>Current Attachments:</label>
                                        <ul class="list-group">
                                            @foreach($content->attachments as $attachment)
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span>
                                                        <i class="fas fa-file"></i>
                                                        {{ basename($attachment) }}
                                                    </span>
                                                    <div>
                                                        <a href="{{ Storage::url($attachment) }}" target="_blank" class="btn btn-sm btn-info" title="View">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeAttachment(this, '{{ $attachment }}')" title="Remove">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                        <input type="hidden" name="remove_attachments" id="remove_attachments" value="">
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-4">
                                {{-- Status --}}
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select class="form-control @error('status') is-invalid @enderror" id="status" name="status">
                                        <option value="draft" {{ old('status', $content->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="pending" {{ old('status', $content->status) == 'pending' ? 'selected' : '' }}>Pending Review</option>
                                        @if($content->status == 'rejected')
                                            <option value="rejected" {{ old('status', $content->status) == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                        @endif
                                    </select>
                                    @error('status')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Category --}}
                                <div class="form-group">
                                    <label for="category">Category</label>
                                    <input type="text"
                                           class="form-control @error('category') is-invalid @enderror"
                                           id="category"
                                           name="category"
                                           value="{{ old('category', $content->category) }}"
                                           placeholder="e.g., News, Tutorial, Announcement">
                                    @error('category')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Featured Image --}}
                                <div class="form-group">
                                    <label for="featured_image">Featured Image</label>
                                    @if($content->featured_image)
                                        <div class="mb-2">
                                            <img src="{{ Storage::url($content->featured_image) }}"
                                                 alt="Current featured image"
                                                 class="img-thumbnail"
                                                 style="max-height: 150px;">
                                            <div class="checkbox mt-1">
                                                <label>
                                                    <input type="checkbox" name="remove_featured_image" value="1">
                                                    Remove current image
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                    <input type="file"
                                           class="form-control-file @error('featured_image') is-invalid @enderror"
                                           id="featured_image"
                                           name="featured_image"
                                           accept="image/*">
                                    <small class="form-text text-muted">Recommended size: 1200x630 pixels</small>
                                    @error('featured_image')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Meta Description --}}
                                <div class="form-group">
                                    <label for="meta_description">Meta Description</label>
                                    <textarea class="form-control @error('meta_description') is-invalid @enderror"
                                              id="meta_description"
                                              name="meta_description"
                                              rows="3"
                                              placeholder="Brief description for search engines">{{ old('meta_description', $content->meta_description) }}</textarea>
                                    @error('meta_description')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Tags --}}
                                <div class="form-group">
                                    <label for="tags">Tags</label>
                                    <input type="text"
                                           class="form-control @error('tags') is-invalid @enderror"
                                           id="tags"
                                           name="tags"
                                           value="{{ old('tags', $content->tags) }}"
                                           placeholder="tag1, tag2, tag3">
                                    <small class="form-text text-muted">Separate tags with commas</small>
                                    @error('tags')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                {{-- Settings --}}
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5 class="card-title">Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check">
                                            <input type="checkbox"
                                                   class="form-check-input"
                                                   id="is_published"
                                                   name="is_published"
                                                   value="1"
                                                   {{ old('is_published', $content->is_published) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_published">
                                                Publish immediately
                                            </label>
                                        </div>

                                        <div class="form-check mt-2">
                                            <input type="checkbox"
                                                   class="form-check-input"
                                                   id="allow_comments"
                                                   name="allow_comments"
                                                   value="1"
                                                   {{ old('allow_comments', $content->allow_comments ?? true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="allow_comments">
                                                Allow comments
                                            </label>
                                        </div>

                                        <div class="form-check mt-2">
                                            <input type="checkbox"
                                                   class="form-check-input"
                                                   id="is_featured"
                                                   name="is_featured"
                                                   value="1"
                                                   {{ old('is_featured', $content->is_featured) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_featured">
                                                Featured content
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Content
                            </button>
                            <a href="{{ route('subadmin.content.show', $content) }}" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>
                        @if(in_array($content->status, ['pending', 'draft', 'rejected']))
                            <button type="button" class="btn btn-danger" onclick="confirmDeleteContent()">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        @endif
                    </div>
                </form>

                @if(in_array($content->status, ['pending', 'draft', 'rejected']))
                    <form id="deleteContentForm"
                          action="{{ route('subadmin.content.delete', $content) }}"
                          method="POST"
                          class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
{{-- Include any CSS for rich text editor if needed --}}
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
@endpush

@push('scripts')
{{-- Include any JavaScript for rich text editor if needed --}}
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script>
    function confirmDeleteContent() {
        if (confirm('Are you sure you want to delete this content? This action cannot be undone.')) {
            document.getElementById('deleteContentForm').submit();
        }
    }

    // Optional: Initialize rich text editor
    // var quill = new Quill('#body', {
    //     theme: 'snow'
    // });

    // Function to handle attachment removal
    function removeAttachment(button, attachmentPath) {
        if (confirm('Are you sure you want to remove this attachment?')) {
            let removedAttachments = document.getElementById('remove_attachments').value;
            if (removedAttachments) {
                removedAttachments += ',' + attachmentPath;
            } else {
                removedAttachments = attachmentPath;
            }
            document.getElementById('remove_attachments').value = removedAttachments;

            // Remove the list item
            button.closest('li').remove();
        }
    }
</script>
@endpush
