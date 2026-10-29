<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Event;
use App\Services\MemberRepostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberRepostController extends Controller
{
    public function __construct(private MemberRepostService $reposts)
    {
    }

    public function toggleContent(Request $request, Content $content): JsonResponse
    {
        $summary = $this->reposts->toggleContent($request->user(), $content);

        return response()->json([
            'success' => true,
            'message' => $summary['reposted'] ? 'Reposted to your profile.' : 'Repost removed.',
            'data' => $summary,
        ]);
    }

    public function toggleEvent(Request $request, Event $event): JsonResponse
    {
        $summary = $this->reposts->toggleEvent($request->user(), $event);

        return response()->json([
            'success' => true,
            'message' => $summary['reposted'] ? 'Event reposted to your profile.' : 'Event repost removed.',
            'data' => $summary,
        ]);
    }
}
