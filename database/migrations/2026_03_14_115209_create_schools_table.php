<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('cct')->nullable()->comment('Clave de Centro de Trabajo SEP');
            $table->string('logo')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('website')->nullable();
            $table->string('director_name')->nullable();
            $table->json('education_levels')->nullable()
                  ->comment('Niveles: preescolar,primaria,secundaria,preparatoria,universidad');
            $table->string('plan', 30)->default('basic')
                  ->comment('Valores: basic, professional, enterprise');
            $table->integer('max_students')->default(500);
            $table->boolean('active')->default(true);
            $table->json('settings')->nullable()
                  ->comment('Configuraciones generales de la escuela');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
