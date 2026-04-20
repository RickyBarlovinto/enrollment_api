<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (! Schema::hasColumn('students', 'full_name')) {
                    $table->string('full_name')->nullable()->after('status');
                }

                if (! Schema::hasColumn('students', 'gender')) {
                    $table->string('gender', 20)->nullable()->after('full_name');
                }

                if (! Schema::hasColumn('students', 'birthdate')) {
                    $table->date('birthdate')->nullable()->after('gender');
                }

                if (! Schema::hasColumn('students', 'address')) {
                    $table->string('address', 500)->nullable()->after('birthdate');
                }

                if (! Schema::hasColumn('students', 'contact_number')) {
                    $table->string('contact_number', 30)->nullable()->after('address');
                }

                if (! Schema::hasColumn('students', 'email')) {
                    $table->string('email')->nullable()->after('contact_number');
                }

                if (! Schema::hasColumn('students', 'student_type')) {
                    $table->string('student_type', 20)->default('new')->after('status');
                }

                if (! Schema::hasColumn('students', 'outstanding_balance')) {
                    $table->decimal('outstanding_balance', 10, 2)->default(0)->after('student_type');
                }

                if (! Schema::hasColumn('students', 'documents_complete')) {
                    $table->boolean('documents_complete')->default(true)->after('outstanding_balance');
                }

                if (! Schema::hasColumn('students', 'pending_requirements_count')) {
                    $table->unsignedInteger('pending_requirements_count')->default(0)->after('documents_complete');
                }
            });

            if (! Schema::hasColumn('students', 'course_id') && Schema::hasTable('courses')) {
                Schema::table('students', function (Blueprint $table) {
                    $table->foreignId('course_id')->nullable()->after('program_id')->constrained()->nullOnDelete();
                });
            }
        }

        if (Schema::hasTable('courses') && Schema::hasTable('students') && ! Schema::hasColumn('courses', 'student_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                if (Schema::hasTable('students') && ! Schema::hasColumn('subjects', 'student_id')) {
                    $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
                }

                if (! Schema::hasColumn('subjects', 'year_level')) {
                    $table->unsignedTinyInteger('year_level')->default(1)->after('course_id');
                }

                if (! Schema::hasColumn('subjects', 'semester')) {
                    $table->string('semester', 30)->default('First Semester')->after('year_level');
                }
            });
        }

        if (Schema::hasTable('sections')) {
            Schema::table('sections', function (Blueprint $table) {
                if (Schema::hasTable('students') && ! Schema::hasColumn('sections', 'student_id')) {
                    $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
                }

                if (! Schema::hasColumn('sections', 'room')) {
                    $table->string('room')->nullable()->after('school_year');
                }
            });
        }

        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table) {
                if (Schema::hasTable('students') && ! Schema::hasColumn('schedules', 'student_id')) {
                    $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
                }

                if (! Schema::hasColumn('schedules', 'duration_minutes')) {
                    $table->unsignedInteger('duration_minutes')->default(60)->after('end_time');
                }

                if (! Schema::hasColumn('schedules', 'session')) {
                    $table->string('session', 20)->default('Morning')->after('duration_minutes');
                }
            });
        }
    }

    public function down(): void
    {
        // Intentionally left empty because this migration repairs inconsistent local schemas.
    }
};
