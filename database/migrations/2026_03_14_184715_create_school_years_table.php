<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('name', 20)
                ->comment('Ej. 2024-2025');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('period_type', 20)
                ->comment('bimestral|trimestral|cuatrimestral|semestral');
            $table->unsignedTinyInteger('periods_count')
                ->comment('Número de períodos generados');
            $table->string('education_level', 30)
                ->comment('preescolar|primaria|secundaria|preparatoria|universidad|general');
            $table->enum('status', ['draft', 'active', 'closed'])
                ->default('draft');
            $table->boolean('is_current')->default(false)
                ->comment('Solo un ciclo activo global por escuela');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'name', 'education_level'],
                'unique_school_year_level');
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_years');
    }
};
