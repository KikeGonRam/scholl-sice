<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('grades')) {
            return;
        }

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_subject_id')->constrained('group_subject')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('literal_grade', 5)->nullable();
            $table->boolean('is_approved')->default(false);
            $table->json('rubric_scores')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['student_id', 'group_subject_id', 'period_id'], 'unique_grade_period');
            $table->index(['school_id', 'period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
