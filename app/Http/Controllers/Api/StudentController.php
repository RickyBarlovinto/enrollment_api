<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Http\Resources\StudentResource;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /**
     * Display a listing of student enrollment records.
     * Includes conceptual filter logic for search, type, academic status, and enrollment status.
     *
     * @param Request $request
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function index(Request $request)
    {
        // Conceptual filtering logic
        $query = Student::query();

        // 1. Search Bar (Student ID or Name)
        if ($request->filled('search')) {
            $searchTerm = $request->query('search');
            $query->where(function($q) use ($searchTerm) {
                $q->where('student_number', 'like', "%{$searchTerm}%")
                  ->orWhere('full_name', 'like', "%{$searchTerm}%");
            });
        }

        // 2. Student Type Dropdown
        if ($request->filled('type') && $request->query('type') !== 'All') {
            $query->where('student_type', $request->query('type'));
        }

        // 3. Academic Status Dropdown (Computed field - would need JOIN logic)
        // This is simplified - in production you'd need to calculate this
        if ($request->filled('academicStatus') && $request->query('academicStatus') !== 'All') {
            // Filter logic would be more complex here
            // $query->where('academic_status', $request->query('academicStatus'));
        }

        // 4. Enrollment Status Dropdown
        if ($request->filled('enrollmentStatus') && $request->query('enrollmentStatus') !== 'All') {
            $query->where('status', $request->query('enrollmentStatus'));
        }

        // Load relationships
        $query->with(['program', 'section', 'enrollments', 'studentSubjects', 'evaluations']);

        // Execute query with pagination
        $students = $query->paginate(15);

        // Return formatted JSON data
        return StudentResource::collection($students);
    }

    /**
     * Display a single student's enrollment record.
     *
     * @param string $studentNumber
     * @return StudentResource
     */
    public function show($studentNumber)
    {
        $student = Student::where('student_number', $studentNumber)
            ->with(['program', 'section', 'enrollments', 'studentSubjects', 'evaluations'])
            ->firstOrFail();

        return new StudentResource($student);
    }

    /**
     * Update a student's enrollment record.
     *
     * @param Request $request
     * @param string $studentNumber
     * @return StudentResource
     */
    public function update(Request $request, $studentNumber)
    {
        $student = Student::where('student_number', $studentNumber)->firstOrFail();

        $validated = $request->validate([
            'status' => 'sometimes|in:Enrolled,Pending',
            'year_level' => 'sometimes|integer|min:1|max:4',
            'student_type' => 'sometimes|in:New,Old,Transferee',
        ]);

        $student->update($validated);

        return new StudentResource($student);
    }

    /**
     * Delete a student's enrollment record.
     *
     * @param string $studentNumber
     * @return \Illuminate\Http\Response
     */
    public function destroy($studentNumber)
    {
        $student = Student::where('student_number', $studentNumber)->firstOrFail();
        $student->delete();

        return response()->noContent();
    }
}
