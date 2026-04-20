<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('status');
            }
        });

        DB::table('enrollments')
            ->whereIn('status', ['FINALIZED', 'PENDING REVIEW'])
            ->update(['is_locked' => true]);
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'is_locked')) {
                $table->dropColumn('is_locked');
            }
        });
    }
};
