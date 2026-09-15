<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentComment;
use App\Services\ContentEngagementService;
use Illuminate\Http\Request;

class ContentEngagementController extends Controller
{
    public function __construct(private ContentEngagementService $engagement)
    {
    }

    public function toggleLike(Request $request, Content $content)
    {
        $summary = $this->engagement->toggleLike($request->user(), $content);

        return $this->respond($request, $summary, $summary['liked'] ? 'Liked.' : 'Like removed.');
    }

    public function indexComments(Request $request, Content $content)
    {
        $this->engagement->ensureCanEngage($request->user(), $content);

        return response()->json([
            'success' => true,
            'data' => [
                'comments' => $this->engagement->comments($content, $request->user())->values(),
                'summary' => $this->engagement->summary($content, $request->user()),
            ],
        ]);
    }

    public function storeComment(Request $request, Content $content)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $result = $this->engagement->storeComment($request->user(), $content, $data['body']);

        if ($this->wantsJson($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Comment posted.',
                'data' => $result,
            ]);
        }

        return back()->with('success', 'Comment posted.');
    }

    public function destroyComment(Request $request, ContentComment $comment)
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
