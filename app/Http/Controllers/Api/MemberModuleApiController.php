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

        $query = $this->visibleQuery($moduleRole)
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

        if (! $this->canView($module, $moduleRole)) {
            return response()->json([
                'success' => false,
                'message' => 'This module is not available for your role.',
            ], 404);
        }

        $module->loadMissing(['creator', 'classModule']);
        $module->increment('view_count');

        $related = $this->visibleQuery($moduleRole)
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
        $moduleRole = $this->moduleRole($user);

        if (! $this->canView($module, $moduleRole)) {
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

    private function visibleQuery(string $moduleRole)
    {
        return MemberModule::query()->visibleForRole($moduleRole);
    }

    private function canView(MemberModule $module, string $moduleRole): bool
    {
        return $module->isVisibleForRole($moduleRole);
    }

    private function moduleRole(?User $user): string
    {
        if ($user) {
            return $user->effectiveMemberRole();
        }

        return 'guest';
    }
}
