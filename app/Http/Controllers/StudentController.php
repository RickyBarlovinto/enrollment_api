<?php

namespace App\Http\Controllers;

use App\Http\Resources\StudentProfileResource;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentService $studentService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'student_type' => ['nullable', Rule::in(['new', 'old', 'transferee'])],
            'sort' => ['nullable', Rule::in(['full_name', 'email', 'gender', 'birthdate', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $students = $this->studentService->listStudents($validated);

        return response()->json([
            'message' => 'Students loaded successfully.',
            'data' => $students,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateStudent($request);
        $student = $this->studentService->createStudent($validated);

        return response()->json([
            'message' => 'Student created successfully.',
            'data' => $student,
        ], 201);
    }

    public function show(Student $student): JsonResponse
    {
        return response()->json([
            'message' => 'Student loaded successfully.',
            'data' => new StudentProfileResource($this->studentService->getStudentProfile($student->id)),
        ]);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $validated = $this->validateStudent($request, $student);
        $updatedStudent = $this->studentService->updateStudent($student, $validated);

        return response()->json([
            'message' => 'Student updated successfully.',
            'data' => $updatedStudent,
        ]);
    }

    public function destroy(Student $student): JsonResponse
    {
        $this->studentService->deleteStudent($student);

        return response()->json([
            'message' => 'Student deleted successfully.',
        ]);
    }

    private function validateStudent(Request $request, ?Student $student = null): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level' => ['required', Rule::in([1, 2, 3, 4])],
            'status' => ['required', Rule::in(['active', 'enrolled', 'pending', 'inactive', 'with_balance'])],
            'student_type' => ['required', Rule::in(['new', 'old', 'transferee'])],
            'outstanding_balance' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'documents_complete' => ['required', 'boolean'],
            'pending_requirements_count' => ['required', 'integer', 'min:0', 'max:50'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'birthdate' => ['required', 'date'],
            'address' => ['required', 'string', 'max:500'],
            'contact_number' => ['required', 'string', 'max:30'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('students', 'email')->ignore($student?->id),
                Rule::unique('users', 'email')->ignore($student?->user_id),
            ],
        ]);
    }

}
