<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    public $isGroupMessage;

    public function __construct(Message $message, $isGroupMessage = false)
    {
        $this->message = $message->load(['sender', 'receiver']);
        $this->isGroupMessage = $isGroupMessage;
    }

    public function broadcastOn()
    {
        if ($this->isGroupMessage) {
            // Group chat channel
            return new PresenceChannel('chat.group.' . $this->message->group_id);
        } else {
            // Private chat channel
            return new PrivateChannel('chat.private.' . min($this->message->sender_id, $this->message->receiver_id) .
                                    '.' . max($this->message->sender_id, $this->message->receiver_id));
        }
    }

    public function broadcastAs()
    {
        return 'message.sent';
    }

    public function broadcastWith()
    {
        return [
            'message' => $this->message,
            'type' => $this->isGroupMessage ? 'group' : 'private'
        ];
    }
}
