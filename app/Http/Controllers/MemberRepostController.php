<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Event;
use App\Services\MemberRepostService;
use Illuminate\Http\Request;

class MemberRepostController extends Controller
{
    public function __construct(private MemberRepostService $reposts)
    {
        $this->middleware(['auth', 'role:guest,working,non_working,business']);
    }

    public function toggleContent(Request $request, Content $content)
    {
        $summary = $this->reposts->toggleContent($request->user(), $content);

        return $this->respond(
            $request,
            $summary,
            $summary['reposted'] ? 'Reposted to your profile.' : 'Repost removed.'
        );
    }

    public function toggleEvent(Request $request, Event $event)
    {
        $summary = $this->reposts->toggleEvent($request->user(), $event);

        return $this->respond(
            $request,
            $summary,
            $summary['reposted'] ? 'Event reposted to your profile.' : 'Event repost removed.'
        );
    }

    private function respond(Request $request, array $summary, string $message)
    {
        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $summary,
            ]);
        }

        return back()->with('success', $message);
    }
}
