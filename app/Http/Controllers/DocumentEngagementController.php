<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentComment;
use App\Services\DocumentEngagementService;
use Illuminate\Http\Request;

class DocumentEngagementController extends Controller
{
    public function __construct(private DocumentEngagementService $engagement)
    {
    }

    public function toggleLike(Request $request, Document $document)
    {
        $summary = $this->engagement->toggleLike($request->user(), $document);

        return $this->respond($request, $summary, $summary['liked'] ? 'Liked.' : 'Like removed.');
    }

    public function indexComments(Request $request, Document $document)
    {
        $this->engagement->ensureCanEngage($request->user(), $document);

        return response()->json([
            'success' => true,
            'data' => [
                'comments' => $this->engagement->comments($document, $request->user())->values(),
                'summary' => $this->engagement->summary($document, $request->user()),
            ],
        ]);
    }

    public function storeComment(Request $request, Document $document)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $result = $this->engagement->storeComment($request->user(), $document, $data['body']);

        if ($this->wantsJson($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Comment posted.',
                'data' => $result,
            ]);
        }

        return back()->with('success', 'Comment posted.');
    }

    public function destroyComment(Request $request, DocumentComment $comment)
    {
        $summary = $this->engagement->destroyComment($request->user(), $comment);

        return $this->respond($request, $summary, 'Comment deleted.');
    }

    private function respond(Request $request, array $summary, string $message)
    {
        if ($this->wantsJson($request)) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $summary,
            ]);
        }

        return back()->with('success', $message);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->ajax() || $request->wantsJson();
    }
}
