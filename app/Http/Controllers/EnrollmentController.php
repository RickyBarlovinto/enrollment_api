<?php

namespace App\Http\Controllers;

use App\Models\CompletedSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class EnrollmentController extends Controller
{
    private const MIN_UNITS = 12;

    private const MAX_UNITS = 24;

    public function createEnrollment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'semester' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:20'],
        ]);

        $student = Student::findOrFail($validated['student_id']);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = Enrollment::firstOrCreate(
            [
                'student_id' => $student->id,
                'semester' => $validated['semester'],
                'school_year' => $validated['school_year'],
                'status' => 'draft',
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Enrollment draft is ready',
            'data' => $enrollment,
        ], 201);
    }

    public function addSubject(int $studentId, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
        ]);

        $student = Student::findOrFail($studentId);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = $this->getDraftEnrollment($student->id);
        if (! $enrollment) {
            return response()->json([
                'status' => 'error',
                'message' => 'No draft enrollment found. Create enrollment first.',
            ], 422);
        }

        $subject = Subject::with('prerequisites')->findOrFail($validated['subject_id']);
        $section = Section::with(['schedules', 'subject'])->findOrFail($validated['section_id']);

        if ((int) $section->subject_id !== (int) $subject->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Selected section does not belong to the given subject.',
            ], 422);
        }

        if ($this->hasDuplicateSubject($enrollment->id, $subject->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Subject already added to enrollment.',
            ], 422);
        }

        if ($this->isSectionFull($section->id, $section->capacity)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Section is full.',
            ], 422);
        }

        if ($this->hasMissingPrerequisites($student->id, $subject)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Prerequisite requirements are not satisfied.',
            ], 422);
        }

        if ($this->hasScheduleConflict($enrollment->id, $section->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Schedule conflict detected.',
            ], 422);
        }

        $currentUnits = $this->computeTotalUnits($enrollment->id);
        $projectedUnits = $currentUnits + (int) $subject->units;

        if ($projectedUnits > self::MAX_UNITS) {
            return response()->json([
                'status' => 'error',
                'message' => 'Adding this subject exceeds maximum unit limit.',
                'data' => [
                    'max_units' => self::MAX_UNITS,
                    'current_units' => $currentUnits,
                    'projected_units' => $projectedUnits,
                ],
            ], 422);
        }

        $enrollmentSubject = EnrollmentSubject::create([
            'enrollment_id' => $enrollment->id,
            'subject_id' => $subject->id,
            'section_id' => $section->id,
            'units' => $subject->units,
            'status' => 'active',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Subject added to enrollment.',
            'data' => $enrollmentSubject,
        ], 201);
    }

    public function dropSubject(int $studentId, int $subjectId, Request $request): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = $this->getDraftEnrollment($student->id);
        if (! $enrollment) {
            return response()->json([
                'status' => 'error',
                'message' => 'No draft enrollment found.',
            ], 422);
        }

        $enrollmentSubject = EnrollmentSubject::where('enrollment_id', $enrollment->id)
            ->where('subject_id', $subjectId)
            ->where('status', 'active')
            ->first();

        if (! $enrollmentSubject) {
            return response()->json([
                'status' => 'error',
                'message' => 'Subject not found in enrollment.',
            ], 404);
        }

        $enrollmentSubject->update(['status' => 'dropped']);

        return response()->json([
            'status' => 'success',
            'message' => 'Subject dropped successfully.',
        ]);
    }

    public function getSubjects(int $studentId, Request $request): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = $this->getDraftEnrollment($student->id);
        if (! $enrollment) {
            return response()->json([
                'status' => 'success',
                'data' => [],
            ]);
        }

        $subjects = $enrollment->enrollmentSubjects()
            ->with(['subject', 'section.schedules'])
            ->where('status', 'active')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $subjects,
        ]);
    }

    public function validateEnrollment(int $studentId, Request $request): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = $this->getDraftEnrollment($student->id);
        if (! $enrollment) {
            return response()->json([
                'status' => 'error',
                'message' => 'No draft enrollment found.',
            ], 422);
        }

        $activeItems = $enrollment->enrollmentSubjects()
            ->with(['subject.prerequisites', 'section.schedules'])
            ->where('status', 'active')
            ->get();

        $errors = [];
        $units = $activeItems->sum('units');

        if ($units < self::MIN_UNITS) {
            $errors[] = "Minimum units not met. Required: ".self::MIN_UNITS.', current: '.$units.'.';
        }

        if ($units > self::MAX_UNITS) {
            $errors[] = "Maximum units exceeded. Allowed: ".self::MAX_UNITS.', current: '.$units.'.';
        }

        foreach ($activeItems as $item) {
            if ($this->hasMissingPrerequisites($student->id, $item->subject)) {
                $errors[] = 'Missing prerequisite(s) for '.$item->subject->subject_code.'.';
            }

            if ($this->isSectionFull((int) $item->section_id, (int) $item->section->capacity, $item->id)) {
                $errors[] = 'Section '.$item->section->section_code.' is full.';
            }
        }

        if ($this->hasInternalScheduleConflict($activeItems)) {
            $errors[] = 'Schedule conflict exists among selected sections.';
        }

        return response()->json([
            'status' => empty($errors) ? 'success' : 'error',
            'message' => empty($errors) ? 'Enrollment is valid.' : 'Enrollment has validation issues.',
            'data' => [
                'is_valid' => empty($errors),
                'errors' => $errors,
                'units' => $units,
                'min_units' => self::MIN_UNITS,
                'max_units' => self::MAX_UNITS,
            ],
        ]);
    }

    public function computeUnits(int $studentId, Request $request): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = $this->getDraftEnrollment($student->id);
        $units = $enrollment ? $this->computeTotalUnits($enrollment->id) : 0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'units' => $units,
                'min_units' => self::MIN_UNITS,
                'max_units' => self::MAX_UNITS,
            ],
        ]);
    }

    public function finalizeEnrollment(int $studentId, Request $request): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        if ($authCheck = $this->assertStudentOwnership($request, $student)) {
            return $authCheck;
        }

        $enrollment = $this->getDraftEnrollment($student->id);
        if (! $enrollment) {
            return response()->json([
                'status' => 'error',
                'message' => 'No draft enrollment found.',
            ], 422);
        }

        $validation = $this->validateEnrollment($studentId, $request)->getData(true);
        if (! ($validation['data']['is_valid'] ?? false)) {
            return response()->json($validation, 422);
        }

        $enrollment->update(['status' => 'finalized']);

        return response()->json([
            'status' => 'success',
            'message' => 'Enrollment finalized successfully.',
            'data' => $enrollment,
        ]);
    }

    public function summary(int $studentId): JsonResponse
    {
        $student = Student::with(['user', 'program'])->findOrFail($studentId);
        $latest = Enrollment::with(['enrollmentSubjects.subject', 'enrollmentSubjects.section.schedules'])
            ->where('student_id', $studentId)
            ->latest('id')
            ->first();

        return response()->json([
            'status' => 'success',
            'data' => [
                'student' => $student,
                'enrollment' => $latest,
                'total_units' => $latest
                    ? $latest->enrollmentSubjects->where('status', 'active')->sum('units')
                    : 0,
            ],
        ]);
    }

    public function allEnrollments(): JsonResponse
    {
        $enrollments = Enrollment::with([
            'student.user',
            'student.program',
            'enrollmentSubjects.subject',
            'enrollmentSubjects.section',
        ])->latest('id')->get();

        return response()->json([
            'status' => 'success',
            'data' => $enrollments,
        ]);
    }

    private function getDraftEnrollment(int $studentId): ?Enrollment
    {
        return Enrollment::where('student_id', $studentId)
            ->where('status', 'draft')
            ->latest('id')
            ->first();
    }

    private function hasDuplicateSubject(int $enrollmentId, int $subjectId): bool
    {
        return EnrollmentSubject::where('enrollment_id', $enrollmentId)
            ->where('subject_id', $subjectId)
            ->where('status', 'active')
            ->exists();
    }

    private function hasMissingPrerequisites(int $studentId, Subject $subject): bool
    {
        $prerequisiteIds = $subject->prerequisites->pluck('id');

        if ($prerequisiteIds->isEmpty()) {
            return false;
        }

        $completedIds = CompletedSubject::where('student_id', $studentId)
            ->whereIn('status', ['passed', 'completed'])
            ->pluck('subject_id');

        return $prerequisiteIds->diff($completedIds)->isNotEmpty();
    }

    private function hasScheduleConflict(int $enrollmentId, int $newSectionId): bool
    {
        $activeSectionIds = EnrollmentSubject::where('enrollment_id', $enrollmentId)
            ->where('status', 'active')
            ->pluck('section_id');

        if ($activeSectionIds->isEmpty()) {
            return false;
        }

        $newSchedules = Section::findOrFail($newSectionId)->schedules()->get();
        $existingSchedules = \App\Models\Schedule::whereIn('section_id', $activeSectionIds)->get();

        foreach ($newSchedules as $newSchedule) {
            foreach ($existingSchedules as $existingSchedule) {
                if ($newSchedule->day !== $existingSchedule->day) {
                    continue;
                }

                if ($this->timesOverlap(
                    (string) $newSchedule->start_time,
                    (string) $newSchedule->end_time,
                    (string) $existingSchedule->start_time,
                    (string) $existingSchedule->end_time
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    private function hasInternalScheduleConflict(Collection $items): bool
    {
        $schedules = $items
            ->pluck('section.schedules')
            ->flatten(1)
            ->values();

        for ($i = 0; $i < $schedules->count(); $i++) {
            for ($j = $i + 1; $j < $schedules->count(); $j++) {
                $first = $schedules[$i];
                $second = $schedules[$j];

                if ($first->day !== $second->day) {
                    continue;
                }

                if ($this->timesOverlap(
                    (string) $first->start_time,
                    (string) $first->end_time,
                    (string) $second->start_time,
                    (string) $second->end_time
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    private function timesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $startA < $endB && $startB < $endA;
    }

    private function isSectionFull(int $sectionId, int $capacity, ?int $excludeEnrollmentSubjectId = null): bool
    {
        $query = EnrollmentSubject::where('section_id', $sectionId)
            ->where('status', 'active');

        if ($excludeEnrollmentSubjectId) {
            $query->where('id', '!=', $excludeEnrollmentSubjectId);
        }

        $count = $query->count();

        return $count >= $capacity;
    }

    private function computeTotalUnits(int $enrollmentId): int
    {
        return (int) EnrollmentSubject::where('enrollment_id', $enrollmentId)
            ->where('status', 'active')
            ->sum('units');
    }

    private function assertStudentOwnership(Request $request, Student $student): ?JsonResponse
    {
        if ($request->user()?->role === 'student' && (int) $student->user_id !== (int) $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not allowed to access this student record.',
            ], 403);
        }

        return null;
    }
}

