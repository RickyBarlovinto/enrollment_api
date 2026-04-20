<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $student = $this['student'];

        return [
            'id' => $student->id,
            'student_number' => $student->student_number,
            'name' => $student->full_name,
            'email' => $student->email,
            'student_type' => $student->student_type,
            'course' => [
                'id' => $student->course?->id,
                'name' => $student->course?->course_name ?? $student->course?->name,
            ],
            'year_level' => $student->year_level,
            'basic_info' => [
                'gender' => $student->gender,
                'birthdate' => optional($student->birthdate)->toDateString(),
                'address' => $student->address,
                'contact_number' => $student->contact_number,
            ],
            'academic_summary' => $this['academic_summary'] ?? [
                'completed_count' => 0,
                'failed_count' => 0,
                'inc_count' => 0,
                'dropped_count' => 0,
            ],
            'academic_records' => [
                'completed_subjects' => $this['academic_records']['completed_subjects'] ?? [],
                'failed_subjects' => $this['academic_records']['failed_subjects'] ?? [],
                'inc_subjects' => $this['academic_records']['inc_subjects'] ?? [],
            ],
        ];
    }
}
