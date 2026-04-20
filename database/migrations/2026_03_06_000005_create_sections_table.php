<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sections')) {
            return;
        }

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('section_code');
            $table->unsignedInteger('capacity')->default(40);
            $table->foreignId('faculty_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('semester');
            $table->string('school_year');
            $table->timestamps();

            $table->unique(['subject_id', 'section_code', 'semester', 'school_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
