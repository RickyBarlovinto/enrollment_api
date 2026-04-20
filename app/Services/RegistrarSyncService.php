<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\RegistrarRecord;

class RegistrarSyncService
{
    public function syncEnrollment(Enrollment $enrollment, array $overrides = []): RegistrarRecord
    {
        $enrollment->loadMissing([
            'student.course',
            'course',
            'enrollmentSubjects.subject',
            'enrollmentSubjects.section',
        ]);

        $student = $enrollment->student;
        $course = $enrollment->course ?? $student?->course;
        $subjects = $enrollment->enrollmentSubjects
            ->map(fn ($item) => [
                'subject_id' => $item->subject_id,
                'subject_code' => $item->subject?->subject_code,
                'subject_name' => $item->subject?->subject_name,
                'units' => $item->units,
                'status' => $item->status,
                'credited' => (bool) $item->credited,
                'dropped' => (bool) $item->dropped,
                'section_id' => $item->section_id,
                'section_code' => $item->section?->section_code,
                'room' => $item->section?->room,
            ])
            ->values()
            ->all();

        $payload = array_merge([
            'student_id' => $student?->id,
            'enrollment_id' => $enrollment->id,
            'course_id' => $course?->id,
            'student_number' => $student?->student_number,
            'full_name' => $student?->full_name,
            'email' => $student?->email,
            'contact_number' => $student?->contact_number,
            'student_type' => $student?->student_type,
            'year_level' => $student?->year_level,
            'semester' => $enrollment->semester,
            'school_year' => $enrollment->school_year,
            'status' => $enrollment->status,
            'review_status' => $enrollment->status === 'FINALIZED' ? 'approved' : 'pending',
            'remarks' => null,
            'total_units' => $enrollment->total_units ?? collect($subjects)->sum('units'),
            'subjects' => $subjects,
            'payload' => [
                'student' => $student?->toArray(),
                'course' => $course?->toArray(),
                'enrollment' => $enrollment->toArray(),
                'subjects' => $subjects,
            ],
            'transferred_at' => now(),
            'finalized_at' => $enrollment->finalized_at,
        ], $overrides);

        return RegistrarRecord::query()->updateOrCreate(
            ['enrollment_id' => $enrollment->id],
            $payload,
        );
    }
}
