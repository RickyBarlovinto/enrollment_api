<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Student;
use App\Models\StudentSubject;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SubjectEvaluationController extends Controller
{
    /**
     * Get available subjects for a specific course and year level
     */
    public function getAvailableSubjects(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => 'required|string',
            'year_level' => 'required|integer|min:1|max:4',
        ]);

        $subjects = Subject::where('course_id', $validated['course_id'])
            ->where('year_level', $validated['year_level'])
            ->with('prerequisites')
            ->get()
            ->map(fn($subject) => [
                'id' => $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
                'units' => $subject->units,
                'prerequisites' => $subject->prerequisites->pluck('code')->toArray(),
                'status' => 'E', // Default status for new subjects
                'semester' => $subject->semester ?? 1,
                'isSelected' => false,
            ]);

        return response()->json($subjects);
    }

    /**
     * Get student's enrollment history
     */
    public function getStudentEnrollmentHistory(string $studentId): JsonResponse
    {
        $student = Student::where('student_number', $studentId)->firstOrFail();

        $completedSubjects = StudentSubject::where('student_id', $student->id)
            ->with('subject')
            ->get()
            ->map(fn($ss) => [
                'id' => $ss->subject->id,
                'code' => $ss->subject->code,
                'name' => $ss->subject->name,
                'status' => $this->determineSubjectStatus($ss),
                'grade' => $ss->grade,
            ]);

        return response()->json([
            'student_id' => $student->student_number,
            'completed_subjects' => $completedSubjects,
        ]);
    }

    /**
     * Validate prerequisites for a single subject
     */
    public function validatePrerequisites(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|string',
            'subject_code' => 'required|string',
        ]);

        $student = Student::where('student_number', $validated['student_id'])->firstOrFail();
        $subject = Subject::where('code', $validated['subject_code'])->firstOrFail();

        return response()->json($this->checkPrerequisites($student, $subject));
    }

    /**
     * Validate prerequisites for multiple subjects (batch)
     */
    public function validatePrerequisitesBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|string',
            'subject_codes' => 'required|array',
            'subject_codes.*' => 'string',
        ]);

        $student = Student::where('student_number', $validated['student_id'])->firstOrFail();
        
        $results = collect($validated['subject_codes'])
            ->map(function($code) use ($student) {
                $subject = Subject::where('code', $code)->first();
                return $subject ? $this->checkPrerequisites($student, $subject) : null;
            })
            ->filter()
            ->values();

        return response()->json($results);
    }

    /**
     * Enroll student in subjects
     */
    public function enrollSubjects(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'subject_ids' => 'required|array',
            'subject_ids.*' => 'string',
            'semester' => 'required|integer|min:1|max:2',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        $enrollments = collect($validated['subject_ids'])
            ->map(function($subjectId) use ($student, $validated) {
                return Enrollment::create([
                    'student_id' => $student->id,
                    'subject_id' => $subjectId,
                    'semester' => $validated['semester'],
                    'status' => 'ENROLLED',
                ]);
            });

        return response()->json([
            'message' => 'Subjects enrolled successfully',
            'count' => $enrollments->count(),
            'enrollments' => $enrollments,
        ]);
    }

    /**
     * Drop subjects from student enrollment
     */
    public function dropSubjects(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'enrollment_ids' => 'required|array',
            'enrollment_ids.*' => 'string',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        $deleted = Enrollment::where('student_id', $student->id)
            ->whereIn('id', $validated['enrollment_ids'])
            ->delete();

        return response()->json([
            'message' => 'Subjects dropped successfully',
            'count' => $deleted,
        ]);
    }

    /**
     * Get student's currently enrolled subjects
     */
    public function getStudentEnrolledSubjects(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'semester' => 'required|integer|min:1|max:2',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        $subjects = Enrollment::where('student_id', $student->id)
            ->where('semester', $validated['semester'])
            ->where('status', 'ENROLLED')
            ->with('subject')
            ->get()
            ->map(fn($enrollment) => [
                'id' => $enrollment->id,
                'code' => $enrollment->subject->code,
                'name' => $enrollment->subject->name,
                'units' => $enrollment->subject->units,
                'status' => 'E',
                'isSelected' => false,
            ]);

        return response()->json($subjects);
    }

    /**
     * Helper method: Determine subject status based on student's history
     */
    private function determineSubjectStatus($studentSubject): string
    {
        if ($studentSubject->grade === 'INC') {
            return 'INC';
        }
        if ($studentSubject->grade && $studentSubject->grade >= 4.0) {
            return 'F';
        }
        return 'PASSED';
    }

    /**
     * Helper method: Check prerequisites for a student and subject
     */
    private function checkPrerequisites(Student $student, Subject $subject): array
    {
        if (!$subject->prerequisites || $subject->prerequisites->isEmpty()) {
            return [
                'subjectCode' => $subject->code,
                'status' => 'PASSED',
                'message' => 'No prerequisites required',
                'canTake' => true,
            ];
        }

        // Get student's completed subjects
        $completedSubjects = StudentSubject::where('student_id', $student->id)
            ->with('subject')
            ->get();

        $allPrerequisitesMet = $subject->prerequisites->every(function($prerequisite) use ($completedSubjects) {
            return $completedSubjects->some(function($ss) use ($prerequisite) {
                return $ss->subject->id === $prerequisite->id && 
                       $ss->grade !== 'INC' && 
                       $ss->grade < 4.0;
            });
        });

        if ($allPrerequisitesMet) {
            return [
                'subjectCode' => $subject->code,
                'status' => 'PASSED',
                'message' => 'All prerequisites satisfied',
                'canTake' => true,
            ];
        }

        $missingPrerequisites = $subject->prerequisites
            ->filter(function($prerequisite) use ($completedSubjects) {
                return !$completedSubjects->some(function($ss) use ($prerequisite) {
                    return $ss->subject->id === $prerequisite->id && 
                           $ss->grade !== 'INC' && 
                           $ss->grade < 4.0;
                });
            })
            ->pluck('code')
            ->join(', ');

        return [
            'subjectCode' => $subject->code,
            'status' => 'NOT_TAKEN',
            'message' => "Prerequisites not satisfied: {$missingPrerequisites}",
            'canTake' => false,
        ];
    }
}
