<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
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
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('students', 'student_type') ? 'student_type' : null,
                Schema::hasColumn('students', 'outstanding_balance') ? 'outstanding_balance' : null,
                Schema::hasColumn('students', 'documents_complete') ? 'documents_complete' : null,
                Schema::hasColumn('students', 'pending_requirements_count') ? 'pending_requirements_count' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
