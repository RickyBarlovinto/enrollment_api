<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\RegistrarRecord;
use App\Services\EnrollmentWorkflowService;
use App\Services\RegistrarSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrarController extends Controller
{
    public function __construct(
        private readonly RegistrarSyncService $registrarSyncService,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Registrar records loaded successfully.',
            'data' => RegistrarRecord::query()
                ->with(['student.course', 'enrollment.enrollmentSubjects.subject', 'course'])
                ->latest('updated_at')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'status' => ['nullable', 'string', 'max:50'],
            'review_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment = Enrollment::query()->findOrFail($validated['enrollment_id']);
        $record = $this->registrarSyncService->syncEnrollment($enrollment, [
            'status' => $validated['status'] ?? $enrollment->status,
            'review_status' => $validated['review_status'] ?? ($enrollment->status === EnrollmentWorkflowService::STATUS_FINALIZED ? 'approved' : 'pending'),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return response()->json([
            'message' => 'Enrollment data transferred to registrar successfully.',
            'data' => $record->load(['student.course', 'enrollment.enrollmentSubjects.subject', 'course']),
        ], 201);
    }

    public function update(Request $request, RegistrarRecord $registrarRecord): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:50'],
            'review_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $registrarRecord->update([
            'status' => $validated['status'],
            'review_status' => $validated['review_status'] ?? $registrarRecord->review_status,
            'remarks' => $validated['remarks'] ?? $registrarRecord->remarks,
        ]);

        $this->syncSourceRecords($registrarRecord);

        return response()->json([
            'message' => 'Registrar record updated successfully.',
            'data' => $registrarRecord->fresh()->load(['student.course', 'enrollment.enrollmentSubjects.subject', 'course']),
        ]);
    }

    public function decision(Request $request, RegistrarRecord $registrarRecord): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $registrarRecord->update([
            'review_status' => $validated['decision'],
            'status' => $validated['decision'] === 'approved'
                ? EnrollmentWorkflowService::STATUS_FINALIZED
                : EnrollmentWorkflowService::STATUS_DRAFT,
            'remarks' => $validated['remarks'] ?? $registrarRecord->remarks,
        ]);

        $this->syncSourceRecords($registrarRecord);

        return response()->json([
            'message' => 'Registrar decision saved successfully.',
            'data' => $registrarRecord->fresh()->load(['student.course', 'enrollment.enrollmentSubjects.subject', 'course']),
        ]);
    }

    public function destroy(RegistrarRecord $registrarRecord): JsonResponse
    {
        $registrarRecord->delete();

        return response()->json([
            'message' => 'Registrar record deleted successfully.',
        ]);
    }

    private function syncSourceRecords(RegistrarRecord $registrarRecord): void
    {
        $student = $registrarRecord->student;
        $enrollment = $registrarRecord->enrollment;

        if ($student) {
            $student->update([
                'status' => $this->mapStudentStatus($registrarRecord->status, $registrarRecord->review_status),
            ]);
        }

        if ($enrollment) {
            $enrollment->update([
                'status' => $this->mapEnrollmentStatus($registrarRecord->status, $registrarRecord->review_status),
            ]);
        }
    }

    private function mapStudentStatus(string $status, ?string $reviewStatus): string
    {
        if ($reviewStatus === 'rejected') {
            return 'inactive';
        }

        return match ($status) {
            'with_balance' => 'with_balance',
            'pending_requirements' => 'pending',
            EnrollmentWorkflowService::STATUS_PENDING_REVIEW => 'pending',
            EnrollmentWorkflowService::STATUS_FINALIZED => 'enrolled',
            'enrolled' => 'enrolled',
            default => 'pending',
        };
    }

    private function mapEnrollmentStatus(string $status, ?string $reviewStatus): string
    {
        if ($reviewStatus === 'rejected') {
            return 'rejected';
        }

        return match ($status) {
            EnrollmentWorkflowService::STATUS_FINALIZED => EnrollmentWorkflowService::STATUS_FINALIZED,
            EnrollmentWorkflowService::STATUS_PENDING_REVIEW => EnrollmentWorkflowService::STATUS_PENDING_REVIEW,
            'enrolled' => EnrollmentWorkflowService::STATUS_FINALIZED,
            'completed' => 'completed',
            default => EnrollmentWorkflowService::STATUS_DRAFT,
        };
    }
}
