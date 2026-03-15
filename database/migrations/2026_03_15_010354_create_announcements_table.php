<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            
            $table->string('title', 200);
            $table->text('content');
            $table->string('type', 30)->default('general')
                ->comment('general, academic, administrative, event, urgent');
            
            // Audiencia: all, students, teachers, parents, staff
            $table->json('target_audience')->nullable()
                ->comment('NULL = todos, o array de roles');
            
            // Filtrar por niveles educativos
            $table->json('education_levels')->nullable();
            
            // Filtrar por grupos específicos
            $table->json('group_ids')->nullable();
            
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_active')->default(true);
            
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            
            $table->integer('views_count')->default(0);
            
            $table->timestamps();
            
            $table->index(['school_id', 'is_active']);
            $table->index(['school_id', 'published_at']);
            $table->index(['type', 'is_pinned']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
