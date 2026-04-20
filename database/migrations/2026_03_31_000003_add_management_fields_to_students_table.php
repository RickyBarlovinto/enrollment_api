<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'user_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('students', 'student_number')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('student_number')->nullable()->unique();
            });
        }

        if (! Schema::hasColumn('students', 'program_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('students', 'year_level')) {
            Schema::table('students', function (Blueprint $table) {
                $table->unsignedTinyInteger('year_level')->default(1);
            });
        }

        if (! Schema::hasColumn('students', 'status')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('status')->default('active');
            });
        }

        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'full_name')) {
                $table->string('full_name')->nullable();
            }

            if (! Schema::hasColumn('students', 'gender')) {
                $table->string('gender', 20)->nullable();
            }

            if (! Schema::hasColumn('students', 'birthdate')) {
                $table->date('birthdate')->nullable();
            }

            if (! Schema::hasColumn('students', 'address')) {
                $table->string('address', 500)->nullable();
            }

            if (! Schema::hasColumn('students', 'contact_number')) {
                $table->string('contact_number', 30)->nullable();
            }

            if (! Schema::hasColumn('students', 'email')) {
                $table->string('email')->nullable()->unique();
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_email_unique');
            $table->dropColumn(['full_name', 'gender', 'birthdate', 'address', 'contact_number', 'email']);
        });
    }
};
