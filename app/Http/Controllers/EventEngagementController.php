<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventComment;
use App\Services\EventEngagementService;
use Illuminate\Http\Request;

class EventEngagementController extends Controller
{
    public function __construct(private EventEngagementService $engagement)
    {
    }

    public function toggleLike(Request $request, Event $event)
    {
        $summary = $this->engagement->toggleLike($request->user(), $event);

        return $this->respond($request, $summary, $summary['liked'] ? 'Liked.' : 'Like removed.');
    }

    public function indexComments(Request $request, Event $event)
    {
        $this->engagement->ensureCanEngage($request->user(), $event);

        return response()->json([
            'success' => true,
            'data' => [
                'comments' => $this->engagement->comments($event, $request->user())->values(),
                'summary' => $this->engagement->summary($event, $request->user()),
            ],
        ]);
    }

    public function storeComment(Request $request, Event $event)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $result = $this->engagement->storeComment($request->user(), $event, $data['body']);

        if ($this->wantsJson($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Comment posted.',
                'data' => $result,
            ]);
        }

        return back()->with('success', 'Comment posted.');
    }

    public function destroyComment(Request $request, EventComment $comment)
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
