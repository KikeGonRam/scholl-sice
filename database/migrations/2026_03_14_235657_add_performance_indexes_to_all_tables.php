<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                $table->index(['school_id', 'last_name', 'first_name'], 'idx_students_school_name');
                $table->index(['school_id', 'enrollment_number'], 'idx_students_enrollment');
                $table->index(['school_id', 'education_level', 'grade', 'group'], 'idx_students_academic');
                $table->index(['school_id', 'status', 'created_at'], 'idx_students_status_date');
            });
        }

        if (Schema::hasTable('grades')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->index(['school_id', 'period_id', 'is_approved'], 'idx_grades_period_approval');
                $table->index(['student_id', 'period_id', 'final_score'], 'idx_grades_student_score');
            });
        }

        if (Schema::hasTable('grade_finals')) {
            Schema::table('grade_finals', function (Blueprint $table) {
                $table->index(['school_id', 'school_year_id', 'is_approved'], 'idx_finals_year_approval');
                $table->index(['student_id', 'school_year_id', 'average_score'], 'idx_finals_student_avg');
            });
        }

        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->index(['school_id', 'date', 'status'], 'idx_attendances_school_date_status');
                $table->index(['student_id', 'date', 'status'], 'idx_attendances_student_date');
                $table->index(['group_id', 'period_id', 'status'], 'idx_attendances_group_period');
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->index(['school_id', 'status', 'due_date'], 'idx_invoices_status_due');
                $table->index(['student_id', 'status', 'due_date'], 'idx_invoices_student_status');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->index(['school_id', 'paid_at', 'payment_method'], 'idx_payments_date_method');
            });
        }

        if (Schema::hasTable('announcements')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->index(['school_id', 'status', 'published_at', 'is_pinned'], 'idx_announcements_published');
            });
        }

        if (Schema::hasTable('message_threads')) {
            Schema::table('message_threads', function (Blueprint $table) {
                $table->index(['school_id', 'last_message_at'], 'idx_threads_last_message');
            });
        }

        if (Schema::hasTable('group_student')
            && Schema::hasColumn('group_student', 'school_year_id')
            && Schema::hasColumn('group_student', 'withdrawn_at')) {
            Schema::table('group_student', function (Blueprint $table) {
                $table->index(['school_year_id', 'student_id', 'withdrawn_at'], 'idx_group_student_year');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropIndex('idx_students_school_name');
                $table->dropIndex('idx_students_enrollment');
                $table->dropIndex('idx_students_academic');
                $table->dropIndex('idx_students_status_date');
            });
        }

        if (Schema::hasTable('grades')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->dropIndex('idx_grades_period_approval');
                $table->dropIndex('idx_grades_student_score');
            });
        }

        if (Schema::hasTable('grade_finals')) {
            Schema::table('grade_finals', function (Blueprint $table) {
                $table->dropIndex('idx_finals_year_approval');
                $table->dropIndex('idx_finals_student_avg');
            });
        }

        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropIndex('idx_attendances_school_date_status');
                $table->dropIndex('idx_attendances_student_date');
                $table->dropIndex('idx_attendances_group_period');
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropIndex('idx_invoices_status_due');
                $table->dropIndex('idx_invoices_student_status');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropIndex('idx_payments_date_method');
            });
        }

        if (Schema::hasTable('announcements')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropIndex('idx_announcements_published');
            });
        }

        if (Schema::hasTable('message_threads')) {
            Schema::table('message_threads', function (Blueprint $table) {
                $table->dropIndex('idx_threads_last_message');
            });
        }

        if (Schema::hasTable('group_student')
            && Schema::hasColumn('group_student', 'school_year_id')
            && Schema::hasColumn('group_student', 'withdrawn_at')) {
            Schema::table('group_student', function (Blueprint $table) {
                $table->dropIndex('idx_group_student_year');
            });
        }
    }
};
