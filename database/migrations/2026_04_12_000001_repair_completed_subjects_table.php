<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('completed_subjects')) {
            return;
        }

        Schema::table('completed_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('completed_subjects', 'student_id')) {
                $table->foreignId('student_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('completed_subjects', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('completed_subjects', 'grade')) {
                $table->string('grade')->nullable()->after('subject_id');
            }

            if (! Schema::hasColumn('completed_subjects', 'status')) {
                $table->string('status')->default('passed')->after('grade');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('completed_subjects')) {
            return;
        }

        Schema::table('completed_subjects', function (Blueprint $table) {
            if (Schema::hasColumn('completed_subjects', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('completed_subjects', 'grade')) {
                $table->dropColumn('grade');
            }

            if (Schema::hasColumn('completed_subjects', 'subject_id')) {
                $table->dropConstrainedForeignId('subject_id');
            }

            if (Schema::hasColumn('completed_subjects', 'student_id')) {
                $table->dropConstrainedForeignId('student_id');
            }
        });
    }
};
