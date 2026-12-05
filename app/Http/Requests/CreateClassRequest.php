<?php

namespace App\Http\Requests;

use App\Models\AcademicSemester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
                Rule::unique('class_rooms', 'course_code')->whereNull('archived_at'),
            ],
            'academic_year_id' => 'required|exists:academic_years,id',
            'academic_semester_id' => [
                'required',
                'exists:academic_semesters,id',
                Rule::exists('academic_semesters', 'id')->where(function ($query) {
                    $query->where('academic_year_id', (int) $this->input('academic_year_id'))
                        ->where('is_active', true);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'course_code.required' => 'Course code is required.',
            'course_code.regex' => 'Course code may only contain letters, numbers, dashes, and underscores.',
            'course_code.unique' => 'This course code is already used by an active class.',
            'academic_year_id.required' => 'Select an academic year created by the Dean.',
            'academic_semester_id.required' => 'Select a semester for this class.',
            'academic_semester_id.exists' => 'That semester is not available for the selected academic year.',
        ];
    }

    public function semester(): ?AcademicSemester
    {
        $id = (int) $this->input('academic_semester_id');

        return $id > 0
            ? AcademicSemester::with('academicYear')->find($id)
            : null;
    }
}
