<?php

namespace App\Services;

use App\Mail\SendUserCredentials;
use App\Models\FranchiseApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BusinessAccountProvisionService
{
    /**
     * Create the business login for an approved franchise application.
     *
     * @return array{user: User, email_sent: bool, temporary_password: ?string, message: string}
     */
    public function provision(FranchiseApplication $application, User $actor, string $name, string $email): array
    {
        if ($application->status !== 'approved') {
            throw ValidationException::withMessages([
                'application' => 'Only approved applications can be provisioned.',
            ]);
        }

        if ($application->isProvisioned()) {
            throw ValidationException::withMessages([
                'application' => 'This application already has a business account.',
            ]);
        }

        $password = Str::random(10);
        $businessUser = null;

        DB::transaction(function () use ($application, $actor, $name, $email, $password, &$businessUser) {
            $businessUser = User::create([
                'name' => $name,
                'email' => $email,
                'role' => 'business',
                'password' => $password,
                'is_active' => true,
                'status' => 'active',
                'franchise_approved_at' => now(),
            ]);

            $application->update([
                'business_user_id' => $businessUser->id,
                'provisioned_at' => now(),
                'provisioned_by' => $actor->id,
            ]);
        });

        $emailSent = false;

        try {
            Mail::to($businessUser->email)->send(new SendUserCredentials($businessUser, $password));
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::error('Business credential email failed: ' . $e->getMessage());
        }

        $application->loadMissing('user');

        if ($application->user) {
            try {
                $application->user->notify('franchise_application_approved', [
                    'title' => 'Business Account Ready',
                    'message' => 'Your business account was created at ' . $businessUser->email . '. Check that inbox for login credentials. Your member account is unchanged.',
                    'application_id' => $application->id,
                    'business_email' => $businessUser->email,
                    'icon' => 'check-circle',
                    'color' => 'success',
                ]);
            } catch (\Throwable $e) {
                Log::warning('Business provision applicant notify failed: ' . $e->getMessage());
            }
        }

        $this->notifyStaff($businessUser, $actor);

        $message = $emailSent
            ? "Business account created for {$application->business_name}. Login credentials sent to {$businessUser->email}."
            : "Business account created for {$application->business_name}. Email could not be sent.";

        return [
            'user' => $businessUser,
            'email_sent' => $emailSent,
            'temporary_password' => $emailSent ? null : $password,
            'message' => $message,
        ];
    }

    private function notifyStaff(User $user, User $createdBy): void
    {
        $notificationData = [
            'title' => 'New User Created',
            'message' => "A new user account has been created for {$user->name} ({$user->email}) with role: {$user->role_label}",
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'created_by' => $createdBy->name,
            'created_at' => now()->toDateTimeString(),
            'icon' => 'user-plus',
            'color' => 'info',
        ];

        try {
            $createdBy->notify('user_account_created', $notificationData);

            User::where('role', 'super_admin')
                ->where('id', '!=', $createdBy->id)
                ->get()
                ->each(fn (User $admin) => $admin->notify('user_account_created', $notificationData));
        } catch (\Throwable $e) {
            Log::warning('Business provision staff notify failed: ' . $e->getMessage());
        }
    }
}
