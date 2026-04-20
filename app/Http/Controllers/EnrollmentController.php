<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\EnrollmentService;
use App\Services\EnrollmentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentWorkflowService $workflowService,
        private readonly EnrollmentService $enrollmentService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json([
            'message' => 'Enrollments loaded successfully.',
            'data' => $this->enrollmentService->list($validated),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateEnrollmentRecord($request);
        $enrollment = $this->enrollmentService->createRecord($validated);

        return response()->json([
            'message' => 'Enrollment created successfully.',
            'data' => $enrollment,
        ], 201);
    }

    public function show(Enrollment $enrollment): JsonResponse
    {
        return response()->json([
            'message' => 'Enrollment loaded successfully.',
            'data' => $this->enrollmentService->show($enrollment),
        ]);
    }

    public function update(Request $request, Enrollment $enrollment): JsonResponse
    {
        $validated = $this->validateEnrollmentRecord($request);

        return response()->json([
            'message' => 'Enrollment updated successfully.',
            'data' => $this->enrollmentService->updateRecord($enrollment, $validated),
        ]);
    }

    public function draft(Request $request): JsonResponse
    {
        $validated = $this->validateWorkflowPayload($request);
        $student = Student::query()->findOrFail($validated['student_id']);
        $enrollment = $this->workflowService->saveDraft($student, $validated);

        return response()->json([
            'message' => 'Enrollment draft saved successfully.',
            'data' => $enrollment,
        ], 201);
    }

    public function addSubjectToStudent(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'term' => ['nullable', Rule::in(['1st Term', '2nd Term'])],
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        $enrollment = $this->workflowService->addSubject($student, $validated);

        return response()->json([
            'message' => 'Subject added to the enrollment checklist successfully.',
            'data' => $enrollment,
        ], 201);
    }

    public function dropSubjectFromStudent(Request $request, Student $student, Subject $subject): JsonResponse
    {
        $validated = $request->validate([
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        $enrollment = $this->workflowService->dropSubject($student, $subject, $validated);

        return response()->json([
            'message' => 'Subject dropped from the enrollment checklist successfully.',
            'data' => $enrollment,
        ]);
    }

    public function validateSelection(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        return response()->json([
            'message' => 'Enrollment selection validated successfully.',
            'data' => $this->workflowService->validateSelection($student, $validated),
        ]);
    }

    public function computeUnits(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        return response()->json([
            'message' => 'Enrollment units computed successfully.',
            'data' => $this->workflowService->computeUnits($student, $validated),
        ]);
    }

    public function finalizeStudentEnrollment(Request $request, Student $student): JsonResponse
    {
        $validated = $this->validateWorkflowPayload($request);
        $enrollment = $this->workflowService->finalize($student, $validated);

        return response()->json([
            'message' => 'Enrollment finalized successfully.',
            'data' => $enrollment,
        ]);
    }

    public function updateWorkflow(Request $request): JsonResponse
    {
        $validated = $this->validateWorkflowPayload($request, true);
        $enrollment = Enrollment::query()->findOrFail($validated['enrollment_id']);
        $updated = $this->workflowService->updateDraft($enrollment, $validated);

        return response()->json([
            'message' => 'Enrollment draft updated successfully.',
            'data' => $updated,
        ]);
    }

    public function dropAll(Request $request): JsonResponse
    {
        $validated = $this->validateWorkflowPayload($request);
        $student = Student::query()->findOrFail($validated['student_id']);
        $enrollment = $this->workflowService->dropAll($student, $validated);

        return response()->json([
            'message' => 'Non-credited subjects were marked as dropped successfully.',
            'data' => $enrollment,
        ]);
    }

    public function finalize(Request $request): JsonResponse
    {
        $validated = $this->validateWorkflowPayload($request);
        $student = Student::query()->findOrFail($validated['student_id']);
        $enrollment = $this->workflowService->finalize($student, $validated);

        return response()->json([
            'message' => 'Enrollment finalized successfully.',
            'data' => $enrollment,
        ]);
    }

    public function sendRegistrar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment = Enrollment::query()->findOrFail($validated['enrollment_id']);
        $record = $this->workflowService->sendToRegistrar($enrollment, [
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return response()->json([
            'message' => 'Enrollment sent to registrar successfully.',
            'data' => $record->load(['student.course', 'course', 'enrollment.enrollmentSubjects.subject', 'enrollment.enrollmentSubjects.section']),
        ], 201);
    }

    public function summary(EnrollmentRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Enrollment summary generated successfully.',
            'data' => new EnrollmentResource($this->enrollmentService->summarize($request->validated())),
        ]);
    }

    public function confirm(EnrollmentRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Enrollment confirmed successfully.',
            'data' => new EnrollmentResource($this->enrollmentService->confirm($request->validated())),
        ], 201);
    }

    public function assignSubject(Request $request, Enrollment $enrollment): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'status' => ['nullable', Rule::in(['selected', 'dropped', 'credited', 'not_credited'])],
        ]);

        $subject = Subject::query()->findOrFail($validated['subject_id']);
        $section = ! empty($validated['section_id']) ? Section::query()->findOrFail($validated['section_id']) : null;
        $status = $validated['status'] ?? 'selected';

        $item = EnrollmentSubject::query()->updateOrCreate(
            [
                'enrollment_id' => $enrollment->id,
                'subject_id' => $subject->id,
            ],
            [
                'section_id' => $section?->id,
                'units' => $subject->units,
                'status' => $status,
                'credited' => $status === 'credited',
                'dropped' => $status === 'dropped',
            ]
        );

        return response()->json([
            'message' => 'Subject assigned to enrollment successfully.',
            'data' => $item->load(['subject', 'section.schedules']),
        ], 201);
    }

    public function removeSubject(Enrollment $enrollment, EnrollmentSubject $enrollmentSubject): JsonResponse
    {
        if ((int) $enrollmentSubject->enrollment_id !== (int) $enrollment->id) {
            return response()->json([
                'message' => 'Enrollment subject does not belong to this enrollment.',
            ], 422);
        }

        $enrollmentSubject->delete();

        return response()->json([
            'message' => 'Assigned subject removed successfully.',
        ]);
    }

    public function subjectPlan(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['nullable', 'string', 'max:20'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        $payload = $this->workflowService->buildSubjectPlan($student, [
            ...$validated,
            'school_year' => $validated['school_year'] ?? now()->format('Y').'-'.now()->addYear()->format('Y'),
        ]);

        return response()->json([
            'message' => 'Subject plan loaded successfully.',
            'data' => $payload,
        ]);
    }

    public function saveSubjectPlan(Request $request, Student $student): JsonResponse
    {
        $validated = $this->validateWorkflowPayload($request);
        $status = strtoupper((string) ($validated['enrollment_status'] ?? 'DRAFT'));

        $enrollment = $status === 'FINALIZED'
            ? $this->workflowService->finalize($student, $validated)
            : $this->workflowService->saveDraft($student, $validated);

        return response()->json([
            'message' => 'Subject plan saved successfully.',
            'data' => $enrollment,
        ]);
    }

    public function destroy(Enrollment $enrollment): JsonResponse
    {
        $this->enrollmentService->deleteRecord($enrollment);

        return response()->json([
            'message' => 'Enrollment deleted successfully.',
        ]);
    }

    private function validateEnrollmentRecord(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'status' => ['required', 'string', 'max:50'],
            'enrollment_date' => ['required', 'date'],
            'semester' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:20'],
        ]);
    }

    private function validateWorkflowPayload(Request $request, bool $requireEnrollmentId = false): array
    {
        return $request->validate([
            'enrollment_id' => [$requireEnrollmentId ? 'required' : 'nullable', 'integer', 'exists:enrollments,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
            'enrollment_status' => ['nullable', 'string', 'max:50'],
            'assignments' => ['required', 'array'],
            'assignments.*.subject_id' => ['required', 'integer', 'exists:subjects,id', 'distinct'],
            'assignments.*.checked' => ['required', 'boolean'],
            'assignments.*.status' => ['required', Rule::in(['credited', 'selected', 'not_credited', 'dropped'])],
            'assignments.*.section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'assignments.*.term' => ['nullable', Rule::in(['1st Term', '2nd Term'])],
            'assignments.*.room' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
