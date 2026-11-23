<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberModule;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MemberModuleController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->input('filter', 'all');
        $allowedFilters = array_merge(['all', 'published', 'draft'], MemberModule::audienceRoles());
        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        $query = MemberModule::with('creator')->latest();

        if ($filter === 'published') {
            $query->where('is_published', true);
        } elseif ($filter === 'draft') {
            $query->where('is_published', false);
        } elseif (in_array($filter, MemberModule::audienceRoles(), true)) {
            $query->where('viewable_by', 'LIKE', '%"'.$filter.'"%');
        }

        $modules = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => MemberModule::count(),
            'published' => MemberModule::where('is_published', true)->count(),
            'draft' => MemberModule::where('is_published', false)->count(),
        ];
        foreach (MemberModule::audienceRoles() as $role) {
            $counts[$role] = MemberModule::where('viewable_by', 'LIKE', '%"'.$role.'"%')->count();
        }

        return view('superadmin.modules.index', compact('modules', 'filter', 'counts'));
    }

    public function create(): View
    {
        return view('superadmin.modules.create', [
            'audienceRoles' => MemberModule::audienceRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $filePath = null;
        $fileType = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store('member_modules', 'public');
            $fileType = $file->getClientOriginalExtension();
        }

        $audience = array_values(array_unique($validated['viewable_by']));

        $module = MemberModule::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'file_path' => $filePath,
            'file_type' => $fileType,
            'video_url' => $validated['type'] === 'video' ? ($validated['video_url'] ?? null) : null,
            'viewable_by' => $audience,
            'is_published' => $request->boolean('is_published', true),
            'created_by' => Auth::id(),
            'view_count' => 0,
        ]);

        if ($module->is_published) {
            NotificationService::notifyRole($audience, 'member_module_published', [
                'title' => 'New module',
                'message' => 'A new module was posted: "'.$module->title.'".',
                'icon' => 'book-open',
                'color' => 'success',
            ]);
        }

        $labels = collect($audience)->map(fn ($role) => User::formatRoleLabel($role))->implode(', ');

        return redirect()
            ->route('superadmin.modules.index')
            ->with('success', 'Module published for: '.$labels.'.');
    }

    public function show(MemberModule $module): View
    {
        $module->load('creator');

        return view('superadmin.modules.show', compact('module'));
    }

    public function edit(MemberModule $module): View
    {
        return view('superadmin.modules.edit', [
            'module' => $module,
            'audienceRoles' => MemberModule::audienceRoles(),
        ]);
    }

    public function update(Request $request, MemberModule $module): RedirectResponse
    {
        $validated = $this->validated($request, updating: true);

        $payload = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'viewable_by' => array_values(array_unique($validated['viewable_by'])),
            'is_published' => $request->boolean('is_published', true),
            'video_url' => $validated['type'] === 'video' ? ($validated['video_url'] ?? null) : null,
        ];

        if ($request->boolean('remove_file') && $module->file_path) {
            Storage::disk('public')->delete($module->file_path);
            $payload['file_path'] = null;
            $payload['file_type'] = null;
        }

        if ($request->hasFile('file')) {
            if ($module->file_path) {
                Storage::disk('public')->delete($module->file_path);
            }
            $file = $request->file('file');
            $payload['file_path'] = $file->store('member_modules', 'public');
            $payload['file_type'] = $file->getClientOriginalExtension();
        }

        $willHaveFile = ! empty($payload['file_path'] ?? $module->file_path);
        if ($validated['type'] === 'video' && ! $willHaveFile && empty($payload['video_url'])) {
            return back()->withInput()->withErrors([
                'video_url' => 'Add a video URL or upload a video file.',
            ]);
        }

        $module->update($payload);

        return redirect()
            ->route('superadmin.modules.show', $module)
            ->with('success', 'Module updated.');
    }

    public function destroy(MemberModule $module): RedirectResponse
    {
        if ($module->file_path) {
            Storage::disk('public')->delete($module->file_path);
        }
        $module->delete();

        return redirect()
            ->route('superadmin.modules.index')
            ->with('success', 'Module deleted.');
    }

    private function validated(Request $request, bool $updating = false): array
    {
        $roles = implode(',', MemberModule::audienceRoles());

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:text,image,video,pdf,file',
            'file' => ($updating ? 'nullable' : 'nullable').'|file|max:20480',
            'video_url' => 'nullable|url',
            'viewable_by' => 'required|array|min:1',
            'viewable_by.*' => 'in:'.$roles,
            'is_published' => 'nullable|boolean',
            'remove_file' => 'nullable|boolean',
        ]);

        if ($validated['type'] === 'video' && ! $updating && ! $request->hasFile('file') && empty($validated['video_url'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'video_url' => 'Add a video URL or upload a video file.',
            ]);
        }

        return $validated;
    }
}
