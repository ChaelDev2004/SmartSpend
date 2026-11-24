<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Message;
use App\Models\ChatGroup;
use App\Models\ChatGroupMember;
use App\Services\ChatService;
use App\Services\NotificationService;
use App\Events\MessageSent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{

    public function index()
    {
        $inbox = $this->chatInbox();

        return view('franchisingAdmin.chat', [
            'contacts' => $inbox['contacts'],
            'groups' => $inbox['groups'],
            'currentUser' => $inbox['currentUser'],
        ]);
    }



    public function WorkingIndex()
    {
        return $this->roleChatView('layouts.working', '/working/chat');
    }

    public function NonWorkingIndex()
    {
        return $this->roleChatView('layouts.nonworking', '/non-working/chat');
    }

    public function StudentIndex()
    {
        return $this->roleChatView('layouts.student', '/student/chat');
    }

    public function InstructorIndex()
    {
        $inbox = $this->chatInbox();

        return view('instructor.chat', [
            'contacts' => $inbox['contacts'],
            'groups' => $inbox['groups'],
            'currentUser' => $inbox['currentUser'],
        ]);
    }

    public function SecretaryIndex()
    {
        return $this->roleChatView('layouts.secretary', '/secretary/chat');
    }

    private function roleChatView(string $layout, string $apiBase)
    {
        $inbox = $this->chatInbox();

        return view('working.chat', [
            'contacts' => $inbox['contacts'],
            'groups' => $inbox['groups'],
            'currentUser' => $inbox['currentUser'],
            'chatLayout' => $layout,
            'chatApiBase' => $apiBase,
        ]);
    }

    private function chatInbox(): array
    {
        $user = Auth::user();

        return [
            'contacts' => ChatService::contactsFor($user),
            'groups' => ChatService::groupsFor($user),
            'currentUser' => $user,
        ];
    }

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Get users that current user can message
     */
    public function getContacts(Request $request)
    {
        $user = Auth::user();
        $contacts = ChatService::contactsForApi($user);
        $groupStudents = $user->role === 'instructor_admin'
            ? ChatService::instructorStudents($user)
            : collect();

        $groups = ChatService::groupsFor($user);

        return response()->json([
            'contacts' => $contacts,
            'groups' => $groups,
            'group_students' => $groupStudents,
            'can_create_group' => ChatService::canCreateGroup($user),
            'current_user' => $user->only(['id', 'name', 'email', 'role', 'profile_image'])
        ]);
    }

    /**
     * Get chat history with a user
     */
    public function getMessages($userId)
    {
        $user = Auth::user();
        $otherUser = User::findOrFail($userId);

        // Check if user can message this contact
        if (!ChatService::canMessage($user, $otherUser)) {
            abort(403, 'You are not allowed to message this user.');
        }

        $latestIds = Message::query()
            ->whereNull('group_id')
            ->where(function ($query) use ($user, $otherUser) {
                $query->where(function ($q) use ($user, $otherUser) {
                    $q->where('sender_id', $user->id)
                        ->where('receiver_id', $otherUser->id);
                })->orWhere(function ($q) use ($user, $otherUser) {
                    $q->where('sender_id', $otherUser->id)
                        ->where('receiver_id', $user->id);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(300)
            ->pluck('id');

        $messages = Message::query()
            ->whereIn('id', $latestIds)
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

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
            'data' => $messages,
        ]);
    }

    /**
     * Send a message
     */
    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required_without:group_id|exists:users,id',
            'group_id' => 'required_without:receiver_id|exists:chat_groups,id',
            'message' => 'required_without:file|nullable|string|max:5000',
            'file' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,gif,webp,bmp,heic,heif,mp4,mov,avi,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,rar',
        ], [
            'file.mimes' => 'Allowed files: images, video, PDF, Word, Excel, PowerPoint, text, CSV, ZIP, or RAR (max 20MB).',
            'file.max' => 'Attachments must be 20MB or smaller.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();

        if ($request->has('group_id')) {
            // Group message
            return $this->sendGroupMessage($user, $request);
        } else {
            // Private message
            return $this->sendPrivateMessage($user, $request);
        }
    }

    private function sendPrivateMessage($user, $request)
    {
        $receiver = User::findOrFail($request->receiver_id);

        // Check permission
        if (!ChatService::canMessage($user, $receiver)) {
            return response()->json([
                'error' => 'You are not allowed to message this user.'
            ], 403);
        }

        $messageData = [
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'message' => $request->message,
            'type' => 'text'
        ];

        // Handle file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('chat/files', 'public');
            $originalName = $file->getClientOriginalName();

            $messageData['type'] = $this->getFileType($file->getMimeType());
            $messageData['file_path'] = $path;
            $messageData['file_name'] = $originalName;
            $messageData['message'] = $request->filled('message') ? $request->message : $originalName;
        }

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

        // Broadcast is best-effort; never fail the send if queue/broadcast is unavailable
        try {
            broadcast(new MessageSent($message, false))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }

    private function sendGroupMessage($user, $request)
    {
        $group = ChatGroup::findOrFail($request->group_id);

        // Check if user is member of group
        if (!$group->isMember($user->id)) {
            return response()->json([
                'error' => 'You are not a member of this group.'
            ], 403);
        }

        // Check if user's role is allowed in group
        if (!$group->isAllowedRole($user->role)) {
            return response()->json([
                'error' => 'Your role is not allowed in this group.'
            ], 403);
        }

        $messageData = [
            'sender_id' => $user->id,
            'group_id' => $group->id,
            'message' => $request->message,
            'type' => 'text'
        ];

        // Handle file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('chat/files', 'public');
            $originalName = $file->getClientOriginalName();

            $messageData['type'] = $this->getFileType($file->getMimeType());
            $messageData['file_path'] = $path;
            $messageData['file_name'] = $originalName;
            $messageData['message'] = $request->filled('message') ? $request->message : $originalName;
        }

        $message = Message::create($messageData);
        $message->load(['sender', 'group']);

        $preview = \Illuminate\Support\Str::limit($message->message ?: 'Sent a file', 80);
        $members = $group->members->reject(fn ($member) => (int) $member->id === (int) $user->id);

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
            'message' => $message
        ]);
    }

    private function getFileType($mimeType)
    {
        if (str_contains($mimeType, 'image/')) {
            return 'image';
        }

        if (str_contains($mimeType, 'video/')) {
            return 'video';
        }

        if ($mimeType === 'application/pdf') {
            return 'pdf';
        }

        if (in_array($mimeType, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
            'text/csv',
            'application/zip',
            'application/x-zip-compressed',
            'application/vnd.rar',
            'application/x-rar-compressed',
        ], true)) {
            return 'document';
        }

        return 'file';
    }

    /**
     * Get group messages
     */
    public function getGroupMessages($groupId)
    {
        $user = Auth::user();
        $group = ChatGroup::findOrFail($groupId);

        // Check if user is member
        if (!$group->isMember($user->id)) {
            abort(403, 'You are not a member of this group.');
        }

        $messages = Message::where('group_id', $groupId)
            ->with(['sender', 'group'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($messages);
    }

    /**
     * Create a group chat
     */
    public function createGroup(Request $request)
    {
        $user = Auth::user();

        if (!ChatService::canCreateGroup($user)) {
            return response()->json(['error' => 'You are not allowed to create groups.'], 403);
        }

        // Normalize FormData JSON-string payloads from some frontends
        $members = $request->input('members', []);
        if (is_string($members)) {
            $members = json_decode($members, true) ?: [];
        }

        $allowedRoles = $request->input('allowed_roles', []);
        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?: [];
        }
        $allowedRoles = ChatService::normalizeRoles((array) $allowedRoles);

        $request->merge([
            'members' => array_values(array_map('intval', (array) $members)),
            'allowed_roles' => $allowedRoles,
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'allowed_roles' => 'nullable|array',
            'allowed_roles.*' => 'in:' . implode(',', ChatService::ALL_ROLES),
            'members' => 'required|array|min:1',
            'members.*' => 'exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $memberIds = collect($request->members)->unique()->values();

        // Instructors may only add students enrolled in their classes
        if (ChatService::isInstructorRole($user)) {
            $allowedStudentIds = ChatService::instructorStudentIds($user);
            $memberIds = $memberIds->intersect($allowedStudentIds)->values();

            if ($memberIds->isEmpty()) {
                return response()->json([
                    'error' => 'Select at least one of your own students for the group.'
                ], 422);
            }

            $allowedRoles = ['cbma_student', 'instructor_admin'];
        } else {
            $allowedRoles = $request->allowed_roles ?: [];
            if (!ChatService::validateGroupCreation($user, $allowedRoles)) {
                return response()->json(['error' => 'Invalid roles for this group.'], 422);
            }
        }

        $group = ChatGroup::create([
            'name' => $request->name,
            'description' => $request->description,
            'allowed_roles' => $allowedRoles,
            'created_by' => $user->id
        ]);

        $group->members()->attach($user->id, ['is_admin' => true]);

        $addedMembers = [];
        foreach ($memberIds as $memberId) {
            if ((int) $memberId === (int) $user->id) {
                continue;
            }

            $member = User::find($memberId);
            if ($member && $group->isAllowedRole($member->role)) {
                $group->members()->attach($memberId, ['is_admin' => false]);
                $addedMembers[] = $member;
            }
        }

        if (!empty($addedMembers)) {
            ChatService::notifyAddedToGroup($user, $group, $addedMembers);
        }

        return response()->json([
            'success' => true,
            'group' => $group->load(['members', 'creator'])
        ]);
    }

    /**
     * Mark messages as read
     */
    public function markAsRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message_ids' => 'required|array',
            'message_ids.*' => 'exists:messages,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Auth::user();

        Message::whereIn('id', $request->message_ids)
            ->where('receiver_id', $user->id)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return response()->json(['success' => true]);
    }

    /**
     * Delete message
     */
    public function deleteMessage($messageId)
    {
        $user = Auth::user();
        $message = Message::findOrFail($messageId);

        // Only sender can delete their message
        if ($message->sender_id !== $user->id) {
            abort(403, 'You can only delete your own messages.');
        }

        // Delete file if exists
        if ($message->file_path && Storage::disk('public')->exists($message->file_path)) {
            Storage::disk('public')->delete($message->file_path);
        }

        $message->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Get unread message count
     */
    public function getUnreadCount()
    {
        $user = Auth::user();

        $privateUnread = Message::where('receiver_id', $user->id)
            ->where('is_read', false)
            ->whereNull('group_id')
            ->count();

        $groupUnread = Message::whereIn('group_id', function($query) use ($user) {
                $query->select('chat_group_id')
                      ->from('chat_group_members')
                      ->where('user_id', $user->id);
            })
            ->where('is_read', false)
            ->where('sender_id', '!=', $user->id)
            ->count();

        return response()->json([
            'private' => $privateUnread,
            'groups' => $groupUnread,
            'total' => $privateUnread + $groupUnread
        ]);
    }
}
