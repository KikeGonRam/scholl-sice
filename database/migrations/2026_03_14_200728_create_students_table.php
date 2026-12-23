<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()->nullOnDelete()
                ->comment('Cuenta de acceso del alumno');

            // Identidad
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('curp', 18)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['male', 'female', 'other', 'undisclosed'])
                ->default('undisclosed');
            $table->string('photo')->nullable();

            // Contacto
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();

            // Dirección
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 10)->nullable();

            // Académico
            $table->string('enrollment_number', 30)->nullable()
                ->comment('Matrícula — auto+editable');
            $table->string('education_level', 30)->nullable();
            $table->string('grade', 20)->nullable()
                ->comment('Grado: 1°, 2°...');
            $table->string('group', 10)->nullable()
                ->comment('Grupo: A, B, C...');

            // Estado
            $table->enum('status', ['active', 'inactive', 'withdrawn'])
                ->default('active');
            $table->date('withdrawal_date')->nullable();
            $table->string('withdrawal_reason')->nullable();

            // Documentos
            $table->json('documents')->nullable()
                ->comment('Rutas de documentos: acta, curp, etc.');

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'enrollment_number'],
                'unique_enrollment_per_school');
            $table->unique(['school_id', 'curp'],
                'unique_curp_per_school');
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'education_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
