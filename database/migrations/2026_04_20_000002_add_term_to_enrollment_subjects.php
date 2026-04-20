<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollment_subjects', 'term')) {
                $table->string('term', 20)->nullable()->after('section_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_subjects', function (Blueprint $table) {
            if (Schema::hasColumn('enrollment_subjects', 'term')) {
                $table->dropColumn('term');
            }
        });
    }
};
