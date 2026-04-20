<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tor_records')) {
            return;
        }

        Schema::create('tor_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('subject_name');
            $table->integer('units');
            $table->string('grade')->nullable();
            $table->enum('status', ['passed', 'failed', 'inc']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tor_records');
    }
};
