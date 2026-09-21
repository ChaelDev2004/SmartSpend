<?php
// app/Http/Controllers/Api/ChatController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Message;
use App\Models\ChatGroup;
use App\Services\ChatService;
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
     * Get groups that user belongs to
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGroups(Request $request)
    {
        $user = Auth::user();

        $groups = ChatGroup::whereHas('members', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->with(['members', 'creator']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $groups->where('name', 'like', "%{$search}%");
        }

        $groups = $groups->get();

        // Get group unread counts
        $groupUnreadCounts = Message::whereIn('group_id', $groups->pluck('id'))
            ->where('is_read', false)
            ->where('sender_id', '!=', $user->id)
            ->selectRaw('group_id, COUNT(*) as count')
            ->groupBy('group_id')
            ->get()
            ->pluck('count', 'group_id');

        foreach ($groups as $group) {
            $group->unread_count = $groupUnreadCounts[$group->id] ?? 0;
            $group->member_count = $group->members->count();
            $membership = $group->members->firstWhere('id', $user->id);
            $group->is_admin = (bool) ($membership?->pivot?->is_admin);
        }

        return response()->json([
            'success' => true,
            'data' => $this->mapGroupsForApi($groups, $user),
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
     * Send a private or group message
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:receiver_id|exists:chat_groups,id',
            'message' => 'required_without:file|nullable|string|max:5000',
            'file' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif,mp4,pdf,doc,docx,xls,xlsx,txt',
            'type' => 'nullable|in:text,image,file'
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

        $message = Message::create($messageData);
        $message->load(['sender', 'receiver']);

        $chatUrl = ChatService::chatUrlForUser($receiver, $user->id);
        NotificationService::send($receiver, 'new_message', [
            'title' => 'New Message',
            'message' => $user->name . ': ' . \Illuminate\Support\Str::limit($message->message ?: 'Sent you a file', 80),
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

        $message = Message::create($messageData);
        $message->load(['sender', 'group']);

        $preview = \Illuminate\Support\Str::limit($message->message ?: 'Sent a file', 80);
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
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createGroup(Request $request)
    {
        $allowedRoles = $request->input('allowed_roles', []);
        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?: [];
        }

        $request->merge([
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

        $user = Auth::user();

        // Check if user can create groups
        if (!ChatService::canCreateGroup($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to create groups.'
            ], 403);
        }

        DB::beginTransaction();

        try {
            // Create group
            $group = ChatGroup::create([
                'name' => $request->name,
                'description' => $request->description,
                'allowed_roles' => $request->allowed_roles,
                'created_by' => $user->id
            ]);

            // Add creator as admin member
            $group->members()->attach($user->id, ['is_admin' => true]);

            // Add other members
            $addedMembers = [];
            foreach ($request->members as $memberId) {
                $member = User::find($memberId);
                if ($member && $group->isAllowedRole($member->role) && (int) $member->id !== (int) $user->id) {
                    $exists = $group->members()->where('user_id', $member->id)->exists();
                    if ($exists) {
                        continue;
                    }
                    $group->members()->attach($memberId, ['is_admin' => false]);
                    $addedMembers[] = $member;
                }
            }

            DB::commit();

            if (!empty($addedMembers)) {
                ChatService::notifyAddedToGroup($user, $group, $addedMembers);
            }

            return response()->json([
                'success' => true,
                'message' => 'Group created successfully',
                'data' => $group->load(['members', 'creator'])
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

        // Check if user is admin of group
        $isAdmin = $group->members()
            ->where('user_id', $user->id)
            ->where('is_admin', true)
            ->exists();

        if (!$isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Only group admins can add members.'
            ], 403);
        }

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

        $addedMembers = [];
        $addedMemberModels = [];
        $failedMembers = [];

        foreach ($request->members as $memberId) {
            $member = User::find($memberId);

            // Check if already a member
            $exists = $group->members()->where('user_id', $memberId)->exists();

            if ($exists) {
                $failedMembers[] = $member->name ?? ('User #' . $memberId);
                continue;
            }

            // Check if role is allowed
            if (!$member || !$group->isAllowedRole($member->role)) {
                $failedMembers[] = $member->name ?? ('User #' . $memberId);
                continue;
            }

            $group->members()->attach($memberId, ['is_admin' => false]);
            $addedMembers[] = $member->name;
            $addedMemberModels[] = $member;
        }

        // Add system message about new members
        if (!empty($addedMembers)) {
            Message::create([
                'group_id' => $group->id,
                'sender_id' => $user->id,
                'message' => 'Added ' . implode(', ', $addedMembers) . ' to the group',
                'type' => 'system'
            ]);

            ChatService::notifyAddedToGroup($user, $group, $addedMemberModels);
        }

        return response()->json([
            'success' => true,
            'message' => 'Members added successfully',
            'data' => [
                'added' => $addedMembers,
                'failed' => $failedMembers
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

        // Delete file if exists
        if ($message->file_path && Storage::disk('public')->exists($message->file_path)) {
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
            'file' => 'required|file|max:10240|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif,mp4,pdf,doc,docx,xls,xlsx,txt'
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
                    'current_user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'role_display' => ChatService::getRoleDisplayName((string) $user->role),
                        'profile_image' => $user->profile_image
                            ? asset('storage/' . $user->profile_image)
                            : null,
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
                'allowed_roles' => $group->allowed_roles,
                'unread_count' => (int) ($group->unread_count ?? 0),
                'member_count' => (int) ($group->member_count ?? $group->members_count ?? 0),
                'members_count' => (int) ($group->members_count ?? $group->member_count ?? 0),
                'is_admin' => (bool) ($membership?->pivot?->is_admin ?? false),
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
        if (!$request->hasFile('file')) {
            return;
        }

        $file = $request->file('file');
        $messageData['type'] = $this->getFileType($file->getMimeType());
        $messageData['file_path'] = $file->store('chat/files', 'public');
        $messageData['message'] = $request->filled('message')
            ? $this->normalizeMessage($request->input('message'))
            : $file->getClientOriginalName();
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
