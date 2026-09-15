<x-layouts.app>
    @section('content')
    <div class="max-w-4xl mx-auto py-8 px-4">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Update Profile Image</h1>
            <p class="text-gray-600 mt-2">Upload a new profile picture or remove the existing one.</p>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    <span class="text-green-800 font-medium">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                    <span class="text-red-800 font-medium">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <!-- Current Profile Card -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
                <!-- Current Image -->
                <div class="text-center">
                    @if($user->profile_image)
                        <div class="relative">
                            <img src="{{ asset('storage/' . $user->profile_image) }}"
                                 alt="Current Profile Image"
                                 class="w-40 h-40 rounded-full object-cover border-4 border-gray-100 shadow-lg"
                                 id="currentImage">
                            <div class="mt-4">
                                <form action="{{ route('profile.remove-image') }}" method="POST"
                                      onsubmit="return confirm('Are you sure you want to remove your profile image?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition text-sm font-medium">
                                        <i class="fas fa-trash mr-2"></i>Remove Image
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="w-40 h-40 rounded-full bg-gradient-to-r from-blue-500 to-purple-500 flex items-center justify-center text-5xl font-bold text-white border-4 border-gray-100 shadow-lg">
                            {{ substr($user->name, 0, 1) }}
                        </div>
                        <p class="mt-4 text-gray-500 text-sm">No profile image set</p>
                    @endif
                </div>

                <!-- Upload Form -->
                <div class="flex-1">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Upload New Image</h3>

                    <form action="{{ route('profile.update-image') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                        @csrf

                        <!-- File Input -->
                        <div class="mb-6">
                            <label for="profile_image" class="block text-sm font-medium text-gray-700 mb-2">
                                Choose Image
                            </label>
                            <div class="relative">
                                <input type="file"
                                       name="profile_image"
                                       id="profile_image"
                                       accept="image/*"
                                       class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                       required
                                       onchange="previewImage(event)">
                                @error('profile_image')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <p class="mt-2 text-sm text-gray-500">
                                Max file size: 2MB. Supported formats: JPG, PNG, GIF, WEBP.
                            </p>
                        </div>

                        <!-- Preview -->
                        <div class="mb-6">
                            <div id="imagePreviewContainer" class="hidden">
                                <p class="text-sm font-medium text-gray-700 mb-2">Preview:</p>
                                <div class="flex items-center space-x-4">
                                    <img id="imagePreview"
                                         class="w-24 h-24 rounded-full object-cover border-2 border-gray-300">
                                    <div>
                                        <p class="text-sm text-gray-600" id="fileName"></p>
                                        <p class="text-xs text-gray-500" id="fileSize"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex space-x-3">
                            <button type="submit"
                                    class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium shadow-sm">
                                <i class="fas fa-upload mr-2"></i>Upload Image
                            </button>
                            <a href="{{ route('profile.show') }}"
                               class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition font-medium">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tips -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-blue-900 mb-3 flex items-center">
                <i class="fas fa-lightbulb mr-2"></i>Tips for best results
            </h3>
            <ul class="space-y-2 text-blue-800">
                <li class="flex items-start">
                    <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                    <span>Use a square image (1:1 aspect ratio) for best results</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                    <span>Ensure good lighting and a clear background</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                    <span>Recommended size: 400x400 pixels or larger</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                    <span>Make sure your face is clearly visible</span>
                </li>
            </ul>
        </div>
    </div>

    <script>
        function previewImage(event) {
            const input = event.target;
            const preview = document.getElementById('imagePreview');
            const previewContainer = document.getElementById('imagePreviewContainer');
            const fileName = document.getElementById('fileName');
            const fileSize = document.getElementById('fileSize');

            if (input.files && input.files[0]) {
                const file = input.files[0];

                // Update file info
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);

                // Create preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                previewContainer.classList.add('hidden');
            }
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // Validate file size before upload
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('profile_image');
            const maxSize = 2 * 1024 * 1024; // 2MB in bytes

            if (fileInput.files.length > 0) {
                const fileSize = fileInput.files[0].size;

                if (fileSize > maxSize) {
                    e.preventDefault();
                    alert('File size exceeds 2MB limit. Please choose a smaller image.');
                    return false;
                }

                // Check file type
                const fileType = fileInput.files[0].type;
                const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

                if (!validTypes.includes(fileType)) {
                    e.preventDefault();
                    alert('Invalid file type. Please upload JPG, PNG, GIF, or WEBP image.');
                    return false;
                }
            }
        });
    </script>
    @endsection
</x-layouts.app>
