<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\InstructorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Show the instructor profile page.
     */
    public function show()
    {
        $user    = auth()->user();

        // Load or create the instructor-specific profile row
        $profile = InstructorProfile::firstOrCreate(
            ['user_id' => $user->id]
        );

        return view('instructor.profile', compact('user', 'profile'));
    }

    /**
     * Update basic personal information (user table).
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'name'  => \App\Support\PersonName::rules(),
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
        ]);

        $user->update([
            'name'  => $request->name,
            'email' => $request->email,
        ]);

        return back()->with('success', 'Personal information updated successfully.');
    }

    /**
     * Update instructor-specific profile fields (instructor_profiles table).
     */
    public function updateInstructorInfo(Request $request)
    {
        $request->validate([
            'department'     => 'nullable|string|max:255',
            'employee_id'    => 'nullable|string|max:100',
            'specialization' => 'nullable|string|max:255',
            'phone'          => 'nullable|string|max:20',
            'bio'            => 'nullable|string|max:300',
            'city'           => 'nullable|string|max:100',
            'province'       => 'nullable|string|max:100',
        ]);

        InstructorProfile::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'department'     => $request->department,
                'employee_id'    => $request->employee_id,
                'specialization' => $request->specialization,
                'phone'          => $request->phone,
                'bio'            => $request->bio,
                'city'           => $request->city,
                'province'       => $request->province,
            ]
        );

        return back()->with('success', 'Instructor profile updated successfully.');
    }

    /**
     * Update password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->uncompromised(),
            ],
        ]);

        $user = auth()->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()
                ->withErrors(['current_password' => 'The current password you entered is incorrect.'])
                ->withInput();
        }

        if (Hash::check($request->password, $user->password)) {
            return back()
                ->withErrors(['password' => 'Your new password cannot be the same as your current password.'])
                ->withInput();
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    /**
     * Update profile photo.
     */
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'profile_image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,gif,webp',
                'max:2048',
                'dimensions:min_width=50,min_height=50',
            ],
        ]);

        $user = auth()->user();

        // Delete old image if it exists
        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $path = $request->file('profile_image')->store('profile_images', 'public');

        $user->update(['profile_image' => $path]);

        return back()->with('success', 'Profile photo updated successfully.');
    }

    /**
     * Remove profile photo.
     */
    public function removeAvatar()
    {
        $user = auth()->user();

        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $user->update(['profile_image' => null]);

        return back()->with('success', 'Profile photo removed.');
    }
}
