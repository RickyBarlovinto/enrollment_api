<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Schedules loaded successfully.',
            'data' => Schedule::with(['student', 'section.subject.course'])->latest('id')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $schedule = Schedule::create($this->validateSchedule($request));

        return response()->json([
            'message' => 'Schedule created successfully.',
            'data' => $schedule->load(['student', 'section.subject.course']),
        ], 201);
    }

    public function update(Request $request, Schedule $schedule): JsonResponse
    {
        $schedule->update($this->validateSchedule($request));

        return response()->json([
            'message' => 'Schedule updated successfully.',
            'data' => $schedule->fresh()->load(['student', 'section.subject.course']),
        ]);
    }

    public function destroy(Schedule $schedule): JsonResponse
    {
        $schedule->delete();

        return response()->json([
            'message' => 'Schedule deleted successfully.',
        ]);
    }

    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'day' => ['required', Rule::in(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:600'],
            'session' => ['required', Rule::in(['Morning', 'Afternoon'])],
            'room' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
