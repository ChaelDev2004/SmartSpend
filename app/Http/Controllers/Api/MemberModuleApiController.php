<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberModuleResource;
use App\Models\MemberModule;
use App\Models\User;
use App\Support\FilePreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberModuleApiController extends Controller
{
    /**
     * GET .../modules
     * Role-specific modules posted by Super Admin, plus instructor modules
     * published to guests.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $moduleRole = $this->moduleRole($user);
        $viewerRoles = $this->viewerRoles($user);

        $query = $this->visibleQuery($viewerRoles)
            ->with(['creator', 'classModule'])
            ->latest();

        if ($request->filled('search')) {
            $search = (string) $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $perPage = min(50, max(1, (int) $request->get('per_page', 20)));
        $modules = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => [
                'module_role' => $moduleRole,
                'module_label' => User::formatRoleLabel($moduleRole),
                'modules' => MemberModuleResource::collection($modules->getCollection())->resolve(),
            ],
            'meta' => [
                'current_page' => $modules->currentPage(),
                'last_page' => $modules->lastPage(),
                'per_page' => $modules->perPage(),
                'total' => $modules->total(),
            ],
        ]);
    }

    /**
     * GET .../modules/{module}
     */
    public function show(MemberModule $module): JsonResponse
    {
        $user = Auth::user();
        $moduleRole = $this->moduleRole($user);
        $viewerRoles = $this->viewerRoles($user);

        if (! $this->canView($module, $viewerRoles)) {
            return response()->json([
                'success' => false,
                'message' => 'This module is not available for your role.',
            ], 404);
        }

        $module->loadMissing(['creator', 'classModule']);
        $module->increment('view_count');

        $related = $this->visibleQuery($viewerRoles)
            ->with(['creator', 'classModule'])
            ->where('id', '!=', $module->id)
            ->when($module->type, fn ($q) => $q->where('type', $module->type))
            ->latest()
            ->take(4)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'module_role' => $moduleRole,
                'module_label' => User::formatRoleLabel($moduleRole),
                'module' => (new MemberModuleResource($module))->resolve(),
                'related' => MemberModuleResource::collection($related)->resolve(),
            ],
        ]);
    }

    /**
     * GET .../modules/{module}/attachments/{attachmentId}/download
     */
    public function downloadAttachment(Request $request, MemberModule $module, string $attachmentId): mixed
    {
        $user = Auth::user();

        if (! $this->canView($module, $this->viewerRoles($user))) {
            return response()->json([
                'success' => false,
                'message' => 'This module is not available for your role.',
            ], 404);
        }

        $module->loadMissing('classModule');
        $classModule = $module->classModule;

        if ($classModule) {
            $attachment = FilePreview::findAttachment($classModule->attachments ?? [], $attachmentId);
            if (! $attachment || empty($attachment['path'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachment not found.',
                ], 404);
            }

            return FilePreview::respond(
                $request,
                (string) $attachment['path'],
                (string) ($attachment['original_name'] ?? basename((string) $attachment['path'])),
                $attachment['mime_type'] ?? $attachment['type'] ?? null,
                $request->boolean('inline')
            );
        }

        if ($module->file_path && in_array($attachmentId, ['file', (string) $module->id], true)) {
            return FilePreview::respond(
                $request,
                (string) $module->file_path,
                basename((string) $module->file_path),
                $module->file_type,
                $request->boolean('inline')
            );
        }

        return response()->json([
            'success' => false,
            'message' => 'Attachment not found.',
        ], 404);
    }

    /**
     * Roles that see the guest dashboard. Like an instructor in guest mode,
     * they read the guest feed (incl. instructor guest modules) and are
     * labelled "Guest" — never "Working Student".
     */
    private const GUEST_DASHBOARD_ROLES = ['guest', 'working', 'non_working'];

    /**
     * @param  array<int, string>  $roles
     */
    private function visibleQuery(array $roles)
    {
        return MemberModule::query()->where(function ($q) use ($roles) {
            foreach ($roles as $role) {
                $q->orWhere(fn ($sub) => $sub->visibleForRole($role));
            }
        });
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function canView(MemberModule $module, array $roles): bool
    {
        foreach ($roles as $role) {
            if ($module->isVisibleForRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Role reported to the app (module_role / module_label).
     */
    private function moduleRole(?User $user): string
    {
        $role = $user ? $user->effectiveMemberRole() : 'guest';

        return in_array($role, self::GUEST_DASHBOARD_ROLES, true) ? 'guest' : $role;
    }

    /**
     * Roles whose modules this user may read: guest-dashboard users get the
     * guest feed plus anything Super Admin targeted at their own role.
     *
     * @return array<int, string>
     */
    private function viewerRoles(?User $user): array
    {
        $role = $user ? $user->effectiveMemberRole() : 'guest';

        if (in_array($role, self::GUEST_DASHBOARD_ROLES, true)) {
            return array_values(array_unique(['guest', $role]));
        }

        return [$role];
    }
}
