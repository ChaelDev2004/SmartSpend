<?php

namespace App\Services;

use App\Mail\FranchiseApplicationStatus;
use App\Models\FranchiseApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class BusinessAccountProvisionService
{
    /**
     * Approve a franchise application and convert the applicant to role business
     * on the same account (no new login / credentials).
     *
     * @return array{user: User, application: FranchiseApplication, message: string}
     */
    public function approveAndConvert(FranchiseApplication $application, User $actor, ?string $adminNotes = null): array
    {
        if (! in_array($application->status, ['pending', 'under_review', 'more_info_required'], true)) {
            throw ValidationException::withMessages([
                'application' => 'This application cannot be approved at this time.',
            ]);
        }

        if ($application->isProvisioned()) {
            throw ValidationException::withMessages([
                'application' => 'This application already has an activated business account.',
            ]);
        }

        $application->loadMissing('user');
        $applicant = $application->user;

        if (! $applicant) {
            throw ValidationException::withMessages([
                'application' => 'Applicant account is missing for this application.',
            ]);
        }

        DB::transaction(function () use ($application, $actor, $adminNotes, $applicant) {
            $application->update([
                'status' => 'approved',
                'admin_notes' => $adminNotes,
                'approved_at' => now(),
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'business_user_id' => $applicant->id,
                'provisioned_at' => now(),
                'provisioned_by' => $actor->id,
            ]);

            $applicant->forceFill([
                'role' => 'business',
                'franchise_approved_at' => now(),
                'is_active' => true,
                'status' => 'active',
            ])->save();
        });

        $application->refresh()->load(['user', 'businessUser', 'reviewer', 'provisioner']);
        $applicant->refresh();

        $this->notifyApproved($application, $adminNotes);
        $this->notifyStaff($applicant, $actor);

        return [
            'user' => $applicant,
            'application' => $application,
            'message' => "Franchise approved. {$applicant->name} is now a business account and can post MOP events.",
        ];
    }

    /**
     * Activate business role for an already-approved application that was never converted.
     *
     * @return array{user: User, application: FranchiseApplication, message: string}
     */
    public function activateBusiness(FranchiseApplication $application, User $actor): array
    {
        if ($application->status !== 'approved') {
            throw ValidationException::withMessages([
                'application' => 'Only approved applications can be activated.',
            ]);
        }

        if ($application->isProvisioned()) {
            throw ValidationException::withMessages([
                'application' => 'This application already has an activated business account.',
            ]);
        }

        $application->loadMissing('user');
        $applicant = $application->user;

        if (! $applicant) {
            throw ValidationException::withMessages([
                'application' => 'Applicant account is missing for this application.',
            ]);
        }

        DB::transaction(function () use ($application, $actor, $applicant) {
            $application->update([
                'business_user_id' => $applicant->id,
                'provisioned_at' => now(),
                'provisioned_by' => $actor->id,
            ]);

            $applicant->forceFill([
                'role' => 'business',
                'franchise_approved_at' => $applicant->franchise_approved_at ?? now(),
                'is_active' => true,
                'status' => 'active',
            ])->save();
        });

        $application->refresh()->load(['user', 'businessUser', 'reviewer', 'provisioner']);
        $applicant->refresh();

        try {
            $applicant->notify('franchise_application_approved', [
                'title' => 'Business Account Activated',
                'message' => 'Your account can now post MOP and regular events. Open the app dashboard to see your franchise details.',
                'application_id' => $application->id,
                'icon' => 'check-circle',
                'color' => 'success',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Business activate notify failed: ' . $e->getMessage());
        }

        $this->notifyStaff($applicant, $actor);

        return [
            'user' => $applicant,
            'application' => $application,
            'message' => "Business account activated for {$applicant->name}. They can post MOP events with this login.",
        ];
    }

    private function notifyApproved(FranchiseApplication $application, ?string $adminNotes): void
    {
        try {
            NotificationService::notifyFranchiseApplicationStatus($application, 'approved', $adminNotes);
        } catch (\Throwable $e) {
            Log::warning('Franchise approval notification failed: ' . $e->getMessage());
        }

        $user = $application->user;
        if (! $user?->email) {
            return;
        }

        try {
            Mail::to($user->email)->send(new FranchiseApplicationStatus([
                'application' => $application,
                'status' => 'approved',
                'admin_notes' => $adminNotes,
                'user' => $user,
            ]));
        } catch (\Throwable $e) {
            Log::warning('Franchise approval email failed: ' . $e->getMessage());
        }
    }

    private function notifyStaff(User $user, User $actor): void
    {
        $notificationData = [
            'title' => 'Business Account Activated',
            'message' => "{$user->name} ({$user->email}) was converted to role: {$user->role_label}",
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'created_by' => $actor->name,
            'created_at' => now()->toDateTimeString(),
            'icon' => 'user-check',
            'color' => 'success',
        ];

        try {
            $actor->notify('user_account_created', $notificationData);

            User::where('role', 'super_admin')
                ->where('id', '!=', $actor->id)
                ->get()
                ->each(fn (User $admin) => $admin->notify('user_account_created', $notificationData));
        } catch (\Throwable $e) {
            Log::warning('Business convert staff notify failed: ' . $e->getMessage());
        }
    }
}
