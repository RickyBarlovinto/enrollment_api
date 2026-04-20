<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('enrollments', 'student_id')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('enrollments', 'semester')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->string('semester')->nullable();
            });
        }

        if (! Schema::hasColumn('enrollments', 'school_year')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->string('school_year')->nullable();
            });
        }

        if (! Schema::hasColumn('enrollments', 'status')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->string('status')->default('pending');
            });
        }

        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'course_id')) {
                $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('enrollments', 'enrollment_date')) {
                $table->date('enrollment_date')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
            $table->dropColumn('enrollment_date');
        });
    }
};
