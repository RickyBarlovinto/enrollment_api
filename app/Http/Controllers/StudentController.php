<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function myProfile(Request $request): JsonResponse
    {
        $student = Student::with(['user', 'program'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $student) {
            return response()->json([
                'status' => 'error',
                'message' => 'Student profile not found.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $student,
        ]);
    }
}

