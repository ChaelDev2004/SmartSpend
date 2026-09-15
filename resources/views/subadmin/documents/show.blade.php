@extends('layouts.sub-admin')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">{{ $document->title }}</h1>
            <p class="text-muted mb-0">Document Details</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="btn-group" role="group">
                <a href="{{ route('subadmin.documents.view', $document) }}"
                   class="btn btn-primary" target="_blank">
                    <i class="fas fa-eye"></i> View Document
                </a>
                <a href="{{ route('subadmin.documents.download', $document) }}"
                   class="btn btn-success">
                    <i class="fas fa-download"></i> Download
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Document Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-2 text-center">
                            <i class="{{ $document->file_icon }} fa-4x mb-3"></i>
                            <div class="badge bg-secondary">{{ strtoupper($document->file_type) }}</div>
                        </div>
                        <div class="col-md-10">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">File Name:</th>
                                    <td>{{ $document->file_name }}</td>
                                </tr>
                                <tr>
                                    <th>File Size:</th>
                                    <td>{{ $document->file_size_formatted }}</td>
                                </tr>
                                <tr>
                                    <th>Category:</th>
                                    <td>{{ $document->category ?? 'Uncategorized' }}</td>
                                </tr>
                                <tr>
                                    <th>Description:</th>
                                    <td>{{ $document->description ?? 'No description provided' }}</td>
                                </tr>
                                <tr>
                                    <th>Viewable By:</th>
                                    <td>
                                        @foreach(json_decode($document->viewable_by) as $role)
                                            <span class="badge bg-info me-1">{{ $role }}</span>
                                        @endforeach
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if($document->is_featured)
                                            <span class="badge bg-warning">Featured</span>
                                        @endif
                                        @if($document->is_published)
                                            <span class="badge bg-success">Published</span>
                                        @else
                                            <span class="badge bg-secondary">Draft</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if($document->description)
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Full Description</h6>
                </div>
                <div class="card-body">
                    {!! nl2br(e($document->description)) !!}
                </div>
            </div>
            @endif

            <div class="card mb-4">
                <div class="card-body">
                    <x-content-viewer
                        :files="[\App\Support\FilePreview::fromStorage($document->file_path, $document->file_name, $document->file_type)]"
                        heading="Document preview"
                    />
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Document Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="display-4">{{ $document->download_count }}</div>
                        <p class="text-muted">Total Downloads</p>
                    </div>

                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Uploaded By:</span>
                            <strong>{{ $document->uploader->name }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Upload Date:</span>
                            <strong>{{ $document->created_at->format('M d, Y H:i') }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Last Updated:</span>
                            <strong>{{ $document->updated_at->format('M d, Y H:i') }}</strong>
                        </li>
                        @if($document->deleted_at)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Deleted:</span>
                            <strong class="text-danger">{{ $document->deleted_at->format('M d, Y H:i') }}</strong>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('subadmin.documents.edit', $document) }}"
                           class="btn btn-warning">
                            <i class="fas fa-edit"></i> Edit Document
                        </a>

                        <form action="{{ route('subadmin.documents.toggle-status', $document) }}"
                              method="POST" class="d-grid">
                            @csrf
                            <button type="submit" class="btn btn-{{ $document->is_published ? 'secondary' : 'success' }}">
                                <i class="fas fa-eye{{ $document->is_published ? '-slash' : '' }}"></i>
                                {{ $document->is_published ? 'Unpublish' : 'Publish' }}
                            </button>
                        </form>

                        <form action="{{ route('subadmin.documents.toggle-featured', $document) }}"
                              method="POST" class="d-grid">
                            @csrf
                            <button type="submit" class="btn btn-{{ $document->is_featured ? 'secondary' : 'warning' }}">
                                <i class="fas fa-star{{ $document->is_featured ? '' : '-and-crescent' }}"></i>
                                {{ $document->is_featured ? 'Remove Featured' : 'Mark as Featured' }}
                            </button>
                        </form>

                        <button type="button" class="btn btn-danger delete-document"
                                data-id="{{ $document->id }}">
                            <i class="fas fa-trash"></i> Delete Document
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.delete-document').click(function() {
        if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
            $.ajax({
                url: '{{ route("subadmin.documents.destroy", $document) }}',
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    window.location.href = '{{ route("subadmin.documents.index") }}';
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                }
            });
        }
    });
});
</script>
@endpush
