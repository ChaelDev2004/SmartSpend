<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'allowed_roles',
        'created_by',
        'class_room_id',
        'system_key',
    ];

    public function isSystemGroup(): bool
    {
        return filled($this->system_key);
    }

    protected $casts = [
        'allowed_roles' => 'array'
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_room_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'chat_group_members', 'chat_group_id', 'user_id')
                    ->withPivot('is_admin')
                    ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function isMember($userId)
    {
        return $this->members()->where('user_id', $userId)->exists();
    }

    public function isAllowedRole($role)
    {
        $allowedRoles = $this->allowed_roles ?? [];
        if (empty($allowedRoles)) {
            return true;
        }

        return in_array(
            \App\Services\ChatService::canonicalRole((string) $role),
            \App\Services\ChatService::normalizeRoles((array) $allowedRoles),
            true
        );
    }
}
