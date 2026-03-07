<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::middleware('role:student')->group(function () {
        Route::get('/students/me', [StudentController::class, 'myProfile']);

        Route::post('/enrollment/create', [EnrollmentController::class, 'createEnrollment']);
        Route::post('/enrollment/{studentId}/add-subject', [EnrollmentController::class, 'addSubject']);
        Route::delete('/enrollment/{studentId}/drop-subject/{subjectId}', [EnrollmentController::class, 'dropSubject']);
        Route::get('/enrollment/{studentId}/subjects', [EnrollmentController::class, 'getSubjects']);
        Route::get('/enrollment/{studentId}/validate', [EnrollmentController::class, 'validateEnrollment']);
        Route::get('/enrollment/{studentId}/units', [EnrollmentController::class, 'computeUnits']);
        Route::post('/enrollment/{studentId}/finalize', [EnrollmentController::class, 'finalizeEnrollment']);
    });

    Route::middleware('role:registrar')->group(function () {
        Route::get('/enrollment/all', [EnrollmentController::class, 'allEnrollments']);
        Route::get('/enrollment/{studentId}/summary', [EnrollmentController::class, 'summary']);

        Route::get('/subjects', [SubjectController::class, 'index']);
        Route::get('/sections', [SectionController::class, 'index']);
        Route::get('/schedules', [ScheduleController::class, 'index']);
    });
});
