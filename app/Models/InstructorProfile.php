<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstructorProfile extends Model
{
    protected $fillable = [
        'user_id', 'department', 'employee_id',
        'specialization', 'phone', 'bio', 'city', 'province',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
