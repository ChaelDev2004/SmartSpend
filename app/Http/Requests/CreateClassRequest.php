<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateClassRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'course_code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Za-z0-9\-_]+$/',
                \Illuminate\Validation\Rule::unique('class_rooms', 'course_code')->whereNull('archived_at'),
            ],
            'semester_ends_at' => 'nullable|date|after_or_equal:today',
        ];
    }

    public function messages(): array
    {
        return [
            'course_code.required' => 'Course code is required.',
            'course_code.regex' => 'Course code may only contain letters, numbers, dashes, and underscores.',
            'course_code.unique' => 'This course code is already used by an active class.',
        ];
    }
}
