<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrarRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'enrollment_id',
        'course_id',
        'student_number',
        'full_name',
        'email',
        'contact_number',
        'student_type',
        'year_level',
        'semester',
        'school_year',
        'status',
        'review_status',
        'remarks',
        'total_units',
        'subjects',
        'payload',
        'transferred_at',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'subjects' => 'array',
            'payload' => 'array',
            'transferred_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
