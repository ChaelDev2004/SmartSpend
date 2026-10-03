@extends('layouts.franchising-admin')

@section('title', 'Edit Content & Ad')
@section('icon', 'edit')
@section('subtitle', 'Update content or advertisement')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <a href="{{ route('franchisingAdmin.content.index') }}" class="text-sm font-medium text-gray-700 hover:text-green-600">
            Content & Ads
        </a>
    </li>
    <li aria-current="page">
        <div class="flex items-center">
            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Edit</span>
        </div>
    </li>
@endsection

@section('header-actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('franchisingAdmin.content.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-all">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Content
        </a>
        <form action="{{ route('franchisingAdmin.content.destroy', $content) }}"
              method="POST"
              onsubmit="return confirm('Delete this content/ad permanently?');">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition-all">
                <i class="fas fa-trash mr-2"></i>
                Delete
            </button>
        </form>
    </div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h2 class="text-xl font-bold text-gray-800">Edit Content / Ad</h2>
            <p class="text-gray-600 mt-1">Update details, status, or attachment.</p>
        </div>

        <form action="{{ route('franchisingAdmin.content.update', $content) }}" method="POST" enctype="multipart/form-data" class="p-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-6">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-2">
                        Title <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" value="{{ old('title', $content->title) }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium text-gray-700 mb-2">
                        Body / Description <span class="text-red-500">*</span>
                    </label>
                    <textarea id="body" name="body" rows="6" required
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">{{ old('body', $content->body) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                            Type <span class="text-red-500">*</span>
                        </label>
                        <select id="type" name="type" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            @foreach($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $content->type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <input type="text" id="category" name="category" value="{{ old('category', $content->category ?? 'general') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select id="status" name="status" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        <option value="pending" @selected(old('status', $content->status) === 'pending')>Pending</option>
                        <option value="approved" @selected(old('status', $content->status) === 'approved')>Approved</option>
                        <option value="rejected" @selected(old('status', $content->status) === 'rejected')>Rejected</option>
                    </select>
                </div>

                <div id="videoUrlField" class="{{ old('type', $content->type) === 'video' ? '' : 'hidden' }}">
                    <label for="video_url" class="block text-sm font-medium text-gray-700 mb-2">Video URL</label>
                    <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $content->video_url) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                </div>

                @if($content->file_path)
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-700">
                        Current file: <code>{{ $content->file_path }}</code>
                        <label class="mt-2 flex items-center gap-2">
                            <input type="checkbox" name="remove_file" value="1">
                            Remove current file
                        </label>
                    </div>
                @endif

                <div>
                    <label for="file" class="block text-sm font-medium text-gray-700 mb-2">Replace Attachment</label>
                    <input type="file" id="file" name="file"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <a href="{{ route('franchisingAdmin.content.index') }}"
                       class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Cancel</a>
                    <button type="submit"
                            class="px-5 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="mt-6 bg-white rounded-xl shadow-md overflow-hidden border border-rose-100">
        <div class="px-6 py-4 border-b border-rose-100 bg-rose-50">
            <h3 class="text-lg font-bold text-rose-700">Danger zone</h3>
            <p class="text-sm text-rose-600 mt-1">Deleting removes this content/ad permanently, including its attachment.</p>
        </div>
        <div class="p-6">
            <form action="{{ route('franchisingAdmin.content.destroy', $content) }}"
                  method="POST"
                  onsubmit="return confirm('Delete this content/ad permanently?');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition-all">
                    <i class="fas fa-trash mr-2"></i>
                    Delete content / ad
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const typeSelect = document.getElementById('type');
    const videoUrlField = document.getElementById('videoUrlField');
    function toggleVideo() {
        videoUrlField.classList.toggle('hidden', typeSelect.value !== 'video');
    }
    typeSelect.addEventListener('change', toggleVideo);
</script>
@endsection
