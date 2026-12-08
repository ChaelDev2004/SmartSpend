<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // ✅ REGISTER
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6'
        ]);

    $user = User::create([
    'name' => $request->name,
    'email' => $request->email,
    'password' => Hash::make($request->password),
   'role' => $request->role ?? 'guest',
    'status' => 'active',
    'is_active' => true,
]);

        // Email the account confirmation (same template as admin-created accounts).
        // The user chose their own password, so it is not repeated in the email.
        $emailSent = false;
        try {
            \Illuminate\Support\Facades\Mail::to($user->email)
                ->send(new \App\Mail\SendUserCredentials($user, null));
            $emailSent = true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Registration email failed for user '.$user->id.': '.$e->getMessage());
        }

        // Create token manually to ensure it works
        $token = $this->createPersonalToken($user);

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'status' => $user->status,
                    'profile_image' => $user->profile_image,
                    'created_at' => $user->created_at,
                ],
                'token' => $token,
                'token_type' => 'Bearer'
            ],
            'email_sent' => $emailSent,
        ], 201);
    }

public function login(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'password' => 'required'
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials!'
        ], 401);
    }

    if ($user->isLoginDisabled()) {
        $user->tokens()->delete();

        return response()->json([
            'success' => false,
            'message' => User::loginDisabledMessage(),
        ], 403);
    }

    // Delete existing tokens
    $user->tokens()->delete();

    // Create new token
    $token = $this->createPersonalToken($user);

    // Update last login
    $user->update(['last_login_at' => now()]);

    try {
        \App\Services\NotificationService::notifySecretariesStaffLoggedIn($user);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('Failed to notify secretaries of API login', [
            'user_id' => $user->id,
            'error' => $e->getMessage(),
        ]);
    }

    return response()->json([
        'success' => true,
        'message' => 'Login successful',
        'data' => [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role_label,
                'is_active' => $user->is_active,
                'status' => $user->status,
                'profile_image' => $user->profile_image,
                'has_approved_franchise' => $user->hasApprovedFranchiseApplication(),
                'can_post' => $user->canCreateMemberPosts(),
                'can_post_mop' => $user->hasApprovedFranchiseApplication(),
                'created_at' => $user->created_at,
                'last_login_at' => $user->last_login_at,
            ],
            'token' => $token,
            'token_type' => 'Bearer'
        ]
    ]);
}

    // ✅ LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    // ✅ GET CURRENT USER
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role_label,
                'is_active' => $user->is_active,
                'status' => $user->status,
                'profile_image' => $user->profile_image,
                'has_approved_franchise' => $user->hasApprovedFranchiseApplication(),
                'can_post' => $user->canCreateMemberPosts(),
                'can_post_mop' => $user->hasApprovedFranchiseApplication(),
                'created_at' => $user->created_at,
            ]
        ]);
    }

    /**
     * Create a personal access token manually
     * This ensures tokens are created correctly
     */
    private function createPersonalToken($user)
    {
        $plainTextToken = Str::random(80);

        $token = $user->tokens()->create([
            'name' => 'auth_token',
            'token' => hash('sha256', $plainTextToken),
            'abilities' => ['*'],
        ]);

        return $token->id . '|' . $plainTextToken;
    }
}
