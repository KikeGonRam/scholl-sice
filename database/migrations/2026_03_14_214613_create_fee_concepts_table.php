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
        Schema::create('fee_concepts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()->cascadeOnDelete();

            $table->string('name', 120);
            $table->string('code', 20)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 10, 2);

            // Frecuencia: monthly | per_period | one_time | annual
            $table->string('frequency', 20)->default('monthly');

            // A que niveles aplica (null = todos)
            $table->json('education_levels')->nullable();

            $table->boolean('is_mandatory')->default(true);
            $table->boolean('active')->default(true);

            // Para generacion automatica
            $table->boolean('auto_generate')->default(false)
                ->comment('Genera cargo automaticamente al iniciar periodo/mes');

            $table->unsignedTinyInteger('due_day')->default(10)
                ->comment('Dia del mes para vencimiento');

            $table->decimal('surcharge_percent', 5, 2)->default(0)
                ->comment('% de recargo por pago tardio');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_concepts');
    }
};
