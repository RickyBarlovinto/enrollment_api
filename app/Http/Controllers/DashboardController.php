<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\Student;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $totalStudents = Student::count();
        $enrolledStudents = Enrollment::query()
            ->where('status', 'enrolled')
            ->distinct('student_id')
            ->count('student_id');

        $notYetEnrolled = Student::query()
            ->where('status', 'pending')
            ->orWhereDoesntHave('enrollments', fn ($query) => $query->where('status', 'enrolled'))
            ->count();

        $dailyActivity = $this->buildDailyActivity();
        $weeklyActivity = $this->buildWeeklyActivity();
        $monthlyActivity = $this->buildMonthlyActivity();
        $activeStudents = Student::whereIn('status', ['active', 'enrolled'])->count();
        $inactiveStudents = Student::where('status', 'inactive')->count();
        $pendingStudents = Student::where('status', 'pending')->count();
        $newStudents = Student::where('student_type', 'new')->count();
        $oldStudents = Student::where('student_type', 'old')->count();
        $transferees = Student::where('student_type', 'transferee')->count();
        $droppedStudents = EnrollmentSubject::where('status', 'dropped')->count();
        $clearedStudents = Student::where('outstanding_balance', '<=', 0)->count();
        $withBalance = Student::where('outstanding_balance', '>', 0)->count();
        $pendingRequirements = Student::where('pending_requirements_count', '>', 0)->count();

        return response()->json([
            'message' => 'Dashboard summary loaded successfully.',
            'data' => [
                'total_students' => $totalStudents,
                'enrolled' => Enrollment::where('status', 'enrolled')->count(),
                'pending' => Enrollment::where('status', 'pending')->count(),
                'courses' => Course::count(),
                'summary_cards' => [
                    'total_enrolled_students' => $enrolledStudents,
                    'active_students' => $activeStudents,
                    'inactive_students' => $inactiveStudents,
                    'pending_students' => $pendingStudents,
                    'new_students' => $newStudents,
                    'old_students' => $oldStudents,
                    'transferees' => $transferees,
                    'not_enrolled_students' => max($totalStudents - $enrolledStudents, 0),
                    'pending_requirements' => $pendingRequirements,
                    'with_balance' => $withBalance,
                    'dropped_students' => $droppedStudents,
                    'cleared_students' => $clearedStudents,
                    'changes' => [
                        'total_enrolled_students' => $this->percentageChange(
                            $enrolledStudents,
                            Enrollment::query()
                                ->where('status', 'enrolled')
                                ->where('created_at', '<', now()->subDays(30))
                                ->distinct('student_id')
                                ->count('student_id')
                        ),
                        'active_students' => $this->percentageChange($activeStudents, Student::whereIn('status', ['active', 'enrolled'])->where('created_at', '<', now()->subDays(30))->count()),
                        'inactive_students' => $this->percentageChange($inactiveStudents, Student::where('status', 'inactive')->where('created_at', '<', now()->subDays(30))->count()),
                        'pending_students' => $this->percentageChange($pendingStudents, Student::where('status', 'pending')->where('created_at', '<', now()->subDays(30))->count()),
                        'new_students' => $this->percentageChange($newStudents, Student::where('student_type', 'new')->where('created_at', '<', now()->subDays(30))->count()),
                        'old_students' => $this->percentageChange($oldStudents, Student::where('student_type', 'old')->where('created_at', '<', now()->subDays(30))->count()),
                        'transferees' => $this->percentageChange($transferees, Student::where('student_type', 'transferee')->where('created_at', '<', now()->subDays(30))->count()),
                        'not_enrolled_students' => $this->percentageChange(max($totalStudents - $enrolledStudents, 0), max(Student::where('created_at', '<', now()->subDays(30))->count() - Enrollment::query()->where('status', 'enrolled')->where('created_at', '<', now()->subDays(30))->distinct('student_id')->count('student_id'), 0)),
                        'pending_requirements' => $this->percentageChange($pendingRequirements, Student::where('pending_requirements_count', '>', 0)->where('created_at', '<', now()->subDays(30))->count()),
                        'with_balance' => $this->percentageChange($withBalance, Student::where('outstanding_balance', '>', 0)->where('created_at', '<', now()->subDays(30))->count()),
                        'dropped_students' => $this->percentageChange($droppedStudents, EnrollmentSubject::where('status', 'dropped')->where('created_at', '<', now()->subDays(30))->count()),
                        'cleared_students' => $this->percentageChange($clearedStudents, Student::where('outstanding_balance', '<=', 0)->where('created_at', '<', now()->subDays(30))->count()),
                    ],
                ],
                'enrollment_percentage' => [
                    'enrolled' => $enrolledStudents,
                    'not_enrolled' => max($totalStudents - $enrolledStudents, 0),
                    'percentage' => $totalStudents > 0 ? round(($enrolledStudents / $totalStudents) * 100, 1) : 0,
                ],
                'activity' => [
                    'daily' => $dailyActivity,
                    'weekly' => $weeklyActivity,
                    'monthly' => $monthlyActivity,
                    'recent_timeline' => $this->buildRecentTimeline(),
                ],
                'status_breakdown' => [
                    'enrolled' => $enrolledStudents,
                    'active' => $activeStudents,
                    'inactive' => $inactiveStudents,
                    'pending' => $pendingStudents,
                    'dropped' => $droppedStudents,
                    'cleared' => $clearedStudents,
                ],
                'balance_breakdown' => [
                    'with_balance' => $withBalance,
                    'cleared' => $clearedStudents,
                ],
                'progress' => [
                    'enrolled' => $enrolledStudents,
                    'pending' => $notYetEnrolled,
                    'percentage' => $totalStudents > 0 ? round(($enrolledStudents / $totalStudents) * 100, 1) : 0,
                    'daily_trend' => $dailyActivity,
                    'weekly_trend' => $weeklyActivity,
                    'monthly_trend' => $monthlyActivity,
                ],
                'monitoring' => [
                    'pending_requirements' => Student::query()
                        ->where('pending_requirements_count', '>', 0)
                        ->orderByDesc('pending_requirements_count')
                        ->limit(8)
                        ->get(),
                    'incomplete_documents' => Student::query()
                        ->where('student_type', 'old')
                        ->where('documents_complete', false)
                        ->orderBy('full_name')
                        ->limit(8)
                        ->get(),
                    'unpaid_balances' => Student::query()
                        ->where('outstanding_balance', '>', 0)
                        ->orderByDesc('outstanding_balance')
                        ->limit(8)
                        ->get(),
                ],
                'course_breakdown' => Course::query()
                    ->withCount('students')
                    ->orderByDesc('students_count')
                    ->get()
                    ->map(fn (Course $course) => [
                        'label' => $course->course_name,
                        'value' => $course->students_count,
                    ])
                    ->values()
                    ->all(),
                'alerts' => [
                    'pending_requirements' => Student::query()
                        ->where('pending_requirements_count', '>', 0)
                        ->orderByDesc('pending_requirements_count')
                        ->limit(6)
                        ->get(),
                    'with_balance' => Student::query()
                        ->where('outstanding_balance', '>', 0)
                        ->orderByDesc('outstanding_balance')
                        ->limit(6)
                        ->get(),
                    'not_enrolled' => Student::query()
                        ->whereDoesntHave('enrollments', fn ($query) => $query->where('status', 'enrolled'))
                        ->orderBy('full_name')
                        ->limit(6)
                        ->get(),
                ],
                'top_courses' => Course::query()
                    ->withCount('students')
                    ->orderByDesc('students_count')
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    private function buildDailyActivity(): array
    {
        $end = now()->startOfDay();
        $start = $end->copy()->subDays(6);

        return collect(CarbonPeriod::create($start, $end))
            ->map(function ($day) {
                return [
                    'label' => $day->format('M d'),
                    'value' => Enrollment::whereDate('enrollment_date', $day->toDateString())->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function buildWeeklyActivity(): array
    {
        return collect(range(7, 0))
            ->map(function (int $index) {
                $start = now()->startOfWeek()->subWeeks($index);
                $end = $start->copy()->endOfWeek();

                return [
                    'label' => $start->format('M d'),
                    'value' => Enrollment::whereBetween('enrollment_date', [$start->toDateString(), $end->toDateString()])->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function buildMonthlyActivity(): array
    {
        return collect(range(5, 0))
            ->map(function (int $index) {
                $month = now()->startOfMonth()->subMonths($index);

                return [
                    'label' => $month->format('M'),
                    'value' => Enrollment::whereYear('enrollment_date', $month->year)
                        ->whereMonth('enrollment_date', $month->month)
                        ->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function buildRecentTimeline(): array
    {
        $recentEnrollments = Enrollment::with('student')
            ->latest('created_at')
            ->take(4)
            ->get()
            ->map(fn (Enrollment $enrollment) => [
                'type' => 'enrolled',
                'title' => 'Newly enrolled student',
                'description' => ($enrollment->student?->full_name ?? 'Student').' was enrolled.',
                'date' => optional($enrollment->created_at)->toIso8601String(),
            ]);

        $activeStudents = Student::query()
            ->whereIn('status', ['active', 'enrolled'])
            ->latest('updated_at')
            ->take(4)
            ->get()
            ->map(fn (Student $student) => [
                'type' => 'active',
                'title' => 'Student became active',
                'description' => $student->full_name.' is currently active.',
                'date' => optional($student->updated_at)->toIso8601String(),
            ]);

        $pendingStudents = Student::query()
            ->where('status', 'pending')
            ->latest('updated_at')
            ->take(4)
            ->get()
            ->map(fn (Student $student) => [
                'type' => 'pending',
                'title' => 'Pending approval',
                'description' => $student->full_name.' is waiting for approval.',
                'date' => optional($student->updated_at)->toIso8601String(),
            ]);

        $droppedStudents = EnrollmentSubject::with('enrollment.student', 'subject')
            ->where('status', 'dropped')
            ->latest('updated_at')
            ->take(4)
            ->get()
            ->map(fn (EnrollmentSubject $item) => [
                'type' => 'dropped',
                'title' => 'Dropped subject',
                'description' => ($item->enrollment?->student?->full_name ?? 'Student').' dropped '.($item->subject?->subject_code ?? 'a subject').'.',
                'date' => optional($item->updated_at)->toIso8601String(),
            ]);

        $clearedStudents = Student::query()
            ->where('outstanding_balance', '<=', 0)
            ->latest('updated_at')
            ->take(4)
            ->get()
            ->map(fn (Student $student) => [
                'type' => 'cleared',
                'title' => 'Recently cleared student',
                'description' => $student->full_name.' has cleared all balances.',
                'date' => optional($student->updated_at)->toIso8601String(),
            ]);

        $adminActions = Student::query()
            ->latest('updated_at')
            ->take(4)
            ->get()
            ->map(fn (Student $student) => [
                'type' => 'admin',
                'title' => 'Latest admin action',
                'description' => 'Updated record for '.$student->full_name.'.',
                'date' => optional($student->updated_at)->toIso8601String(),
            ]);

        return collect()
            ->merge($recentEnrollments)
            ->merge($activeStudents)
            ->merge($pendingStudents)
            ->merge($droppedStudents)
            ->merge($clearedStudents)
            ->merge($adminActions)
            ->sortByDesc('date')
            ->take(10)
            ->values()
            ->all();
    }

    private function percentageChange(int|float $current, int|float $previous): float
    {
        if ((float) $previous === 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
