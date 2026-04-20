<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $startYear = now()->month >= 6 ? now()->year : now()->subYear()->year;

        $this->merge([
            'semester' => $this->input('semester', 'First Semester'),
            'school_year' => $this->input('school_year', sprintf('%d-%d', $startYear, $startYear + 1)),
        ]);
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
            'selected_subjects' => ['required', 'array', 'min:1'],
            'selected_subjects.*.subject_id' => ['required', 'integer', 'distinct', 'exists:subjects,id'],
            'selected_subjects.*.section_id' => ['nullable', 'integer', 'exists:sections,id'],
        ];
    }
}
