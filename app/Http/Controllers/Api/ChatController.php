<?php
// app/Http/Controllers/Api/ChatController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Message;
use App\Models\ChatGroup;
use App\Services\ChatService;
use App\Services\FacultyChatService;
use App\Services\NotificationService;
use App\Events\MessageSent;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('throttle:60,1')->except(['index', 'getContacts', 'getUnreadCount']);
    }

    /**
     * Get current user's chat data (contacts, groups, unread counts)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        return $this->inboxResponse();
    }


 public function WorkingIndex()
    {
        return $this->inboxResponse();
    }


     public function AdminIndex()
    {
        return $this->inboxResponse();
    }

    public function NonWorkingIndex()
    {
        return $this->inboxResponse();
    }

    public function InstructorIndex()
    {
        return $this->inboxResponse();
    }


    /**
     * Get contacts that user can message
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getContacts(Request $request)
    {
        $user = Auth::user();
        $contacts = ChatService::contactsForApi($user);

        if ($request->filled('search')) {
            $search = strtolower((string) $request->search);
            $contacts = $contacts->filter(function ($contact) use ($search) {
                return str_contains(strtolower((string) $contact->name), $search)
                    || str_contains(strtolower((string) $contact->email), $search)
                    || str_contains(strtolower((string) ($contact->role_display ?? $contact->role)), $search);
            })->values();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'contacts' => $this->mapContactsForApi($contacts),
                'total' => $contacts->count(),
            ],
        ]);
    }

    /**
     * Get (or create/sync) the campus-wide All Faculty chat group.
     *
     * GET /api/chat/faculty-group
     * GET /api/instructor/chat/faculty-group
     */
    public function facultyGroup()
    {
        $user = Auth::user();

        if (! FacultyChatService::isFaculty($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Only faculty members can access the All Faculty chat.',
            ], 403);
        }

        try {
            $group = FacultyChatService::ensureForUser($user);
        } catch (\Throwable $e) {
            \Log::warning('Faculty chat API ensure failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to open the All Faculty chat right now.',
            ], 500);
        }

        if (! $group) {
            return response()->json([
                'success' => false,
                'message' => 'All Faculty chat is not available.',
            ], 404);
        }

        $group->loadMissing(['members', 'creator']);
        $mapped = $this->mapGroupsForApi(collect([$group]), $user)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'system_key' => FacultyChatService::SYSTEM_KEY,
                'chat_group_id' => $group->id,
                'chat_group' => $mapped,
            ],
        ]);
    }

    /**
     * Get groups that user belongs to
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGroups(Request $request)
    {
        $user = Auth::user();

        $groups = ChatService::groupsFor($user);

        // Search functionality
        if ($request->filled('search')) {
            $search = strtolower((string) $request->search);
            $groups = $groups->filter(function ($group) use ($search) {
                return str_contains(strtolower((string) $group->name), $search)
                    || str_contains(strtolower((string) ($group->description ?? '')), $search);
            })->values();
        }

        return response()->json([
            'success' => true,
            'data' => $this->mapGroupsForApi($groups, $user),
            'meta' => [
                'can_create_group' => ChatService::canCreateGroup($user),
                'total' => $groups->count(),
            ],
        ]);
    }

    /**
     * Permissions for the authenticated chat user:
     * who can create groups, which roles they can message / invite.
     */
    public function permissions()
    {
        $user = Auth::user();

        return response()->json([
            'success' => true,
            'data' => ChatService::permissionsFor($user),
        ]);
    }

    /**
     * Users the auth user can invite into a (new or existing) group.
     *
     * Query: allowed_roles[] optional, group_id optional (exclude existing members), q optional search
     */
    public function eligibleGroupMembers(Request $request, $groupId = null)
    {
        $user = Auth::user();

        if (!ChatService::canCreateGroup($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to create or manage groups.',
                'data' => [],
            ], 403);
        }

        $allowedRoles = $request->input('allowed_roles', []);
        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?: [];
        }
        $allowedRoles = ChatService::normalizeRoles((array) $allowedRoles);

        $groupId = $groupId ?: ($request->filled('group_id') ? (int) $request->group_id : null);
        if ($groupId) {
            $group = ChatGroup::findOrFail($groupId);
            $isAdmin = $group->members()
                ->where('user_id', $user->id)
                ->where('is_admin', true)
                ->exists();

            if (!$isAdmin && (int) $group->created_by !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only group admins can view invite candidates.',
                ], 403);
            }

            if (empty($allowedRoles)) {
                $allowedRoles = ChatService::normalizeRoles((array) ($group->allowed_roles ?? []));
            }
        }

        $members = ChatService::eligibleGroupMembers($user, $allowedRoles, $groupId ? (int) $groupId : null);

        if ($request->filled('q')) {
            $search = strtolower((string) $request->q);
            $members = $members->filter(function ($member) use ($search) {
                return str_contains(strtolower((string) $member->name), $search)
                    || str_contains(strtolower((string) ($member->email ?? '')), $search)
                    || str_contains(strtolower((string) ($member->role_display ?? $member->role)), $search);
            })->values();
        }

        return response()->json([
            'success' => true,
            'data' => $members->values(),
            'meta' => [
                'can_create_group' => true,
                'creatable_group_roles' => ChatService::creatableGroupRoles($user),
                'total' => $members->count(),
            ],
        ]);
    }

    /**
     * Show a single group the auth user belongs to.
     */
    public function showGroup($groupId)
    {
        $user = Auth::user();
        $group = ChatGroup::with(['members', 'creator'])->findOrFail($groupId);

        if (!$group->isMember($user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a member of this group.',
            ], 403);
        }

        $mapped = $this->mapGroupsForApi(collect([$group]), $user)->first();
        $mapped['can_message'] = $group->isAllowedRole($user->role);
        $mapped['can_add_members'] = (bool) ($group->members->firstWhere('id', $user->id)?->pivot?->is_admin
            || (int) $group->created_by === (int) $user->id);

        return response()->json([
            'success' => true,
            'data' => $mapped,
        ]);
    }

    /**
     * Get chat history with a specific user
     *
     * @param int $userId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMessages($userId, Request $request)
    {
        $user = Auth::user();
        $otherUser = User::findOrFail($userId);

        // Check if user can message this contact
        if (!ChatService::canMessage($user, $otherUser)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to message this user.'
            ], 403);
        }

        $perPage = $request->get('per_page', 50);
        $after = $request->get('after', null);

        $query = Message::query()
            ->where(function ($query) use ($user, $otherUser) {
                $query->where(function ($q) use ($user, $otherUser) {
                    $q->where('sender_id', $user->id)
                      ->where('receiver_id', $otherUser->id);
                })->orWhere(function ($q) use ($user, $otherUser) {
                    $q->where('sender_id', $otherUser->id)
                      ->where('receiver_id', $user->id);
                });
            })
            ->with(['sender', 'receiver']);

        // Get messages after specific ID (for polling)
        if ($after) {
            $query->where('id', '>', $after);
        }

        $messages = $query->orderBy('created_at', 'asc')->paginate($perPage);

        // Mark messages as read
        Message::where('sender_id', $otherUser->id)
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return response()->json([
            'success' => true,
            'data' => MessageResource::collection($messages),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total()
            ]
        ]);
    }

    /**
     * Get group chat messages
     *
     * @param int $groupId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGroupMessages($groupId, Request $request)
    {
        $user = Auth::user();
        $group = ChatGroup::findOrFail($groupId);

        // Check if user is member
        if (!$group->isMember($user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a member of this group.'
            ], 403);
        }

        $perPage = $request->get('per_page', 50);
        $after = $request->get('after', null);

        $query = Message::where('group_id', $groupId)
            ->with(['sender', 'group']);

        // Get messages after specific ID (for polling)
        if ($after) {
            $query->where('id', '>', $after);
        }

        $messages = $query->orderBy('created_at', 'asc')->paginate($perPage);

        // Mark messages as read for current user
        Message::where('group_id', $groupId)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return response()->json([
            'success' => true,
            'data' => MessageResource::collection($messages),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total()
            ]
        ]);
    }

    /**
     * Send a private or group message (text, image, file, or link).
     *
     * Multipart fields:
     * - message (optional caption / text)
     * - file or image (optional upload)
     * - link or url (optional http/https link)
     * - receiver_id or group_id
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMessage(Request $request)
    {
        $this->normalizeChatPayload($request);

        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:receiver_id|exists:chat_groups,id',
            'message' => 'required_without_all:file,image,link,url|nullable|string|max:5000',
            'file' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif,mp4,pdf,doc,docx,xls,xlsx,txt',
            'image' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif',
            'link' => 'nullable|url|max:2048',
            'url' => 'nullable|url|max:2048',
            'type' => 'nullable|in:text,image,file,video,pdf,document,link'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        if ($request->filled('group_id')) {
            return $this->sendGroupMessage($user, $request);
        }

        return $this->sendPrivateMessage($user, $request);
    }

    /**
     * Send an image message (multipart: image or file + optional caption).
     *
     * POST /api/chat/send-image
     */
    public function sendImage(Request $request)
    {
        $this->normalizeChatPayload($request);

        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:receiver_id|exists:chat_groups,id',
            'message' => 'nullable|string|max:5000',
            'image' => 'required_without:file|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif',
            'file' => 'required_without:image|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $request->merge(['type' => 'image']);

        $user = Auth::user();

        if ($request->filled('group_id')) {
            return $this->sendGroupMessage($user, $request);
        }

        return $this->sendPrivateMessage($user, $request);
    }

    /**
     * Send a link message.
     *
     * POST /api/chat/send-link
     * Body: receiver_id|group_id, link|url, optional message (caption)
     */
    public function sendLink(Request $request)
    {
        $this->normalizeChatPayload($request);

        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:receiver_id|exists:chat_groups,id',
            'link' => 'required_without:url|url|max:2048',
            'url' => 'required_without:link|url|max:2048',
            'message' => 'nullable|string|max:5000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $request->merge(['type' => 'link']);

        $user = Auth::user();

        if ($request->filled('group_id')) {
            return $this->sendGroupMessage($user, $request);
        }

        return $this->sendPrivateMessage($user, $request);
    }

    /**
     * Send private message
     *
     * @param User $user
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    private function sendPrivateMessage($user, $request)
    {
        $receiver = User::findOrFail($request->receiver_id);

        // Check permission
        if (!ChatService::canMessage($user, $receiver)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to message this user.'
            ], 403);
        }

        $messageData = [
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'message' => $this->normalizeMessage($request->input('message')),
            'type' => $request->type ?? 'text'
        ];

        $this->applyUploadedFile($messageData, $request);
        $this->applyLinkPayload($messageData, $request);
        $messageData['message'] = $messageData['message'] ?: $this->fallbackMessageBody($messageData);

        $message = Message::create($messageData);
        $message->load(['sender', 'receiver']);

        $chatUrl = ChatService::chatUrlForUser($receiver, $user->id);
        NotificationService::send($receiver, 'new_message', [
            'title' => 'New Message',
            'message' => $user->name . ': ' . \Illuminate\Support\Str::limit($this->previewText($message), 80),
            'icon' => 'comment',
            'color' => 'primary',
            'action_url' => $chatUrl,
            'link' => $chatUrl,
            'action_text' => 'Open chat',
            'sender_id' => $user->id,
            'sender_name' => $user->name,
            'message_id' => $message->id,
        ]);

        try {
            broadcast(new MessageSent($message, false))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Message sent successfully',
            'data' => new MessageResource($message)
        ], 201);
    }

    /**
     * Send group message
     *
     * @param User $user
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    private function sendGroupMessage($user, $request)
    {
        $group = ChatGroup::findOrFail($request->group_id);

        // Check if user is member of group
        if (!$group->isMember($user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a member of this group.'
            ], 403);
        }

        // Check if user's role is allowed in group
        if (!$group->isAllowedRole($user->role)) {
            return response()->json([
                'success' => false,
                'message' => 'Your role is not allowed to send messages in this group.'
            ], 403);
        }

        $messageData = [
            'sender_id' => $user->id,
            'group_id' => $group->id,
            'message' => $this->normalizeMessage($request->input('message')),
            'type' => $request->type ?? 'text'
        ];

        $this->applyUploadedFile($messageData, $request);
        $this->applyLinkPayload($messageData, $request);
        $messageData['message'] = $messageData['message'] ?: $this->fallbackMessageBody($messageData);

        $message = Message::create($messageData);
        $message->load(['sender', 'group']);

        $preview = \Illuminate\Support\Str::limit($this->previewText($message), 80);
        $members = $group->members()->get()->reject(fn ($member) => (int) $member->id === (int) $user->id);

        foreach ($members as $member) {
            $chatUrl = ChatService::chatUrlForUser($member);
            NotificationService::send($member, 'new_message', [
                'title' => $group->name ?: 'Group message',
                'message' => $user->name . ': ' . $preview,
                'icon' => 'comments',
                'color' => 'primary',
                'action_url' => $chatUrl,
                'link' => $chatUrl,
                'action_text' => 'Open chat',
                'sender_id' => $user->id,
                'sender_name' => $user->name,
                'group_id' => $group->id,
                'message_id' => $message->id,
            ]);
        }

        try {
            broadcast(new MessageSent($message, true))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Message sent successfully',
            'data' => new MessageResource($message)
        ], 201);
    }

    /**
     * Create a new group chat
     *
     * Auth users who can create: super_admin, sub_admin, admin, instructor_admin.
     * Invited members are attached immediately and can see + message the group.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createGroup(Request $request)
    {
        $user = Auth::user();

        if (!ChatService::canCreateGroup($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to create groups.',
            ], 403);
        }

        $members = $request->input('members', []);
        if (is_string($members)) {
            $members = json_decode($members, true) ?: [];
        }

        $allowedRoles = $request->input('allowed_roles', []);
        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?: [];
        }

        $request->merge([
            'members' => array_values(array_map('intval', (array) $members)),
            'allowed_roles' => ChatService::normalizeRoles((array) $allowedRoles),
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'allowed_roles' => 'nullable|array',
            'allowed_roles.*' => 'in:' . implode(',', ChatService::ALL_ROLES),
            'members' => 'required|array|min:1',
            'members.*' => 'exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $memberIds = collect($request->members)->unique()->values();

        if (ChatService::isInstructorRole($user)) {
            $memberIds = $memberIds
                ->intersect(ChatService::instructorStudentIds($user))
                ->values();

            if ($memberIds->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Select at least one of your own students for the group.',
                ], 422);
            }

            $allowedRoles = ['cbma_student', 'instructor_admin'];
        } else {
            $allowedRoles = $request->allowed_roles ?: ChatService::creatableGroupRoles($user);

            if (!ChatService::validateGroupCreation($user, $allowedRoles)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid roles for this group.',
                ], 422);
            }

            $memberIds = ChatService::filterAddableMemberIds($user, $memberIds->all(), $allowedRoles);

            if ($memberIds->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Select at least one user you are allowed to message.',
                ], 422);
            }
        }

        $memberModels = User::whereIn('id', $memberIds)->get();
        $allowedRoles = ChatService::resolveGroupAllowedRoles($user, $allowedRoles, $memberModels);

        DB::beginTransaction();

        try {
            $group = ChatGroup::create([
                'name' => $request->name,
                'description' => $request->description,
                'allowed_roles' => $allowedRoles,
                'created_by' => $user->id
            ]);

            // Creator is group admin and can see + message immediately
            $group->members()->attach($user->id, ['is_admin' => true]);

            $addedMembers = [];
            foreach ($memberModels as $member) {
                if ((int) $member->id === (int) $user->id) {
                    continue;
                }

                if (!$group->isAllowedRole($member->role)) {
                    continue;
                }

                $group->members()->attach($member->id, ['is_admin' => false]);
                $addedMembers[] = $member;
            }

            Message::create([
                'group_id' => $group->id,
                'sender_id' => $user->id,
                'message' => $user->name . ' created the group'
                    . (count($addedMembers) ? ' and added ' . collect($addedMembers)->pluck('name')->join(', ') : ''),
                'type' => 'system',
            ]);

            DB::commit();

            if (!empty($addedMembers)) {
                ChatService::notifyAddedToGroup($user, $group, $addedMembers);
            }

            $group->load(['members', 'creator']);

            return response()->json([
                'success' => true,
                'message' => 'Group created successfully',
                'data' => $this->mapGroupsForApi(collect([$group]), $user)->first(),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create group: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add members to a group
     *
     * @param Request $request
     * @param int $groupId
     * @return \Illuminate\Http\JsonResponse
     */
    public function addGroupMembers(Request $request, $groupId)
    {
        $user = Auth::user();
        $group = ChatGroup::findOrFail($groupId);

        $isAdmin = $group->members()
            ->where('user_id', $user->id)
            ->where('is_admin', true)
            ->exists();

        if (!$isAdmin && (int) $group->created_by !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Only group admins can add members.'
            ], 403);
        }

        $members = $request->input('members', []);
        if (is_string($members)) {
            $members = json_decode($members, true) ?: [];
        }
        $request->merge([
            'members' => array_values(array_map('intval', (array) $members)),
        ]);

        $validator = Validator::make($request->all(), [
            'members' => 'required|array|min:1',
            'members.*' => 'exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $groupAllowedRoles = ChatService::normalizeRoles((array) ($group->allowed_roles ?? []));
        $addableIds = ChatService::filterAddableMemberIds($user, $request->members, $groupAllowedRoles);

        $addedMembers = [];
        $addedMemberModels = [];
        $failedMembers = [];

        foreach ($request->members as $memberId) {
            $member = User::find($memberId);

            if (!$member) {
                $failedMembers[] = 'User #' . $memberId;
                continue;
            }

            if ((int) $member->id === (int) $user->id) {
                continue;
            }

            if ($group->members()->where('user_id', $memberId)->exists()) {
                $failedMembers[] = $member->name;
                continue;
            }

            if (!$addableIds->contains((int) $memberId)) {
                $failedMembers[] = $member->name;
                continue;
            }

            // Expand allowed_roles so newly added users can message immediately
            if (!$group->isAllowedRole($member->role)) {
                $expanded = ChatService::resolveGroupAllowedRoles(
                    $user,
                    (array) ($group->allowed_roles ?? []),
                    [$member]
                );
                $group->allowed_roles = $expanded;
                $group->save();
            }

            $group->members()->attach($memberId, ['is_admin' => false]);
            $addedMembers[] = $member->name;
            $addedMemberModels[] = $member;
        }

        if (!empty($addedMembers)) {
            Message::create([
                'group_id' => $group->id,
                'sender_id' => $user->id,
                'message' => 'Added ' . implode(', ', $addedMembers) . ' to the group',
                'type' => 'system'
            ]);

            ChatService::notifyAddedToGroup($user, $group, $addedMemberModels);
        }

        $group->load(['members', 'creator']);

        return response()->json([
            'success' => true,
            'message' => empty($addedMembers)
                ? 'No new members were added'
                : 'Members added successfully',
            'data' => [
                'added' => $addedMembers,
                'failed' => $failedMembers,
                'group' => $this->mapGroupsForApi(collect([$group]), $user)->first(),
            ]
        ]);
    }

    /**
     * Remove member from group
     *
     * @param int $groupId
     * @param int $memberId
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeGroupMember($groupId, $memberId)
    {
        $user = Auth::user();
        $group = ChatGroup::findOrFail($groupId);

        if (filled($group->system_key)) {
            return response()->json([
                'success' => false,
                'message' => 'Members cannot leave or be removed from system faculty chats.',
            ], 403);
        }

        // Check if user is admin
        $isAdmin = $group->members()
            ->where('user_id', $user->id)
            ->where('is_admin', true)
            ->exists();

        // Allow users to leave themselves
        if ($memberId != $user->id && !$isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Only group admins can remove members.'
            ], 403);
        }

        $member = User::findOrFail($memberId);

        if (!$group->members()->where('user_id', $memberId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'User is not a member of this group.'
            ], 404);
        }

        $group->members()->detach($memberId);

        // Add system message
        $action = $memberId == $user->id ? 'left' : 'was removed from';
        Message::create([
            'group_id' => $group->id,
            'sender_id' => $user->id,
            'message' => "{$member->name} {$action} the group",
            'type' => 'system'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Member removed successfully'
        ]);
    }

    /**
     * Leave a group
     *
     * @param int $groupId
     * @return \Illuminate\Http\JsonResponse
     */
    public function leaveGroup($groupId)
    {
        $user = Auth::user();
        return $this->removeGroupMember($groupId, $user->id);
    }

    /**
     * Mark messages as read
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:user_id|exists:chat_groups,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        if ($request->filled('user_id')) {
            Message::where('sender_id', $request->user_id)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now()
                ]);
        } elseif ($request->filled('group_id')) {
            $group = ChatGroup::findOrFail($request->group_id);
            if (!$group->isMember($user->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not a member of this group.'
                ], 403);
            }

            Message::where('group_id', $group->id)
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now()
                ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Messages marked as read'
        ]);
    }

    /**
     * Delete a message
     *
     * @param int $messageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteMessage($messageId)
    {
        $user = Auth::user();
        $message = Message::findOrFail($messageId);

        // Only sender can delete their message
        if ((int) $message->sender_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You can only delete your own messages.'
            ], 403);
        }

        // Delete stored file if exists (skip external link URLs)
        if (
            $message->file_path
            && !preg_match('#^https?://#i', (string) $message->file_path)
            && Storage::disk('public')->exists($message->file_path)
        ) {
            Storage::disk('public')->delete($message->file_path);
        }

        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message deleted successfully'
        ]);
    }

    /**
     * Get unread message count
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUnreadCount()
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $privateUnread = Message::where('receiver_id', $user->id)
                ->where('is_read', false)
                ->whereNull('group_id')
                ->count();

            // Pivot column was renamed from group_id → chat_group_id
            $groupIds = DB::table('chat_group_members')
                ->where('user_id', $user->id)
                ->pluck('chat_group_id');

            $groupUnread = $groupIds->isEmpty()
                ? 0
                : Message::whereIn('group_id', $groupIds)
                    ->where('is_read', false)
                    ->where('sender_id', '!=', $user->id)
                    ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'private' => $privateUnread,
                    'groups' => $groupUnread,
                    'total' => $privateUnread + $groupUnread,
                ],
            ]);
        } catch (\Throwable $e) {
            \Log::error('Chat unread-count failed: ' . $e->getMessage());

            return response()->json([
                'success' => true,
                'data' => [
                    'private' => 0,
                    'groups' => 0,
                    'total' => 0,
                ],
                'warning' => 'Unread count temporarily unavailable',
            ]);
        }
    }

    /**
     * Upload a file for chat
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif,mp4,pdf,doc,docx,xls,xlsx,txt'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $file = $request->file('file');
        $path = $file->store('chat/uploads', 'public');

        $fileType = $this->getFileType($file->getMimeType());

        return response()->json([
            'success' => true,
            'data' => [
                'path' => $path,
                'url' => Storage::url($path),
                'name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'type' => $fileType,
                'mime_type' => $file->getMimeType()
            ]
        ]);
    }

    /**
     * Search users for chat
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchUsers(Request $request)
    {
        $user = Auth::user();
        $search = strtolower((string) $request->get('q'));

        if (!$search || strlen($search) < 2) {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        $users = ChatService::contactsForApi($user)
            ->filter(function ($contact) use ($search) {
                return str_contains(strtolower((string) $contact->name), $search)
                    || str_contains(strtolower((string) $contact->email), $search)
                    || str_contains(strtolower((string) ($contact->role_display ?? $contact->role)), $search);
            })
            ->take(20)
            ->values();

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($users)
        ]);
    }

    private function inboxResponse()
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $contacts = ChatService::contactsForApi($user);

            $groups = collect();
            try {
                $groups = ChatService::groupsFor($user);
            } catch (\Throwable $e) {
                \Log::warning('Chat groupsFor failed: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'contacts' => $this->mapContactsForApi($contacts),
                    'groups' => $this->mapGroupsForApi($groups, $user),
                    'permissions' => ChatService::permissionsFor($user),
                    'current_user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'role_display' => ChatService::getRoleDisplayName((string) $user->role),
                        'profile_image' => $user->profile_image
                            ? asset('storage/' . $user->profile_image)
                            : null,
                        'can_create_group' => ChatService::canCreateGroup($user),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            \Log::error('Chat inbox failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load chat data',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    private function mapContactsForApi($contacts)
    {
        return collect($contacts)->map(function ($contact) {
            return [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'role' => $contact->role,
                'role_display' => $contact->role_display
                    ?? ChatService::getRoleDisplayName((string) $contact->role),
                'profile_image' => $contact->profile_image
                    ? asset('storage/' . $contact->profile_image)
                    : null,
                'is_online' => (bool) ($contact->is_online ?? false),
                'last_active' => $contact->last_login_at,
                'unread_count' => (int) ($contact->unread_count ?? 0),
                'last_message' => $contact->last_message,
                'last_message_time' => $contact->last_message_time,
            ];
        })->values();
    }

    private function mapGroupsForApi($groups, $user)
    {
        return collect($groups)->map(function ($group) use ($user) {
            $membership = $group->relationLoaded('members')
                ? $group->members->firstWhere('id', $user->id)
                : null;

            return [
                'id' => $group->id,
                'name' => $group->name,
                'description' => $group->description,
                'created_by' => $group->created_by,
                'creator_id' => $group->created_by,
                'creator_name' => $group->creator->name ?? null,
                'class_room_id' => $group->class_room_id,
                'is_class_group' => !is_null($group->class_room_id),
                'system_key' => $group->system_key ?? null,
                'is_system_group' => filled($group->system_key ?? null),
                'allowed_roles' => $group->allowed_roles,
                'unread_count' => (int) ($group->unread_count ?? 0),
                'member_count' => (int) ($group->member_count ?? $group->members_count ?? 0),
                'members_count' => (int) ($group->members_count ?? $group->member_count ?? 0),
                'is_admin' => (bool) ($membership?->pivot?->is_admin ?? false),
                'can_message' => $group->isAllowedRole($user->role),
                'can_add_members' => (bool) ($membership?->pivot?->is_admin ?? false)
                    || (int) $group->created_by === (int) $user->id,
                'last_message' => $group->last_message,
                'last_message_time' => $group->last_message_time,
                'created_at' => $group->created_at,
                'members' => ($group->relationLoaded('members') ? $group->members : collect())
                    ->map(fn ($m) => [
                        'id' => $m->id,
                        'name' => $m->name,
                        'email' => $m->email,
                        'role' => $m->role,
                        'is_admin' => (bool) ($m->pivot->is_admin ?? false),
                        'profile_image' => $m->profile_image
                            ? asset('storage/' . $m->profile_image)
                            : null,
                    ])->values(),
            ];
        })->values();
    }

    private function applyUploadedFile(array &$messageData, Request $request): void
    {
        $file = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
        } elseif ($request->hasFile('file')) {
            $file = $request->file('file');
        }

        if (!$file) {
            return;
        }

        $originalName = $file->getClientOriginalName();
        $messageData['type'] = $this->getFileType($file->getMimeType());
        $messageData['file_path'] = $file->store('chat/files', 'public');
        $messageData['file_name'] = $originalName;
        $messageData['message'] = $request->filled('message')
            ? $this->normalizeMessage($request->input('message'))
            : $originalName;
    }

    /**
     * Apply link/url payload. Stores the URL in file_path when type is link.
     */
    private function applyLinkPayload(array &$messageData, Request $request): void
    {
        // File/image already applied — do not overwrite with a link.
        if (!empty($messageData['file_path']) && ($messageData['type'] ?? '') !== 'link') {
            return;
        }

        $link = $this->extractLink($request);
        if (!$link) {
            // Auto-detect a lone URL in text as a link message.
            $text = $messageData['message'] ?? null;
            if (is_string($text) && preg_match('#^https?://\S+$#i', trim($text))) {
                $link = trim($text);
            } else {
                return;
            }
        }

        $caption = $this->normalizeMessage($request->input('message'));
        $messageData['type'] = 'link';
        $messageData['file_path'] = $link;
        $messageData['message'] = $caption ?: $link;
    }

    private function extractLink(Request $request): ?string
    {
        $link = $request->input('link') ?: $request->input('url');
        if (!is_string($link) || trim($link) === '') {
            return null;
        }

        $link = trim($link);
        if (!filter_var($link, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $link;
    }

    private function normalizeChatPayload(Request $request): void
    {
        // Mobile clients sometimes send image under "photo" or "attachment".
        if (!$request->hasFile('image') && !$request->hasFile('file')) {
            foreach (['photo', 'attachment', 'media'] as $alias) {
                if ($request->hasFile($alias)) {
                    $request->files->set('image', $request->file($alias));
                    break;
                }
            }
        }

        if (!$request->filled('link') && $request->filled('url')) {
            $request->merge(['link' => $request->input('url')]);
        }
    }

    private function previewText(Message $message): string
    {
        if (($message->type ?? '') === 'image') {
            return $message->message ?: 'Sent an image';
        }
        if (($message->type ?? '') === 'link') {
            return $message->message ?: ($message->file_path ?: 'Sent a link');
        }
        if (!empty($message->file_path)) {
            return $message->message ?: 'Sent a file';
        }

        return (string) ($message->message ?? '');
    }

    private function fallbackMessageBody(array $messageData): string
    {
        $type = $messageData['type'] ?? 'text';

        return match ($type) {
            'image' => 'Image',
            'link' => (string) ($messageData['file_path'] ?? 'Link'),
            'video' => 'Video',
            'pdf', 'document', 'file' => 'Attachment',
            default => '',
        };
    }

    /**
     * Trim edges and collapse runaway whitespace in chat text.
     */
    private function normalizeMessage(?string $message): ?string
    {
        if ($message === null) {
            return null;
        }

        $text = str_replace(["\r\n", "\r"], "\n", $message);
        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        $text = trim($text);

        return $text === '' ? null : $text;
    }

    /**
     * Get file type based on mime type
     *
     * @param string $mimeType
     * @return string
     */
    private function getFileType($mimeType)
    {
        if (str_contains($mimeType, 'image/')) {
            return 'image';
        } elseif (str_contains($mimeType, 'video/')) {
            return 'video';
        } elseif ($mimeType === 'application/pdf') {
            return 'pdf';
        } elseif (in_array($mimeType, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ])) {
            return 'document';
        } else {
            return 'file';
        }
    }
}
