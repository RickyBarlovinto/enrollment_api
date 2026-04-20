<?php

namespace App\Repositories;

use App\Models\Enrollment;
use Illuminate\Support\Collection;

class EnrollmentRepository
{
    public function list(array $filters): Collection
    {
        return Enrollment::query()
            ->with(['student', 'course', 'enrollmentSubjects.subject', 'enrollmentSubjects.section.schedules'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->whereHas('student', fn ($studentQuery) => $studentQuery
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('student_number', 'like', "%{$search}%"))
                        ->orWhereHas('course', fn ($courseQuery) => $courseQuery->where('course_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->get();
    }

    public function findDetailed(Enrollment $enrollment): Enrollment
    {
        return $enrollment->load(['student.course', 'course', 'enrollmentSubjects.subject', 'enrollmentSubjects.section.schedules']);
    }

    public function findByStudentAndTerm(int $studentId, string $semester, string $schoolYear): ?Enrollment
    {
        return Enrollment::query()
            ->with(['enrollmentSubjects.subject', 'enrollmentSubjects.section.schedules'])
            ->where('student_id', $studentId)
            ->where('semester', $semester)
            ->where('school_year', $schoolYear)
            ->latest('id')
            ->first();
    }

    public function lock(Enrollment $enrollment): Enrollment
    {
        $enrollment->update(['is_locked' => true]);

        return $this->findDetailed($enrollment->fresh());
    }
}
