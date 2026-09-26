<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminProfileController extends Controller
{
    /**
     * GET /api/admin/profile
     */
    public function show()
    {
        $user = Auth::user()->loadMissing('profile');

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
        ]);
    }

    /**
     * PUT /api/admin/profile  (also accepts POST + _method=PUT for multipart)
     * Update admin / super_admin profile fields and optional profile image.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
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
            if (Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }
            $user->update(['profile_image' => null]);
        }

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $user->update([
                'profile_image' => $request->file('profile_image')->store('profiles', 'public'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => new UserResource($user->fresh()->load('profile')),
        ]);
    }

    /**
     * DELETE /api/admin/profile/avatar
     */
    public function removeAvatar()
    {
        $user = Auth::user();

        if ($user->profile_image) {
            if (Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }
            $user->update(['profile_image' => null]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile image removed successfully.',
            'data' => new UserResource($user->fresh()->loadMissing('profile')),
        ]);
    }
}
