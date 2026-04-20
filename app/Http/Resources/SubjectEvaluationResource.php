<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectEvaluationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'subject_id' => $this['subject_id'],
            'subject_code' => $this['subject_code'],
            'subject_name' => $this['subject_name'],
            'units' => $this['units'],
            'prerequisite_status' => $this['prerequisite_status'],
            'evaluation_status' => $this['evaluation_status'],
            'can_be_assigned' => $this['can_be_assigned'],
            'is_selected' => $this['is_selected'],
            'missing_prerequisites' => $this['missing_prerequisites'],
            'available_sections' => $this['available_sections'],
            'selected_section_id' => $this['selected_section_id'],
        ];
    }
}
