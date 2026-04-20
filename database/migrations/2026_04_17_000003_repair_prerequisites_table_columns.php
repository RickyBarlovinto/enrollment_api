<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prerequisites')) {
            Schema::create('prerequisites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('prerequisite_subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['subject_id', 'prerequisite_subject_id'], 'prerequisites_subject_unique');
            });

            return;
        }

        Schema::table('prerequisites', function (Blueprint $table) {
            if (! Schema::hasColumn('prerequisites', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('id')->constrained('subjects')->nullOnDelete();
            }

            if (! Schema::hasColumn('prerequisites', 'prerequisite_subject_id')) {
                $table->foreignId('prerequisite_subject_id')->nullable()->after('subject_id')->constrained('subjects')->nullOnDelete();
            }
        });

        Schema::table('prerequisites', function (Blueprint $table) {
            if (Schema::hasColumn('prerequisites', 'subject_id') && Schema::hasColumn('prerequisites', 'prerequisite_subject_id')) {
                $table->unique(['subject_id', 'prerequisite_subject_id'], 'prerequisites_subject_unique');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('prerequisites')) {
            return;
        }

        Schema::table('prerequisites', function (Blueprint $table) {
            if (Schema::hasColumn('prerequisites', 'subject_id') && Schema::hasColumn('prerequisites', 'prerequisite_subject_id')) {
                $table->dropUnique('prerequisites_subject_unique');
            }
        });
    }
};
