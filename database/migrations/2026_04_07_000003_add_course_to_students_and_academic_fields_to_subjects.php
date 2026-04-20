<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'course_id')) {
                $table->foreignId('course_id')->nullable()->after('program_id')->constrained()->nullOnDelete();
            }
        });

        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'year_level')) {
                $table->unsignedTinyInteger('year_level')->default(1)->after('course_id');
            }

            if (! Schema::hasColumn('subjects', 'semester')) {
                $table->string('semester', 30)->default('First Semester')->after('year_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (Schema::hasColumn('subjects', 'semester')) {
                $table->dropColumn('semester');
            }

            if (Schema::hasColumn('subjects', 'year_level')) {
                $table->dropColumn('year_level');
            }
        });

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'course_id')) {
                $table->dropConstrainedForeignId('course_id');
            }
        });
    }
};
