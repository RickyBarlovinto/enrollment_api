<?php

namespace App\Services;

use App\Models\EnrollmentSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Repositories\EnrollmentRepository;
use App\Repositories\StudentRepository;
use App\Repositories\SubjectRepository;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class SubjectEvaluationService
{
    public function __construct(
        private readonly StudentRepository $studentRepository,
        private readonly SubjectRepository $subjectRepository,
        private readonly EnrollmentRepository $enrollmentRepository,
        private readonly EnrollmentWorkflowService $workflowService,
    ) {
    }

    public function evaluate(int $studentId, array $filters = []): array
    {
        $student = $this->studentRepository->findOrFail($studentId);
        $term = $this->resolveAcademicTerm($student, $filters);

        $academicHistory = $this->subjectRepository->getAcademicHistory($student->id);
        $existingEnrollment = $this->enrollmentRepository->findByStudentAndTerm(
            $student->id,
            $term['semester'],
            $term['school_year'],
        );

        $selectedSubjects = collect($existingEnrollment?->enrollmentSubjects ?? [])->keyBy('subject_id');
        $passedSubjects = $academicHistory
            ->filter(fn ($record) => in_array($record->status, ['passed', 'credited'], true))
            ->keys();

        $subjects = $this->subjectRepository
            ->getCurriculumSubjects($student, $term)
            ->map(fn (Subject $subject) => $this->mapEvaluationSubject($student, $subject, $academicHistory, $passedSubjects, $selectedSubjects))
            ->values()
            ->all();

        return [
            'student' => $student,
            'course' => $student->course,
            'semester' => $term['semester'],
            'school_year' => $term['school_year'],
            'year_level' => $term['year_level'],
            'subjects' => $subjects,
        ];
    }

    public function assignSubjects(array $payload): array
    {
        $evaluation = $this->evaluate((int) $payload['student_id'], $payload);
        $student = $evaluation['student'];
        $selectedIds = collect($payload['subject_ids'])->map(fn ($id) => (int) $id);
        $availableSubjects = collect($evaluation['subjects'])->keyBy('subject_id');

        $invalidSelections = $selectedIds
            ->reject(fn (int $subjectId) => $availableSubjects->has($subjectId))
            ->values()
            ->all();

        if ($invalidSelections !== []) {
            throw ValidationException::withMessages([
                'subject_ids' => ['One or more selected subjects are not available for this student evaluation.'],
            ]);
        }

        $assignments = $availableSubjects
            ->map(function (array $subject) use ($selectedIds) {
                $isSelected = $selectedIds->contains((int) $subject['subject_id']);

                if ($isSelected && ! ($subject['can_be_assigned'] ?? false)) {
                    throw ValidationException::withMessages([
                        'subject_ids' => ["{$subject['subject_code']} cannot be assigned because prerequisites are not met."],
                    ]);
                }

                return [
                    'subject_id' => $subject['subject_id'],
                    'checked' => $isSelected || $subject['evaluation_status'] === 'credited',
                    'status' => match (true) {
                        $subject['evaluation_status'] === 'credited' => 'credited',
                        $isSelected => 'selected',
                        $subject['evaluation_status'] === 'not_credited' => 'not_credited',
                        default => 'dropped',
                    },
                    'section_id' => null,
                    'room' => null,
                ];
            })
            ->values()
            ->all();

        $enrollment = $this->workflowService->saveDraft($student, [
            'student_id' => $student->id,
            'course_id' => $evaluation['course']?->id,
            'year_level' => $evaluation['year_level'],
            'semester' => $evaluation['semester'],
            'school_year' => $evaluation['school_year'],
            'assignments' => $assignments,
        ]);

        return [
            'enrollment_id' => $enrollment->id,
            'student' => $enrollment->student,
            'semester' => $enrollment->semester,
            'school_year' => $enrollment->school_year,
            'total_units' => (int) $enrollment->total_units,
            'status' => 'warning',
            'is_locked' => (bool) $enrollment->is_locked,
            'subjects' => $enrollment->enrollmentSubjects->map(fn (EnrollmentSubject $item) => [
                'subject_id' => $item->subject_id,
                'subject_code' => $item->subject?->subject_code,
                'subject_name' => $item->subject?->subject_name,
                'units' => $item->units,
                'status' => $item->status,
                'section_id' => $item->section_id,
            ])->values()->all(),
            'issues' => [],
            'warnings' => ['Selected subjects were saved to the draft evaluation stage.'],
        ];
    }

    private function mapEvaluationSubject(
        Student $student,
        Subject $subject,
        Collection $academicHistory,
        Collection $passedSubjects,
        Collection $selectedSubjects
    ): array {
        $history = $academicHistory->get($subject->id);
        $selected = $selectedSubjects->get($subject->id);
        $missingPrerequisites = $subject->prerequisites
            ->reject(fn (Subject $prerequisite) => $passedSubjects->contains($prerequisite->id))
            ->values();

        $prerequisiteStatus = $missingPrerequisites->isEmpty() ? 'met' : 'not met';
        $evaluationStatus = $this->resolveEvaluationStatus($student->student_type, $history?->status);
        $section = $selected?->section;

        return [
            'subject_id' => $subject->id,
            'subject_code' => $subject->subject_code,
            'subject_name' => $subject->subject_name,
            'units' => (int) $subject->units,
            'prerequisite_status' => $prerequisiteStatus,
            'evaluation_status' => $evaluationStatus,
            'can_be_assigned' => $prerequisiteStatus === 'met' && in_array($evaluationStatus, ['eligible', 'failed', 'inc', 'not_credited'], true),
            'is_selected' => $selected !== null && ! $selected->dropped,
            'missing_prerequisites' => $missingPrerequisites->map(fn (Subject $prerequisite) => [
                'subject_id' => $prerequisite->id,
                'subject_code' => $prerequisite->subject_code,
                'subject_name' => $prerequisite->subject_name,
            ])->all(),
            'available_sections' => $subject->sections->map(fn (Section $section) => [
                'section_id' => $section->id,
                'section_code' => $section->section_code,
                'room' => $section->room,
                'schedules' => $section->schedules->map(fn ($schedule) => [
                    'day' => $schedule->day,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room' => $schedule->room,
                ])->values()->all(),
            ])->values()->all(),
            'selected_section_id' => $section?->id,
        ];
    }

    private function resolveEvaluationStatus(string $studentType, ?string $historyStatus): string
    {
        $normalizedHistory = strtolower((string) $historyStatus);

        if ($studentType === 'new') {
            return 'eligible';
        }

        return match ($normalizedHistory) {
            'passed', 'credited' => 'credited',
            'failed' => 'failed',
            'inc' => 'inc',
            default => $studentType === 'transferee' ? 'not_credited' : 'eligible',
        };
    }

    private function resolveAcademicTerm(Student $student, array $filters): array
    {
        $startYear = now()->month >= 6 ? now()->year : now()->subYear()->year;

        return [
            'course_id' => $filters['course_id'] ?? $student->course_id,
            'year_level' => (int) ($filters['year_level'] ?? $student->year_level ?? 1),
            'semester' => $filters['semester'] ?? 'First Semester',
            'school_year' => $filters['school_year'] ?? sprintf('%d-%d', $startYear, $startYear + 1),
        ];
    }
}
