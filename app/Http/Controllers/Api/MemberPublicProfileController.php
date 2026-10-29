<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContentResource;
use App\Http\Resources\EventResource;
use App\Http\Resources\PosterResource;
use App\Models\Content;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class MemberPublicProfileController extends Controller
{
    /**
     * GET .../members/{user}
     * Public profile of a poster (guest / working / non-working),
     * including original posts and reposts.
     */
    public function show(User $user): JsonResponse
    {
        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Profile not available.',
            ], 404);
        }

        $user->load('profile');

        $contents = Content::with(['creator.profile'])
            ->withCount('reposts')
            ->where('created_by', $user->id)
            ->where('status', 'approved')
            ->latest()
            ->take(6)
            ->get();

        $events = Event::with(['creator.profile'])
            ->withCount('reposts')
            ->where('created_by', $user->id)
            ->visible()
            ->latest('event_date')
            ->take(6)
            ->get();

        $repostedContents = $user->repostedContents()
            ->with(['creator.profile'])
            ->withCount('reposts')
            ->where('status', 'approved')
            ->orderByPivot('reposted_at', 'desc')
            ->take(6)
            ->get();

        $repostedEvents = $user->repostedEvents()
            ->with(['creator.profile'])
            ->withCount('reposts')
            ->visible()
            ->orderByPivot('reposted_at', 'desc')
            ->take(6)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => new PosterResource($user),
                'stats' => [
                    'contents_count' => Content::where('created_by', $user->id)->where('status', 'approved')->count(),
                    'events_count' => Event::where('created_by', $user->id)->visible()->count(),
                    'reposted_contents_count' => $user->contentReposts()->count(),
                    'reposted_events_count' => $user->eventReposts()->count(),
                ],
                'recent_contents' => ContentResource::collection($contents)->resolve(),
                'recent_events' => EventResource::collection($events)->resolve(),
                'reposted_contents' => ContentResource::collection($repostedContents)->resolve(),
                'reposted_events' => EventResource::collection($repostedEvents)->resolve(),
            ],
        ]);
    }
}
