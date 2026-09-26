<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show user profile
     */
    public function show()
    {
        return $this->settings();
    }

    /**
     * Account settings / editable profile for every signed-in role.
     */
    public function settings()
    {
        $user = Auth::user();

        // Guests only browse content/events/docs — no profile management.
        if (($user->role ?? null) === 'guest') {
            return redirect()
                ->route('guest.dashboard')
                ->with('warning', 'Profile settings are unavailable for guest accounts.');
        }

        // Super Admin uses the Soft UI profile page.
        if (($user->role ?? null) === 'super_admin') {
            return redirect()->route('profile');
        }

        $user->loadMissing('profile');

        return view('account.profile', [
            'user' => $user,
            'layout' => $this->layoutFor($user),
        ]);
    }

    /**
     * Show edit profile form
     */
    public function edit()
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    /**
     * Update profile information
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        if (($user->role ?? null) === 'guest') {
            return redirect()
                ->route('guest.dashboard')
                ->with('warning', 'Profile settings are unavailable for guest accounts.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (Schema::hasColumn('users', 'phone')) {
            $userData['phone'] = $validated['phone'] ?? null;
        }

        $user->update($userData);

        if (Schema::hasTable('profiles')) {
            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'bio' => $validated['bio'] ?? null,
                ]
            );
        }

        if ($request->boolean('remove_image') && $user->profile_image) {
            Storage::disk('public')->delete($user->profile_image);
            $user->update(['profile_image' => null]);
        }

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $user->update([
                'profile_image' => $request->file('profile_image')->store('profiles', 'public'),
            ]);
        }

        return redirect()->route('account.profile')->with('success', 'Profile updated successfully.');
    }


    /**
     * Show edit profile image form
     */
    public function editImage()
    {
        $user = Auth::user();
        return view('profile.edit-image', compact('user'));
    }

    /**
     * Update profile image
     */
    public function updateImage(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'profile_image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // Delete old image if exists
            if ($user->profile_image && Storage::exists('public/' . $user->profile_image)) {
                Storage::delete('public/' . $user->profile_image);
            }

            // Store new image
            $imagePath = $request->file('profile_image')->store('profile-images', 'public');

            // Update user profile image
            $user->profile_image = $imagePath;
            $user->save();

            return redirect()->route('profile.edit-image')
                ->with('success', 'Profile image updated successfully!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to update profile image: ' . $e->getMessage());
        }
    }

    /**
     * Remove profile image
     */
    public function removeImage()
    {
        $user = Auth::user();

        try {
            if ($user->profile_image && Storage::exists('public/' . $user->profile_image)) {
                Storage::delete('public/' . $user->profile_image);
                $user->profile_image = null;
                $user->save();
            }

            return redirect()->route('account.profile')
                ->with('success', 'Profile image removed successfully!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to remove profile image: ' . $e->getMessage());
        }
    }

    /**
     * Show change password form
     */
    public function showChangePassword()
    {
        return view('profile.change-password');
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('account.profile')
            ->with('success', 'Password changed successfully.');
    }

    /**
     * Delete account
     */
    public function destroy(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        // Delete profile image if exists
        if ($user->profile_image && Storage::exists('public/' . $user->profile_image)) {
            Storage::delete('public/' . $user->profile_image);
        }

        // Logout user
        Auth::logout();

        // Delete user
        $user->delete();

        // Invalidate session and regenerate token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')
            ->with('success', 'Your account has been deleted successfully.');
    }

    private function layoutFor(User $user): string
    {
        return match ($user->role) {
            'super_admin' => 'layouts.account-app',
            'sub_admin' => 'layouts.sub-admin',
            'franchising_admin' => 'layouts.franchising-admin',
            'instructor_admin' => 'layouts.instructor',
            'cbma_student' => 'layouts.student',
            'working' => 'layouts.working',
            'non_working' => 'layouts.nonworking',
            'guest' => 'layouts.account-app',
            default => 'layouts.account-app',
        };
    }
}
