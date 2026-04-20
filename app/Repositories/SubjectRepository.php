<?php

namespace App\Repositories;

use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSubject;
use App\Models\Subject;
use App\Services\RegistrarApiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SubjectRepository
{
    public function __construct(
        private readonly RegistrarApiService $registrarApiService,
    ) {
    }

    public function getCurriculumSubjects(Student $student, array $filters): Collection
    {
        $this->syncRegistrarSubjects();

        return Subject::query()
            ->with([
                'prerequisites',
                'sections' => fn ($query) => $query
                    ->with('schedules')
                    ->where('semester', $filters['semester'])
                    ->where('school_year', $filters['school_year'])
                    ->where(function ($sectionQuery) use ($student) {
                        $sectionQuery
                            ->whereNull('student_id')
                            ->orWhere('student_id', $student->id);
                    }),
            ])
            ->where('course_id', $filters['course_id'])
            ->where('year_level', $filters['year_level'])
            ->where('semester', $filters['semester'])
            ->orderBy('subject_code')
            ->get();
    }

    public function syncRegistrarSubjects(): void
    {
        $response = $this->registrarApiService->fetchSubjects();

        if (! ($response['loaded'] ?? false)) {
            if (! ($response['skipped'] ?? false)) {
                Log::warning('Failed to sync registrar subjects.', [
                    'endpoint' => $response['endpoint'] ?? null,
                    'message' => $response['message'] ?? 'Unknown registrar subject API error.',
                ]);
            }

            return;
        }

        $courses = Course::query()->get();

        foreach ($response['subjects'] ?? [] as $remoteSubject) {
            if (! is_array($remoteSubject) || empty($remoteSubject['subject_code'])) {
                continue;
            }

            $program = collect($remoteSubject['programs'] ?? [])->first(function (array $program) {
                return ! empty($program['pivot']['year_level']) && ! empty($program['pivot']['semester']);
            });

            Subject::query()->updateOrCreate(
                [
                    'subject_code' => $remoteSubject['subject_code'],
                ],
                [
                    'subject_name' => $remoteSubject['subject_name'] ?? $remoteSubject['subject_code'],
                    'units' => (int) ($remoteSubject['units'] ?? 0),
                    'course_id' => $this->resolveCourseId($courses, $program),
                    'year_level' => $program['pivot']['year_level'] ?? 1,
                    'semester' => $program['pivot']['semester'] ?? 'First Semester',
                ]
            );
        }
    }

    public function getAcademicHistory(int $studentId): Collection
    {
        return StudentSubject::query()
            ->with('subject')
            ->where('student_id', $studentId)
            ->get()
            ->keyBy('subject_id');
    }

    public function findSubjectsForSummary(array $subjectIds): Collection
    {
        return Subject::query()
            ->with([
                'prerequisites',
                'sections.schedules',
            ])
            ->whereIn('id', $subjectIds)
            ->get()
            ->keyBy('id');
    }

    public function findSection(?int $sectionId): ?Section
    {
        if (! $sectionId) {
            return null;
        }

        return Section::query()
            ->with('schedules')
            ->find($sectionId);
    }

    private function resolveCourseId(Collection $courses, ?array $program): ?int
    {
        if ($program === null) {
            return null;
        }

        $programCode = $this->normalizeCourseKey($program['code'] ?? null);
        $programName = $this->normalizeCourseKey($program['name'] ?? null);

        $course = $courses->first(function (Course $course) use ($programCode, $programName) {
            $courseName = $this->normalizeCourseKey($course->course_name);

            return $courseName === $programName
                || ($programCode !== '' && str_contains($courseName, $programCode))
                || ($programName !== '' && str_contains($programName, $courseName))
                || ($courseName !== '' && str_contains($courseName, 'information technology') && str_contains($programName, 'information technology'))
                || ($courseName !== '' && str_contains($courseName, 'business administration') && str_contains($programName, 'business administration'))
                || ($courseName !== '' && str_contains($courseName, 'hospitality management') && str_contains($programName, 'hospitality management'))
                || ($courseName !== '' && str_contains($courseName, 'secondary education') && str_contains($programName, 'secondary education'))
                || ($courseName !== '' && str_contains($courseName, 'elementary education') && str_contains($programName, 'elementary education'));
        });

        return $course?->id;
    }

    private function normalizeCourseKey(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace(
            ['bachelor of science in', 'bachelor of science and', 'bachelor of secondary and', 'bachelor of elementary and', 'bs '],
            [' ', ' ', ' ', ' ', ' '],
            $value
        );
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';

        return trim($value);
    }
}
