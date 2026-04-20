<?php

namespace App\Repositories;

use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StudentRepository
{
    public function paginateForEvaluation(array $filters): LengthAwarePaginator
    {
        return Student::query()
            ->with(['course'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($studentQuery) use ($search) {
                    $studentQuery
                        ->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%")
                        ->orWhere('student_type', 'like', "%{$search}%");
                });
            })
            ->when($filters['student_type'] ?? null, fn ($query, string $studentType) => $query->where('student_type', $studentType))
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 10);
    }

    public function findForProfile(int $studentId): Student
    {
        return Student::query()
            ->with([
                'course',
                'studentSubjects.subject.prerequisites',
            ])
            ->findOrFail($studentId);
    }

    public function findOrFail(int $studentId): Student
    {
        return Student::query()
            ->with('course')
            ->findOrFail($studentId);
    }

    public function createWithUser(array $studentAttributes, array $userAttributes): Student
    {
        return DB::transaction(function () use ($studentAttributes, $userAttributes) {
            $user = User::create($userAttributes);

            return Student::create([
                ...$studentAttributes,
                'user_id' => $user->id,
            ]);
        });
    }

    public function updateWithUser(Student $student, array $studentAttributes, array $userAttributes): Student
    {
        return DB::transaction(function () use ($student, $studentAttributes, $userAttributes) {
            $student->user()?->update($userAttributes);
            $student->update($studentAttributes);

            return $student->fresh(['user', 'course']);
        });
    }

    public function deleteWithUser(Student $student): void
    {
        DB::transaction(function () use ($student) {
            $user = $student->user;
            $student->delete();
            $user?->delete();
        });
    }
}
