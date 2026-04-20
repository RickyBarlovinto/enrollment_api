<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'student_id')) {
                $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
        });

        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'student_id')) {
                $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
        });

        Schema::table('sections', function (Blueprint $table) {
            if (! Schema::hasColumn('sections', 'student_id')) {
                $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('sections', 'room')) {
                $table->string('room')->nullable()->after('school_year');
            }
        });

        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'student_id')) {
                $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'student_id')) {
                $table->dropConstrainedForeignId('student_id');
            }
        });

        Schema::table('sections', function (Blueprint $table) {
            if (Schema::hasColumn('sections', 'student_id')) {
                $table->dropConstrainedForeignId('student_id');
            }

            if (Schema::hasColumn('sections', 'room')) {
                $table->dropColumn('room');
            }
        });

        Schema::table('subjects', function (Blueprint $table) {
            if (Schema::hasColumn('subjects', 'student_id')) {
                $table->dropConstrainedForeignId('student_id');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'student_id')) {
                $table->dropConstrainedForeignId('student_id');
            }
        });
    }
};
