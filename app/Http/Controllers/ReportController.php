<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Course;
use App\Models\Subject;
use App\Models\CompletedSubject;
use App\Models\RegistrarRecord;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function overview(): JsonResponse
    {
        $latestEnrollments = Enrollment::with(['student', 'course', 'enrollmentSubjects.subject', 'enrollmentSubjects.section'])
            ->latest('id')
            ->get();

        $finalizedEnrollments = Enrollment::with(['student', 'course', 'enrollmentSubjects.subject', 'enrollmentSubjects.section'])
            ->whereIn('status', ['FINALIZED', 'PENDING REVIEW'])
            ->latest('id')
            ->get();

        $classLists = Section::with(['student', 'subject.course', 'enrollmentSubjects.enrollment.student', 'schedules'])
            ->latest('id')
            ->get();

        $students = Student::query()
            ->with('course')
            ->latest('id')
            ->get();

        $courses = Course::query()
            ->with('student')
            ->latest('id')
            ->get();

        $subjects = Subject::query()
            ->with(['student', 'course'])
            ->latest('id')
            ->get();

        $subjectAssignments = Enrollment::with(['student.course', 'course', 'enrollmentSubjects.subject', 'enrollmentSubjects.section'])
            ->latest('id')
            ->get();

        $creditedSubjects = CompletedSubject::query()
            ->with(['student.course', 'subject.course'])
            ->latest('id')
            ->get();

        $registrarRecords = RegistrarRecord::query()
            ->with(['student.course', 'course', 'enrollment.enrollmentSubjects.subject'])
            ->latest('updated_at')
            ->get();

        $studentEvaluationReport = $students->map(function (Student $student) use ($latestEnrollments) {
            $latestEnrollment = $latestEnrollments->firstWhere('student_id', $student->id);

            return [
                'student_id' => $student->student_number,
                'student_name' => $student->full_name,
                'course' => $student->course?->course_name,
                'student_type' => $student->student_type,
                'year_level' => $student->year_level,
                'units' => (int) ($latestEnrollment?->total_units ?? 0),
                'status' => $student->status,
                'evaluated' => $latestEnrollment !== null,
            ];
        })->values();

        $completedSubjects = CompletedSubject::query()
            ->with(['student.course', 'subject'])
            ->latest('id')
            ->get();

        $evaluationReport = $students->map(function (Student $student) use ($subjectAssignments, $completedSubjects) {
            $assignedSubjects = $subjectAssignments
                ->where('student_id', $student->id)
                ->flatMap(fn (Enrollment $enrollment) => $enrollment->enrollmentSubjects ?? collect());

            $academicHistory = $completedSubjects->where('student_id', $student->id);

            $eligibleSubjects = $assignedSubjects->whereIn('status', ['selected', 'credited'])->count();
            $failedSubjects = $academicHistory->where('status', 'failed')->count();
            $incSubjects = $academicHistory->where('status', 'inc')->count();
            $creditedSubjects = $academicHistory->where('status', 'credited')->count() + $assignedSubjects->where('status', 'credited')->count();

            return [
                'student_id' => $student->student_number,
                'student_name' => $student->full_name,
                'course' => $student->course?->course_name,
                'student_type' => $student->student_type,
                'status' => $student->status,
                'total_subjects_evaluated' => $eligibleSubjects + $failedSubjects + $incSubjects,
                'eligible_subjects' => $eligibleSubjects,
                'failed_subjects' => $failedSubjects,
                'inc_subjects' => $incSubjects,
                'credited_subjects' => $creditedSubjects,
            ];
        })->values();

        $enrollmentReport = $latestEnrollments->map(function (Enrollment $enrollment) {
            return [
                'enrollment_id' => $enrollment->id,
                'student_id' => $enrollment->student?->student_number,
                'student_name' => $enrollment->student?->full_name,
                'course' => $enrollment->course?->course_name,
                'total_units' => (int) ($enrollment->total_units ?? 0),
                'date_enrolled' => $enrollment->enrollment_date,
                'status' => $enrollment->status,
            ];
        })->values();

        return response()->json([
            'message' => 'Reports loaded successfully.',
            'data' => [
                'student_status_summary' => [
                    'enrolled' => Student::where('status', 'enrolled')->count(),
                    'pending' => Student::where('status', 'pending')->count(),
                    'inactive' => Student::where('status', 'inactive')->count(),
                    'active' => Student::where('status', 'active')->count(),
                ],
                'students' => $students,
                'courses' => $courses,
                'subjects' => $subjects,
                'sections' => $classLists,
                'latest_enrollments' => $latestEnrollments,
                'finalized_enrollments' => $finalizedEnrollments,
                'class_lists' => $classLists,
                'subject_assignments' => $subjectAssignments,
                'credited_subjects' => $creditedSubjects,
                'registrar_records' => $registrarRecords,
                'student_evaluation_report' => $studentEvaluationReport,
                'evaluation_report' => $evaluationReport,
                'enrollment_report' => $enrollmentReport,
            ],
        ]);
    }

    public function printable(): JsonResponse
    {
        return response()->json([
            'message' => 'Printable report data loaded successfully.',
            'data' => $this->overview()->getData(true)['data'],
        ]);
    }
}
