<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Display a listing of all users.
     */
    public function index(Request $request)
    {
        $users = User::all();
        $authName = $request->user()?->name;

        return response()->json([
            'auth_name' => $authName,
            'users' => $users,
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        // Generate QR code for instructor_admin
        if ($user->role === 'instructor_admin') {
            $qrContent = route('attendance.scan', [
                'instructor_id' => $user->id,
                'token' => Str::random(20),
            ]);

            $qrImage = 'qr/instructor_' . $user->id . '.png';
            QrCode::format('png')->size(300)->generate($qrContent, public_path($qrImage));

            $user->qr_code_path = $qrImage;
            $user->save();
        }

        return response()->json([
            'message' => 'User created successfully',
            'user' => $user,
            'qr_code_path' => $user->qr_code_path ?? null,
        ], 201);
    }

    /**
     * Display a single user.
     */
    public function show($id)
    {
        $user = User::findOrFail($id);

        return response()->json($user);
    }

    /**
     * EDIT / UPDATE USER (with profile image)
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'profile_image' => 'nullable|image|max:2048',
        ]);

        // Handle password update
        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        // Handle profile image upload
        if ($request->hasFile('profile_image')) {

            // Delete old image
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }

            // Store new image
            $validated['profile_image'] = $request
                ->file('profile_image')
                ->store('profiles', 'public');
        }

        $user->update($validated);

        // Generate QR code if role is instructor_admin
        if (($validated['role'] ?? $user->role) === 'instructor_admin') {

            $qrContent = route('attendance.scan', [
                'instructor_id' => $user->id,
                'token' => Str::random(20),
            ]);

            $qrImage = 'qr/instructor_' . $user->id . '.png';
            QrCode::format('png')->size(300)->generate($qrContent, public_path($qrImage));

            $user->qr_code_path = $qrImage;
            $user->save();
        }

        return response()->json([
            'message' => 'User updated successfully',
            'user' => $user,
            'profile_image_url' => $user->profile_image
                ? asset('storage/' . $user->profile_image)
                : null,
            'qr_code_path' => $user->qr_code_path ?? null,
        ]);
    }

    /**
     * Delete a user.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Delete profile image if exists
        if ($user->profile_image) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ]);
    }
}
