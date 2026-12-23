<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()->nullOnDelete()
                ->comment('Cuenta portal de padre');

            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('relationship', 40)
                ->comment('madre|padre|tutor|abuelo|otro');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('phone_alt', 20)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->boolean('is_primary')->default(false)
                ->comment('Tutor principal de contacto');
            $table->boolean('has_portal_access')->default(false);

            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardians');
    }
};
