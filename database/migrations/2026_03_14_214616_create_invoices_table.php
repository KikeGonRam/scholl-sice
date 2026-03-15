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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('fee_concept_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')
                ->nullable()->constrained()->nullOnDelete();
            $table->foreignId('period_id')
                ->nullable()->constrained()->nullOnDelete();

            // Numero de folio unico por escuela
            $table->string('folio', 20);

            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('surcharge_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);

            $table->date('due_date');
            $table->date('issue_date');

            // Estados: draft | pending | partial | paid | overdue | cancelled
            $table->string('status', 20)->default('pending');

            $table->string('reference_month', 7)->nullable()
                ->comment('YYYY-MM para cargos mensuales');

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'folio']);
            $table->index(['school_id', 'status']);
            $table->index(['student_id', 'status']);
            $table->index(['school_id', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
