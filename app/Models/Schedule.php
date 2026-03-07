<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_id',
        'day',
        'start_time',
        'end_time',
        'room',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}

