<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_subjects')) {
            Schema::create('student_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->string('status')->default('passed');
                $table->string('grade')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'subject_id'], 'student_subjects_student_subject_unique');
            });
        }

        if (Schema::hasTable('completed_subjects')) {
            $completedSubjects = DB::table('completed_subjects')->get();

            foreach ($completedSubjects as $record) {
                DB::table('student_subjects')->updateOrInsert(
                    [
                        'student_id' => $record->student_id,
                        'subject_id' => $record->subject_id,
                    ],
                    [
                        'status' => $record->status ?? 'passed',
                        'grade' => $record->grade,
                        'created_at' => $record->created_at ?? now(),
                        'updated_at' => $record->updated_at ?? now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_subjects');
    }
};
