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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('registered_by')
                ->nullable()->constrained('users')->nullOnDelete();

            // Numero de recibo unico
            $table->string('receipt_number', 20);

            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 30)->default('cash')
                ->comment('cash|transfer|card|check|other');
            $table->date('paid_at');
            $table->string('reference', 100)->nullable()
                ->comment('Numero de transferencia, folio, etc.');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'receipt_number']);
            $table->index(['school_id', 'paid_at']);
            $table->index(['invoice_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
