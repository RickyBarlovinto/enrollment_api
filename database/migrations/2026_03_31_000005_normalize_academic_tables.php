<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'subject_code')) {
                $table->string('subject_code')->nullable()->unique();
            }

            if (! Schema::hasColumn('subjects', 'subject_name')) {
                $table->string('subject_name')->nullable();
            }

            if (! Schema::hasColumn('subjects', 'units')) {
                $table->unsignedTinyInteger('units')->default(3);
            }

            if (! Schema::hasColumn('subjects', 'program_id')) {
                $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('subjects', 'course_id')) {
                $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            }
        });

        Schema::table('sections', function (Blueprint $table) {
            if (! Schema::hasColumn('sections', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('sections', 'section_code')) {
                $table->string('section_code')->nullable();
            }

            if (! Schema::hasColumn('sections', 'capacity')) {
                $table->unsignedInteger('capacity')->default(40);
            }

            if (! Schema::hasColumn('sections', 'faculty_id')) {
                $table->foreignId('faculty_id')->nullable()->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('sections', 'semester')) {
                $table->string('semester')->nullable();
            }

            if (! Schema::hasColumn('sections', 'school_year')) {
                $table->string('school_year')->nullable();
            }
        });

        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'section_id')) {
                $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('schedules', 'day')) {
                $table->string('day')->nullable();
            }

            if (! Schema::hasColumn('schedules', 'start_time')) {
                $table->time('start_time')->nullable();
            }

            if (! Schema::hasColumn('schedules', 'end_time')) {
                $table->time('end_time')->nullable();
            }

            if (! Schema::hasColumn('schedules', 'room')) {
                $table->string('room')->nullable();
            }
        });

        Schema::table('enrollment_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollment_subjects', 'enrollment_id')) {
                $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('enrollment_subjects', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('enrollment_subjects', 'section_id')) {
                $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('enrollment_subjects', 'units')) {
                $table->unsignedTinyInteger('units')->default(3);
            }

            if (! Schema::hasColumn('enrollment_subjects', 'status')) {
                $table->string('status')->default('active');
            }
        });
    }

    public function down(): void
    {
        // Compatibility migration only.
    }
};
