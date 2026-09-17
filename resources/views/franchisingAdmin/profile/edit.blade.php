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
                        @if($user->profile_image)
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover" id="avatarImg">
                        @else
                            <div id="avatarPlaceholder" class="w-full h-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center text-white text-4xl font-bold">
                                {{ $user->initials }}
                            </div>
                        @endif
                    </div>
                    <button type="button" onclick="document.getElementById('avatarInput').click()" class="absolute bottom-0 right-0 bg-green-600 text-white rounded-full p-2 shadow-lg hover:bg-green-700 transition">
                        <i class="fas fa-camera text-xs"></i>
                    </button>
                </div>

                <input type="file" id="avatarInput" name="profile_image" accept="image/jpeg,image/png,image/jpg,image/gif" style="display: none;">

                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <button type="button" id="uploadAvatarBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700 transition" style="display: none;">
                        Upload Avatar
                    </button>
                    @if($user->profile_image)
                        <button type="button" id="removeAvatarBtn" class="px-4 py-2 bg-red-100 text-red-600 rounded-lg text-sm font-semibold hover:bg-red-200 transition">
                            Remove
                        </button>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-3">Click to change. JPG, PNG or GIF (max 2MB)</p>
                <p id="avatarError" class="text-xs text-red-500 mt-2 hidden"></p>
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
(() => {
    const avatarInput = document.getElementById('avatarInput');
    const uploadBtn = document.getElementById('uploadAvatarBtn');
    const avatarError = document.getElementById('avatarError');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let selectedFile = null;

    function notify(message, type = 'success') {
        if (typeof showToast === 'function') showToast(message, type);
    }

    function showError(message) {
        if (!avatarError) return;
        avatarError.textContent = message;
        avatarError.classList.toggle('hidden', !message);
    }

    avatarInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        showError('');
        if (!file) return;

        if (file.size > 2 * 1024 * 1024) {
            showError('Image must be 2MB or smaller.');
            avatarInput.value = '';
            selectedFile = null;
            return;
        }

        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = document.getElementById('avatarImg');
            const placeholder = document.getElementById('avatarPlaceholder');

            if (img) {
                img.src = ev.target.result;
            } else if (placeholder) {
                const newImg = document.createElement('img');
                newImg.id = 'avatarImg';
                newImg.src = ev.target.result;
                newImg.className = 'w-full h-full object-cover';
                newImg.alt = 'Profile preview';
                placeholder.replaceWith(newImg);
            }

            if (uploadBtn) uploadBtn.style.display = 'inline-block';
        };
        reader.readAsDataURL(file);
        selectedFile = file;
    });

    uploadBtn?.addEventListener('click', async () => {
        if (!selectedFile) return;

        const formData = new FormData();
        // Backend expects profile_image (not avatar)
        formData.append('profile_image', selectedFile);

        uploadBtn.disabled = true;
        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
        showError('');

        try {
            const response = await fetch(@json(route('franchising.profile.upload-image')), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok || !data.success) {
                const firstError = data.errors?.profile_image?.[0]
                    || data.message
                    || 'Error uploading avatar';
                showError(firstError);
                notify(firstError, 'error');
                return;
            }

            notify('Avatar updated successfully!', 'success');
            uploadBtn.style.display = 'none';
            selectedFile = null;
            setTimeout(() => location.reload(), 800);
        } catch (error) {
            console.error(error);
            showError('Error uploading avatar');
            notify('Error uploading avatar', 'error');
        } finally {
            uploadBtn.disabled = false;
            uploadBtn.innerHTML = 'Upload Avatar';
        }
    });

    document.getElementById('removeAvatarBtn')?.addEventListener('click', async () => {
        if (!confirm('Are you sure you want to remove your profile picture?')) return;

        try {
            const response = await fetch(@json(route('franchising.profile.remove-image')), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json().catch(() => ({}));
            if (data.success) {
                notify('Profile picture removed', 'success');
                location.reload();
            } else {
                notify('Could not remove profile picture', 'error');
            }
        } catch (error) {
            console.error(error);
            notify('Could not remove profile picture', 'error');
        }
    });
})();
</script>
@endpush
@endsection
