<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SecretaryDocumentController extends Controller
{
    public function __construct(private DocumentManagementService $documents)
    {
        $this->middleware(['auth', 'role:secretary']);
    }

    public function index(Request $request)
    {
        $query = Document::with('uploader')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->get('mine') === '1') {
            $query->where('uploaded_by', Auth::id());
        }

        $documents = $query->paginate(12)->withQueryString();

        $stats = [
            'mine' => Document::where('uploaded_by', Auth::id())->count(),
            'published' => Document::where('is_published', true)->count(),
            'total' => Document::count(),
        ];

        return view('secretary.documents.index', compact('documents', 'stats'));
    }

    public function create()
    {
        $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
        $userRoles = DocumentManagementService::allowedRoles();

        return view('secretary.documents.create', compact('categories', 'userRoles'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateDocument($request, true);
        $this->documents->store($validated, $request->file('file'), Auth::id(), $request);

        return redirect()
            ->route('secretary.documents.index')
            ->with('success', 'Document sent successfully.');
    }

    public function show(Document $document)
    {
        $document->load('uploader');

        return view('secretary.documents.show', compact('document'));
    }

    public function destroy(Document $document)
    {
        $this->ensureOwner($document);
        $this->documents->delete($document);

        return redirect()
            ->route('secretary.documents.index')
            ->with('success', 'Document deleted.');
    }

    public function download(Document $document)
    {
        return $this->documents->download($document, Auth::id());
    }

    public function view(Document $document)
    {
        return $this->documents->viewInline($document, Auth::id());
    }

    private function ensureOwner(Document $document): void
    {
        if ((int) $document->uploaded_by !== (int) Auth::id()) {
            abort(403, 'You can only manage documents you sent.');
        }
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
            'requires_login' => 'nullable|boolean',
            'password' => 'nullable|string|min:6|max:100',
            'expires_at' => 'nullable|date|after:now',
        ]);
    }
}
