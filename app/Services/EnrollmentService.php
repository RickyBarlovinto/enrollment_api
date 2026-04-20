<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Repositories\EnrollmentRepository;
use App\Repositories\StudentRepository;
use App\Repositories\SubjectRepository;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    private const MAX_TOTAL_UNITS = 30;

    public function __construct(
        private readonly StudentRepository $studentRepository,
        private readonly SubjectRepository $subjectRepository,
        private readonly SubjectEvaluationService $subjectEvaluationService,
        private readonly EnrollmentWorkflowService $workflowService,
        private readonly EnrollmentRepository $enrollmentRepository,
    ) {
    }

    public function list(array $filters)
    {
        return $this->enrollmentRepository->list($filters);
    }

    public function show(Enrollment $enrollment): Enrollment
    {
        return $this->enrollmentRepository->findDetailed($enrollment);
    }

    public function createRecord(array $validated): Enrollment
    {
        return Enrollment::create([
            'student_id' => $validated['student_id'],
            'course_id' => $validated['course_id'],
            'status' => $validated['status'],
            'enrollment_date' => $validated['enrollment_date'],
            'semester' => $validated['semester'],
            'school_year' => $validated['school_year'],
            'total_units' => 0,
        ])->load(['student', 'course']);
    }

    public function updateRecord(Enrollment $enrollment, array $validated): Enrollment
    {
        $enrollment->update($validated);

        return $this->enrollmentRepository->findDetailed($enrollment->fresh());
    }

    public function deleteRecord(Enrollment $enrollment): void
    {
        $enrollment->delete();
    }

    public function summarize(array $payload): array
    {
        $student = $this->studentRepository->findOrFail((int) $payload['student_id']);
        $selectedSubjects = collect($payload['selected_subjects'] ?? []);
        $subjectIds = $selectedSubjects->pluck('subject_id')->map(fn ($id) => (int) $id)->all();
        $evaluation = $this->subjectEvaluationService->evaluate($student->id, $payload);
        $evaluatedSubjects = collect($evaluation['subjects'])->keyBy('subject_id');
        $subjects = $this->subjectRepository->findSubjectsForSummary($subjectIds);

        $issues = [];
        $warnings = [];

        $duplicates = collect($subjectIds)
            ->countBy()
            ->filter(fn (int $count) => $count > 1)
            ->keys()
            ->values()
            ->all();

        if ($duplicates !== []) {
            $issues[] = 'Duplicate subjects are not allowed in the enrollment selection.';
        }

        $summarySubjects = $selectedSubjects->map(function (array $item) use ($evaluatedSubjects, $subjects, &$issues, &$warnings) {
            $subjectId = (int) $item['subject_id'];
            $evaluationSubject = $evaluatedSubjects->get($subjectId);
            $subject = $subjects->get($subjectId);

            if (! $evaluationSubject || ! $subject) {
                $issues[] = "Subject {$subjectId} is not available for enrollment.";

                return null;
            }

            if (! ($evaluationSubject['can_be_assigned'] ?? false)) {
                $issues[] = "{$evaluationSubject['subject_code']} cannot be assigned because prerequisites are not met.";
            }

            $section = $this->subjectRepository->findSection(isset($item['section_id']) ? (int) $item['section_id'] : null);

            if ($section && (int) $section->subject_id !== $subjectId) {
                $issues[] = "{$evaluationSubject['subject_code']} has an invalid section assignment.";
                $section = null;
            }

            if (! $section) {
                $warnings[] = "{$evaluationSubject['subject_code']} has no section assigned yet.";
            }

            return [
                'subject_id' => $subject->id,
                'subject_code' => $subject->subject_code,
                'subject_name' => $subject->subject_name,
                'units' => (int) $subject->units,
                'evaluation_status' => $evaluationSubject['evaluation_status'],
                'prerequisite_status' => $evaluationSubject['prerequisite_status'],
                'section_id' => $section?->id,
                'schedule' => $section?->schedules->map(fn ($schedule) => [
                    'day' => $schedule->day,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room' => $schedule->room,
                ])->values()->all() ?? [],
            ];
        })->filter()->values();

        foreach ($this->detectScheduleConflicts($summarySubjects) as $conflict) {
            $issues[] = $conflict;
        }

        $totalUnits = (int) $summarySubjects->sum('units');

        if ($totalUnits > self::MAX_TOTAL_UNITS) {
            $issues[] = sprintf('The selected load exceeds the %d-unit limit.', self::MAX_TOTAL_UNITS);
        }

        $status = $issues !== []
            ? 'invalid'
            : ($warnings !== [] ? 'warning' : 'valid');

        return [
            'enrollment_id' => null,
            'student' => $student,
            'semester' => $evaluation['semester'],
            'school_year' => $evaluation['school_year'],
            'total_units' => $totalUnits,
            'status' => $status,
            'is_locked' => false,
            'subjects' => $summarySubjects->all(),
            'issues' => array_values(array_unique($issues)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    public function confirm(array $payload): array
    {
        $summary = $this->summarize($payload);

        if ($summary['status'] === 'invalid') {
            throw ValidationException::withMessages([
                'selected_subjects' => $summary['issues'],
            ]);
        }

        $student = $this->studentRepository->findOrFail((int) $payload['student_id']);
        $selectedLookup = collect($payload['selected_subjects'])->keyBy(fn (array $subject) => (int) $subject['subject_id']);
        $evaluation = $this->subjectEvaluationService->evaluate($student->id, $payload);

        $assignments = collect($evaluation['subjects'])
            ->map(function (array $subject) use ($selectedLookup) {
                $selected = $selectedLookup->get((int) $subject['subject_id']);
                $isSelected = $selected !== null;

                return [
                    'subject_id' => $subject['subject_id'],
                    'checked' => $isSelected || $subject['evaluation_status'] === 'credited',
                    'status' => match (true) {
                        $subject['evaluation_status'] === 'credited' => 'credited',
                        $isSelected => 'selected',
                        $subject['evaluation_status'] === 'not_credited' => 'not_credited',
                        default => 'dropped',
                    },
                    'section_id' => $selected['section_id'] ?? null,
                    'room' => null,
                ];
            })
            ->values()
            ->all();

        $enrollment = $this->workflowService->finalize($student, [
            'student_id' => $student->id,
            'course_id' => $payload['course_id'] ?? $student->course_id,
            'year_level' => (int) ($payload['year_level'] ?? $student->year_level ?? 1),
            'semester' => $summary['semester'],
            'school_year' => $summary['school_year'],
            'assignments' => $assignments,
        ]);

        $enrollment = $this->enrollmentRepository->lock($enrollment);

        return [
            'enrollment_id' => $enrollment->id,
            'student' => $enrollment->student,
            'semester' => $enrollment->semester,
            'school_year' => $enrollment->school_year,
            'total_units' => (int) $enrollment->total_units,
            'status' => 'valid',
            'is_locked' => (bool) $enrollment->is_locked,
            'subjects' => $enrollment->enrollmentSubjects->map(fn ($item) => [
                'subject_id' => $item->subject_id,
                'subject_code' => $item->subject?->subject_code,
                'subject_name' => $item->subject?->subject_name,
                'units' => $item->units,
                'status' => $item->status,
                'section_id' => $item->section_id,
                'schedule' => $item->section?->schedules?->map(fn ($schedule) => [
                    'day' => $schedule->day,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room' => $schedule->room,
                ])->values()->all() ?? [],
            ])->values()->all(),
            'issues' => [],
            'warnings' => $summary['warnings'],
        ];
    }

    private function detectScheduleConflicts(Collection $subjects): array
    {
        $conflicts = [];
        $scheduleRows = $subjects
            ->map(fn (array $subject) => collect($subject['schedule'])->map(fn (array $schedule) => [
                ...$schedule,
                'subject_code' => $subject['subject_code'],
            ]))
            ->flatten(1)
            ->values();

        foreach ($scheduleRows as $index => $current) {
            for ($position = $index + 1; $position < $scheduleRows->count(); $position++) {
                $other = $scheduleRows[$position];

                if (($current['day'] ?? null) !== ($other['day'] ?? null)) {
                    continue;
                }

                if ($this->overlaps($current['start_time'] ?? null, $current['end_time'] ?? null, $other['start_time'] ?? null, $other['end_time'] ?? null)) {
                    $conflicts[] = sprintf(
                        'Schedule conflict detected between %s and %s on %s.',
                        $current['subject_code'],
                        $other['subject_code'],
                        $current['day']
                    );
                }
            }
        }

        return array_values(array_unique($conflicts));
    }

    private function overlaps(?string $firstStart, ?string $firstEnd, ?string $secondStart, ?string $secondEnd): bool
    {
        if (! $firstStart || ! $firstEnd || ! $secondStart || ! $secondEnd) {
            return false;
        }

        return $firstStart < $secondEnd && $secondStart < $firstEnd;
    }
}
