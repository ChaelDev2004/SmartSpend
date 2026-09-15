<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',         // 'direct' | 'group'
        'name',         // group name (nullable for direct)
        'created_by',
        'allowed_roles',
    ];

    protected $casts = [
        'allowed_roles' => 'array',
    ];

    // ── Relationships ──────────────────────────────────────────────────────────

    public function participants()
    {
        return $this->belongsToMany(User::class, 'chat_participants', 'conversation_id', 'user_id')
                    ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id')->latest();
    }

    public function latestMessage()
    {
        return $this->hasOne(ChatMessage::class, 'conversation_id')->latestOfMany();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    /**
     * Get or create a direct conversation between two users.
     */
    public static function getOrCreateDirect(int $userAId, int $userBId): self
    {
        // Find existing direct conversation shared by both users
        $existing = self::where('type', 'direct')
            ->whereHas('participants', fn($q) => $q->where('user_id', $userAId))
            ->whereHas('participants', fn($q) => $q->where('user_id', $userBId))
            ->first();

        if ($existing) {
            return $existing;
        }

        $conversation = self::create([
            'type'       => 'direct',
            'created_by' => $userAId,
        ]);

        $conversation->participants()->attach([$userAId, $userBId]);

        return $conversation;
    }

    /**
     * Count unread messages for a specific user in this conversation.
     */
    public function unreadCountFor(int $userId): int
    {
        return $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->count();
    }
}
