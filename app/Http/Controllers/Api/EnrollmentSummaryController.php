<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Enrollment;
use App\Models\StudentSubject;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EnrollmentSummaryController extends Controller
{
    /**
     * Get enrollment summary for a student
     */
    public function getEnrollmentSummary(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'semester' => 'required|integer|min:1|max:2',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        $enrollments = Enrollment::where('student_id', $student->id)
            ->where('semester', $validated['semester'])
            ->where('status', 'ENROLLED')
            ->with('subject')
            ->get();

        $subjects = $enrollments->map(fn($enrollment) => [
            'id' => $enrollment->id,
            'code' => $enrollment->subject->code,
            'name' => $enrollment->subject->name,
            'units' => $enrollment->subject->units,
            'status' => 'E',
            'grade' => $enrollment->grade,
            'isSelected' => false,
        ])->toArray();

        return response()->json([
            'studentId' => $student->student_number,
            'studentName' => $student->full_name,
            'course' => $student->program?->name ?? 'N/A',
            'yearLevel' => $student->year_level,
            'studentType' => $student->student_type,
            'subjects' => $subjects,
            'semester' => "{$validated['semester']}" . ($validated['semester'] == 1 ? 'st Semester' : 'nd Semester'),
            'schoolYear' => date('Y') . '-' . (date('Y') + 1),
        ]);
    }

    /**
     * Save draft enrollment
     */
    public function saveDraftEnrollment(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'subjects' => 'required|array',
            'semester' => 'required|integer',
            'total_units' => 'required|integer',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        // Mark enrollments as draft
        Enrollment::where('student_id', $student->id)
            ->where('semester', $validated['semester'])
            ->update(['status' => 'DRAFT']);

        return response()->json([
            'message' => 'Enrollment saved as draft',
            'total_units' => $validated['total_units'],
        ]);
    }

    /**
     * Finalize enrollment
     */
    public function finalizeEnrollment(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'subjects' => 'required|array',
            'semester' => 'required|integer',
            'total_units' => 'required|integer',
            'finalized_at' => 'required|date_format:Y-m-d\TH:i:sP',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        // Update all enrollments to ENROLLED and finalized
        Enrollment::where('student_id', $student->id)
            ->where('semester', $validated['semester'])
            ->update([
                'status' => 'ENROLLED',
                'finalized_at' => $validated['finalized_at'],
            ]);

        // Update student status
        $student->update(['status' => 'Enrolled']);

        return response()->json([
            'message' => 'Enrollment finalized successfully',
            'student_id' => $student->student_number,
            'total_units' => $validated['total_units'],
            'finalized_at' => $validated['finalized_at'],
        ]);
    }

    /**
     * Remove subject from enrollment
     */
    public function removeSubject(string $studentId, string $enrollmentId): JsonResponse
    {
        $student = Student::where('student_number', $studentId)->firstOrFail();

        $enrollment = Enrollment::where('id', $enrollmentId)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $enrollment->delete();

        return response()->json(['message' => 'Subject removed from enrollment']);
    }

    /**
     * Remove multiple subjects
     */
    public function removeMultipleSubjects(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'subject_ids' => 'required|array',
            'subject_ids.*' => 'string',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();

        $deleted = Enrollment::where('student_id', $student->id)
            ->whereIn('id', $validated['subject_ids'])
            ->delete();

        return response()->json([
            'message' => 'Subjects removed from enrollment',
            'count' => $deleted,
        ]);
    }

    /**
     * Validate enrollment
     */
    public function validateEnrollment(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'subjects' => 'required|array',
            'semester' => 'required|integer',
            'total_units' => 'required|integer',
        ]);

        $isValid = true;
        $errors = [];

        // Check unit limit
        if ($validated['total_units'] > 24) {
            $isValid = false;
            $errors[] = "Total units exceed maximum of 24";
        }

        // Check for incomplete or failed subjects
        $hasIncomplete = collect($validated['subjects'])->where('status', 'INC')->isNotEmpty();
        $hasFailed = collect($validated['subjects'])->where('status', 'F')->isNotEmpty();

        if ($hasIncomplete) {
            $errors[] = "Student has incomplete subjects";
        }

        if ($hasFailed) {
            $isValid = false;
            $errors[] = "Student has failed subjects";
        }

        return response()->json([
            'isValid' => $isValid,
            'errors' => $errors,
        ]);
    }

    /**
     * Get enrollment warnings
     */
    public function getEnrollmentWarnings(Request $request, string $studentId): JsonResponse
    {
        $validated = $request->validate([
            'subjects' => 'required|array',
            'semester' => 'required|integer',
            'total_units' => 'required|integer',
        ]);

        $student = Student::where('student_number', $studentId)->firstOrFail();
        $warnings = [];

        // Check for incomplete subjects
        $incompleteCount = collect($validated['subjects'])
            ->where('status', 'INC')
            ->count();

        if ($incompleteCount > 0) {
            $warnings[] = [
                'type' => 'incomplete',
                'message' => "You have {$incompleteCount} incomplete subject(s).",
                'severity' => 'warning',
            ];
        }

        // Check for failed subjects
        $failedCount = collect($validated['subjects'])
            ->where('status', 'F')
            ->count();

        if ($failedCount > 0) {
            $warnings[] = [
                'type' => 'failed',
                'message' => "You have {$failedCount} failed subject(s).",
                'severity' => 'error',
            ];
        }

        // Check for transferee TOR
        if ($student->student_type === 'Transferee') {
            $warnings[] = [
                'type' => 'tor',
                'message' => 'Transferee TOR status needs verification.',
                'severity' => 'warning',
            ];
        }

        // Check unit limit
        if ($validated['total_units'] > 24) {
            $warnings[] = [
                'type' => 'units',
                'message' => "Total units ({$validated['total_units']}) exceed maximum of 24.",
                'severity' => 'error',
            ];
        }

        return response()->json($warnings);
    }
}
