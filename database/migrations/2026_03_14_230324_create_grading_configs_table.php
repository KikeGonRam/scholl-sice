<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('scale_type', 20)->default('numeric_10');
            $table->decimal('min_score', 8, 2)->default(0);
            $table->decimal('max_score', 8, 2)->default(10);
            $table->boolean('round_scores')->default(true);
            $table->integer('max_absences_alert')->default(3);
            $table->integer('max_absences_percent')->default(20);
            $table->boolean('block_report_on_debt')->default(false);
            $table->timestamps();

            $table->unique('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_configs');
    }
};
