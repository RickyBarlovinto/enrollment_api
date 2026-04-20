<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'duration_minutes')) {
                $table->unsignedInteger('duration_minutes')->default(60)->after('end_time');
            }

            if (! Schema::hasColumn('schedules', 'session')) {
                $table->string('session', 20)->default('Morning')->after('duration_minutes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'session')) {
                $table->dropColumn('session');
            }

            if (Schema::hasColumn('schedules', 'duration_minutes')) {
                $table->dropColumn('duration_minutes');
            }
        });
    }
};
