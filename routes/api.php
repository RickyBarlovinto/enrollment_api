<?php

use App\Http\Controllers\Api\StudentController as ApiStudentController;
use App\Http\Controllers\Api\SubjectEvaluationController as ApiSubjectEvaluationController;
use App\Http\Controllers\Api\EnrollmentSummaryController as ApiEnrollmentSummaryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\EvaluationRecordController;
use App\Http\Controllers\PublicEnrollmentController;
use App\Http\Controllers\RegistrarController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectEvaluationController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
});

Route::prefix('public')->group(function () {
    Route::get('/catalog', [PublicEnrollmentController::class, 'catalog']);
    Route::post('/enrollments', [PublicEnrollmentController::class, 'store']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/user', [AuthController::class, 'user']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::prefix('dashboard')->group(function () {
        Route::get('/stats', [DashboardController::class, 'stats']);
    });

    Route::prefix('reports')->group(function () {
        Route::get('/overview', [ReportController::class, 'overview']);
        Route::get('/printable', [ReportController::class, 'printable']);
    });

    Route::prefix('students')->group(function () {
        Route::get('/', [StudentController::class, 'index']);
        Route::post('/', [StudentController::class, 'store']);
        Route::get('/{student}', [StudentController::class, 'show']);
        Route::put('/{student}', [StudentController::class, 'update']);
        Route::delete('/{student}', [StudentController::class, 'destroy']);
        Route::post('/{student}/tor-records', [EvaluationRecordController::class, 'storeTor']);
        Route::post('/{student}/evaluate-subjects', [EvaluationRecordController::class, 'evaluateSubjects']);
        Route::post('/{student}/finalize-enrollment', [EvaluationRecordController::class, 'finalizeEnrollment']);
    });

    Route::prefix('courses')->group(function () {
        Route::get('/', [CourseController::class, 'index']);
        Route::post('/', [CourseController::class, 'store']);
        Route::get('/{course}', [CourseController::class, 'show']);
        Route::put('/{course}', [CourseController::class, 'update']);
        Route::delete('/{course}', [CourseController::class, 'destroy']);
    });

    Route::prefix('subjects')->group(function () {
        Route::get('/evaluate/{student}', [SubjectEvaluationController::class, 'evaluate']);
        Route::post('/assign', [SubjectEvaluationController::class, 'assign']);
        Route::get('/', [SubjectController::class, 'index']);
        Route::post('/', [SubjectController::class, 'store']);
        Route::get('/{subject}', [SubjectController::class, 'show']);
        Route::put('/{subject}', [SubjectController::class, 'update']);
        Route::delete('/{subject}', [SubjectController::class, 'destroy']);
    });

    Route::prefix('sections')->group(function () {
        Route::get('/', [SectionController::class, 'index']);
        Route::post('/', [SectionController::class, 'store']);
        Route::get('/{section}', [SectionController::class, 'show']);
        Route::put('/{section}', [SectionController::class, 'update']);
        Route::delete('/{section}', [SectionController::class, 'destroy']);
    });

    Route::prefix('schedules')->group(function () {
        Route::get('/', [ScheduleController::class, 'index']);
        Route::post('/', [ScheduleController::class, 'store']);
        Route::put('/{schedule}', [ScheduleController::class, 'update']);
        Route::delete('/{schedule}', [ScheduleController::class, 'destroy']);
    });

    Route::prefix('enrollments')->group(function () {
        Route::get('/', [EnrollmentController::class, 'index']);
        Route::post('/', [EnrollmentController::class, 'store']);
        Route::get('/{enrollment}', [EnrollmentController::class, 'show']);
        Route::put('/{enrollment}', [EnrollmentController::class, 'update']);
        Route::delete('/{enrollment}', [EnrollmentController::class, 'destroy']);
        Route::post('/{enrollment}/subjects', [EnrollmentController::class, 'assignSubject']);
        Route::delete('/{enrollment}/subjects/{enrollmentSubject}', [EnrollmentController::class, 'removeSubject']);
    });

    Route::prefix('enrollment')->group(function () {
        Route::post('/draft', [EnrollmentController::class, 'draft']);
        Route::post('/{student}/add-subject', [EnrollmentController::class, 'addSubjectToStudent']);
        Route::delete('/{student}/drop-subject/{subject}', [EnrollmentController::class, 'dropSubjectFromStudent']);
        Route::get('/{student}/validate', [EnrollmentController::class, 'validateSelection']);
        Route::get('/{student}/units', [EnrollmentController::class, 'computeUnits']);
        Route::post('/{student}/finalize', [EnrollmentController::class, 'finalizeStudentEnrollment']);
        Route::put('/update', [EnrollmentController::class, 'updateWorkflow']);
        Route::post('/drop-all', [EnrollmentController::class, 'dropAll']);
        Route::post('/send-registrar', [EnrollmentController::class, 'sendRegistrar']);
        Route::post('/summary', [EnrollmentController::class, 'summary']);
        Route::post('/confirm', [EnrollmentController::class, 'confirm']);
    });

    Route::prefix('enrollment-records')->group(function () {
        Route::get('/', [ApiStudentController::class, 'index']);
        Route::get('/{studentNumber}', [ApiStudentController::class, 'show']);
        Route::put('/{studentNumber}', [ApiStudentController::class, 'update']);
        Route::delete('/{studentNumber}', [ApiStudentController::class, 'destroy']);
    });

    Route::prefix('subjects')->group(function () {
        Route::get('/available', [ApiSubjectEvaluationController::class, 'getAvailableSubjects']);
        Route::post('/validate-prerequisites', [ApiSubjectEvaluationController::class, 'validatePrerequisites']);
        Route::post('/validate-prerequisites-batch', [ApiSubjectEvaluationController::class, 'validatePrerequisitesBatch']);
    });

    Route::prefix('students')->group(function () {
        Route::get('/{studentId}/enrollment-history', [ApiSubjectEvaluationController::class, 'getStudentEnrollmentHistory']);
        Route::get('/{studentId}/enrolled-subjects', [ApiSubjectEvaluationController::class, 'getStudentEnrolledSubjects']);
        Route::post('/{studentId}/enroll-subjects', [ApiSubjectEvaluationController::class, 'enrollSubjects']);
        Route::post('/{studentId}/drop-subjects', [ApiSubjectEvaluationController::class, 'dropSubjects']);
        Route::get('/{student}/subject-plan', [EnrollmentController::class, 'subjectPlan']);
        Route::post('/{student}/subject-plan', [EnrollmentController::class, 'saveSubjectPlan']);
        
        // Enrollment Summary Routes
        Route::get('/{studentId}/enrollment-summary', [ApiEnrollmentSummaryController::class, 'getEnrollmentSummary']);
        Route::post('/{studentId}/save-draft-enrollment', [ApiEnrollmentSummaryController::class, 'saveDraftEnrollment']);
        Route::post('/{studentId}/finalize-enrollment', [ApiEnrollmentSummaryController::class, 'finalizeEnrollment']);
        Route::post('/{studentId}/validate-enrollment', [ApiEnrollmentSummaryController::class, 'validateEnrollment']);
        Route::post('/{studentId}/enrollment-warnings', [ApiEnrollmentSummaryController::class, 'getEnrollmentWarnings']);
        Route::delete('/{studentId}/enrollment-subjects/{enrollmentId}', [ApiEnrollmentSummaryController::class, 'removeSubject']);
        Route::post('/{studentId}/remove-subjects', [ApiEnrollmentSummaryController::class, 'removeMultipleSubjects']);
    });

    Route::prefix('registrar')->group(function () {
        Route::post('/enroll', [RegistrarController::class, 'store']);
        Route::get('/students', [RegistrarController::class, 'index']);
        Route::put('/students/{registrarRecord}', [RegistrarController::class, 'update']);
        Route::post('/students/{registrarRecord}/decision', [RegistrarController::class, 'decision']);
        Route::delete('/students/{registrarRecord}', [RegistrarController::class, 'destroy']);
    });
});
