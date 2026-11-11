<?php

namespace App\Http\Controllers\Api\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecretaryDocumentController extends Controller
{
    public function __construct(private DocumentManagementService $documents)
    {
        $this->middleware(['auth:sanctum', 'role:secretary']);
    }

    /**
     * GET /api/secretary/documents?search=&mine=1&per_page=12
     */
    public function index(Request $request): JsonResponse
    {
        $query = Document::with('uploader:id,name,email')->latest();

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

        $perPage = min((int) $request->get('per_page', 12), 100);
        $documents = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => collect($documents->items())->map(fn (Document $d) => $this->formatDocument($d)),
            'meta' => $this->paginationMeta($documents),
            'stats' => [
                'mine' => Document::where('uploaded_by', Auth::id())->count(),
                'published' => Document::where('is_published', true)->count(),
                'total' => Document::count(),
            ],
            'categories' => Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category'),
            'allowed_roles' => DocumentManagementService::allowedRoles(),
        ]);
    }

    /**
     * GET /api/secretary/documents/meta
     */
    public function meta(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'categories' => Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category'),
                'allowed_roles' => DocumentManagementService::allowedRoles(),
                'allowed_formats' => DocumentManagementService::allowedFormatsLabel(),
                'max_file_kb' => DocumentManagementService::MAX_FILE_KB,
            ],
        ]);
    }

    /**
     * POST /api/secretary/documents
     * multipart/form-data
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateDocument($request, true);
        $document = $this->documents->store($validated, $request->file('file'), Auth::id(), $request);
        $document->load('uploader:id,name,email');

        return response()->json([
            'success' => true,
            'message' => 'Document sent successfully.',
            'data' => $this->formatDocument($document),
        ], 201);
    }

    /**
     * GET /api/secretary/documents/{document}
     */
    public function show(Document $document): JsonResponse
    {
        $document->load('uploader:id,name,email');

        return response()->json([
            'success' => true,
            'data' => $this->formatDocument($document),
        ]);
    }

    /**
     * DELETE /api/secretary/documents/{document}
     */
    public function destroy(Document $document): JsonResponse
    {
        $this->ensureOwner($document);
        $this->documents->delete($document);

        return response()->json([
            'success' => true,
            'message' => 'Document deleted.',
        ]);
    }

    /**
     * GET /api/secretary/documents/{document}/download
     */
    public function download(Document $document): StreamedResponse
    {
        return $this->documents->download($document, Auth::id());
    }

    /**
     * GET /api/secretary/documents/{document}/view
     */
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
        $fileRule = ($fileRequired ? 'required|' : 'nullable|').'file|'.DocumentManagementService::mimeRule();

        return $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'file' => $fileRule,
            'viewable_by' => 'required|array|min:1',
            'viewable_by.*' => 'in:'.$roles,
            'is_published' => 'nullable|boolean',
            'requires_login' => 'nullable|boolean',
            'password' => 'nullable|string|min:6|max:100',
            'expires_at' => 'nullable|date|after:now',
        ]);
    }

    private function formatDocument(Document $document): array
    {
        $data = $document->toArray();
        if ($document->file_path) {
            $data['file_url'] = Storage::disk('public')->url($document->file_path);
        }
        $data['has_password'] = ! empty($document->password);
        unset($data['password']);

        return $data;
    }

    private function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
