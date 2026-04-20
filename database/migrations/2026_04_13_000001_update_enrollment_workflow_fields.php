<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollment_subjects', 'credited')) {
                $table->boolean('credited')->default(false)->after('status');
            }

            if (! Schema::hasColumn('enrollment_subjects', 'dropped')) {
                $table->boolean('dropped')->default(false)->after('credited');
            }
        });

        if (Schema::hasColumn('enrollment_subjects', 'section_id')) {
            try {
                DB::statement('ALTER TABLE enrollment_subjects MODIFY section_id BIGINT UNSIGNED NULL');
            } catch (\Throwable) {
                // Keep migration resilient for existing databases that already allow NULL.
            }
        }

        DB::table('enrollments')
            ->whereIn('status', ['draft', 'pending'])
            ->update(['status' => 'DRAFT']);

        DB::table('enrollments')
            ->whereIn('status', ['enrolled', 'completed'])
            ->update(['status' => 'FINALIZED']);

        DB::table('enrollment_subjects')
            ->where('status', 'active')
            ->update(['status' => 'selected']);

        DB::table('enrollment_subjects')
            ->where('status', 'pending')
            ->update(['status' => 'selected']);

        DB::table('enrollment_subjects')
            ->where('status', 'not_credited')
            ->update(['status' => 'dropped', 'dropped' => true]);

        DB::table('enrollment_subjects')
            ->where('status', 'credited')
            ->update(['credited' => true, 'dropped' => false]);

        DB::table('enrollment_subjects')
            ->where('status', 'selected')
            ->update(['credited' => false, 'dropped' => false]);

        DB::table('enrollment_subjects')
            ->where('status', 'dropped')
            ->update(['credited' => false, 'dropped' => true]);
    }

    public function down(): void
    {
        DB::table('enrollments')
            ->where('status', 'DRAFT')
            ->update(['status' => 'pending']);

        DB::table('enrollments')
            ->where('status', 'FINALIZED')
            ->update(['status' => 'enrolled']);

        DB::table('enrollments')
            ->where('status', 'PENDING REVIEW')
            ->update(['status' => 'pending']);

        Schema::table('enrollment_subjects', function (Blueprint $table) {
            if (Schema::hasColumn('enrollment_subjects', 'dropped')) {
                $table->dropColumn('dropped');
            }

            if (Schema::hasColumn('enrollment_subjects', 'credited')) {
                $table->dropColumn('credited');
            }
        });
    }
};
