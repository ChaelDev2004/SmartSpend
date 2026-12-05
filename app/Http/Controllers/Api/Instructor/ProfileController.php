<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Models\InstructorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use App\Http\Resources\InstructorProfileResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    /**
     * Get instructor profile data.
     */
    public function show(): JsonResponse
    {
        $user = auth()->user();

        // Load or create the instructor-specific profile row
        $profile = InstructorProfile::firstOrCreate(
            ['user_id' => $user->id]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'user' => new UserResource($user),
                'profile' => new InstructorProfileResource($profile),
            ]
        ]);
    }

    /**
     * Update basic personal information (user table).
     */
    public function update(Request $request): JsonResponse
    {
        $user = auth()->user();

        $request->validate([
            'name' => \App\Support\PersonName::rules(),
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Personal information updated successfully.',
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Update instructor-specific profile fields (instructor_profiles table).
     */
    public function updateInstructorInfo(Request $request): JsonResponse
    {
        $request->validate([
            'department' => 'nullable|string|max:255',
            'employee_id' => 'nullable|string|max:100',
            'specialization' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:300',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
        ]);

        $profile = InstructorProfile::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'department' => $request->department,
                'employee_id' => $request->employee_id,
                'specialization' => $request->specialization,
                'phone' => $request->phone,
                'bio' => $request->bio,
                'city' => $request->city,
                'province' => $request->province,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Instructor profile updated successfully.',
            'data' => new InstructorProfileResource($profile)
        ]);
    }

    /**
     * Update password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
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

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The current password you entered is incorrect.',
                'errors' => ['current_password' => ['The current password you entered is incorrect.']]
            ], 422);
        }

        if (Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Your new password cannot be the same as your current password.',
                'errors' => ['password' => ['Your new password cannot be the same as your current password.']]
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.'
        ]);
    }

    /**
     * Update profile photo.
     */
    public function updateAvatar(Request $request): JsonResponse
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

        return response()->json([
            'success' => true,
            'message' => 'Profile photo updated successfully.',
            'data' => [
                'profile_image' => asset('storage/' . $path),
                'profile_image_path' => $path
            ]
        ]);
    }

    /**
     * Remove profile photo.
     */
    public function removeAvatar(): JsonResponse
    {
        $user = auth()->user();

        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $user->update(['profile_image' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Profile photo removed successfully.'
        ]);
    }

    /**
     * Get instructor profile statistics.
     */
    public function statistics(): JsonResponse
    {
        $user = auth()->user();

        // Add any instructor-specific statistics here
        // For example: courses count, students count, etc.
        $statistics = [
            'total_courses' => $user->courses()->count(),
            'published_courses' => $user->courses()->where('status', 'published')->count(),
            'total_students' => $user->courses()->withCount('enrollments')->get()->sum('enrollments_count'),
            'total_reviews' => $user->courses()->withCount('reviews')->get()->sum('reviews_count'),
            'average_rating' => $user->courses()->avg('rating'),
        ];

        return response()->json([
            'success' => true,
            'data' => $statistics
        ]);
    }
}
