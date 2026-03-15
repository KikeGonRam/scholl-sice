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
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()
                ->constrained()->nullOnDelete()
                ->comment('Cuenta de acceso del docente');

            // Identidad
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('rfc', 13)->nullable();
            $table->string('curp', 18)->nullable();
            $table->string('photo')->nullable();

            // Profesional
            $table->string('specialty', 150)->nullable()
                ->comment('Especialidad o area de conocimiento');
            $table->string('contract_type', 20)->default('base')
                ->comment('base|interino|hora-clase');
            $table->json('education_levels')->nullable()
                ->comment('Niveles que imparte');

            // Contacto
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();

            // Direccion
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 10)->nullable();

            // Estado
            $table->enum('status', ['active', 'inactive', 'withdrawn'])->default('active');
            $table->date('withdrawal_date')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'rfc'], 'unique_teacher_rfc_per_school');
            $table->unique(['school_id', 'curp'], 'unique_teacher_curp_per_school');
            $table->index(['school_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
