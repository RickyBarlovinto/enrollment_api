<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $student = $this['student'];

        return [
            'enrollment_id' => $this['enrollment_id'],
            'student' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'name' => $student->full_name,
                'student_type' => $student->student_type,
                'course' => $student->course?->course_name ?? $student->course?->name,
                'year_level' => $student->year_level,
            ],
            'semester' => $this['semester'],
            'school_year' => $this['school_year'],
            'total_units' => $this['total_units'],
            'status' => $this['status'],
            'is_locked' => $this['is_locked'],
            'subjects' => $this['subjects'] ?? [],
            'issues' => $this['issues'] ?? [],
            'warnings' => $this['warnings'] ?? [],
        ];
    }
}
