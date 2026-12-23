<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('name', 50)
                ->comment('Ej. Primer Bimestre');
            $table->unsignedTinyInteger('number')
                ->comment('Orden: 1, 2, 3...');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('grades_deadline')->nullable()
                ->comment('Fecha límite para captura de calificaciones');
            $table->enum('status', ['pending', 'active', 'closed'])
                ->default('pending');
            $table->boolean('grades_locked')->default(false)
                ->comment('Bloquea edición de calificaciones al cerrar');
            $table->timestamps();

            $table->unique(['school_year_id', 'number'], 'unique_period_number');
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
