<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Repositories\SubjectRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function __construct(
        private readonly SubjectRepository $subjectRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'yearLevel' => ['nullable', 'integer', Rule::in([1, 2, 3, 4])],
            'year_level' => ['nullable', 'integer', Rule::in([1, 2, 3, 4])],
            'semester' => ['nullable', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
        ]);

        $this->subjectRepository->syncRegistrarSubjects();

        $subjects = Subject::query()
            ->with(['student', 'course', 'program', 'sections.schedules'])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('subject_code', 'like', "%{$search}%")
                        ->orWhere('subject_name', 'like', "%{$search}%");
                });
            })
            ->when($validated['course_id'] ?? null, fn ($query, $courseId) => $query->where('course_id', $courseId))
            ->when($validated['yearLevel'] ?? $validated['year_level'] ?? null, fn ($query, $yearLevel) => $query->where('year_level', $yearLevel))
            ->when($validated['semester'] ?? null, fn ($query, $semester) => $query->where('semester', $semester))
            ->orderBy('subject_code')
            ->get();

        return response()->json([
            'message' => 'Subjects loaded successfully.',
            'data' => $subjects,
        ]);
    }

    public function show(Subject $subject): JsonResponse
    {
        return response()->json([
            'message' => 'Subject loaded successfully.',
            'data' => $subject->load(['student', 'course', 'program', 'sections.schedules']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $subject = Subject::create($this->validateSubject($request));

        return response()->json([
            'message' => 'Subject created successfully.',
            'data' => $subject->load(['student', 'course', 'program']),
        ], 201);
    }

    public function update(Request $request, Subject $subject): JsonResponse
    {
        $subject->update($this->validateSubject($request, $subject));

        return response()->json([
            'message' => 'Subject updated successfully.',
            'data' => $subject->fresh()->load(['student', 'course', 'program']),
        ]);
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $subject->delete();

        return response()->json([
            'message' => 'Subject deleted successfully.',
        ]);
    }

    private function validateSubject(Request $request, ?Subject $subject = null): array
    {
        return $request->validate([
            'subject_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'subject_code')->ignore($subject?->id),
            ],
            'subject_name' => ['required', 'string', 'max:255'],
            'units' => ['required', 'integer', 'min:1', 'max:12'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['required', Rule::in([1, 2, 3, 4])],
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
        ]);
    }
}
