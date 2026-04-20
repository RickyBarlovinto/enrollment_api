<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignSubjectsRequest;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\SubjectEvaluationResource;
use App\Services\SubjectEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectEvaluationController extends Controller
{
    public function __construct(
        private readonly SubjectEvaluationService $subjectEvaluationService,
    ) {
    }

    public function evaluate(Request $request, int $studentId): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:4'],
            'semester' => ['nullable', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['nullable', 'string', 'max:20'],
        ]);

        $evaluation = $this->subjectEvaluationService->evaluate($studentId, $validated);

        return response()->json([
            'message' => 'Subject evaluation loaded successfully.',
            'data' => [
                'student' => [
                    'id' => $evaluation['student']->id,
                    'student_number' => $evaluation['student']->student_number,
                    'name' => $evaluation['student']->full_name,
                    'student_type' => $evaluation['student']->student_type,
                    'course' => $evaluation['course']?->course_name ?? $evaluation['course']?->name,
                    'year_level' => $evaluation['year_level'],
                ],
                'semester' => $evaluation['semester'],
                'school_year' => $evaluation['school_year'],
                'subjects' => SubjectEvaluationResource::collection(collect($evaluation['subjects']))->resolve(),
            ],
        ]);
    }

    public function assign(AssignSubjectsRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Subjects assigned successfully.',
            'data' => new EnrollmentResource($this->subjectEvaluationService->assignSubjects($request->validated())),
        ]);
    }
}
