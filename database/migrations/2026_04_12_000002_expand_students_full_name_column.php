<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('students') || ! Schema::hasColumn('students', 'full_name')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->text('full_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('students') || ! Schema::hasColumn('students', 'full_name')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('full_name')->nullable()->change();
        });
    }
};
