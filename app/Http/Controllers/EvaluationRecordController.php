<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Student;
use App\Models\StudentSubject;
use App\Models\Subject;
use App\Models\TorRecord;
use App\Repositories\SubjectRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EvaluationRecordController extends Controller
{
    public function __construct(
        private readonly SubjectRepository $subjectRepository,
    ) {
    }

    public function storeTor(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'records' => ['required', 'array', 'min:1'],
            'records.*.subject_name' => ['required', 'string', 'max:255'],
            'records.*.units' => ['required', 'integer', 'min:1', 'max:12'],
            'records.*.grade' => ['nullable', 'string', 'max:20'],
            'records.*.status' => ['required', Rule::in(['passed', 'failed', 'inc'])],
        ]);

        DB::transaction(function () use ($validated, $student) {
            foreach ($validated['records'] as $record) {
                TorRecord::query()->create([
                    'student_id' => $student->id,
                    'subject_name' => $record['subject_name'],
                    'units' => $record['units'],
                    'grade' => $record['grade'] ?? null,
                    'status' => $record['status'],
                ]);
            }
        });

        return response()->json([
            'message' => 'TOR saved.',
            'data' => TorRecord::query()->where('student_id', $student->id)->latest('id')->get(),
        ], 201);
    }

    public function evaluateSubjects(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', Rule::in([1, 2, 3, 4])],
            'semester' => ['nullable', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['nullable', 'string', 'max:20'],
        ]);

        $filters = [
            'course_id' => $validated['course_id'] ?? $student->course_id,
            'year_level' => (int) ($validated['year_level'] ?? $student->year_level ?? 1),
            'semester' => $validated['semester'] ?? 'First Semester',
            'school_year' => $validated['school_year'] ?? $this->currentSchoolYear(),
        ];

        $this->subjectRepository->syncRegistrarSubjects();

        $subjects = Subject::query()
            ->with('prerequisites')
            ->when($filters['course_id'], fn ($query, $courseId) => $query->where('course_id', $courseId))
            ->where('year_level', $filters['year_level'])
            ->where('semester', $filters['semester'])
            ->orderBy('subject_code')
            ->get();

        $torRecords = TorRecord::query()
            ->where('student_id', $student->id)
            ->get();

        $academicHistory = StudentSubject::query()
            ->with('subject')
            ->where('student_id', $student->id)
            ->get();

        $passedSubjectNames = $this->buildPassedSubjectNames($torRecords, $academicHistory);
        $saved = collect();

        DB::transaction(function () use ($subjects, $student, $torRecords, $passedSubjectNames, &$saved) {
            foreach ($subjects as $subject) {
                $torMatch = $torRecords->first(fn (TorRecord $record) => strcasecmp($record->subject_name, $subject->subject_name) === 0);
                $hasPrerequisiteGap = $subject->prerequisites->contains(function (Subject $prerequisite) use ($passedSubjectNames) {
                    return ! $passedSubjectNames->contains(strtolower($prerequisite->subject_name));
                });

                $status = match (true) {
                    $student->student_type === 'transferee' && $torMatch?->status === 'passed' => 'credited',
                    $torMatch?->status === 'failed' => 'failed',
                    $torMatch?->status === 'inc' => 'inc',
                    $hasPrerequisiteGap => 'not_credited',
                    $student->student_type === 'transferee' && ! $torMatch => 'not_credited',
                    default => 'available',
                };

                $saved->push(
                    Evaluation::query()->updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject_id' => $subject->id,
                        ],
                        [
                            'status' => $status,
                            'units' => (int) $subject->units,
                        ]
                    )->load('subject')
                );
            }
        });

        return response()->json([
            'message' => 'Evaluation saved.',
            'data' => $saved->map(fn (Evaluation $evaluation) => [
                'id' => $evaluation->id,
                'student_id' => $student->student_number,
                'student_name' => $student->full_name,
                'subject_id' => $evaluation->subject_id,
                'subject_code' => $evaluation->subject?->subject_code,
                'subject_name' => $evaluation->subject?->subject_name,
                'units' => $evaluation->units,
                'status' => $evaluation->status,
            ])->values(),
        ]);
    }

    public function finalizeEnrollment(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'semester' => ['nullable', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['nullable', 'string', 'max:20'],
        ]);

        $evaluations = Evaluation::query()
            ->where('student_id', $student->id)
            ->get();

        $totalUnits = (int) $evaluations
            ->where('status', '!=', 'failed')
            ->sum('units');

        $enrollment = Enrollment::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'semester' => $validated['semester'] ?? 'First Semester',
                'school_year' => $validated['school_year'] ?? $this->currentSchoolYear(),
            ],
            [
                'course_id' => $student->course_id,
                'total_units' => $totalUnits,
                'status' => 'enrolled',
                'enrollment_date' => now()->toDateString(),
            ]
        );

        return response()->json([
            'message' => 'Enrollment saved.',
            'data' => $enrollment->load(['student.course', 'course']),
        ]);
    }

    private function buildPassedSubjectNames(Collection $torRecords, Collection $academicHistory): Collection
    {
        return $torRecords
            ->filter(fn (TorRecord $record) => $record->status === 'passed')
            ->pluck('subject_name')
            ->merge(
                $academicHistory
                    ->filter(fn (StudentSubject $record) => in_array($record->status, ['passed', 'credited'], true))
                    ->map(fn (StudentSubject $record) => $record->subject?->subject_name)
                    ->filter()
            )
            ->map(fn (?string $name) => strtolower((string) $name))
            ->unique()
            ->values();
    }

    private function currentSchoolYear(): string
    {
        $year = now()->year;

        return sprintf('%d-%d', $year, $year + 1);
    }
}
