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
        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('fee_concept_id')
                ->nullable()->constrained()->nullOnDelete()
                ->comment('NULL = aplica a todos los conceptos');

            $table->string('name', 120)
                ->comment('Nombre de la beca o descuento');
            $table->decimal('discount_percent', 5, 2)
                ->comment('% de descuento 0-100');
            $table->decimal('fixed_discount', 10, 2)->default(0)
                ->comment('Descuento fijo adicional en pesos');

            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarships');
    }
};
