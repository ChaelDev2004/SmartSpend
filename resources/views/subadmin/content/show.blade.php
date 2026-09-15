{{-- resources/views/subadmin/content/show.blade.php --}}
@extends('layouts.sub-admin')

@section('title', 'View Content: ' . $content->title)

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-eye"></i> {{ $content->title }}
        </h1>
        <div>
            <a href="{{ route('subadmin.content.edit', $content) }}" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>
            <a href="{{ route('subadmin.content.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Content Details</h6>
                </div>
                <div class="card-body">
                    {{-- Status Badge --}}
                    <div class="mb-3">
                        @if($content->status == 'pending')
                            <span class="badge badge-warning p-2">Pending Approval</span>
                        @elseif($content->status == 'approved')
                            <span class="badge badge-success p-2">Approved</span>
                        @elseif($content->status == 'rejected')
                            <span class="badge badge-danger p-2">Rejected</span>
                        @elseif($content->status == 'draft')
                            <span class="badge badge-secondary p-2">Draft</span>
                        @endif

                        <span class="badge badge-info p-2 ml-2">{{ $content->type ?? 'No Type' }}</span>
                        @if($content->category)
                            <span class="badge badge-primary p-2 ml-2">{{ $content->category }}</span>
                        @endif
                    </div>

                    {{-- Title --}}
                    <h4 class="mb-3">{{ $content->title }}</h4>

                    {{-- Content Body --}}
                    <div class="mb-4">
                        <h6 class="font-weight-bold">Content:</h6>
                        <div class="text-justify">
                            {!! nl2br(e($content->body)) !!}
                        </div>
                    </div>

                    {{-- Media preview --}}
                    @php
                        $previewFiles = \App\Support\FilePreview::items(array_merge(
                            \App\Support\FilePreview::fromImages($content->images ?? []),
                            array_filter([\App\Support\FilePreview::fromStorage($content->file_path)])
                        ));
                    @endphp
                    @if(count($previewFiles) || $content->video_url)
                        <div class="mb-4">
                            <x-content-viewer :files="$previewFiles" :video-url="$content->video_url" heading="Media" />
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            {{-- Information Card --}}
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Information</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th style="width: 40%">ID:</th>
                            <td>#{{ $content->id }}</td>
                        </tr>
                        <tr>
                            <th>Type:</th>
                            <td>
                                <span class="badge badge-info">{{ ucfirst($content->type) }}</span>
                            </td>
                        </tr>
                        @if($content->category)
                        <tr>
                            <th>Category:</th>
                            <td>
                                <span class="badge badge-primary">{{ $content->category }}</span>
                            </td>
                        </tr>
                        @endif
                        @if($content->video_url)
                        <tr>
                            <th>Video URL:</th>
                            <td>
                                <a href="{{ $content->video_url }}" target="_blank" class="text-truncate d-block" style="max-width: 200px;">
                                    {{ Str::limit($content->video_url, 30) }}
                                </a>
                            </td>
                        </tr>
                        @endif
                        <tr>
                            <th>Status:</th>
                            <td>
                                @if($content->status == 'pending')
                                    <span class="badge badge-warning">Pending</span>
                                @elseif($content->status == 'approved')
                                    <span class="badge badge-success">Approved</span>
                                @elseif($content->status == 'rejected')
                                    <span class="badge badge-danger">Rejected</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Views:</th>
                            <td>{{ $content->view_count ?? 0 }}</td>
                        </tr>
                        <tr>
                            <th>Created By:</th>
                            <td>{{ $content->creator->name ?? 'Unknown' }}</td>
                        </tr>
                        <tr>
                            <th>Created:</th>
                            <td>{{ $content->created_at->format('M d, Y h:i A') }}</td>
                        </tr>
                        <tr>
                            <th>Last Updated:</th>
                            <td>{{ $content->updated_at->diffForHumans() }}</td>
                        </tr>
                    </table>

                    @if($content->tags && count($content->tags) > 0)
                        <hr>
                        <h6 class="font-weight-bold">Tags:</h6>
                        <div>
                            @foreach($content->tags as $tag)
                                <span class="badge badge-secondary p-2 mr-1 mb-1">{{ $tag }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Actions Card --}}
            @if(in_array($content->status, ['pending', 'draft', 'rejected']))
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Actions</h6>
                </div>
                <div class="card-body">
                    <a href="{{ route('subadmin.content.edit', $content) }}"
                       class="btn btn-warning btn-block mb-2">
                        <i class="fas fa-edit"></i> Edit Content
                    </a>

                    <form action="{{ route('subadmin.content.destroy', $content) }}"
                          method="POST"
                          onsubmit="return confirm('Are you sure you want to delete this content?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-block">
                            <i class="fas fa-trash"></i> Delete Content
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Image Modal --}}
<div class="modal fade" id="imageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Image Preview</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalImage" class="img-fluid">
            </div>
            <div class="modal-footer">
                <a href="" id="modalDownloadBtn" class="btn btn-primary" download>
                    <i class="fas fa-download"></i> Download
                </a>
                <a href="" id="modalOpenBtn" class="btn btn-info" target="_blank">
                    <i class="fas fa-external-link-alt"></i> Open in New Tab
                </a>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Function to show image modal
    function showImageModal(imageSrc) {
        const modal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');
        const modalDownloadBtn = document.getElementById('modalDownloadBtn');
        const modalOpenBtn = document.getElementById('modalOpenBtn');

        modalImage.src = imageSrc;
        modalDownloadBtn.href = imageSrc;
        modalOpenBtn.href = imageSrc;

        $('#imageModal').modal('show');
    }

    // Add click event to all images to open in modal
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.content-image').forEach(img => {
            img.addEventListener('click', function() {
                showImageModal(this.src);
            });
        });
    });
</script>
@endpush
@endsection
