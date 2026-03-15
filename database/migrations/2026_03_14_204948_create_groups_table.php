<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tutor_teacher_id')->nullable()
                ->constrained('teachers')->nullOnDelete();

            $table->string('name', 20)->comment('Grupo: A, B, C...');
            $table->string('grade', 20)->nullable()->comment('Grado: 1,2,3...');
            $table->string('education_level', 30)->nullable();
            $table->string('shift', 20)->default('morning')->comment('morning|afternoon|evening');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'school_year_id', 'grade', 'name'], 'unique_group_per_year');
            $table->index(['school_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
