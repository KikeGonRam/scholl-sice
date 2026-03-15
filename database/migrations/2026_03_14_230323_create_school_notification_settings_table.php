<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                  ->constrained()->cascadeOnDelete();

            // Notificaciones por email
            $table->boolean('notify_payment_received')->default(true);
            $table->boolean('notify_payment_overdue')->default(true);
            $table->boolean('notify_new_announcement')->default(true);
            $table->boolean('notify_student_absence')->default(false);
            $table->boolean('notify_grade_published')->default(false);

            // Notificaciones para padres
            $table->boolean('parent_notify_grades')->default(true);
            $table->boolean('parent_notify_absences')->default(true);
            $table->boolean('parent_notify_payments')->default(true);
            $table->boolean('parent_notify_announcements')->default(true);

            // Email de administración (para recibir alertas)
            $table->string('admin_email')->nullable();

            $table->timestamps();

            $table->unique('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_notification_settings');
    }
};
