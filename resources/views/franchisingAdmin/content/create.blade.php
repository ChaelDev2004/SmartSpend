@extends('layouts.franchising-admin')

@section('title', 'Create Content & Ad')
@section('icon', 'plus-circle')
@section('subtitle', 'Create new content or advertisement')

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
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Create</span>
        </div>
    </li>
@endsection

@section('header-actions')
    <a href="{{ route('franchisingAdmin.content.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-all">
        <i class="fas fa-arrow-left mr-2"></i>
        Back to Content
    </a>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h2 class="text-xl font-bold text-gray-800">Create Content / Ad</h2>
            <p class="text-gray-600 mt-1">Franchise admins can publish ads immediately or save as pending.</p>
        </div>

        <form action="{{ route('franchisingAdmin.content.store') }}" method="POST" enctype="multipart/form-data" class="p-6">
            @csrf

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
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                           placeholder="Enter content or ad title">
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium text-gray-700 mb-2">
                        Body / Description <span class="text-red-500">*</span>
                    </label>
                    <textarea id="body" name="body" rows="6" required
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                              placeholder="Write the ad copy or content...">{{ old('body') }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                            Type <span class="text-red-500">*</span>
                        </label>
                        <select id="type" name="type" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            @foreach($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', 'text') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <input type="text" id="category" name="category" value="{{ old('category', 'general') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                               placeholder="e.g. general, promo, announcement">
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Publish Status</label>
                    <select id="status" name="status"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        <option value="approved" @selected(old('status', 'approved') === 'approved')>Approved (live now)</option>
                        <option value="pending" @selected(old('status') === 'pending')>Pending</option>
                    </select>
                </div>

                <div id="videoUrlField" class="hidden">
                    <label for="video_url" class="block text-sm font-medium text-gray-700 mb-2">Video URL</label>
                    <input type="url" id="video_url" name="video_url" value="{{ old('video_url') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                           placeholder="https://...">
                </div>

                <div>
                    <label for="file" class="block text-sm font-medium text-gray-700 mb-2">Attachment (optional)</label>
                    <input type="file" id="file" name="file"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    <p class="mt-1 text-xs text-gray-500">Max 10MB. Images, PDF, or video file.</p>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <a href="{{ route('franchisingAdmin.content.index') }}"
                       class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Cancel</a>
                    <button type="submit"
                            class="px-5 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                        <i class="fas fa-save mr-2"></i> Create Content
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const typeSelect = document.getElementById('type');
    const videoUrlField = document.getElementById('videoUrlField');
    function toggleVideo() {
        videoUrlField.classList.toggle('hidden', typeSelect.value !== 'video');
    }
    typeSelect.addEventListener('change', toggleVideo);
    toggleVideo();
</script>
@endsection
