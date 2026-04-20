<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Sections loaded successfully.',
            'data' => Section::with(['student', 'subject.course', 'faculty', 'schedules'])->latest('id')->get(),
        ]);
    }

    public function show(Section $section): JsonResponse
    {
        return response()->json([
            'message' => 'Section loaded successfully.',
            'data' => $section->load(['student', 'subject.course', 'faculty', 'schedules', 'enrollmentSubjects.enrollment.student']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $section = Section::create($this->validateSection($request));

        return response()->json([
            'message' => 'Section created successfully.',
            'data' => $section->load(['student', 'subject.course', 'faculty', 'schedules']),
        ], 201);
    }

    public function update(Request $request, Section $section): JsonResponse
    {
        $section->update($this->validateSection($request));

        return response()->json([
            'message' => 'Section updated successfully.',
            'data' => $section->fresh()->load(['student', 'subject.course', 'faculty', 'schedules']),
        ]);
    }

    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return response()->json([
            'message' => 'Section deleted successfully.',
        ]);
    }

    private function validateSection(Request $request): array
    {
        return $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_code' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'faculty_id' => ['nullable', 'integer', 'exists:users,id'],
            'semester' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:20'],
            'room' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
