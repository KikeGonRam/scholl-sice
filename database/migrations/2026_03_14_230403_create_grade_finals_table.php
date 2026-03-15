<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('grade_finals')) {
            return;
        }

        Schema::create('grade_finals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_subject_id')->constrained('group_subject')->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained('school_years')->cascadeOnDelete();
            $table->decimal('average_score', 5, 2)->nullable();
            $table->string('literal_grade', 5)->nullable();
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            $table->unique(['student_id', 'group_subject_id', 'school_year_id'], 'unique_final_per_subject_year');
            $table->index(['school_id', 'school_year_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_finals');
    }
};
