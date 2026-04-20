<?php

namespace App\Services;

use App\Models\Student;
use App\Repositories\StudentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentService
{
    private const STUDENT_ID_START = 202600001;

    public function __construct(
        private readonly StudentRepository $studentRepository,
        private readonly StudentEvaluationService $studentEvaluationService,
    ) {
    }

    public function listStudents(array $filters): LengthAwarePaginator
    {
        return $this->studentRepository->paginateForEvaluation($filters);
    }

    public function getStudentProfile(int $studentId): array
    {
        $student = $this->studentRepository->findForProfile($studentId);

        return $this->studentEvaluationService->buildProfile($student);
    }

    public function createStudent(array $validated): Student
    {
        return $this->studentRepository->createWithUser(
            [
                'student_number' => $this->generateStudentNumber(),
                'program_id' => null,
                'course_id' => $validated['course_id'] ?? null,
                'year_level' => $validated['year_level'],
                'status' => $validated['status'],
                'student_type' => $validated['student_type'],
                'outstanding_balance' => $validated['outstanding_balance'],
                'documents_complete' => $validated['documents_complete'],
                'pending_requirements_count' => $validated['pending_requirements_count'],
                'full_name' => $validated['full_name'],
                'gender' => $validated['gender'],
                'birthdate' => $validated['birthdate'],
                'address' => $validated['address'],
                'contact_number' => $validated['contact_number'],
                'email' => $validated['email'],
            ],
            [
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'password' => Hash::make(Str::password(12)),
                'role' => 'user',
            ]
        )->load(['user', 'course']);
    }

    public function updateStudent(Student $student, array $validated): Student
    {
        return $this->studentRepository->updateWithUser(
            $student,
            [
                'student_number' => $student->student_number ?: $this->generateStudentNumber(),
                'course_id' => $validated['course_id'] ?? null,
                'status' => $validated['status'],
                'year_level' => $validated['year_level'],
                'student_type' => $validated['student_type'],
                'outstanding_balance' => $validated['outstanding_balance'],
                'documents_complete' => $validated['documents_complete'],
                'pending_requirements_count' => $validated['pending_requirements_count'],
                'full_name' => $validated['full_name'],
                'gender' => $validated['gender'],
                'birthdate' => $validated['birthdate'],
                'address' => $validated['address'],
                'contact_number' => $validated['contact_number'],
                'email' => $validated['email'],
            ],
            [
                'name' => $validated['full_name'],
                'email' => $validated['email'],
            ]
        );
    }

    public function deleteStudent(Student $student): void
    {
        $this->studentRepository->deleteWithUser($student);
    }

    private function generateStudentNumber(): string
    {
        return (string) DB::transaction(function () {
            $latestNumericId = Student::query()
                ->pluck('student_number')
                ->filter(fn (?string $value) => $value !== null && preg_match('/^\d+$/', $value) === 1)
                ->map(fn (string $value) => (int) $value)
                ->max();

            $nextId = max(($latestNumericId ?? 0) + 1, self::STUDENT_ID_START);

            return $nextId;
        }, 3);
    }
}
