<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('registrar_records')) {
            return;
        }

        Schema::create('registrar_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enrollment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('student_number')->nullable()->index();
            $table->string('full_name');
            $table->string('email')->nullable()->index();
            $table->string('contact_number', 30)->nullable();
            $table->string('student_type', 30)->nullable();
            $table->unsignedTinyInteger('year_level')->nullable();
            $table->string('semester', 50)->nullable();
            $table->string('school_year', 20)->nullable();
            $table->string('status')->default('pending');
            $table->string('review_status')->default('pending');
            $table->string('remarks', 500)->nullable();
            $table->unsignedInteger('total_units')->default(0);
            $table->json('subjects')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrar_records');
    }
};
