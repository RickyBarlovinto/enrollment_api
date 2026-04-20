<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\AdmissionApiService;
use App\Services\RegistrarApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PublicEnrollmentController extends Controller
{
    private const STUDENT_ID_START = 202600001;

    public function __construct(
        private readonly AdmissionApiService $admissionApiService,
        private readonly RegistrarApiService $registrarApiService,
    ) {
    }

    public function catalog(): JsonResponse
    {
        $registrarPrograms = $this->registrarApiService->fetchPrograms();

        if (! ($registrarPrograms['loaded'] ?? false) && ! ($registrarPrograms['skipped'] ?? false)) {
            Log::warning('Failed to load registrar programs for the public catalog.', [
                'endpoint' => $registrarPrograms['endpoint'] ?? null,
                'message' => $registrarPrograms['message'] ?? 'Unknown registrar API error.',
            ]);
        }

        return response()->json([
            'message' => 'Enrollment catalog loaded successfully.',
            'data' => [
                'courses' => Course::query()->orderBy('course_name')->get(),
                'registrar_programs' => $registrarPrograms['programs'] ?? [],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255', Rule::unique('students', 'email')],
            'contact_number' => ['required', 'string', 'max:30'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'birthdate' => ['required', 'date'],
            'address' => ['required', 'string', 'max:500'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'year_level' => ['required', Rule::in([1, 2, 3, 4])],
            'student_type' => ['required', Rule::in(['new', 'old', 'transferee'])],
            'semester' => ['required', Rule::in(['First Semester', 'Second Semester', 'Summer'])],
            'school_year' => ['required', 'string', 'max:20'],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $student = Student::query()->create([
                'user_id' => null,
                'student_number' => $this->generateStudentNumber(),
                'program_id' => null,
                'course_id' => $validated['course_id'],
                'year_level' => $validated['year_level'],
                'status' => 'pending',
                'student_type' => $validated['student_type'],
                'outstanding_balance' => 0,
                'documents_complete' => false,
                'pending_requirements_count' => 0,
                'full_name' => $validated['full_name'],
                'gender' => $validated['gender'],
                'birthdate' => $validated['birthdate'],
                'address' => $validated['address'],
                'contact_number' => $validated['contact_number'],
                'email' => $validated['email'],
            ]);

            $enrollment = Enrollment::query()->create([
                'student_id' => $student->id,
                'course_id' => $validated['course_id'],
                'semester' => $validated['semester'],
                'school_year' => $validated['school_year'],
                'status' => 'pending',
                'enrollment_date' => now()->toDateString(),
                'total_units' => 0,
            ]);

            return [
                'student' => $student->load('course'),
                'enrollment' => $enrollment->load('course'),
            ];
        });

        $admissionSync = $this->admissionApiService->submitEnrollment([
            ...$validated,
            'student_id' => $result['student']->id,
            'student_number' => $result['student']->student_number,
            'enrollment_id' => $result['enrollment']->id,
            'course' => $result['student']->course?->only(['id', 'course_name', 'description']),
        ]);

        if (! ($admissionSync['submitted'] ?? false) && ! ($admissionSync['skipped'] ?? false)) {
            Log::warning('Failed to sync public enrollment to the admission API.', [
                'endpoint' => $admissionSync['endpoint'] ?? null,
                'student_id' => $result['student']->id,
                'enrollment_id' => $result['enrollment']->id,
                'message' => $admissionSync['message'] ?? 'Unknown admission API error.',
            ]);
        }

        return response()->json([
            'message' => 'Enrollment form submitted successfully.',
            'data' => [
                ...$result,
                'admission_sync' => [
                    'submitted' => (bool) ($admissionSync['submitted'] ?? false),
                    'skipped' => (bool) ($admissionSync['skipped'] ?? false),
                ],
            ],
        ], 201);
    }

    private function generateStudentNumber(): string
    {
        return (string) DB::transaction(function () {
            $latestNumericId = Student::query()
                ->pluck('student_number')
                ->filter(fn (?string $value) => $value !== null && preg_match('/^\d+$/', $value) === 1)
                ->map(fn (string $value) => (int) $value)
                ->max();

            return max(($latestNumericId ?? 0) + 1, self::STUDENT_ID_START);
        }, 3);
    }
}
