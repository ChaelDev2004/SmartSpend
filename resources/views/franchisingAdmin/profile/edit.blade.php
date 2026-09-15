@extends('layouts.franchising-admin')

@section('title', 'Edit Profile')
@section('subtitle', 'Update your profile information')
@section('icon', 'user-edit')

@section('header-actions')
    <a href="{{ route('franchising.profile.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-sm font-semibold transition flex items-center gap-2">
        <i class="fas fa-arrow-left"></i> Back to Profile
    </a>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Avatar Section --}}
        <div class="lg:col-span-1">
            <div class="card text-center">
                <h3 class="font-bold text-gray-800 mb-4">Profile Picture</h3>

                <div class="relative inline-block mx-auto">
                    <div id="avatarPreview" class="w-32 h-32 mx-auto rounded-full overflow-hidden border-4 border-green-100 cursor-pointer" onclick="document.getElementById('avatarInput').click()">
                        @if($user->avatar)
                            <img src="{{ Storage::url($user->avatar) }}" alt="{{ $user->name }}" class="w-full h-full object-cover" id="avatarImg">
                        @else
                            <div id="avatarPlaceholder" class="w-full h-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center text-white text-4xl font-bold">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <button type="button" onclick="document.getElementById('avatarInput').click()" class="absolute bottom-0 right-0 bg-green-600 text-white rounded-full p-2 shadow-lg hover:bg-green-700 transition">
                        <i class="fas fa-camera text-xs"></i>
                    </button>
                </div>

                <input type="file" id="avatarInput" accept="image/*" style="display: none;">

                <div class="mt-4">
                    <button type="button" id="uploadAvatarBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700 transition" style="display: none;">
                        Upload Avatar
                    </button>
                    @if($user->avatar)
                        <button type="button" id="removeAvatarBtn" class="px-4 py-2 bg-red-100 text-red-600 rounded-lg text-sm font-semibold hover:bg-red-200 transition ml-2">
                            Remove
                        </button>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-3">Click to change. JPG, PNG or GIF (max 2MB)</p>
            </div>
        </div>

        {{-- Edit Form --}}
        <div class="lg:col-span-2">
            <div class="card">
                <h3 class="font-bold text-gray-800 mb-4">Personal Information</h3>

                <form action="{{ route('franchising.profile.update') }}" method="POST" enctype="multipart/form-data" id="profileForm">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        {{-- Name --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name *</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 @error('name') border-red-500 @enderror"
                                   required>
                            @error('name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address *</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 @error('email') border-red-500 @enderror"
                                   required>
                            @error('email')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 @error('phone') border-red-500 @enderror"
                                   placeholder="+1 234 567 8900">
                            @error('phone')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Bio --}}
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Bio</label>
                            <textarea name="bio" rows="4"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 @error('bio') border-red-500 @enderror"
                                      placeholder="Tell us about yourself...">{{ old('bio', $user->bio) }}</textarea>
                            @error('bio')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-gray-500 mt-1">Maximum 500 characters</p>
                        </div>

                        {{-- Buttons --}}
                        <div class="flex justify-end gap-3 pt-4">
                            <a href="{{ route('franchising.profile.index') }}" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                                Cancel
                            </a>
                            <button type="submit" class="px-6 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-semibold transition">
                                Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Change Password Section --}}
            <div class="card mt-6">
                <h3 class="font-bold text-gray-800 mb-4">Change Password</h3>

                <form action="{{ route('franchising.profile.change-password') }}" method="POST">
                    @csrf

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Current Password *</label>
                            <input type="password" name="current_password"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 @error('current_password') border-red-500 @enderror"
                                   required>
                            @error('current_password')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">New Password *</label>
                            <input type="password" name="password"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 @error('password') border-red-500 @enderror"
                                   required>
                            @error('password')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm New Password *</label>
                            <input type="password" name="password_confirmation"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"
                                   required>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition">
                                Update Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Avatar upload handling
const avatarInput = document.getElementById('avatarInput');
const uploadBtn = document.getElementById('uploadAvatarBtn');
const avatarPreview = document.getElementById('avatarPreview');
let selectedFile = null;

avatarInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById('avatarImg');
            const placeholder = document.getElementById('avatarPlaceholder');

            if (img) {
                img.src = e.target.result;
            } else if (placeholder) {
                // Replace placeholder with image
                const newImg = document.createElement('img');
                newImg.id = 'avatarImg';
                newImg.src = e.target.result;
                newImg.className = 'w-full h-full object-cover';
                placeholder.parentNode.replaceChild(newImg, placeholder);
            } else {
                // Update existing image
                document.getElementById('avatarImg').src = e.target.result;
            }

            uploadBtn.style.display = 'inline-block';
        };
        reader.readAsDataURL(file);
        selectedFile = file;
    }
});

uploadBtn?.addEventListener('click', function() {
    if (!selectedFile) return;

    const formData = new FormData();
    formData.append('avatar', selectedFile);
    formData.append('_token', '{{ csrf_token() }}');

    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

   fetch('{{ route("franchising.profile.upload-image") }}', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Avatar updated successfully!', 'success');
            uploadBtn.style.display = 'none';
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('Error uploading avatar', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error uploading avatar', 'error');
    })
    .finally(() => {
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = 'Upload Avatar';
    });
});

// Remove avatar
document.getElementById('removeAvatarBtn')?.addEventListener('click', function() {
    if (confirm('Are you sure you want to remove your profile picture?')) {
        fetch('{{ route("franchising.profile.remove-image") }}', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
});

// Show toast function
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.innerHTML = `
        <div class="bg-white border border-${type === 'success' ? 'green' : 'red'}-200 rounded-lg shadow-lg p-4 flex items-center gap-3">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} text-${type === 'success' ? 'green' : 'red'}-500"></i>
            <span class="text-sm text-gray-700">${message}</span>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
</script>
@endpush
@endsection
