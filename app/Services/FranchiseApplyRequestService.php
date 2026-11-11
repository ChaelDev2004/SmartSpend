<?php

namespace App\Services;

use App\Models\Event;
use App\Models\FranchiseApplyRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class FranchiseApplyRequestService
{
    /**
     * Member asks Super Admin for permission to open the franchise application.
     *
     * @return array{request: FranchiseApplyRequest, created: bool, already_pending: bool, already_approved: bool}
     */
    public function request(Event $event, User $user): array
    {
        if (! $event->isForApplicants()) {
            throw ValidationException::withMessages([
                'event' => 'That event is not open for apply requests.',
            ]);
        }

        $existing = FranchiseApplyRequest::where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        if ($existing?->isApproved()) {
            return [
                'request' => $existing,
                'created' => false,
                'already_pending' => false,
                'already_approved' => true,
            ];
        }

        if ($existing && $existing->status === 'pending') {
            return [
                'request' => $existing,
                'created' => false,
                'already_pending' => true,
                'already_approved' => false,
            ];
        }

        $applyRequest = FranchiseApplyRequest::updateOrCreate(
            ['user_id' => $user->id, 'event_id' => $event->id],
            ['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'admin_notes' => null]
        );

        NotificationService::notifySuperAdmins('apply_request_pending', [
            'title' => 'New apply request',
            'message' => $user->name . ' requested to apply for "' . $event->title . '".',
            'icon' => 'store',
            'color' => 'info',
            'link' => route('superadmin.franchise.requests'),
            'action_url' => route('superadmin.franchise.requests'),
            'action_text' => 'Set status',
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);

        return [
            'request' => $applyRequest,
            'created' => true,
            'already_pending' => false,
            'already_approved' => false,
        ];
    }
}
