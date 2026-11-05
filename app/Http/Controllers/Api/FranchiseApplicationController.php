<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FranchiseApplicationResource;
use App\Models\Event;
use App\Models\FranchiseApplication;
use App\Models\FranchiseApplyRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

class FranchiseApplicationController extends Controller
{
    /**
     * GET /api/franchise/status
     * Posted applicant events, apply-request status, and submitted applications.
     */
    public function status(): JsonResponse
    {
        $user = Auth::user();
        $applications = $user->franchiseApplications()->latest()->get();
        $latestApplication = $applications->first();
        $postedEvents = Event::forApplicants()->latest('event_date')->get(['id', 'title', 'event_date', 'location', 'purpose']);
        $requests = $user->franchiseApplyRequests()->get()->keyBy('event_id');
        $applicationsOpen = $postedEvents->isNotEmpty();

        return response()->json([
            'success' => true,
            'data' => [
                'applications' => $applicationsOpen
                    ? FranchiseApplicationResource::collection($applications)
                    : [],
                'latest_application' => $applicationsOpen && $latestApplication
                    ? new FranchiseApplicationResource($latestApplication)
                    : null,
                'posted_events' => $postedEvents->map(function ($event) use ($requests) {
                    return [
                        'id' => $event->id,
                        'title' => $event->title,
                        'event_date' => $event->event_date,
                        'location' => $event->location,
                        'apply_request_status' => $requests->get($event->id)?->status,
                    ];
                })->values(),
                'can_apply' => $this->canSubmit($user, $latestApplication),
            ],
        ]);
    }

    /**
     * POST /api/franchise/events/{event}/request
     * Ask Super Admin for permission to submit the franchise application.
     */
    public function requestApply(Event $event): JsonResponse
    {
        $user = Auth::user();

        if (! $event->isForApplicants()) {
            return response()->json([
                'success' => false,
                'message' => 'That event is not open for apply requests.',
            ], 404);
        }

        $existing = FranchiseApplyRequest::where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        if ($existing?->isApproved()) {
            return response()->json([
                'success' => true,
                'message' => 'Your apply request is already approved. You can submit the application.',
                'data' => $this->applyRequestPayload($existing),
            ]);
        }

        if ($existing && $existing->status === 'pending') {
            return response()->json([
                'success' => true,
                'message' => 'Your apply request is already waiting for Super Admin.',
                'data' => $this->applyRequestPayload($existing),
            ]);
        }

        $applyRequest = FranchiseApplyRequest::updateOrCreate(
            ['user_id' => $user->id, 'event_id' => $event->id],
            ['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'admin_notes' => null]
        );

        try {
            NotificationService::notifySuperAdmins('apply_request_pending', [
                'title' => 'New apply request',
                'message' => $user->name . ' requested to apply for "' . $event->title . '".',
                'icon' => 'store',
                'color' => 'info',
                'link' => route('superadmin.franchise.requests'),
                'action_url' => route('superadmin.franchise.requests'),
                'action_text' => 'Set status',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to notify super admins of apply request: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Apply request sent. You can submit the application after Super Admin approves it.',
            'data' => $this->applyRequestPayload($applyRequest),
        ], 201);
    }

    /**
     * POST /api/franchise/apply
     * Submit the franchise application. Send multipart/form-data.
     */
    public function apply(Request $request): JsonResponse
    {
        $user = Auth::user();
        $blocked = $this->submissionBlock($user);

        if ($blocked) {
            return $blocked;
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
            'occupation' => 'required|string|max:255',
            'employment_status' => 'required|in:employed,self_employed,business_owner',
            'current_employer' => 'nullable|string|max:255',
            'current_position' => 'nullable|string|max:255',
            'years_of_experience' => 'nullable|integer|min:0|max:50',
            'monthly_income' => 'nullable|numeric|min:0',
            'investment_capacity' => 'required|numeric|min:0',
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|in:new,existing',
            'preferred_franchise_name' => 'required|string|max:255',
            'preferred_locations' => 'required|string',
            'additional_locations' => 'nullable|string',
            'franchise_type' => 'required|in:food,retail,service,education,other',
            'other_franchise_type' => 'nullable|string|max:255',
            'meeting_type' => 'required|in:f2f,online',
            'availability_schedule' => 'required|string',
            'additional_notes' => 'nullable|string',
            'resume' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'business_plan' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'financial_statement' => 'nullable|file|mimes:pdf|max:5120',
            'id_proof' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $documents = [];

        if ($request->hasFile('resume')) {
            $documents['resume'] = $request->file('resume')->store('franchise_docs/resumes', 'public');
        }

        if ($request->hasFile('business_plan')) {
            $documents['business_plan'] = $request->file('business_plan')->store('franchise_docs/business_plans', 'public');
        }

        if ($request->hasFile('financial_statement')) {
            $documents['financial_statement'] = $request->file('financial_statement')->store('franchise_docs/financials', 'public');
        }

        if ($request->hasFile('id_proof')) {
            $documents['id_proof'] = $request->file('id_proof')->store('franchise_docs/id_proofs', 'public');
        }

        $application = FranchiseApplication::create([
            'user_id' => $user->id,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'occupation' => $validated['occupation'],
            'employment_status' => $validated['employment_status'],
            'current_employer' => $validated['current_employer'] ?? null,
            'current_position' => $validated['current_position'] ?? null,
            'years_of_experience' => $validated['years_of_experience'] ?? null,
            'monthly_income' => $validated['monthly_income'] ?? null,
            'investment_capacity' => $validated['investment_capacity'],
            'business_name' => $validated['business_name'],
            'business_type' => $validated['business_type'],
            'preferred_franchise_name' => $validated['preferred_franchise_name'],
            'preferred_locations' => $validated['preferred_locations'],
            'additional_locations' => $validated['additional_locations'] ?? null,
            'franchise_type' => $validated['franchise_type'],
            'other_franchise_type' => $validated['other_franchise_type'] ?? null,
            'meeting_type' => $validated['meeting_type'],
            'availability_schedule' => $validated['availability_schedule'],
            'additional_notes' => $validated['additional_notes'] ?? null,
            'documents' => $documents,
            'status' => 'pending',
        ]);

        $this->notifySubmitted($application, $user);

        return response()->json([
            'success' => true,
            'message' => 'Franchise application submitted successfully. We will review it and get back to you soon.',
            'data' => new FranchiseApplicationResource($application),
        ], 201);
    }

    /**
     * DELETE /api/franchise/{id}
     * Cancel a pending franchise application.
     */
    public function cancel($id): JsonResponse
    {
        $application = FranchiseApplication::findOrFail($id);

        if ($application->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.',
            ], 403);
        }

        if (! $application->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'You can only cancel pending applications.',
            ], 422);
        }

        if ($application->documents) {
            foreach ($application->documents as $documentPath) {
                Storage::disk('public')->delete($documentPath);
            }
        }

        $businessName = $application->business_name;
        $application->delete();

        Auth::user()->notify('application_cancelled', [
            'message' => 'Your franchise application has been cancelled.',
            'business_name' => $businessName,
            'cancelled_at' => now()->toDateTimeString(),
            'icon' => 'x-circle',
            'color' => 'warning',
            'title' => 'Application Cancelled',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Franchise application cancelled successfully.',
        ]);
    }

    private function submissionBlock(User $user): ?JsonResponse
    {
        if (! Event::forApplicants()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Franchise applications open after Super Admin posts an event.',
            ], 403);
        }

        if (! $user->hasApprovedFranchiseApplyRequest()) {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin must approve your apply request before you can submit the application.',
            ], 403);
        }

        if ($user->hasPendingFranchiseApplication()) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending franchise application.',
            ], 422);
        }

        if ($user->ownsApprovedFranchiseApplication()) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an approved franchise application.',
            ], 422);
        }

        return null;
    }

    private function canSubmit(User $user, ?FranchiseApplication $latestApplication): bool
    {
        return $user->hasApprovedFranchiseApplyRequest() && (
            ! $latestApplication
            || (! $latestApplication->isPending() && ! $latestApplication->isApproved())
        );
    }

    private function applyRequestPayload(FranchiseApplyRequest $applyRequest): array
    {
        return [
            'id' => $applyRequest->id,
            'event_id' => $applyRequest->event_id,
            'status' => $applyRequest->status,
        ];
    }

    private function notifySubmitted(FranchiseApplication $application, User $user): void
    {
        try {
            $statusRoute = match ($user->role) {
                'guest' => 'guest.franchise.status',
                'working' => 'working.franchise.status',
                default => 'nonWorking.franchise.status',
            };

            $user->notify('franchise_application_submitted', [
                'message' => 'Your franchise application has been submitted successfully. We will review it and get back to you soon.',
                'application_id' => $application->id,
                'business_name' => $application->business_name,
                'submitted_at' => now()->toDateTimeString(),
                'link' => route($statusRoute),
                'icon' => 'send',
                'color' => 'success',
                'title' => 'Application Submitted',
            ]);

            $adminLink = Route::has('subadmin.franchise.show')
                ? route('subadmin.franchise.show', $application->id)
                : url('/subadmin/franchise/applications/' . $application->id);

            NotificationService::notifyAdmins('new_franchise_application', [
                'message' => 'New franchise application received from: ' . $user->name,
                'application_id' => $application->id,
                'applicant_name' => $user->name,
                'applicant_email' => $user->email,
                'business_name' => $application->business_name,
                'link' => $adminLink,
                'icon' => 'briefcase',
                'color' => 'info',
                'title' => 'New Franchise Application',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send franchise application notifications: ' . $e->getMessage());
        }
    }
}
