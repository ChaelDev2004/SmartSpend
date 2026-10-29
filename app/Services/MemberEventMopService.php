<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MemberEventMopService
{
    public function wantsMop(array $validated): bool
    {
        return in_array($validated['purpose'] ?? null, [Event::PURPOSE_MOP, 'mop'], true);
    }

    public function baseRules(bool $requireFutureDate = true): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => $requireFutureDate
                ? 'required|date|after_or_equal:today'
                : 'required|date',
            'location' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp,mp4,mov,webm|max:20480',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'remove_image' => 'nullable|boolean',
            'purpose' => 'nullable|in:MOP,mop,free',
            'payment_amount' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|numeric|min:1',
            'paid_slots' => 'nullable|integer|min:1',
            'payment_method' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|in:gcash,maya,bank',
            'payment_account_name' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|string|max:255',
            'payment_account_number' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|string|max:50',
            'payment_qr' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'remove_payment_qr' => 'nullable|boolean',
            'mop_roles' => 'nullable|required_if:purpose,MOP|required_if:purpose,mop|array|min:1',
            'mop_roles.*' => 'in:guest,working,non_working',
        ];
    }

    public function assertCanPostMop(User $user): void
    {
        if (! $user->hasApprovedFranchiseApplication()) {
            throw ValidationException::withMessages([
                'purpose' => 'MOP events unlock after your franchise application is approved.',
            ]);
        }
    }

    public function assertMopQrPresent(Request $request, ?Event $event = null): void
    {
        $hasExistingQr = filled($event?->payment_qr_path) && ! $request->boolean('remove_payment_qr');

        if (! $request->hasFile('payment_qr') && ! $hasExistingQr) {
            throw ValidationException::withMessages([
                'payment_qr' => 'Please upload a payment QR image for MOP events.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function mopPayload(Request $request, array $validated, ?Event $event = null): array
    {
        if (! $this->wantsMop($validated)) {
            if ($event?->payment_qr_path) {
                Storage::disk('public')->delete($event->payment_qr_path);
            }

            return [
                'purpose' => null,
                'payment_enabled' => false,
                'payment_amount' => null,
                'paid_slots' => $event?->paid_slots ?? 50,
                'payment_method' => $event?->payment_method ?? 'gcash',
                'payment_account_name' => null,
                'payment_account_number' => null,
                'payment_qr_path' => null,
                'mop_roles' => null,
            ];
        }

        $qrPath = $event?->payment_qr_path;

        if ($request->boolean('remove_payment_qr') && $qrPath) {
            Storage::disk('public')->delete($qrPath);
            $qrPath = null;
        }

        if ($request->hasFile('payment_qr')) {
            if ($qrPath) {
                Storage::disk('public')->delete($qrPath);
            }
            $qrPath = $request->file('payment_qr')->store('events/payment_qr', 'public');
        }

        return [
            'purpose' => Event::PURPOSE_MOP,
            'payment_enabled' => true,
            'payment_amount' => $validated['payment_amount'] ?? $event?->payment_amount,
            'paid_slots' => $validated['paid_slots'] ?? ($event?->paid_slots ?? 50),
            'payment_method' => $validated['payment_method'] ?? ($event?->payment_method ?? 'gcash'),
            'payment_account_name' => $validated['payment_account_name'] ?? $event?->payment_account_name,
            'payment_account_number' => $validated['payment_account_number'] ?? $event?->payment_account_number,
            'payment_qr_path' => $qrPath,
            'mop_roles' => array_values($validated['mop_roles'] ?? ($event?->mop_roles ?? [])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function imagePayload(Request $request, ?Event $event = null): array
    {
        $imagePath = $event?->image;

        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('events', 'public');
        } elseif ($request->hasFile('file')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('file')->store('events', 'public');
        }

        return ['image' => $imagePath];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolve(Request $request, User $user, ?Event $event = null, bool $requireFutureDate = true): array
    {
        $validated = $request->validate($this->baseRules($requireFutureDate));

        if (! array_key_exists('purpose', $validated) || $validated['purpose'] === null) {
            $validated['purpose'] = $event?->isMop() ? Event::PURPOSE_MOP : 'free';
        }

        if ($this->wantsMop($validated)) {
            // Creating MOP or upgrading a free event requires an approved franchise.
            // Updating an existing MOP event is allowed for the owner.
            if (! $event?->isMop()) {
                $this->assertCanPostMop($user);
            }
            $this->assertMopQrPresent($request, $event);
        }

        return array_merge([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? null,
        ], $this->imagePayload($request, $event), $this->mopPayload($request, $validated, $event));
    }
}
