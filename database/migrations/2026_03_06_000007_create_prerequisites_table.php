<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prerequisites')) {
            return;
        }

        Schema::create('prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['subject_id', 'prerequisite_subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prerequisites');
    }
};
