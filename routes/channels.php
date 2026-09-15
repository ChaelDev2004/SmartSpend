<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\ChatConversation;
/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// routes/channels.php
Broadcast::channel('chat.private.{senderId}.{receiverId}', function ($user, $senderId, $receiverId) {
    // User can only join their private chat channels
    return (int) $user->id === (int) $senderId || (int) $user->id === (int) $receiverId;
});

Broadcast::channel('chat.group.{groupId}', function ($user, $groupId) {
    // Check if user is member of the group
    return \App\Models\ChatGroupMember::where('group_id', $groupId)
        ->where('user_id', $user->id)
        ->exists();
});
Broadcast::channel('conversation.{conversationId}', function ($user, int $conversationId) {
    return ChatConversation::whereHas(
        'participants',
        fn($q) => $q->where('user_id', $user->id)
    )->where('id', $conversationId)->exists();
});
