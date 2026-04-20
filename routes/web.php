<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'Enrollment API is running.',
        'docs' => [
            'base_url' => url('/api'),
            'students' => url('/api/students'),
            'courses' => url('/api/courses'),
            'subjects' => url('/api/subjects'),
            'sections' => url('/api/sections'),
            'enrollments' => url('/api/enrollments'),
            'reports' => url('/api/reports/overview'),
        ],
    ]);
});
