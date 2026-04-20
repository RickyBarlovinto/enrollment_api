<?php

namespace App\Services;

use App\Models\EnrollmentSubject;
use App\Models\Student;
use App\Models\StudentSubject;
use Illuminate\Support\Collection;

class StudentEvaluationService
{
    public function buildProfile(Student $student): array
    {
        $records = $student->studentSubjects
            ->map(fn (StudentSubject $record) => [
                'subject_id' => $record->subject_id,
                'subject_code' => $record->subject?->subject_code,
                'subject_name' => $record->subject?->subject_name,
                'units' => $record->subject?->units,
                'grade' => $record->grade,
                'status' => $record->status,
            ]);

        return [
            'student' => $student,
            'academic_records' => [
                'completed_subjects' => $this->normalizeRecords($records->whereIn('status', ['passed', 'credited'])),
                'failed_subjects' => $this->normalizeRecords($records->where('status', 'failed')),
                'inc_subjects' => $this->normalizeRecords($records->where('status', 'inc')),
            ],
            'academic_summary' => [
                'completed_count' => $records->whereIn('status', ['passed', 'credited'])->count(),
                'failed_count' => $records->where('status', 'failed')->count(),
                'inc_count' => $records->where('status', 'inc')->count(),
                'dropped_count' => EnrollmentSubject::query()
                    ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
                    ->where('status', 'dropped')
                    ->count(),
            ],
        ];
    }

    private function normalizeRecords(Collection $records): array
    {
        return $records
            ->values()
            ->all();
    }
}
