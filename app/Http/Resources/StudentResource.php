<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->student_number,
            'name' => $this->full_name,
            'type' => $this->student_type,
            'course' => $this->when($this->program, fn() => $this->program->name),
            'yearLevel' => $this->year_level,
            'section' => $this->when($this->section, fn() => $this->section->code),
            'units' => $this->calculateEnrolledUnits(),
            'inc' => $this->getIncompleteSubjects(),
            'failed' => $this->getFailedSubjects(),
            'academicStatus' => $this->determineAcademicStatus(),
            'torStatus' => $this->student_type === 'Transferee' ? ($this->tor_evaluated ? 'Evaluated' : 'Pending') : 'N/A',
            'semester' => $this->getCurrentSemester(),
            'schoolYear' => $this->getCurrentSchoolYear(),
            'enrollmentStatus' => $this->status ?? 'Pending',
        ];
    }

    /**
     * Helper method to calculate enrolled units.
     */
    private function calculateEnrolledUnits()
    {
        // This would typically come from the enrollment subjects relationship
        return 0; // Placeholder
    }

    /**
     * Helper method to get incomplete subjects count.
     */
    private function getIncompleteSubjects()
    {
        // Query incomplete subjects from StudentSubject or Evaluation
        return 0; // Placeholder
    }

    /**
     * Helper method to get failed subjects count.
     */
    private function getFailedSubjects()
    {
        // Query failed subjects from StudentSubject or Evaluation
        return 0; // Placeholder
    }

    /**
     * Helper method to determine academic status.
     */
    private function determineAcademicStatus()
    {
        $inc = $this->getIncompleteSubjects();
        $failed = $this->getFailedSubjects();
        
        if ($inc > 0 || $failed > 0 || $this->student_type === 'Transferee') {
            return 'Irregular';
        }
        return 'Regular';
    }

    /**
     * Helper method to get current semester.
     */
    private function getCurrentSemester()
    {
        // Get from enrollment or academic calendar
        return '1st Semester'; // Placeholder
    }

    /**
     * Helper method to get current school year.
     */
    private function getCurrentSchoolYear()
    {
        // Get from enrollment or academic calendar
        return date('Y') . '-' . (date('Y') + 1); // Placeholder
    }
}
