<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentManagementController extends Controller
{
    public function __construct(private DocumentManagementService $documents)
    {
        $this->middleware(['auth', 'role:super_admin,admin']);
    }

    public function index(Request $request)
    {
        $query = Document::with('uploader');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('file_type') && $request->file_type !== 'all') {
            $query->where('file_type', $request->file_type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            match ($request->status) {
                'published' => $query->where('is_published', true),
                'unpublished' => $query->where('is_published', false),
                'featured' => $query->where('is_featured', true),
                default => null,
            };
        }

        $documents = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total_documents' => Document::count(),
            'published_documents' => Document::where('is_published', true)->count(),
            'featured_documents' => Document::where('is_featured', true)->count(),
            'total_downloads' => (int) Document::sum('download_count'),
        ];

        $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
        $fileTypes = Document::distinct()->whereNotNull('file_type')->orderBy('file_type')->pluck('file_type');

        return view('superadmin.documents.index', compact('documents', 'stats', 'categories', 'fileTypes'));
    }

    public function create()
    {
        $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
        $userRoles = DocumentManagementService::allowedRoles();

        return view('superadmin.documents.create', compact('categories', 'userRoles'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateDocument($request, true);
        $this->documents->store($validated, $request->file('file'), Auth::id(), $request);

        return redirect()
            ->route('superadmin.documents.index')
            ->with('success', 'Document uploaded successfully.');
    }

    public function show(Document $document)
    {
        $document->load('uploader');

        return view('superadmin.documents.show', compact('document'));
    }

    public function edit(Document $document)
    {
        $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
        $userRoles = DocumentManagementService::allowedRoles();

        return view('superadmin.documents.edit', compact('document', 'categories', 'userRoles'));
    }

    public function update(Request $request, Document $document)
    {
        $validated = $this->validateDocument($request, false);
        $this->documents->update($document, $validated, $request, $request->file('file'));

        return redirect()
            ->route('superadmin.documents.index')
            ->with('success', 'Document updated successfully.');
    }

    public function destroy(Document $document)
    {
        $this->documents->delete($document);

        return redirect()
            ->route('superadmin.documents.index')
            ->with('success', 'Document deleted successfully.');
    }

    public function download(Document $document)
    {
        return $this->documents->download($document, Auth::id());
    }

    public function view(Document $document)
    {
        return $this->documents->viewInline($document, Auth::id());
    }

    public function toggleStatus(Document $document)
    {
        $document->update(['is_published' => !$document->is_published]);

        return back()->with('success', $document->is_published ? 'Document published.' : 'Document unpublished.');
    }

    public function toggleFeatured(Document $document)
    {
        $document->update(['is_featured' => !$document->is_featured]);

        return back()->with('success', $document->is_featured ? 'Document featured.' : 'Document unfeatured.');
    }

    private function validateDocument(Request $request, bool $fileRequired): array
    {
        $roles = implode(',', DocumentManagementService::allowedRoles());
        $fileRule = ($fileRequired ? 'required|' : 'nullable|') . 'file|' . DocumentManagementService::mimeRule();

        return $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'file' => $fileRule,
            'viewable_by' => 'required|array|min:1',
            'viewable_by.*' => 'in:' . $roles,
            'is_published' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'requires_login' => 'nullable|boolean',
            'password' => 'nullable|string|min:6|max:100',
            'expires_at' => 'nullable|date|after:now',
            'remove_password' => 'nullable|boolean',
        ]);
    }
}
