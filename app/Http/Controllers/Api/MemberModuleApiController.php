<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberModuleResource;
use App\Models\MemberModule;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberModuleApiController extends Controller
{
    /**
     * GET .../modules
     * Role-specific modules posted by Super Admin (not Content).
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $moduleRole = $this->moduleRole($user);

        $query = MemberModule::query()
            ->published()
            ->viewableBy($moduleRole)
            ->with('creator')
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

        if (! $module->is_published || ! $module->isViewableBy($moduleRole)) {
            return response()->json([
                'success' => false,
                'message' => 'This module is not available for your role.',
            ], 404);
        }

        $module->loadMissing('creator');
        $module->increment('view_count');

        $related = MemberModule::query()
            ->published()
            ->viewableBy($moduleRole)
            ->with('creator')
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

    private function moduleRole(?User $user): string
    {
        if ($user) {
            return $user->effectiveMemberRole();
        }

        return 'guest';
    }
}
