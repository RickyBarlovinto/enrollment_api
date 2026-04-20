<?php

namespace App\Services;

use App\Models\CompletedSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentWorkflowService
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_FINALIZED = 'FINALIZED';
    public const STATUS_PENDING_REVIEW = 'PENDING REVIEW';
    private const MAX_TOTAL_UNITS = 30;

    public function __construct(
        private readonly RegistrarSyncService $registrarSyncService,
    ) {
    }

    public function buildSubjectPlan(Student $student, array $filters): array
    {
        $student->loadMissing('course');

        $courseId = $filters['course_id'] ?? $student->course_id;
        $yearLevel = (int) ($filters['year_level'] ?? $student->year_level ?? 1);
        $semester = $filters['semester'];
        $schoolYear = $filters['school_year'];

        if (! $courseId) {
            return [
                'student' => $student,
                'course' => null,
                'year_level' => $yearLevel,
                'semester' => $semester,
                'school_year' => $schoolYear,
                'enrollment' => null,
                'total_units' => 0,
                'locked' => false,
                'subjects' => [],
            ];
        }

        $enrollment = Enrollment::query()
            ->with(['enrollmentSubjects.subject', 'enrollmentSubjects.section.schedules'])
            ->where('student_id', $student->id)
            ->where('semester', $semester)
            ->where('school_year', $schoolYear)
            ->latest('id')
            ->first();

        $completedSubjects = CompletedSubject::query()
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('subject_id');

        $assignedSubjects = collect($enrollment?->enrollmentSubjects ?? [])->keyBy('subject_id');

        $subjects = Subject::query()
            ->with([
                'course',
                'prerequisites',
                'sections' => fn ($query) => $query
                    ->with('schedules')
                    ->where('semester', $semester)
                    ->where('school_year', $schoolYear)
                    ->where(function ($innerQuery) use ($student) {
                        $innerQuery
                            ->whereNull('student_id')
                            ->orWhere('student_id', $student->id);
                    }),
            ])
            ->where('course_id', $courseId)
            ->where('year_level', $yearLevel)
            ->orderByRaw("CASE semester WHEN 'First Semester' THEN 1 WHEN 'Second Semester' THEN 2 WHEN 'Summer' THEN 3 ELSE 4 END")
            ->orderBy('subject_code')
            ->get()
            ->map(function (Subject $subject) use ($assignedSubjects, $completedSubjects) {
                $completed = $completedSubjects->get($subject->id);
                $assigned = $assignedSubjects->get($subject->id);
                $itemStatus = $this->subjectPlanStatus($assigned, $completed !== null);
                $missingPrerequisites = $subject->prerequisites
                    ->filter(fn (Subject $prerequisite) => ! $completedSubjects->has($prerequisite->id))
                    ->map(fn (Subject $prerequisite) => [
                        'id' => $prerequisite->id,
                        'subject_code' => $prerequisite->subject_code,
                        'subject_name' => $prerequisite->subject_name,
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => $subject->id,
                    'subject_code' => $subject->subject_code,
                    'subject_name' => $subject->subject_name,
                    'units' => $subject->units,
                    'year_level' => $subject->year_level,
                    'semester' => $subject->semester,
                    'checked' => in_array($itemStatus, ['credited', 'selected'], true),
                    'status' => $itemStatus,
                    'section_id' => $assigned?->section_id,
                    'term' => $assigned?->term,
                    'room' => $assigned?->section?->room ?? $assigned?->section?->schedules?->first()?->room,
                    'can_enroll' => count($missingPrerequisites) === 0,
                    'missing_prerequisites' => $missingPrerequisites,
                    'available_sections' => $subject->sections->map(fn (Section $section) => [
                        'id' => $section->id,
                        'section_code' => $section->section_code,
                        'room' => $section->room ?? $section->schedules->first()?->room,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'student' => $student,
            'course' => $student->course_id === $courseId ? $student->course : \App\Models\Course::query()->find($courseId),
            'year_level' => $yearLevel,
            'semester' => $semester,
            'school_year' => $schoolYear,
            'enrollment' => $enrollment?->load(['student.course', 'course', 'enrollmentSubjects.subject', 'enrollmentSubjects.section.schedules']),
            'total_units' => (int) ($enrollment?->total_units ?? 0),
            'locked' => $this->isLockedStatus($enrollment?->status),
            'subjects' => $subjects,
        ];
    }

    public function saveDraft(Student $student, array $payload): Enrollment
    {
        return $this->persistEnrollment($student, $payload, self::STATUS_DRAFT);
    }

    public function addSubject(Student $student, array $payload): Enrollment
    {
        $filters = $this->normalizePlanFilters($student, $payload);
        $plan = $this->buildSubjectPlan($student, $filters);
        $assignments = $this->planAssignmentsFromSubjects($plan['subjects']);

        $found = false;
        foreach ($assignments as &$assignment) {
            if ((int) $assignment['subject_id'] !== (int) $payload['subject_id']) {
                continue;
            }

            $assignment['checked'] = true;
            $assignment['status'] = 'selected';
            $assignment['section_id'] = $payload['section_id'] ?? $assignment['section_id'] ?? null;
            $assignment['term'] = $payload['term'] ?? $assignment['term'] ?? '1st Term';
            $found = true;
            break;
        }
        unset($assignment);

        if (! $found) {
            throw ValidationException::withMessages([
                'subject_id' => ['The requested subject is not available in the current checklist filters.'],
            ]);
        }

        return $this->persistEnrollment($student, array_merge($filters, [
            'student_id' => $student->id,
            'assignments' => $assignments,
        ]), self::STATUS_DRAFT);
    }

    public function dropSubject(Student $student, Subject $subject, array $payload): Enrollment
    {
        $filters = $this->normalizePlanFilters($student, $payload);
        $plan = $this->buildSubjectPlan($student, $filters);
        $assignments = $this->planAssignmentsFromSubjects($plan['subjects']);

        $found = false;
        foreach ($assignments as &$assignment) {
            if ((int) $assignment['subject_id'] !== (int) $subject->id) {
                continue;
            }

            $assignment['checked'] = false;
            $assignment['status'] = 'dropped';
            $assignment['section_id'] = null;
            $found = true;
            break;
        }
        unset($assignment);

        if (! $found) {
            throw ValidationException::withMessages([
                'subject_id' => ['The requested subject is not available in the current checklist filters.'],
            ]);
        }

        return $this->persistEnrollment($student, array_merge($filters, [
            'student_id' => $student->id,
            'assignments' => $assignments,
        ]), self::STATUS_DRAFT);
    }

    public function updateDraft(Enrollment $enrollment, array $payload): Enrollment
    {
        $student = Student::query()->findOrFail($payload['student_id'] ?? $enrollment->student_id);

        return $this->persistEnrollment($student, $payload, self::STATUS_DRAFT, $enrollment);
    }

    public function dropAll(Student $student, array $payload): Enrollment
    {
        $payload['assignments'] = collect($payload['assignments'] ?? [])
            ->map(function (array $assignment) {
                if (($assignment['status'] ?? null) !== 'credited') {
                    $assignment['checked'] = false;
                    $assignment['status'] = 'dropped';
                    $assignment['section_id'] = null;
                    $assignment['term'] = null;
                }

                return $assignment;
            })
            ->values()
            ->all();

        return $this->persistEnrollment($student, $payload, self::STATUS_DRAFT);
    }

    public function validateSelection(Student $student, array $filters): array
    {
        $plan = $this->buildSubjectPlan($student, $this->normalizePlanFilters($student, $filters));
        $issues = [];
        $selectedSubjects = collect($plan['subjects'])
            ->whereIn('status', ['selected', 'credited'])
            ->values();

        if ($selectedSubjects->isEmpty()) {
            $issues[] = 'Select at least one subject before validating enrollment.';
        }

        foreach ($selectedSubjects as $subject) {
            if (($subject['status'] ?? null) === 'selected' && ! empty($subject['missing_prerequisites'])) {
                $issues[] = sprintf(
                    '%s is missing prerequisite(s): %s.',
                    $subject['subject_code'],
                    collect($subject['missing_prerequisites'])->pluck('subject_code')->implode(', ')
                );
            }

            if (($subject['status'] ?? null) === 'selected' && empty($subject['section_id'])) {
                $issues[] = sprintf('%s does not have an assigned section.', $subject['subject_code']);
            }

            if (($subject['status'] ?? null) === 'selected' && empty($subject['term'])) {
                $issues[] = sprintf('%s does not have an assigned term.', $subject['subject_code']);
            }
        }

        return [
            'valid' => $issues === [],
            'issues' => $issues,
            'selected_subjects' => $selectedSubjects->count(),
            'blocked_subjects' => collect($plan['subjects'])
                ->filter(fn (array $subject) => ($subject['status'] ?? null) === 'selected' && ! ($subject['can_enroll'] ?? true))
                ->map(fn (array $subject) => [
                    'subject_id' => $subject['id'],
                    'subject_code' => $subject['subject_code'],
                    'subject_name' => $subject['subject_name'],
                ])
                ->values()
                ->all(),
        ];
    }

    public function computeUnits(Student $student, array $filters): array
    {
        $plan = $this->buildSubjectPlan($student, $this->normalizePlanFilters($student, $filters));
        $totalUnits = collect($plan['subjects'])
            ->filter(fn (array $subject) => ($subject['status'] ?? null) === 'selected')
            ->sum(fn (array $subject) => (int) ($subject['units'] ?? 0));

        return [
            'total_units' => $totalUnits,
            'valid' => $totalUnits > 0 && $totalUnits <= self::MAX_TOTAL_UNITS,
            'minimum_units' => 1,
            'maximum_units' => self::MAX_TOTAL_UNITS,
            'message' => $totalUnits > self::MAX_TOTAL_UNITS
                ? sprintf('The selected load exceeds the %d-unit cap.', self::MAX_TOTAL_UNITS)
                : ($totalUnits > 0 ? 'The current unit load is within the allowed range.' : 'No selected subjects yet.'),
        ];
    }

    public function finalize(Student $student, array $payload): Enrollment
    {
        return $this->persistEnrollment($student, $payload, self::STATUS_FINALIZED);
    }

    public function sendToRegistrar(Enrollment $enrollment, array $overrides = [])
    {
        if ($this->normalizeEnrollmentStatus($enrollment->status) !== self::STATUS_FINALIZED) {
            throw ValidationException::withMessages([
                'enrollment_id' => ['Only finalized enrollments can be sent to registrar.'],
            ]);
        }

        $enrollment->loadMissing('student');

        $enrollment->update([
            'status' => self::STATUS_PENDING_REVIEW,
        ]);

        $enrollment->student?->update([
            'status' => 'pending',
        ]);

        return $this->registrarSyncService->syncEnrollment($enrollment->fresh([
            'student.course',
            'course',
            'enrollmentSubjects.subject',
            'enrollmentSubjects.section',
        ]), array_merge([
            'status' => self::STATUS_PENDING_REVIEW,
            'review_status' => 'pending',
            'transferred_at' => now(),
        ], $overrides));
    }

    private function persistEnrollment(Student $student, array $payload, string $targetStatus, ?Enrollment $existingEnrollment = null): Enrollment
    {
        return DB::transaction(function () use ($existingEnrollment, $payload, $student, $targetStatus) {
            $semester = $payload['semester'];
            $schoolYear = $payload['school_year'];
            $courseId = $payload['course_id'] ?? $student->course_id;
            $yearLevel = (int) ($payload['year_level'] ?? $student->year_level ?? 1);

            if (! $courseId) {
                throw ValidationException::withMessages([
                    'course_id' => ['Student must have an assigned course before enrollment can be processed.'],
                ]);
            }

            $enrollment = $existingEnrollment
                ?? Enrollment::query()->where('student_id', $student->id)
                    ->where('semester', $semester)
                    ->where('school_year', $schoolYear)
                    ->latest('id')
                    ->first();

            if ($enrollment && $this->isLockedStatus($enrollment->status)) {
                throw ValidationException::withMessages([
                    'enrollment' => ['This enrollment is locked after finalization or registrar submission.'],
                ]);
            }

            $assignments = collect($payload['assignments'] ?? []);
            $this->ensureDistinctAssignments($assignments);

            $student->update([
                'course_id' => $courseId,
                'year_level' => $yearLevel,
            ]);

            $enrollment = Enrollment::query()->updateOrCreate(
                ['id' => $enrollment?->id],
                [
                    'student_id' => $student->id,
                    'course_id' => $courseId,
                    'semester' => $semester,
                    'school_year' => $schoolYear,
                    'status' => $targetStatus,
                    'enrollment_date' => $enrollment?->enrollment_date ?? now()->toDateString(),
                ]
            );

            $completedLookup = CompletedSubject::query()
                ->where('student_id', $student->id)
                ->pluck('subject_id')
                ->flip();

            $totalUnits = 0;

            foreach ($assignments as $assignment) {
                $subject = Subject::query()
                    ->with('prerequisites')
                    ->findOrFail((int) $assignment['subject_id']);

                $status = $this->normalizeItemStatus(
                    $assignment['status'] ?? null,
                    (bool) ($assignment['checked'] ?? false)
                );

                if ($status === 'not_credited') {
                    EnrollmentSubject::query()
                        ->where('enrollment_id', $enrollment->id)
                        ->where('subject_id', $subject->id)
                        ->delete();

                    CompletedSubject::query()
                        ->where('student_id', $student->id)
                        ->where('subject_id', $subject->id)
                        ->where('status', 'credited')
                        ->delete();

                    continue;
                }

                if ($status === 'credited') {
                    CompletedSubject::query()->updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject_id' => $subject->id,
                        ],
                        [
                            'grade' => null,
                            'status' => 'credited',
                        ]
                    );

                    EnrollmentSubject::query()->updateOrCreate(
                        [
                            'enrollment_id' => $enrollment->id,
                            'subject_id' => $subject->id,
                        ],
                        [
                            'section_id' => null,
                            'term' => null,
                            'units' => $subject->units,
                            'status' => 'credited',
                            'credited' => true,
                            'dropped' => false,
                        ]
                    );

                    continue;
                }

                CompletedSubject::query()
                    ->where('student_id', $student->id)
                    ->where('subject_id', $subject->id)
                    ->delete();

                if ($status === 'selected') {
                    $missingPrerequisites = $subject->prerequisites
                        ->reject(fn (Subject $prerequisite) => $completedLookup->has($prerequisite->id));

                    if ($targetStatus === self::STATUS_FINALIZED && $missingPrerequisites->isNotEmpty()) {
                        throw ValidationException::withMessages([
                            'assignments' => [
                                sprintf(
                                    'Cannot finalize %s. Missing prerequisite(s): %s.',
                                    $subject->subject_code,
                                    $missingPrerequisites->pluck('subject_code')->implode(', ')
                                ),
                            ],
                        ]);
                    }

                    $sectionId = ! empty($assignment['section_id']) ? (int) $assignment['section_id'] : null;
                    $term = $assignment['term'] ?? null;

                    if ($targetStatus === self::STATUS_FINALIZED && ! $sectionId) {
                        throw ValidationException::withMessages([
                            'assignments' => ["Assign a section for {$subject->subject_code} before finalizing."],
                        ]);
                    }

                    if ($targetStatus === self::STATUS_FINALIZED && ! in_array($term, ['1st Term', '2nd Term'], true)) {
                        throw ValidationException::withMessages([
                            'assignments' => ["Assign a valid term for {$subject->subject_code} before finalizing."],
                        ]);
                    }

                    EnrollmentSubject::query()->updateOrCreate(
                        [
                            'enrollment_id' => $enrollment->id,
                            'subject_id' => $subject->id,
                        ],
                        [
                            'section_id' => $sectionId,
                            'term' => $term,
                            'units' => $subject->units,
                            'status' => 'selected',
                            'credited' => false,
                            'dropped' => false,
                        ]
                    );

                    $totalUnits += (int) $subject->units;

                    continue;
                }

                EnrollmentSubject::query()->updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'section_id' => null,
                        'term' => null,
                        'units' => $subject->units,
                        'status' => 'dropped',
                        'credited' => false,
                        'dropped' => true,
                    ]
                );
            }

            $enrollment->update([
                'status' => $targetStatus,
                'is_locked' => $this->isLockedStatus($targetStatus),
                'total_units' => $totalUnits,
                'finalized_at' => $targetStatus === self::STATUS_FINALIZED ? now() : null,
            ]);

            if ($targetStatus === self::STATUS_FINALIZED && $totalUnits > self::MAX_TOTAL_UNITS) {
                throw ValidationException::withMessages([
                    'assignments' => [sprintf('Total selected units cannot exceed %d.', self::MAX_TOTAL_UNITS)],
                ]);
            }

            $student->update([
                'status' => $targetStatus === self::STATUS_FINALIZED
                    ? ($student->outstanding_balance > 0 ? 'with_balance' : 'enrolled')
                    : 'pending',
            ]);

            return $enrollment->fresh([
                'student.course',
                'course',
                'enrollmentSubjects.subject',
                'enrollmentSubjects.section.schedules',
            ]);
        });
    }

    private function ensureDistinctAssignments(Collection $assignments): void
    {
        $duplicates = $assignments
            ->pluck('subject_id')
            ->filter()
            ->countBy()
            ->filter(fn (int $count) => $count > 1)
            ->keys()
            ->values()
            ->all();

        if ($duplicates !== []) {
            throw ValidationException::withMessages([
                'assignments' => ['Duplicate subjects are not allowed in the same enrollment request.'],
            ]);
        }
    }

    private function normalizeEnrollmentStatus(?string $status): ?string
    {
        return match (strtoupper((string) $status)) {
            'DRAFT' => self::STATUS_DRAFT,
            'FINALIZED', 'ENROLLED' => self::STATUS_FINALIZED,
            'PENDING REVIEW', 'PENDING' => self::STATUS_PENDING_REVIEW,
            default => $status,
        };
    }

    private function isLockedStatus(?string $status): bool
    {
        return in_array($this->normalizeEnrollmentStatus($status), [self::STATUS_FINALIZED, self::STATUS_PENDING_REVIEW], true);
    }

    private function normalizeItemStatus(?string $status, bool $checked): string
    {
        $normalized = strtolower((string) $status);

        return match (true) {
            $normalized === 'credited' => 'credited',
            $normalized === 'dropped' => 'dropped',
            $checked => 'selected',
            default => 'not_credited',
        };
    }

    private function normalizePlanFilters(Student $student, array $filters): array
    {
        return [
            'course_id' => $filters['course_id'] ?? $student->course_id,
            'year_level' => (int) ($filters['year_level'] ?? $student->year_level ?? 1),
            'semester' => $filters['semester'],
            'school_year' => $filters['school_year'] ?? now()->format('Y').'-'.now()->addYear()->format('Y'),
        ];
    }

    private function planAssignmentsFromSubjects(array $subjects): array
    {
        return collect($subjects)
            ->map(fn (array $subject) => [
                'subject_id' => $subject['id'],
                'checked' => (bool) ($subject['checked'] ?? false),
                'status' => $subject['status'] ?? 'not_credited',
                'section_id' => $subject['section_id'] ?? null,
                'term' => $subject['term'] ?? null,
                'room' => $subject['room'] ?? null,
            ])
            ->values()
            ->all();
    }

    private function subjectPlanStatus(?EnrollmentSubject $assigned, bool $isCredited): string
    {
        if ($assigned?->credited || $assigned?->status === 'credited' || $isCredited) {
            return 'credited';
        }

        if ($assigned?->dropped || $assigned?->status === 'dropped') {
            return 'dropped';
        }

        if ($assigned) {
            return 'selected';
        }

        return 'not_credited';
    }
}
